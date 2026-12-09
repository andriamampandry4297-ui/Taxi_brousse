<?php

final class AdminGareController
{
    public static function index(): void
    {
        Flight::render('admin/gares/index', [
            'gares' => self::model()->getAll(),
            'flash' => self::consumeFlash(),
        ]);
    }

    public static function create(): void
    {
        self::renderForm(['nom' => '', 'ville' => ''], [], 'create');
    }

    public static function store(): void
    {
        Csrf::verifyPost();
        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm($values, $errors, 'create');
            return;
        }

        self::model()->create($values);
        $_SESSION['flash'] = 'La gare a été créée.';
        Flight::redirect('/admin/gares');
    }

    public static function edit(int $id): void
    {
        $gare = self::model()->getById($id);
        if ($gare === null) {
            self::notFound();
            return;
        }

        self::renderForm(['nom' => $gare['nom'], 'ville' => $gare['ville']], [], 'edit', $id);
    }

    public static function update(int $id): void
    {
        Csrf::verifyPost();
        $gare = self::model()->getById($id);
        if ($gare === null) {
            self::notFound();
            return;
        }

        $values = self::submittedValues();
        $errors = self::validate($values, $id);
        if ($errors !== []) {
            self::renderForm($values, $errors, 'edit', $id);
            return;
        }

        self::model()->update($id, $values);
        $_SESSION['flash'] = 'La gare a été mise à jour.';
        Flight::redirect('/admin/gares');
    }

    public static function confirmDelete(int $id): void
    {
        $gare = self::model()->getById($id);
        if ($gare === null) {
            self::notFound();
            return;
        }

        Flight::render('admin/gares/delete', [
            'gare' => $gare,
            'isUsed' => self::model()->isUsed($id),
            'csrfToken' => Csrf::token(),
            'flash' => self::consumeFlash(),
        ]);
    }

    public static function delete(int $id): void
    {
        Csrf::verifyPost();
        $gare = self::model()->getById($id);
        if ($gare === null) {
            self::notFound();
            return;
        }

        if (!self::model()->deleteIfUnused($id)) {
            $_SESSION['flash'] = 'Suppression refusée : cette gare est utilisée par un trajet.';
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/admin/gares/' . $id . '/supprimer');
            return;
        }

        $_SESSION['flash'] = 'La gare a été supprimée.';
        Flight::redirect('/admin/gares');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Cette gare est introuvable.']);
    }

    private static function model(): Gare
    {
        return new Gare(Flight::db());
    }

    private static function submittedValues(): array
    {
        return [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'ville' => trim((string) ($_POST['ville'] ?? '')),
        ];
    }

    private static function validate(array $values, ?int $ignoreId = null): array
    {
        $errors = [];
        if (self::length($values['nom']) < 2 || self::length($values['nom']) > 80) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if (self::length($values['ville']) < 2 || self::length($values['ville']) > 80) {
            $errors['ville'] = 'La ville doit contenir entre 2 et 80 caractères.';
        }
        if (
            !isset($errors['nom'])
            && !isset($errors['ville'])
            && self::model()->isDuplicate($values['nom'], $values['ville'], $ignoreId)
        ) {
            $errors['ville'] = 'Une gare avec ce nom existe déjà dans cette ville.';
        }

        return $errors;
    }

    private static function renderForm(
        array $values,
        array $errors,
        string $mode,
        ?int $id = null
    ): void {
        Flight::render('admin/gares/form', [
            'values' => $values,
            'errors' => $errors,
            'mode' => $mode,
            'gareId' => $id,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        return $flash;
    }

    private static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }
}
