<?php

final class AdminVoyageController
{
    private const PER_PAGE = 10;
    private const STATUSES = ['programme', 'annule', 'termine'];

    public static function index(): void
    {
        $filters = [
            'date' => self::validFilterDate((string) ($_GET['date'] ?? '')),
            'statut' => in_array($_GET['statut'] ?? '', self::STATUSES, true)
                ? (string) $_GET['statut']
                : '',
            'id_trajet' => self::validFilterId((string) ($_GET['id_trajet'] ?? '')),
            'depart' => in_array($_GET['depart'] ?? '', ['0', '1'], true)
                ? (string) $_GET['depart']
                : '',
        ];
        $sortKey = in_array($_GET['tri'] ?? '', ['date_depart', 'heure_depart', 'statut', 'prix'], true)
            ? (string) $_GET['tri']
            : 'date_depart';
        $direction = strtoupper((string) ($_GET['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $page = $page === false ? 1 : $page;

        $voyageModel = self::model();
        $total = $voyageModel->countFiltered($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $flashType = $_SESSION['flash_type'] ?? 'success';
        Flight::render('admin/voyages/index', [
            'voyages' => $voyageModel->getFilteredPage(
                $filters,
                $sortKey,
                $direction,
                self::PER_PAGE,
                ($page - 1) * self::PER_PAGE
            ),
            'trajets' => (new Trajet(Flight::db()))->getAll(),
            'filters' => $filters,
            'sortKey' => $sortKey,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => self::consumeFlash(),
            'flashType' => $flashType,
            'csrfToken' => Csrf::token(),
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

        $result = self::model()->create($values, (int) $_SESSION['user']['id']);
        if ($result !== 'saved') {
            self::renderForm($values, self::scheduleErrors($result), 'create');
            return;
        }

        $_SESSION['flash'] = 'Le voyage a été programmé.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/voyages');
    }

    public static function edit(int $id): void
    {
        $voyage = self::model()->getById($id);
        if ($voyage === null) {
            self::notFound();
            return;
        }
        if ($voyage['statut'] !== 'programme' || $voyage['date_depart_effectif'] !== null) {
            $_SESSION['flash'] = 'Seuls les voyages programmés peuvent être modifiés.';
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/admin/voyages');
            return;
        }

        self::renderForm($voyage, [], 'edit', $id);
    }

    public static function update(int $id): void
    {
        Csrf::verifyPost();
        $voyage = self::model()->getById($id);
        if ($voyage === null) {
            self::notFound();
            return;
        }
        if ($voyage['statut'] !== 'programme' || $voyage['date_depart_effectif'] !== null) {
            $_SESSION['flash'] = 'Seuls les voyages programmés peuvent être modifiés.';
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/admin/voyages');
            return;
        }

        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm($values, $errors, 'edit', $id);
            return;
        }

        $result = self::model()->update($id, $values, (int) $_SESSION['user']['id']);
        if ($result !== 'saved') {
            self::renderForm($values, self::scheduleErrors($result), 'edit', $id);
            return;
        }

        $_SESSION['flash'] = 'Le voyage a été mis à jour.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/voyages');
    }

    public static function history(int $id): void
    {
        Csrf::verifyPost();
        $result = self::model()->cancel($id);
        if ($result === null) {
            self::notFound();
            return;
        }
        $stmt = Flight::db()->prepare(
            'SELECT j.action, j.details, j.cree_le, u.nom AS utilisateur_nom '
            . 'FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.id_utilisateur '
            . "WHERE j.entite = 'voyage' AND j.id_entite = :id ORDER BY j.id DESC"
        );
        $stmt->execute(['id' => $id]);
        Flight::render('admin/voyages/history', [
            'voyage' => $voyage,
            'history' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public static function markDeparted(int $id): void
    {
        Csrf::verifyPost();
        $result = self::model()->markDeparted($id, (int) $_SESSION['user']['id']);
        [$message, $type] = match ($result) {
            'departed' => ['Le départ réel du voyage a été enregistré.', 'success'],
            'not_found' => ['Ce voyage est introuvable.', 'error'],
            'not_programmed' => ['Seul un voyage programmé peut être marqué comme parti.', 'error'],
            'already_departed' => ['Le départ de ce voyage est déjà enregistré.', 'error'],
            'not_ready' => ['Le départ ne peut pas être enregistré avant l’heure prévue.', 'error'],
            default => ['Le départ n’a pas pu être enregistré.', 'error'],
        };
        if ($result === 'not_found') {
            self::notFound();
            return;
        }

        $_SESSION['flash'] = $message;
        $_SESSION['flash_type'] = $type;
        Flight::redirect('/admin/voyages');
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce voyage est introuvable.']);
    }

    private static function model(): Voyage
    {
        return new Voyage(Flight::db());
    }

    private static function submittedValues(): array
    {
        return [
            'id_trajet' => trim((string) ($_POST['id_trajet'] ?? '')),
            'id_vehicule' => trim((string) ($_POST['id_vehicule'] ?? '')),
            'id_chauffeur' => trim((string) ($_POST['id_chauffeur'] ?? '')),
            'date_depart' => trim((string) ($_POST['date_depart'] ?? '')),
            'heure_depart' => trim((string) ($_POST['heure_depart'] ?? '')),
            'prix' => trim((string) ($_POST['prix'] ?? '')),
        ];
    }

    private static function validate(array &$values): array
    {
        $errors = [];
        $selectionModels = [
            'id_trajet' => (new Trajet(Flight::db()))->getById((int) $values['id_trajet']),
            'id_vehicule' => (new Vehicule(Flight::db()))->getById((int) $values['id_vehicule']),
            'id_chauffeur' => (new Chauffeur(Flight::db()))->getById((int) $values['id_chauffeur']),
        ];
        foreach (array_keys($selectionModels) as $key) {
            $id = filter_var($values[$key], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($id === false || $selectionModels[$key] === null) {
                $errors[$key] = 'Choisissez une valeur valide.';
            } else {
                $values[$key] = $id;
            }
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['date_depart']);
        if (
            $date === false
            || $date->format('Y-m-d') !== $values['date_depart']
        ) {
            $errors['date_depart'] = 'Saisissez une date valide.';
        }

        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $values['heure_depart'])) {
            $errors['heure_depart'] = 'Saisissez une heure valide au format HH:MM.';
        } elseif (!isset($errors['date_depart'])) {
            $departure = new DateTimeImmutable($values['date_depart'] . ' ' . $values['heure_depart']);
            if ($departure < new DateTimeImmutable()) {
                $errors['date_depart'] = 'La date et l’heure du départ ne peuvent pas être passées.';
            }
        }

        $price = filter_var($values['prix'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($price === false) {
            $errors['prix'] = 'Le prix doit être un nombre entier supérieur à zéro.';
        } else {
            $values['prix'] = $price;
        }

        return $errors;
    }

    private static function scheduleErrors(string $issue): array
    {
        return match ($issue) {
            'duration_missing' => ['id_trajet' => 'Renseignez d’abord une durée estimée pour ce trajet.'],
            'vehicle_unavailable' => ['id_vehicule' => 'Le véhicule doit être disponible, pas en maintenance ni hors service.'],
            'driver_unavailable' => ['id_chauffeur' => 'Le chauffeur est désactivé et ne peut pas être affecté.'],
            'resource_busy' => ['_global' => 'Le véhicule ou le chauffeur est déjà affecté à un voyage qui chevauche cet horaire.'],
            default => ['_global' => 'Le trajet, le véhicule ou le chauffeur sélectionné n’est plus disponible.'],
        };
    }

    private static function renderForm(
        array $values,
        array $errors,
        string $mode,
        ?int $id = null
    ): void {
        Flight::render('admin/voyages/form', [
            'values' => $values,
            'errors' => $errors,
            'trajets' => (new Trajet(Flight::db()))->getAll(),
            'vehicules' => (new Vehicule(Flight::db()))->getAll(),
            'chauffeurs' => (new Chauffeur(Flight::db()))->getAll(),
            'mode' => $mode,
            'voyageId' => $id,
            'csrfToken' => Csrf::token(),
        ]);
    }

    private static function emptyValues(): array
    {
        return [
            'id_trajet' => '',
            'id_vehicule' => '',
            'id_chauffeur' => '',
            'date_depart' => '',
            'heure_depart' => '',
            'prix' => '',
        ];
    }

    private static function validFilterDate(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
    }

    private static function validFilterId(string $id): string
    {
        $parsed = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $parsed === false ? '' : (string) $parsed;
    }

    private static function consumeFlash(): ?string
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        return $flash;
    }
}
