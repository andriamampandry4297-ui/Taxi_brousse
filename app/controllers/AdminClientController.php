<?php

final class AdminClientController
{
    private const PER_PAGE = 10;

    public static function index(): void
    {
        $clientModel = self::clientModel();
        $search = trim((string) ($_GET['q'] ?? ''));
        $sortKey = (string) ($_GET['tri'] ?? 'nom');
        if (!in_array($sortKey, ['nom', 'prenom', 'telephone'], true)) {
            $sortKey = 'nom';
        }
        $direction = strtoupper((string) ($_GET['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $page = $page === false ? 1 : $page;

        $total = $clientModel->countActive($search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $flash = $_SESSION['flash'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        Flight::render('admin/clients/index', [
            'clients' => $clientModel->getActivePage(
                $search,
                $sortKey,
                $direction,
                self::PER_PAGE,
                $offset
            ),
            'search' => $search,
            'sortKey' => $sortKey,
            'direction' => $direction,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'flash' => $flash,
            'flashType' => $flashType,
        ]);
    }

    public static function show(int $id): void
    {
        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('admin/clients/show', [
            'client' => $client,
            'reservations' => self::clientModel()->getReservations($id),
            'flash' => $flash,
        ]);
    }

    public static function create(): void
    {
        self::renderForm('admin/clients/form', self::emptyValues(), [], 'create');
    }

    public static function store(): void
    {
        Csrf::verifyPost();
        if (!self::consumeSubmissionToken('create')) {
            self::redirectAfterDuplicateSubmission();
            return;
        }

        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm('admin/clients/form', $values, $errors, 'create');
            return;
        }

        $clientId = self::clientModel()->create($values);
        $_SESSION['flash'] = 'Le client a été créé.';
        Flight::redirect('/admin/clients/' . $clientId);
    }

    public static function edit(int $id): void
    {
        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }
        self::renderForm('admin/clients/form', [
            'nom' => $client['nom'],
            'prenom' => $client['prenom'] ?? '',
            'telephone' => $client['telephone'],
        ], [], 'edit', $id, $client['id_utilisateur'] !== null);
    }

    public static function update(int $id): void
    {
        Csrf::verifyPost();
        if (!self::consumeSubmissionToken('edit:' . $id)) {
            self::redirectAfterDuplicateSubmission();
            return;
        }

        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }

        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm(
                'admin/clients/form',
                $values,
                $errors,
                'edit',
                $id,
                $client['id_utilisateur'] !== null
            );
            return;
        }

        self::clientModel()->update(
            $id,
            $values,
            $client['id_utilisateur'] === null ? null : (int) $client['id_utilisateur']
        );

        $_SESSION['flash'] = 'Les informations du client ont été mises à jour.';
        Flight::redirect('/admin/clients/' . $id);
    }

    public static function confirmDelete(int $id): void
    {
        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('admin/clients/delete', [
            'client' => $client,
            'hasUpcomingReservation' => self::clientModel()->hasUpcomingReservation($id),
            'flash' => $flash,
            'csrfToken' => Csrf::token(),
            'submissionToken' => self::createSubmissionToken('delete:' . $id),
        ]);
    }

    public static function delete(int $id): void
    {
        Csrf::verifyPost();
        if (!self::consumeSubmissionToken('delete:' . $id)) {
            self::redirectAfterDuplicateSubmission();
            return;
        }

        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }

        $userId = $client['id_utilisateur'] === null ? null : (int) $client['id_utilisateur'];
        if (!self::clientModel()->softDelete($id, $userId, (int) $_SESSION['user']['id'])) {
            $_SESSION['flash'] = 'Suppression refusée : ce client a une réservation à venir.';
            $_SESSION['flash_type'] = 'error';
            Flight::redirect('/admin/clients/' . $id . '/supprimer');
            return;
        }

        $_SESSION['flash'] = 'Le client a été supprimé. Son historique est conservé.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/clients');
    }

    private static function findActive(int $id): ?array
    {
        return self::clientModel()->getActiveById($id);
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce client est introuvable.']);
    }

    private static function emptyValues(): array
    {
        return ['nom' => '', 'prenom' => '', 'telephone' => ''];
    }

    private static function submittedValues(): array
    {
        return [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'prenom' => trim((string) ($_POST['prenom'] ?? '')),
            'telephone' => trim((string) ($_POST['telephone'] ?? '')),
        ];
    }

    private static function validate(array $values): array
    {
        $errors = [];
        $nameLength = self::length($values['nom']);
        $firstNameLength = self::length($values['prenom']);
        $phoneLength = self::length($values['telephone']);

        if ($nameLength < 2 || $nameLength > 80) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 80 caractères.';
        }
        if ($firstNameLength > 80) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 80 caractères.';
        }
        if ($phoneLength < 6 || $phoneLength > 20) {
            $errors['telephone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        return $errors;
    }

    private static function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        $matches = preg_match_all('/./us', $value);
        return $matches === false ? strlen($value) : $matches;
    }

    private static function renderForm(
        string $view,
        array $values,
        array $errors,
        string $mode,
        ?int $id = null,
        bool $accountLinked = false
    ): void {
        $scope = $mode === 'edit' ? 'edit:' . $id : 'create';
        Flight::render($view, [
            'values' => $values,
            'errors' => $errors,
            'mode' => $mode,
            'clientId' => $id,
            'accountLinked' => $accountLinked,
            'csrfToken' => Csrf::token(),
            'submissionToken' => self::createSubmissionToken($scope),
        ]);
    }

    private static function clientModel(): Client
    {
        return new Client(Flight::db());
    }

    private static function createSubmissionToken(string $scope): string
    {
        $token = bin2hex(random_bytes(32));
        $tokens = $_SESSION['_admin_client_submission_tokens'] ?? [];
        $tokens[$token] = $scope;
        if (count($tokens) > 20) {
            $tokens = array_slice($tokens, -20, null, true);
        }
        $_SESSION['_admin_client_submission_tokens'] = $tokens;
        return $token;
    }

    private static function consumeSubmissionToken(string $scope): bool
    {
        $token = $_POST['_submission_token'] ?? null;
        $tokens = $_SESSION['_admin_client_submission_tokens'] ?? [];
        if (!is_string($token) || ($tokens[$token] ?? null) !== $scope) {
            return false;
        }

        unset($tokens[$token]);
        if ($tokens === []) {
            unset($_SESSION['_admin_client_submission_tokens']);
        } else {
            $_SESSION['_admin_client_submission_tokens'] = $tokens;
        }
        return true;
    }

    private static function redirectAfterDuplicateSubmission(): void
    {
        $_SESSION['flash'] = 'Cette soumission a déjà été traitée. Aucune modification supplémentaire n’a été effectuée.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/clients');
    }
}
