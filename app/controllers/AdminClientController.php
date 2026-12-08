<?php

final class AdminClientController
{
    private const PER_PAGE = 10;

    public static function index(): void
    {
        $pdo = Flight::db();
        $search = trim((string) ($_GET['q'] ?? ''));
        $sortColumns = [
            'nom' => 'nom',
            'prenom' => 'prenom',
            'telephone' => 'telephone',
        ];
        $sortKey = (string) ($_GET['tri'] ?? 'nom');
        if (!isset($sortColumns[$sortKey])) {
            $sortKey = 'nom';
        }
        $direction = strtoupper((string) ($_GET['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $page = $page === false ? 1 : $page;

        $where = ' FROM clients WHERE supprime_le IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (nom LIKE :q_nom OR prenom LIKE :q_prenom OR telephone LIKE :q_tel)';
            $like = '%' . $search . '%';
            $params = ['q_nom' => $like, 'q_prenom' => $like, 'q_tel' => $like];
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*)' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        // Le nom de colonne et le sens viennent uniquement des listes autorisées ci-dessus.
        $sql = 'SELECT id, id_utilisateur, nom, prenom, telephone, cree_le' . $where
            . ' ORDER BY ' . $sortColumns[$sortKey] . ' ' . $direction . ', id ASC'
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $flash = $_SESSION['flash'] ?? null;
        $flashType = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash'], $_SESSION['flash_type']);

        Flight::render('admin/clients/index', [
            'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC),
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

        $stmt = Flight::db()->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, r.statut, '
            . 'v.date_depart, v.heure_depart, g1.ville AS ville_depart, g2.ville AS ville_arrivee '
            . 'FROM reservations r '
            . 'LEFT JOIN voyages v ON v.id = r.id_voyage '
            . 'LEFT JOIN trajets t ON t.id = v.id_trajet '
            . 'LEFT JOIN gares g1 ON g1.id = t.gare_depart '
            . 'LEFT JOIN gares g2 ON g2.id = t.gare_arrivee '
            . 'WHERE r.id_client = :client_id ORDER BY r.date_reservation DESC, r.id DESC'
        );
        $stmt->execute(['client_id' => $id]);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        Flight::render('admin/clients/show', [
            'client' => $client,
            'reservations' => $stmt->fetchAll(PDO::FETCH_ASSOC),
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
        $values = self::submittedValues();
        $errors = self::validate($values);
        if ($errors !== []) {
            self::renderForm('admin/clients/form', $values, $errors, 'create');
            return;
        }

        $stmt = Flight::db()->prepare(
            'INSERT INTO clients (id_utilisateur, nom, prenom, telephone) '
            . 'VALUES (NULL, :nom, :prenom, :telephone)'
        );
        $stmt->execute([
            'nom' => $values['nom'],
            'prenom' => $values['prenom'] === '' ? null : $values['prenom'],
            'telephone' => $values['telephone'],
        ]);

        $clientId = (int) Flight::db()->lastInsertId();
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

        // Une modification du profil conserve le compte lié et son état de connexion.
        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE clients SET nom = :nom, prenom = :prenom, telephone = :telephone '
                . 'WHERE id = :id AND supprime_le IS NULL'
            );
            $stmt->execute([
                'nom' => $values['nom'],
                'prenom' => $values['prenom'] === '' ? null : $values['prenom'],
                'telephone' => $values['telephone'],
                'id' => $id,
            ]);

            if ($client['id_utilisateur'] !== null) {
                $stmt = $pdo->prepare('UPDATE utilisateurs SET nom = :nom WHERE id = :id');
                $stmt->execute(['nom' => $values['nom'], 'id' => $client['id_utilisateur']]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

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
            'hasUpcomingReservation' => self::hasUpcomingReservation(Flight::db(), $id),
            'flash' => $flash,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public static function delete(int $id): void
    {
        Csrf::verifyPost();
        $pdo = Flight::db();
        $client = self::findActive($id);
        if ($client === null) {
            self::notFound();
            return;
        }

        $pdo->beginTransaction();
        try {
            if (self::hasUpcomingReservation($pdo, $id)) {
                $pdo->rollBack();
                $_SESSION['flash'] = 'Suppression refusée : ce client a une réservation à venir.';
                $_SESSION['flash_type'] = 'error';
                Flight::redirect('/admin/clients/' . $id . '/supprimer');
                return;
            }

            $stmt = $pdo->prepare(
                'UPDATE clients SET supprime_le = :deleted_at '
                . 'WHERE id = :id AND supprime_le IS NULL'
            );
            $stmt->execute(['deleted_at' => date('Y-m-d H:i:s'), 'id' => $id]);

            if ($client['id_utilisateur'] !== null) {
                $stmt = $pdo->prepare('UPDATE utilisateurs SET actif = 0 WHERE id = :id');
                $stmt->execute(['id' => $client['id_utilisateur']]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        $_SESSION['flash'] = 'Le client a été supprimé. Son historique est conservé.';
        $_SESSION['flash_type'] = 'success';
        Flight::redirect('/admin/clients');
    }

    private static function findActive(int $id): ?array
    {
        $stmt = Flight::db()->prepare(
            'SELECT id, id_utilisateur, nom, prenom, telephone, cree_le '
            . 'FROM clients WHERE id = :id AND supprime_le IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        return $client ?: null;
    }

    public static function notFound(): void
    {
        Flight::response()->status(404);
        Flight::render('errors/404', ['message' => 'Ce client est introuvable.']);
    }

    private static function hasUpcomingReservation(PDO $pdo, int $clientId): bool
    {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM reservations r "
            . "JOIN voyages v ON v.id = r.id_voyage "
            . "WHERE r.id_client = :client_id "
            . "AND r.statut IN ('en_attente', 'confirmee') "
            . "AND v.statut = 'programme' "
            . "AND datetime(v.date_depart || ' ' || v.heure_depart) > :now "
            . 'LIMIT 1'
        );
        $stmt->execute([
            'client_id' => $clientId,
            'now' => date('Y-m-d H:i:s'),
        ]);
        return $stmt->fetchColumn() !== false;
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
        Flight::render($view, [
            'values' => $values,
            'errors' => $errors,
            'mode' => $mode,
            'clientId' => $id,
            'accountLinked' => $accountLinked,
            'csrfToken' => Csrf::token(),
        ]);
    }
}
