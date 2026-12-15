<?php

final class Reservation
{
    private const CANCELLATION_HOURS = 24;
    private bool $immediateActive = false;

    public function __construct(private PDO $db)
    {
    }

    public function getAll(array $filters = []): array
    {
        $conditions = [];
        $parameters = [];
        if (($filters['date'] ?? '') !== '') {
            $conditions[] = 'v.date_depart = :date';
            $parameters['date'] = $filters['date'];
        }
        if (in_array($filters['statut_validation'] ?? '', ['en_attente', 'validee', 'annulee'], true)) {
            $conditions[] = 'r.statut_validation = :validation';
            $parameters['validation'] = $filters['statut_validation'];
        }
        if (in_array($filters['statut_paiement'] ?? '', ['impayee', 'payee'], true)) {
            $conditions[] = 'r.statut_paiement = :payment_status';
            $parameters['payment_status'] = $filters['statut_paiement'];
        }
        if (($filters['date_paiement'] ?? '') !== '') {
            $conditions[] = "EXISTS (SELECT 1 FROM paiements p WHERE p.id_reservation = r.id "
                . "AND p.statut = 'paye' AND date(COALESCE(p.verifie_le, p.cree_le)) = :payment_date)";
            $parameters['payment_date'] = $filters['date_paiement'];
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, '
            . "CASE WHEN r.statut_validation = 'annulee' THEN 'annulee' "
            . "WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'payee' THEN 'confirmee' "
            . "WHEN r.statut_validation = 'validee' THEN 'validee' ELSE 'en_attente' END AS statut, "
            . 'r.annulee_le, c.nom AS client_nom, c.prenom AS client_prenom, '
            . 'v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
            . 'depart.ville AS depart_ville, arrivee.ville AS arrivee_ville, '
            . "COALESCE((SELECT SUM(p.montant) FROM paiements p WHERE p.id_reservation = r.id AND p.statut = 'paye'), 0) AS montant_paye "
            . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart JOIN gares arrivee ON arrivee.id = t.gare_arrivee'
            . $where . ' ORDER BY r.date_reservation DESC, r.id DESC'
        );
        $stmt->execute($parameters);
        return self::withBalance($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, '
            . "CASE WHEN r.statut_validation = 'annulee' THEN 'annulee' "
            . "WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'payee' THEN 'confirmee' "
            . "WHEN r.statut_validation = 'validee' THEN 'validee' ELSE 'en_attente' END AS statut, "
            . "CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'payee' THEN 1 ELSE 0 END AS confirmee, "
            . 'r.annulee_le, r.motif_annulation, v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
            . 'depart.ville AS depart_ville, depart.nom AS depart_nom, '
            . 'arrivee.ville AS arrivee_ville, arrivee.nom AS arrivee_nom, '
            . 'COALESCE(SUM(CASE WHEN p.statut = \'paye\' THEN p.montant ELSE 0 END), 0) AS montant_paye, '
            . 'MAX(CASE WHEN p.statut = \'a_verifier\' THEN 1 ELSE 0 END) AS paiement_a_verifier, '
            . 'MAX(CASE WHEN p.statut = \'rejete\' THEN 1 ELSE 0 END) AS paiement_rejete '
            . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'LEFT JOIN paiements p ON p.id_reservation = r.id '
            . 'WHERE c.id_utilisateur = :user_id GROUP BY r.id '
            . 'ORDER BY v.date_depart DESC, v.heure_depart DESC, r.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return self::withBalance($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function getOwnerUserId(int $reservationId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_utilisateur FROM reservations r JOIN clients c ON c.id = r.id_client WHERE r.id = :id'
        );
        $stmt->execute(['id' => $reservationId]);
        $owner = $stmt->fetchColumn();
        return $owner === false || $owner === null ? null : (int) $owner;
    }

