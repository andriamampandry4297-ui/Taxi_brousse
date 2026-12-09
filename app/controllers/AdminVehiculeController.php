<?php

final class AdminVehiculeController
{
    private const STATUSES = ['disponible', 'maintenance', 'hors_service'];

    public static function index(): void
    {
        Flight::render('admin/vehicules/index', [
            'vehicules' => self::model()->getAll(),
            'flash' => self::consumeFlash(),
        ]);
    }

    public static function create(): void
    {
        self::renderForm(self::emptyValues(), [], 'create');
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
        $_SESSION['flash'] = 'Le véhicule a été créé.';
        Flight::redirect('/admin/vehicules');
    }

    public static function edit(int $id): void
    {
        $vehicule = self::model()->getById($id);
        if ($vehicule === null) {
            self::notFound();
            return;
        }

        self::renderForm($vehicule, [], 'edit', $id);
    }

    public static function update(int $id): void
    {
        Csrf::verifyPost();
        if (self::model()->getById($id) === null) {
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
        $_SESSION['flash'] = 'Le véhicule a été mis à jour.';
        Flight::redirect('/admin/vehicules');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce véhicule est introuvable.']);
    }

    private static function model(): Vehicule
    {
        return new Vehicule(Flight::db());
    }

    private static function submittedValues(): array
    {
        return [
            'immatriculation' => strtoupper(trim((string) ($_POST['immatriculation'] ?? ''))),
            'marque' => trim((string) ($_POST['marque'] ?? '')),
            'modele' => trim((string) ($_POST['modele'] ?? '')),
            'capacite' => trim((string) ($_POST['capacite'] ?? '')),
            'statut' => (string) ($_POST['statut'] ?? ''),
        ];
    }

    private static function validate(array &$values, ?int $ignoreId = null): array
    {
        $errors = [];
        if (self::length($values['immatriculation']) < 2 || self::length($values['immatriculation']) > 20) {
            $errors['immatriculation'] = 'L’immatriculation doit contenir entre 2 et 20 caractères.';
        } elseif (self::model()->registrationExists($values['immatriculation'], $ignoreId)) {
            $errors['immatriculation'] = 'Cette immatriculation est déjà utilisée.';
        }
        if (self::length($values['marque']) > 80) {
            $errors['marque'] = 'La marque ne doit pas dépasser 80 caractères.';
        }
        if (self::length($values['modele']) > 80) {
            $errors['modele'] = 'Le modèle ne doit pas dépasser 80 caractères.';
        }

        $capacity = filter_var($values['capacite'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 80],
        ]);
        if ($capacity === false) {
            $errors['capacite'] = 'La capacité doit être comprise entre 1 et 80 places.';
        } else {
            $values['capacite'] = $capacity;
        }
        if (!in_array($values['statut'], self::STATUSES, true)) {
            $errors['statut'] = 'Choisissez un statut valide.';
        }

        return $errors;
    }

    private static function renderForm(
        array $values,
        array $errors,
        string $mode,
        ?int $id = null
    ): void {
        Flight::render('admin/vehicules/form', [
            'values' => $values,
            'errors' => $errors,
            'statuses' => self::STATUSES,
            'mode' => $mode,
            'vehiculeId' => $id,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function emptyValues(): array
    {
        return [
            'immatriculation' => '',
            'marque' => '',
            'modele' => '',
            'capacite' => '',
            'statut' => 'disponible',
        ];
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
