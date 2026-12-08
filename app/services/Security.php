<?php

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyPost(): void
    {
        $submitted = (string) ($_POST['_csrf_token'] ?? '');
        $expected = (string) ($_SESSION['_csrf_token'] ?? '');
        if ($expected === '' || !hash_equals($expected, $submitted)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'La session du formulaire a expiré. Rechargez la page et réessayez.';
            exit;
        }
    }
}

final class Auth
{
    public static function homeForRole(string $role): string
    {
        return match ($role) {
            'client' => '/client',
            'chauffeur' => '/chauffeur',
            'administrateur' => '/admin',
            default => '/',
        };
    }

    public static function requireRole(string $role): void
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            Flight::redirect('/connexion');
            exit;
        }
        if (($user['role'] ?? '') !== $role) {
            Flight::redirect(self::homeForRole((string) ($user['role'] ?? '')));
            exit;
        }
    }
}