    public function getCancellationInfo(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.statut, r.nombre_places, r.montant_total, r.annulee_le, '
            . 'v.date_depart, v.heure_depart, depart.ville AS depart_ville, arrivee.ville AS arrivee_ville '
            . 'FROM reservations r JOIN voyages v ON v.id = r.id_voyage '
            . 'JOIN trajets t ON t.id = v.id_trajet JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee WHERE r.id = :id'
        );
        $stmt->execute(['id' => $reservationId]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$reservation) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT 1 FROM paiements WHERE id_reservation = :id AND statut = 'a_verifier' LIMIT 1"
        );
        $stmt->execute(['id' => $reservationId]);
        $reservation['paiement_a_verifier'] = $stmt->fetchColumn() !== false;
        $reservation['annulation_autorisee'] = self::cancellationEligibility($reservation) === 'allowed'
            && !$reservation['paiement_a_verifier'];
        return $reservation;
    }

    public function getPendingPaymentsForAdmin(): array
    {
        return $this->db->query(
            "SELECT p.id AS paiement_id, p.montant, p.operateur, p.numero_payeur, p.reference, p.cree_le, "
            . 'r.id AS reservation_id, r.montant_total, r.nombre_places, '
            . 'CAST(r.montant_total / r.nombre_places AS INTEGER) AS acompte_attendu, '
            . 'c.nom AS client_nom, c.prenom AS client_prenom, '
            . 'v.date_depart, v.heure_depart, depart.ville AS depart_ville, arrivee.ville AS arrivee_ville '
            . 'FROM paiements p JOIN reservations r ON r.id = p.id_reservation '
            . 'JOIN clients c ON c.id = r.id_client JOIN voyages v ON v.id = r.id_voyage '
            . 'JOIN trajets t ON t.id = v.id_trajet JOIN gares depart ON depart.id = t.gare_depart '
            . "JOIN gares arrivee ON arrivee.id = t.gare_arrivee WHERE p.statut = 'a_verifier' "
            . 'ORDER BY p.cree_le, p.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRefundablePayments(): array
    {
        return $this->db->query(
            "SELECT p.id AS paiement_id, p.montant, p.mode, p.reference, r.id AS reservation_id, "
            . 'c.nom AS client_nom, c.prenom AS client_prenom '
            . 'FROM paiements p JOIN reservations r ON r.id = p.id_reservation '
            . 'JOIN clients c ON c.id = r.id_client '
            . "WHERE p.statut = 'paye' AND r.statut = 'annulee' ORDER BY p.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getConfirmedWithBalance(): array
    {
        $rows = $this->db->query(
            "SELECT r.id AS reservation_id, r.montant_total, r.nombre_places, c.nom AS client_nom, "
            . 'c.prenom AS client_prenom, v.date_depart, v.heure_depart, depart.ville AS depart_ville, '
            . 'arrivee.ville AS arrivee_ville, '
            . "COALESCE(SUM(CASE WHEN p.statut = 'paye' THEN p.montant ELSE 0 END), 0) AS montant_paye "
            . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'LEFT JOIN paiements p ON p.id_reservation = r.id '
            . "WHERE r.statut = 'confirmee' AND datetime(v.date_depart || ' ' || v.heure_depart) > datetime('now','localtime') "
            . 'GROUP BY r.id ORDER BY v.date_depart, v.heure_depart, r.id'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_values(array_filter(self::withBalance($rows), static fn (array $row): bool => $row['solde'] > 0));
    }

    public function getReceiptForUser(int $reservationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, r.statut, '
            . 'v.date_depart, v.heure_depart, depart.ville AS depart_ville, depart.nom AS depart_nom, '
            . 'arrivee.ville AS arrivee_ville, arrivee.nom AS arrivee_nom, c.nom, c.prenom, '
            . "COALESCE(SUM(CASE WHEN p.statut = 'paye' THEN p.montant ELSE 0 END), 0) AS montant_paye "
            . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'LEFT JOIN paiements p ON p.id_reservation = r.id '
            . 'WHERE r.id = :reservation AND c.id_utilisateur = :user_id '
            . 'GROUP BY r.id HAVING r.statut = \'confirmee\' AND montant_paye >= r.montant_total'
        );
        $stmt->execute(['reservation' => $reservationId, 'user_id' => $userId]);
        $receipt = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$receipt) {
            return null;
        }
        $payments = $this->db->prepare(
            "SELECT montant, mode, operateur, reference, verifie_le FROM paiements "
            . "WHERE id_reservation = :id AND statut = 'paye' ORDER BY id"
        );
        $payments->execute(['id' => $reservationId]);
        $receipt['paiements'] = $payments->fetchAll(PDO::FETCH_ASSOC);
        return $receipt;
    }

    public function book(int $clientId, int $userId, int $voyageId, int $seats): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                'SELECT id FROM clients WHERE id = :client_id AND id_utilisateur = :user_id AND supprime_le IS NULL'
            );
            $stmt->execute(['client_id' => $clientId, 'user_id' => $userId]);
            if ($stmt->fetchColumn() === false) {
                $this->rollbackImmediate();
                return 'client_unavailable';
            }
            $stmt = $this->db->prepare(
                'SELECT v.statut, v.date_depart, v.heure_depart, v.prix, ve.capacite '
                . 'FROM voyages v JOIN vehicules ve ON ve.id = v.id_vehicule '
                . 'WHERE v.id = :id'
            );
            $stmt->execute(['id' => $voyageId]);
            $voyage = $stmt->fetch(PDO::FETCH_ASSOC);
            if (
                !$voyage
                || $voyage['statut'] !== 'programme'
                || strtotime($voyage['date_depart'] . ' ' . $voyage['heure_depart']) <= time()
            ) {
                $this->rollbackImmediate();
                return 'voyage_unavailable';
            }
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(nombre_places), 0) FROM reservations "
                . "WHERE id_voyage = :voyage_id AND statut_validation IN ('en_attente', 'validee')"
            );
            $stmt->execute(['voyage_id' => $voyageId]);
            if ($seats > (int) $voyage['capacite'] - (int) $stmt->fetchColumn()) {
                $this->rollbackImmediate();
                return 'insufficient_seats';
            }
            $stmt = $this->db->prepare(
                'INSERT INTO reservations '
                . '(id_client, id_voyage, nombre_places, montant_total, statut_validation, statut_paiement, cree_par) '
                . "VALUES (:client_id, :voyage_id, :seats, :amount, 'en_attente', 'impayee', :created_by)"
            );
            $stmt->execute([
                'client_id' => $clientId,
                'voyage_id' => $voyageId,
                'seats' => $seats,
                'amount' => (int) $voyage['prix'] * $seats,
                'created_by' => $userId,
            ]);
            $this->commitImmediate();

            return 'created';
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    public function declareDeposit(int $reservationId, int $userId, string $operator, string $phone, string $reference): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                'SELECT r.id, r.statut, r.id_voyage, r.montant_total, r.nombre_places, v.date_depart, v.heure_depart '
                . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
                . 'JOIN voyages v ON v.id = r.id_voyage '
                . 'WHERE r.id = :id AND c.id_utilisateur = :user_id AND c.supprime_le IS NULL'
            );
            $stmt->execute(['id' => $reservationId, 'user_id' => $userId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->rollbackImmediate();
                return 'not_found';
            }
            if ($reservation['statut'] !== 'en_attente'
                || strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']) <= time()) {
                $this->rollbackImmediate();
                return 'not_payable';
            }
            $stmt = $this->db->prepare(
                "SELECT 1 FROM paiements WHERE id_reservation = :id AND statut = 'a_verifier' LIMIT 1"
            );
            $stmt->execute(['id' => $reservationId]);
            if ($stmt->fetchColumn()) {
                $this->rollbackImmediate();
                return 'already_pending';
            }
            $stmt = $this->db->prepare(
                "INSERT INTO paiements (id_reservation, montant, mode, statut, operateur, numero_payeur, reference) "
                . "VALUES (:reservation, :amount, 'mobile_money', 'a_verifier', :operator, :phone, :reference)"
            );
            $stmt->execute([
                'reservation' => $reservationId,
                'amount' => intdiv((int) $reservation['montant_total'], (int) $reservation['nombre_places']),
                'operator' => $operator, 'phone' => $phone, 'reference' => $reference,
            ]);
            $this->commitImmediate();
            return 'submitted';
        } catch (PDOException $exception) {
            $this->rollbackImmediate();
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                return 'duplicate_reference';
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    public function reviewPayment(int $paymentId, int $adminId, bool $approve): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                "SELECT p.id, p.id_reservation, p.montant, r.montant_total, r.nombre_places, "
                . 'r.statut AS reservation_statut, v.date_depart, v.heure_depart '
                . 'FROM paiements p JOIN reservations r ON r.id = p.id_reservation '
                . 'JOIN voyages v ON v.id = r.id_voyage WHERE p.id = :id AND p.statut = \'a_verifier\''
            );
            $stmt->execute(['id' => $paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) {
                $this->rollbackImmediate();
                return 'not_pending';
            }
            if ($approve && ($payment['reservation_statut'] !== 'en_attente'
                || strtotime($payment['date_depart'] . ' ' . $payment['heure_depart']) <= time())) {
                $this->rollbackImmediate();
                return 'reservation_unavailable';
            }
            if ($approve && (int) $payment['montant'] !== intdiv((int) $payment['montant_total'], (int) $payment['nombre_places'])) {
                $this->rollbackImmediate();
                return 'amount_mismatch';
            }
            $status = $approve ? 'paye' : 'rejete';
            $stmt = $this->db->prepare(
                'UPDATE paiements SET statut = :status, verifie_par = :admin, '
                . "verifie_le = datetime('now','localtime') WHERE id = :id AND statut = 'a_verifier'"
            );
            $stmt->execute(['status' => $status, 'admin' => $adminId, 'id' => $paymentId]);
            if ($approve) {
                $stmt = $this->db->prepare(
                    "UPDATE reservations SET statut = 'confirmee' WHERE id = :id AND statut = 'en_attente'"
                );
                $stmt->execute(['id' => $payment['id_reservation']]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('La réservation a changé pendant la vérification.');
                }
            }
            $this->commitImmediate();
            return $status;
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    public function collectBalance(int $reservationId, int $adminId): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                "SELECT r.montant_total, r.statut, v.date_depart, v.heure_depart FROM reservations r "
                . 'JOIN voyages v ON v.id = r.id_voyage WHERE r.id = :id'
            );
            $stmt->execute(['id' => $reservationId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->rollbackImmediate();
                return 'not_found';
            }
            if ($reservation['statut'] !== 'confirmee'
                || strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']) <= time()) {
                $this->rollbackImmediate();
                return 'not_collectable';
            }
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE id_reservation = :id AND statut = 'paye'"
            );
            $stmt->execute(['id' => $reservationId]);
            $balance = (int) $reservation['montant_total'] - (int) $stmt->fetchColumn();
            if ($balance <= 0) {
                $this->rollbackImmediate();
                return 'already_paid';
            }
            $stmt = $this->db->prepare(
                "INSERT INTO paiements (id_reservation, montant, mode, statut, verifie_par, verifie_le) "
                . "VALUES (:reservation, :amount, 'caisse', 'paye', :admin, datetime('now','localtime'))"
            );
            $stmt->execute(['reservation' => $reservationId, 'amount' => $balance, 'admin' => $adminId]);
            $this->commitImmediate();
            return 'collected';
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    public function refundPayment(int $paymentId, int $adminId): string
    {
        $stmt = $this->db->prepare(
            "UPDATE paiements SET statut = 'rembourse', verifie_par = :admin, "
            . "verifie_le = datetime('now','localtime') WHERE id = :id AND statut = 'paye' "
            . "AND EXISTS (SELECT 1 FROM reservations r WHERE r.id = paiements.id_reservation AND r.statut = 'annulee')"
        );
        $stmt->execute(['admin' => $adminId, 'id' => $paymentId]);
        return $stmt->rowCount() === 1 ? 'refunded' : 'not_refundable';
    }

    public function cancelForUser(int $reservationId, int $userId): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                'SELECT r.id, r.statut, v.date_depart, v.heure_depart FROM reservations r '
                . 'JOIN clients c ON c.id = r.id_client JOIN voyages v ON v.id = r.id_voyage '
                . 'WHERE r.id = :id AND c.id_utilisateur = :user_id AND c.supprime_le IS NULL'
            );
            $stmt->execute(['id' => $reservationId, 'user_id' => $userId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->rollbackImmediate();
                return 'not_found';
            }
            $check = self::cancellationEligibility($reservation);
            if ($check !== 'allowed') {
                $this->rollbackImmediate();
                return $check;
            }
            $stmt = $this->db->prepare(
                "SELECT 1 FROM paiements WHERE id_reservation = :id AND statut = 'a_verifier' LIMIT 1"
            );
            $stmt->execute(['id' => $reservationId]);
            if ($stmt->fetchColumn()) {
                $this->rollbackImmediate();
                return 'payment_pending';
            }
            $stmt = $this->db->prepare(
                "UPDATE reservations SET statut = 'annulee', annulee_le = datetime('now','localtime'), "
                . "motif_annulation = 'client' WHERE id = :id AND statut IN ('en_attente','confirmee')"
            );
            $stmt->execute(['id' => $reservationId]);
            $this->commitImmediate();
            return 'cancelled';
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    public function cancelByAdmin(int $reservationId, int $adminId): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                'SELECT r.statut, v.date_depart, v.heure_depart FROM reservations r '
                . 'JOIN voyages v ON v.id = r.id_voyage WHERE r.id = :id'
            );
            $stmt->execute(['id' => $reservationId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->rollbackImmediate();
                return 'not_found';
            }
            if (in_array($reservation['statut'], ['annulee'], true)) {
                $this->rollbackImmediate();
                return 'already_cancelled';
            }
            if (strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']) <= time()) {
                $this->rollbackImmediate();
                return 'departed';
            }
            $this->db->prepare(
                "UPDATE paiements SET statut = 'rejete', verifie_par = :admin, "
                . "verifie_le = datetime('now','localtime') WHERE id_reservation = :id AND statut = 'a_verifier'"
            )->execute(['id' => $reservationId, 'admin' => $adminId]);
            $this->db->prepare(
                "UPDATE reservations SET statut = 'annulee', annulee_le = datetime('now','localtime'), "
                . "motif_annulation = 'admin' WHERE id = :id"
            )->execute(['id' => $reservationId]);
            $this->commitImmediate();
            return 'cancelled';
        } catch (Throwable $exception) {
            $this->rollbackImmediate();
            throw $exception;
        }
    }

    private function beginImmediate(): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
        $this->immediateActive = true;
    }

    private function commitImmediate(): void
    {
        $this->db->exec('COMMIT');
        $this->immediateActive = false;
    }

    private function rollbackImmediate(): void
    {
        if (!$this->immediateActive) {
            return;
        }
        try {
            $this->db->exec('ROLLBACK');
        } catch (PDOException) {
            // Ne masque pas l'erreur d'origine si SQLite a déjà annulé la transaction.
        } finally {
            $this->immediateActive = false;
        }
    }

    private static function cancellationEligibility(array $reservation): string
    {
        if (!in_array($reservation['statut'], ['en_attente', 'confirmee'], true)) {
            return 'already_cancelled';
        }
        $departure = strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']);
        if ($departure <= time()) {
            return 'departed';
        }
        if ($departure - time() < self::CANCELLATION_HOURS * 3600) {
            return 'too_late';
        }
        return 'allowed';
    }

    private static function withBalance(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['montant_paye'] = (int) $row['montant_paye'];
            $row['solde'] = max(0, (int) $row['montant_total'] - $row['montant_paye']);
        }
        unset($row);
        return $rows;
    }

    public function approve(int $id, int $adminId): string
    {
        return $this->changeValidationStatus($id, $adminId, 'validee');
    }

    public function cancel(int $id, int $adminId): string
    {
        return $this->changeValidationStatus($id, $adminId, 'annulee');
    }

    public function pay(int $id, int $userId): string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT r.statut_validation, r.statut_paiement, r.montant_total '
                . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
                . 'WHERE r.id = :id AND c.id_utilisateur = :user_id'
            );
            $stmt->execute(['id' => $id, 'user_id' => $userId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->db->rollBack();
                return 'not_found';
            }
            if ($reservation['statut_validation'] !== 'validee') {
                $this->db->rollBack();
                return 'not_validated';
            }
            if ($reservation['statut_paiement'] === 'payee') {
                $this->db->rollBack();
                return 'already_paid';
            }

            $amount = (int) $reservation['montant_total'];
            if ($amount > 0) {
                $stmt = $this->db->prepare(
                    "INSERT INTO paiements (id_reservation, montant, mode, statut, reference, verifie_le) "
                    . "VALUES (:reservation_id, :amount, 'mobile_money', 'paye', :reference, :paid_at)"
                );
                $stmt->execute([
                    'reservation_id' => $id,
                    'amount' => $amount,
                    'reference' => 'SIM-' . bin2hex(random_bytes(8)),
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $stmt = $this->db->prepare(
                "UPDATE reservations SET statut_paiement = 'payee' "
                . "WHERE id = :id AND statut_validation = 'validee' AND statut_paiement = 'impayee'"
            );
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('La réservation a changé pendant le paiement.');
            }
            $this->logAction(
                $userId,
                $amount > 0 ? 'reservation.paiement_simule' : 'reservation.gratuite_soldee',
                'reservation',
                $id,
                [
                    'montant' => $amount,
                    'mode' => $amount > 0 ? 'en_ligne' : 'aucun_paiement_requis',
                    'simulation' => $amount > 0,
                ]
            );
            $this->db->commit();

            return $amount > 0 ? 'paid' : 'settled_without_payment';
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function changeValidationStatus(int $id, int $adminId, string $newStatus): string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT statut_validation, id_voyage FROM reservations WHERE id = :id'
            );
            $stmt->execute(['id' => $id]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->db->rollBack();
                return 'not_found';
            }
            if ($reservation['statut_validation'] === 'annulee') {
                $this->db->rollBack();
                return 'already_cancelled';
            }
            if ($newStatus === 'validee') {
                if ($reservation['statut_validation'] !== 'en_attente') {
                    $this->db->rollBack();
                    return 'not_pending';
                }
                $stmt = $this->db->prepare(
                    "SELECT statut FROM voyages WHERE id = :id"
                );
                $stmt->execute(['id' => $reservation['id_voyage']]);
                if ($stmt->fetchColumn() !== 'programme') {
                    $this->db->rollBack();
                    return 'voyage_unavailable';
                }
            }

            $stmt = $this->db->prepare(
                'UPDATE reservations SET statut_validation = :status, '
                . 'annulee_le = CASE WHEN :status = \'annulee\' THEN :cancelled_at ELSE annulee_le END '
                . 'WHERE id = :id'
            );
            $stmt->execute([
                'status' => $newStatus,
                'cancelled_at' => date('Y-m-d H:i:s'),
                'id' => $id,
            ]);
            $this->logAction(
                $adminId,
                $newStatus === 'validee' ? 'reservation.validee' : 'reservation.annulee',
                'reservation',
                $id,
                [
                    'ancien_statut' => $reservation['statut_validation'],
                    'nouveau_statut' => $newStatus,
                    'paiement_conserve' => true,
                ]
            );
            $this->db->commit();

            return $newStatus;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function logAction(
        int $userId,
        string $action,
        string $entity,
        int $entityId,
        array $details
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO journal_actions (id_utilisateur, action, entite, id_entite, details) '
            . 'VALUES (:user_id, :action, :entity, :entity_id, :details)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }
}
