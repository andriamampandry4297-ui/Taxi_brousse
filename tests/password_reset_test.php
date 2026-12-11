<?php

require_once __DIR__ . '/../app/Models/PasswordReset.php';
require_once __DIR__ . '/../app/services/PasswordResetMailer.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(file_get_contents(__DIR__ . '/../database/schemas.sql'));
$user = $db->prepare(
    'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) '
    . 'VALUES (:name, :email, :password, :role)'
);
$user->execute([
    'name' => 'Test User',
    'email' => 'reset@example.test',
    'password' => password_hash('old-password', PASSWORD_DEFAULT),
    'role' => 'client',
]);
$resets = new PasswordReset($db);

$token = $resets->request('RESET@example.test');
expect(is_string($token) && strlen($token) === 64, 'A reset token should be issued.');
$stored = $db->query('SELECT token_hash, expires_at FROM password_reset_tokens')->fetch(PDO::FETCH_ASSOC);
expect($stored['token_hash'] !== $token, 'The raw token must not be stored.');
expect($stored['token_hash'] === hash('sha256', $token), 'The stored token hash must match.');
expect($resets->isValid($token), 'A newly issued token should be valid.');
expect($resets->reset($token, 'new-password'), 'A valid token should update the password.');
expect(!$resets->isValid($token), 'A used token should no longer be valid.');
expect(!$resets->reset($token, 'another-password'), 'A used token must not work twice.');
$passwordHash = $db->query(
    "SELECT mot_de_passe_hash FROM utilisateurs WHERE email = 'reset@example.test'"
)->fetchColumn();
expect(password_verify('new-password', $passwordHash), 'The new password should be stored as a password hash.');

$token = $resets->request('reset@example.test');
$db->exec("UPDATE password_reset_tokens SET expires_at = '2000-01-01 00:00:00'");
expect(!$resets->isValid($token), 'An expired token should not be valid.');
expect(!$resets->reset($token, 'expired-password'), 'An expired token must not update a password.');

for ($attempt = 0; $attempt < 3; $attempt++) {
    expect($resets->request('limited@example.test') === null, 'Unknown addresses should not get a token.');
}
$limitedEmailHash = hash('sha256', 'limited@example.test');
$requestCount = $db->prepare(
    'SELECT COUNT(*) FROM password_reset_requests WHERE email_hash = :email_hash'
);
$requestCount->execute(['email_hash' => $limitedEmailHash]);
expect((int) $requestCount->fetchColumn() === 3, 'Only the allowed number of unknown-address requests should be recorded.');
expect($resets->request('limited@example.test') === null, 'Unknown addresses should remain rate limited.');

$db->exec('DELETE FROM password_reset_requests');
for ($attempt = 0; $attempt < 3; $attempt++) {
    expect(is_string($resets->request('reset@example.test')), 'A known account should receive a token within the limit.');
}
expect($resets->request('reset@example.test') === null, 'Requests above the limit should not issue a token.');

$outbox = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'taxi-reset-test-' . bin2hex(random_bytes(8));
putenv('TAXI_BROUSSE_MAIL_OUTBOX=' . $outbox);
PasswordResetMailer::send('reset@example.test', 'http://localhost/reinitialiser-mot-de-passe?token=test-token');
$messages = glob($outbox . DIRECTORY_SEPARATOR . '*.eml');
expect(is_array($messages) && count($messages) === 1, 'The simulated email should be written to the outbox.');
$message = file_get_contents($messages[0]);
expect(str_contains($message, 'reset@example.test'), 'The simulated email should contain its recipient.');
expect(str_contains($message, 'token=test-token'), 'The simulated email should contain its reset link.');
unlink($messages[0]);
rmdir($outbox);
putenv('TAXI_BROUSSE_MAIL_OUTBOX');

echo "Password reset tests passed.\n";
