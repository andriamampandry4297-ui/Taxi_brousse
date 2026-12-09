<?php

final class AdminChauffeurController
{
    public static function index(): void
    {
        $flashType = $_SESSION['flash_type'] ?? 'success';
        Flight::render('admin/chauffeurs/index', [
            'chauffeurs' => self::model()->getAll(),
            'flash' => self::consumeFlash(),
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function create(): void
    {
        self::renderForm(self::emptyValues(), []);
    }

    public static function store(): void
    {
        Csrf::verifyPost();
        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm($values, $errors);
            return;
        }

        $chauffeurId = self::model()->create($values);
        if ($chauffeurId === 0) {
            if (self::model()->emailExists($values['email'])) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            } elseif (self::model()->permitExists($values['numero_permis'])) {
                $errors['numero_permis'] = 'Ce numéro de permis est déjà utilisé.';
            } else {
                throw new RuntimeException('La création du chauffeur a échoué à cause d’une contrainte unique.');
            }
            self::renderForm($values, $errors);
            return;
        }

        $_SESSION['flash'] = 'Le compte chauffeur a été créé.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/chauffeurs');
    }

    public static function activate(int $id): void
    {
        self::setActive($id, true);
    }

    public static function deactivate(int $id): void
    {
        self::setActive($id, false);
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce chauffeur est introuvable.']);
    }

    private static function setActive(int $id, bool $active): void
    {
        Csrf::verifyPost();
        if (!self::model()->setActive($id, $active)) {
            self::notFound();
            return;
        }

        $_SESSION['flash'] = $active
            ? 'Le compte chauffeur a été activé.'
            : 'Le compte chauffeur a été désactivé.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/chauffeurs');
    }

    private static function model(): Chauffeur
    {
        return new Chauffeur(Flight::db());
    }

    private static function submittedValues(): array
    {
        return [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'telephone' => trim((string) ($_POST['telephone'] ?? '')),
            'numero_permis' => trim((string) ($_POST['numero_permis'] ?? '')),
            'mot_de_passe' => (string) ($_POST['mot_de_passe'] ?? ''),
            'confirmation' => (string) ($_POST['confirmation'] ?? ''),
        ];
    }

    private static function validate(array $values): array
    {
        $errors = [];
        if (self::length($values['nom']) < 2 || self::length($values['nom']) > 80) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if (
            filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false
            || self::length($values['email']) > 254
        ) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif (self::model()->emailExists($values['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (self::length($values['telephone']) < 6 || self::length($values['telephone']) > 20) {
            $errors['telephone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        if (self::length($values['numero_permis']) < 3 || self::length($values['numero_permis']) > 40) {
            $errors['numero_permis'] = 'Le numéro de permis doit contenir entre 3 et 40 caractères.';
        } elseif (self::model()->permitExists($values['numero_permis'])) {
            $errors['numero_permis'] = 'Ce numéro de permis est déjà utilisé.';
        }
        if (strlen($values['mot_de_passe']) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($values['mot_de_passe'] !== $values['confirmation']) {
            $errors['confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        return $errors;
    }

    private static function renderForm(array $values, array $errors): void
    {
        Flight::render('admin/chauffeurs/form', [
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function emptyValues(): array
    {
        return ['nom' => '', 'email' => '', 'telephone' => '', 'numero_permis' => ''];
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
