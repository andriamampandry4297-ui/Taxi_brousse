<?php

final class PasswordResetController
{
    private const GENERIC_MESSAGE =
        'Si cette adresse correspond à un compte, un lien de réinitialisation vient d’être envoyé.';
    private const INVALID_TOKEN_MESSAGE =
        'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.';

    public static function showRequest(): void
    {
        self::renderRequest('', [], '');
    }

    public static function request(): void
    {
        Csrf::verifyPost();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
            self::renderRequest($email, ['email' => 'Saisissez une adresse e-mail valide.'], '');
            return;
        }

        $token = (new PasswordReset(Flight::db()))->request($email);
        if ($token !== null) {
            $baseUrl = getenv('TAXI_BROUSSE_APP_URL');
            if ($baseUrl === false || $baseUrl === '') {
                $baseUrl = 'http://localhost:8000';
            }
            $url = rtrim($baseUrl, '/') . '/reinitialiser-mot-de-passe?token=' . rawurlencode($token);
            try {
                PasswordResetMailer::send($email, $url);
            } catch (RuntimeException $exception) {
                error_log('Échec de la boîte mail de réinitialisation simulée : ' . $exception->getMessage());
            }
        }

        self::renderRequest($email, [], self::GENERIC_MESSAGE);
    }

    public static function showReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $resets = new PasswordReset(Flight::db());
        self::renderReset($token, $resets->isValid($token) ? '' : self::INVALID_TOKEN_MESSAGE, []);
    }

    public static function reset(): void
    {
        Csrf::verifyPost();
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $resets = new PasswordReset(Flight::db());

        if (!$resets->isValid($token)) {
            self::renderReset($token, self::INVALID_TOKEN_MESSAGE, []);
            return;
        }

        $errors = [];
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            self::renderReset($token, '', $errors);
            return;
        }

        if (!$resets->reset($token, $password)) {
            self::renderReset($token, self::INVALID_TOKEN_MESSAGE, []);
            return;
        }

        Flight::render('auth/reset-password', [
            'csrfToken' => Csrf::token(),
            'message' => 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.',
            'errors' => [],
            'token' => '',
            'complete' => true,
        ]);
    }

    private static function renderRequest(string $email, array $errors, string $message): void
    {
        Flight::render('auth/forgot-password', [
            'email' => $email,
            'errors' => $errors,
            'message' => $message,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function renderReset(string $token, string $message, array $errors): void
    {
        Flight::render('auth/reset-password', [
            'csrfToken' => Csrf::token(),
            'message' => $message,
            'errors' => $errors,
            'token' => $token,
            'complete' => false,
        ]);
    }
}
