<?php

final class Reservation
{
    private const CANCELLATION_HOURS = 24;
    private const HOLD_MINUTES = 30;
    private bool $immediateActive = false;

    public function __construct(private PDO $db)
    {
    }

    public function getAll(array $filters = []): array
    {
        self::expireStaleReservations($this->db);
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
        if (in_array($filters['statut_paiement'] ?? '', ['impayee', 'partielle', 'payee'], true)) {
            $paidAmount = "COALESCE((SELECT SUM(pf.montant) FROM paiements pf "
                . "WHERE pf.id_reservation = r.id AND pf.statut = 'paye'), 0)";
            $conditions[] = match ($filters['statut_paiement']) {
                'impayee' => $paidAmount . ' = 0',
                'partielle' => $paidAmount . ' > 0 AND ' . $paidAmount . ' < r.montant_total',
                'payee' => $paidAmount . ' >= r.montant_total',
            };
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
            . "WHEN r.statut_validation = 'validee' THEN 'confirmee' "
            . "ELSE 'en_attente' END AS statut, "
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
        self::expireStaleReservations($this->db);
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, '
            . "CASE WHEN r.statut_validation = 'annulee' THEN 'annulee' "
            . "WHEN r.statut_validation = 'validee' THEN 'confirmee' ELSE 'en_attente' END AS statut, "
            . "CASE WHEN r.statut_validation = 'validee' THEN 1 ELSE 0 END AS confirmee, "
            . 'r.annulee_le, r.motif_annulation, v.date_depart, v.heure_depart, v.prix AS prix_unitaire, v.statut AS voyage_statut, '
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

    public static function expireStaleReservations(PDO $db): void
    {
        $db->exec(
            "UPDATE reservations SET statut_validation = 'annulee', "
            . "annulee_le = datetime('now','localtime'), motif_annulation = 'expiree' "
            . "WHERE statut_validation = 'en_attente' "
            . "AND datetime(date_reservation, '+" . self::HOLD_MINUTES . " minutes') <= datetime('now','localtime') "
            . "AND NOT EXISTS (SELECT 1 FROM paiements p "
            . "WHERE p.id_reservation = reservations.id AND p.statut = 'a_verifier')"
        );
    }

    public function getCancellationInfo(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.statut_validation AS statut, r.nombre_places, r.montant_total, r.annulee_le, '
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
            . "WHERE p.statut = 'paye' AND r.statut_validation = 'annulee' ORDER BY p.id"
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
            . "WHERE r.statut_validation = 'validee' AND datetime(v.date_depart || ' ' || v.heure_depart) > datetime('now','localtime') "
            . 'GROUP BY r.id ORDER BY v.date_depart, v.heure_depart, r.id'
        )->fetchAll(PDO::FETCH_ASSOC);
        return array_values(array_filter(self::withBalance($rows), static fn (array $row): bool => $row['solde'] > 0));
    }

    public function getReceiptForUser(int $reservationId, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, r.statut_validation AS statut, '
            . 'v.date_depart, v.heure_depart, depart.ville AS depart_ville, depart.nom AS depart_nom, '
            . 'arrivee.ville AS arrivee_ville, arrivee.nom AS arrivee_nom, c.nom, c.prenom, '
            . "COALESCE(SUM(CASE WHEN p.statut = 'paye' THEN p.montant ELSE 0 END), 0) AS montant_paye "
            . 'FROM reservations r JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'LEFT JOIN paiements p ON p.id_reservation = r.id '
            . 'WHERE r.id = :reservation AND c.id_utilisateur = :user_id '
            . 'GROUP BY r.id HAVING r.statut_validation = \'validee\' AND montant_paye > 0'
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
            self::expireStaleReservations($this->db);
            if ($seats < 1 || $seats > 10) {
                $this->rollbackImmediate();
                return 'invalid_seats';
            }
            $stmt = $this->db->prepare(
                'SELECT id FROM clients WHERE id = :client_id AND id_utilisateur = :user_id AND supprime_le IS NULL'
            );
            $stmt->execute(['client_id' => $clientId, 'user_id' => $userId]);
            if ($stmt->fetchColumn() === false) {
                $this->rollbackImmediate();
                return 'client_unavailable';
            }
            $stmt = $this->db->prepare(
                'SELECT v.statut, v.date_depart, v.heure_depart, v.date_depart_effectif, v.prix, ve.capacite '
                . 'FROM voyages v JOIN vehicules ve ON ve.id = v.id_vehicule '
                . 'WHERE v.id = :id'
            );
            $stmt->execute(['id' => $voyageId]);
            $voyage = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$voyage) {
                $this->rollbackImmediate();
                return 'voyage_not_found';
            }
            if ($voyage['statut'] === 'annule') {
                $this->rollbackImmediate();
                return 'voyage_cancelled';
            }
            if ($voyage['date_depart_effectif'] !== null) {
                $this->rollbackImmediate();
                return 'voyage_departed';
            }
            if (strtotime($voyage['date_depart'] . ' ' . $voyage['heure_depart']) <= time()) {
                $this->rollbackImmediate();
                return 'voyage_passed';
            }
            if ($voyage['statut'] !== 'programme') {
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

    public function declareDeposit(
        int $reservationId,
        int $userId,
        string $operator,
        string $phone,
        string $reference,
        string $paymentChoice = 'acompte'
    ): string
    {
        $this->beginImmediate();
        try {
            self::expireStaleReservations($this->db);
            $stmt = $this->db->prepare(
                'SELECT r.id, r.statut_validation AS statut, r.id_voyage, r.montant_total, r.nombre_places, '
                . 'v.date_depart, v.heure_depart, v.date_depart_effectif, v.statut AS voyage_statut '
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
            if (!in_array($reservation['statut'], ['en_attente', 'validee'], true)
                || $reservation['voyage_statut'] !== 'programme'
                || $reservation['date_depart_effectif'] !== null
                || strtotime($reservation['date_depart'] . ' ' . $reservation['heure_depart']) <= time()
                || !in_array($paymentChoice, ['acompte', 'solde_complet'], true)) {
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
                "SELECT COALESCE(SUM(montant), 0) FROM paiements "
                . "WHERE id_reservation = :id AND statut = 'paye'"
            );
            $stmt->execute(['id' => $reservationId]);
            $paid = (int) $stmt->fetchColumn();
            $balance = max(0, (int) $reservation['montant_total'] - $paid);
            if ($balance === 0) {
                $this->rollbackImmediate();
                return 'already_paid';
            }
            $oneSeatPrice = intdiv((int) $reservation['montant_total'], (int) $reservation['nombre_places']);
            $amount = $paymentChoice === 'solde_complet' ? $balance : min($oneSeatPrice, $balance);
            if ($amount <= 0) {
                $this->rollbackImmediate();
                return 'not_payable';
            }
            $stmt = $this->db->prepare(
                "INSERT INTO paiements (id_reservation, montant, mode, statut, operateur, numero_payeur, reference) "
                . "VALUES (:reservation, :amount, 'mobile_money', 'a_verifier', :operator, :phone, :reference)"
            );
            $stmt->execute([
                'reservation' => $reservationId,
                'amount' => $amount,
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
                . 'r.statut_validation AS reservation_statut, v.date_depart, v.heure_depart, '
                . 'v.statut AS voyage_statut, v.date_depart_effectif, '
                . "COALESCE((SELECT SUM(p2.montant) FROM paiements p2 "
                . "WHERE p2.id_reservation = r.id AND p2.statut = 'paye'), 0) AS deja_paye "
                . 'FROM paiements p JOIN reservations r ON r.id = p.id_reservation '
                . 'JOIN voyages v ON v.id = r.id_voyage WHERE p.id = :id AND p.statut = \'a_verifier\''
            );
            $stmt->execute(['id' => $paymentId]);
            $payment = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$payment) {
                $this->rollbackImmediate();
                return 'not_pending';
            }
            if ($approve && (!in_array($payment['reservation_statut'], ['en_attente', 'validee'], true)
                || $payment['voyage_statut'] !== 'programme'
                || $payment['date_depart_effectif'] !== null
                || strtotime($payment['date_depart'] . ' ' . $payment['heure_depart']) <= time())) {
                $this->rollbackImmediate();
                return 'reservation_unavailable';
            }
            if ($approve) {
                $balance = max(0, (int) $payment['montant_total'] - (int) $payment['deja_paye']);
                $oneSeatPrice = intdiv((int) $payment['montant_total'], (int) $payment['nombre_places']);
                $paidAfterReview = (int) $payment['deja_paye'] + (int) $payment['montant'];
                $isAllowedAmount = (int) $payment['montant'] === $balance
                    || (int) $payment['montant'] === min($oneSeatPrice, $balance);
                if (!$isAllowedAmount || (int) $payment['montant'] > $balance
                    || ($payment['reservation_statut'] === 'en_attente' && $paidAfterReview < $oneSeatPrice)) {
                    $this->rollbackImmediate();
                    return 'amount_mismatch';
                }
            }
            $status = $approve ? 'paye' : 'rejete';
            $stmt = $this->db->prepare(
                'UPDATE paiements SET statut = :status, verifie_par = :admin, '
                . "verifie_le = datetime('now','localtime') WHERE id = :id AND statut = 'a_verifier'"
            );
            $stmt->execute(['status' => $status, 'admin' => $adminId, 'id' => $paymentId]);
            if ($approve && $payment['reservation_statut'] === 'en_attente') {
                $stmt = $this->db->prepare(
                    "UPDATE reservations SET statut_validation = 'validee' "
                    . "WHERE id = :id AND statut_validation = 'en_attente'"
                );
                $stmt->execute(['id' => $payment['id_reservation']]);
                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException('La réservation a changé pendant la vérification.');
                }
            }
            if ($approve) {
                $this->refreshPaymentStatus((int) $payment['id_reservation']);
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
                "SELECT r.montant_total, r.statut_validation AS statut, v.date_depart, v.heure_depart FROM reservations r "
                . 'JOIN voyages v ON v.id = r.id_voyage WHERE r.id = :id'
            );
            $stmt->execute(['id' => $reservationId]);
            $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reservation) {
                $this->rollbackImmediate();
                return 'not_found';
            }
            if ($reservation['statut'] !== 'validee'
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
            $this->refreshPaymentStatus($reservationId);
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
            . "AND EXISTS (SELECT 1 FROM reservations r WHERE r.id = paiements.id_reservation AND r.statut_validation = 'annulee')"
        );
        $stmt->execute(['admin' => $adminId, 'id' => $paymentId]);
        if ($stmt->rowCount() !== 1) {
            return 'not_refundable';
        }
        $stmt = $this->db->prepare('SELECT id_reservation FROM paiements WHERE id = :id');
        $stmt->execute(['id' => $paymentId]);
        $this->refreshPaymentStatus((int) $stmt->fetchColumn());
        return 'refunded';
    }

    public function cancelForUser(int $reservationId, int $userId): string
    {
        $this->beginImmediate();
        try {
            $stmt = $this->db->prepare(
                'SELECT r.id, r.statut_validation AS statut, v.date_depart, v.heure_depart FROM reservations r '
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
                "UPDATE reservations SET statut_validation = 'annulee', annulee_le = datetime('now','localtime'), "
                . "motif_annulation = 'client' WHERE id = :id AND statut_validation IN ('en_attente','validee')"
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
                'SELECT r.statut_validation AS statut, v.date_depart, v.heure_depart FROM reservations r '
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
                "UPDATE reservations SET statut_validation = 'annulee', annulee_le = datetime('now','localtime'), "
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
        if (!in_array($reservation['statut'], ['en_attente', 'validee'], true)) {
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
            $row['statut_paiement'] = $row['montant_paye'] <= 0
                ? 'impayee'
                : ($row['solde'] === 0 ? 'payee' : 'partielle');
        }
        unset($row);
        return $rows;
    }

    private function refreshPaymentStatus(int $reservationId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE reservations SET statut_paiement = CASE WHEN "
            . "COALESCE((SELECT SUM(p.montant) FROM paiements p "
            . "WHERE p.id_reservation = reservations.id AND p.statut = 'paye'), 0) >= montant_total "
            . "THEN 'payee' ELSE 'impayee' END WHERE id = :id"
        );
        $stmt->execute(['id' => $reservationId]);
    }

    public function approve(int $id, int $adminId): string
    {
        return $this->changeValidationStatus($id, $adminId, 'validee');
    }

    public function cancel(int $id, int $adminId): string
    {
        return $this->changeValidationStatus($id, $adminId, 'annulee');
    }

    private function changeValidationStatus(int $id, int $adminId, string $newStatus): string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT statut_validation, id_voyage, montant_total, nombre_places FROM reservations WHERE id = :id'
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
                    "SELECT COALESCE(SUM(montant), 0) FROM paiements "
                    . "WHERE id_reservation = :id AND statut = 'paye'"
                );
                $stmt->execute(['id' => $id]);
                $minimumDeposit = intdiv((int) $reservation['montant_total'], (int) $reservation['nombre_places']);
                if ((int) $stmt->fetchColumn() < $minimumDeposit) {
                    $this->db->rollBack();
                    return 'payment_required';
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
