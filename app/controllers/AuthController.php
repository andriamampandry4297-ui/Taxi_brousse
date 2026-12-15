<?php

class AuthController
{
    public static function showRegister(): void
    {
        if (!empty($_SESSION['user'])) {
            Flight::redirect(Auth::homeForRole($_SESSION['user']['role']));
            return;
        }
        self::render('auth/register', ['nom' => '', 'prenom' => '', 'telephone' => '', 'email' => ''], []);
    }

    public static function register(): void
    {
        Csrf::verifyPost();

        $input = [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'prenom' => trim((string) ($_POST['prenom'] ?? '')),
            'telephone' => trim((string) ($_POST['telephone'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if (self::length($input['nom']) < 2 || self::length($input['nom']) > 80) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if (self::length($input['prenom']) < 2 || self::length($input['prenom']) > 80) {
            $errors['prenom'] = 'Le prénom doit contenir entre 2 et 80 caractères.';
        }
        if (filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false || self::length($input['email']) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (self::length($input['telephone']) < 6 || self::length($input['telephone']) > 20) {
            $errors['telephone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        $pdo = Flight::db();
        if (!isset($errors['email'])) {
            $stmt = $pdo->prepare('SELECT 1 FROM utilisateurs WHERE email = :email COLLATE NOCASE');
            $stmt->execute(['email' => $input['email']]);
            if ($stmt->fetchColumn()) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        if ($errors !== []) {
            self::render('auth/register', $input, $errors);
            return;
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) '
                . 'VALUES (:nom, :email, :hash, :role)'
            );
            $stmt->execute([
                'nom' => $input['nom'],
                'email' => $input['email'],
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'client',
            ]);
            $userId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO clients (id_utilisateur, nom, prenom, telephone) '
                . 'VALUES (:user_id, :nom, :prenom, :telephone)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'nom' => $input['nom'],
                'prenom' => $input['prenom'],
                'telephone' => $input['telephone'],
            ]);
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Couvre aussi une inscription concurrente qui aurait pris le même e-mail.
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                self::render('auth/register', $input, ['email' => 'Cette adresse e-mail est déjà utilisée.']);
                return;
            }
            throw $exception;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $userId,
            'nom' => $input['nom'],
            'prenom' => $input['prenom'],
            'email' => $input['email'],
            'role' => 'client',
        ];
        Flight::redirect('/client');
    }

    public static function showLogin(): void
    {
        if (!empty($_SESSION['user'])) {
            Flight::redirect(Auth::homeForRole($_SESSION['user']['role']));
            return;
        }
        self::render('auth/login', ['email' => ''], []);
    }

    public static function login(): void
    {
        Csrf::verifyPost();

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = Flight::db()->prepare(
            'SELECT id, nom, email, mot_de_passe_hash, role, actif FROM utilisateurs '
            . 'WHERE email = :email COLLATE NOCASE LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Même réponse pour un compte absent, un mauvais mot de passe ou un compte désactivé.
        if (!$user || !password_verify($password, $user['mot_de_passe_hash']) || (int) $user['actif'] !== 1) {
            (new AuditLog(Flight::db()))->record(
                $user ? (int) $user['id'] : null,
                'connexion.echec',
                'utilisateur',
                $user ? (int) $user['id'] : null,
                ['email_tente' => $email]
            );
            self::render('auth/login', ['email' => $email], [
                '_global' => 'E-mail ou mot de passe incorrect.',
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        Flight::redirect(Auth::homeForRole($user['role']));
    }

    public static function logout(): void
    {
        Csrf::verifyPost();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        Flight::redirect('/');
    }

    private static function render(string $view, array $values, array $errors): void
    {
        Flight::render($view, [
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
