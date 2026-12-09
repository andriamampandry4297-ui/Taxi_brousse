<?php

final class AdminTrajetController
{
    public static function index(): void
    {
        Flight::render('admin/trajets/index', [
            'trajets' => self::model()->getAll(),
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
        $_SESSION['flash'] = 'Le trajet a été créé.';
        Flight::redirect('/admin/trajets');
    }

    public static function edit(int $id): void
    {
        $trajet = self::model()->getById($id);
        if ($trajet === null) {
            self::notFound();
            return;
        }

        self::renderForm($trajet, [], 'edit', $id);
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
        $_SESSION['flash'] = 'Le trajet a été mis à jour.';
        Flight::redirect('/admin/trajets');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce trajet est introuvable.']);
    }

    private static function model(): Trajet
    {
        return new Trajet(Flight::db());
    }

    private static function submittedValues(): array
    {
        return [
            'gare_depart' => trim((string) ($_POST['gare_depart'] ?? '')),
            'gare_arrivee' => trim((string) ($_POST['gare_arrivee'] ?? '')),
            'distance' => trim((string) ($_POST['distance'] ?? '')),
            'duree_estimee_min' => trim((string) ($_POST['duree_estimee_min'] ?? '')),
        ];
    }

    private static function validate(array &$values, ?int $ignoreId = null): array
    {
        $errors = [];
        $departureId = filter_var($values['gare_depart'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $arrivalId = filter_var($values['gare_arrivee'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $gareModel = new Gare(Flight::db());

        if ($departureId === false || $gareModel->getById($departureId) === null) {
            $errors['gare_depart'] = 'Choisissez une gare de départ valide.';
        } else {
            $values['gare_depart'] = $departureId;
        }
        if ($arrivalId === false || $gareModel->getById($arrivalId) === null) {
            $errors['gare_arrivee'] = 'Choisissez une gare d’arrivée valide.';
        } else {
            $values['gare_arrivee'] = $arrivalId;
        }
        if (
            $departureId !== false
            && $arrivalId !== false
            && $departureId === $arrivalId
        ) {
            $errors['gare_arrivee'] = 'Les gares de départ et d’arrivée doivent être différentes.';
        }

        if ($values['distance'] === '') {
            $values['distance'] = null;
        } elseif (!is_numeric($values['distance']) || (float) $values['distance'] <= 0) {
            $errors['distance'] = 'La distance doit être un nombre positif.';
        } else {
            $values['distance'] = (float) $values['distance'];
        }

        if ($values['duree_estimee_min'] === '') {
            $values['duree_estimee_min'] = null;
        } else {
            $duration = filter_var($values['duree_estimee_min'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($duration === false) {
                $errors['duree_estimee_min'] = 'La durée doit être un nombre entier positif de minutes.';
            } else {
                $values['duree_estimee_min'] = $duration;
            }
        }

        if ($ignoreId !== null && self::model()->hasScheduledVoyages($ignoreId)) {
            $existing = self::model()->getById($ignoreId);
            if (
                $existing !== null
                && $existing['duree_estimee_min'] !== $values['duree_estimee_min']
            ) {
                $errors['duree_estimee_min'] = 'La durée ne peut pas être modifiée tant qu’un voyage utilise ce trajet.';
            }
        }

        if (
            $departureId !== false
            && $arrivalId !== false
            && self::model()->isDuplicate($departureId, $arrivalId, $ignoreId)
        ) {
            $errors['gare_arrivee'] = 'Ce trajet existe déjà.';
        }

        return $errors;
    }

    private static function renderForm(
        array $values,
        array $errors,
        string $mode,
        ?int $id = null
    ): void {
        Flight::render('admin/trajets/form', [
            'values' => $values,
            'errors' => $errors,
            'gares' => (new Gare(Flight::db()))->getAll(),
            'mode' => $mode,
            'trajetId' => $id,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function emptyValues(): array
    {
        return [
            'gare_depart' => '',
            'gare_arrivee' => '',
            'distance' => '',
            'duree_estimee_min' => '',
        ];
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        return $flash;
    }
}
