<?php

final class PasswordResetMailer
{
    public static function send(string $email, string $url): void
    {
        $outbox = getenv('TAXI_BROUSSE_MAIL_OUTBOX');
        if ($outbox === false || $outbox === '') {
            $outbox = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage'
                . DIRECTORY_SEPARATOR . 'mail-outbox';
        }

        if (!is_dir($outbox) && !mkdir($outbox, 0700, true) && !is_dir($outbox)) {
            throw new RuntimeException('Impossible de créer le répertoire de la boîte mail simulée.');
        }
        if (!chmod($outbox, 0700)) {
            throw new RuntimeException('Impossible de sécuriser le répertoire de la boîte mail simulée.');
        }

        $message = "To: {$email}\r\n"
            . "Subject: Réinitialisation de votre mot de passe Taxi-brousse\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . "Pour choisir un nouveau mot de passe, ouvrez ce lien dans les 30 minutes :\r\n"
            . $url . "\r\n";
        $filename = gmdate('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.eml';
        $path = rtrim($outbox, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (file_put_contents($path, $message, LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire le message dans la boîte mail simulée.');
        }
        if (!chmod($path, 0600)) {
            throw new RuntimeException('Impossible de sécuriser le message de réinitialisation.');
        }
    }
}
