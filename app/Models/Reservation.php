<?php

final class Reservation
{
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
        if (($filters['statut_validation'] ?? '') !== '') {
            $conditions[] = 'r.statut_validation = :statut_validation';
            $parameters['statut_validation'] = $filters['statut_validation'];
        }
        if (($filters['statut_paiement'] ?? '') !== '') {
            $conditions[] = 'r.statut_paiement = :statut_paiement';
            $parameters['statut_paiement'] = $filters['statut_paiement'];
        }
        if (($filters['date_paiement'] ?? '') !== '') {
            $conditions[] = "EXISTS (SELECT 1 FROM paiements px WHERE px.id_reservation = r.id "
                . "AND px.statut = 'paye' AND date(px.date_paiement) = :date_paiement)";
            $parameters['date_paiement'] = $filters['date_paiement'];
        }
        if ((int) ($filters['voyage_id'] ?? 0) > 0) {
            $conditions[] = 'r.id_voyage = :voyage_id';
            $parameters['voyage_id'] = (int) $filters['voyage_id'];
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $stmt = $this->db->prepare(
            'SELECT r.id, r.id_voyage, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, r.annulee_le, '
            . 'CASE WHEN r.statut_validation = \'validee\' AND r.statut_paiement = \'payee\' '
            . 'THEN 1 ELSE 0 END AS confirmee, '
            . 'c.nom AS client_nom, c.prenom AS client_prenom, c.telephone AS client_telephone, '
            . 'u.email AS client_email, v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
            . 'depart.ville AS depart_ville, arrivee.ville AS arrivee_ville, '
            . 'COALESCE(p.montant_paye, 0) AS montant_paye '
            . 'FROM reservations r '
            . 'JOIN clients c ON c.id = r.id_client '
            . 'LEFT JOIN utilisateurs u ON u.id = c.id_utilisateur '
            . 'JOIN voyages v ON v.id = r.id_voyage '
            . 'JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'LEFT JOIN (SELECT id_reservation, SUM(montant) AS montant_paye '
            . "FROM paiements WHERE statut = 'paye' GROUP BY id_reservation) p "
            . 'ON p.id_reservation = r.id'
            . $where
            . ' ORDER BY r.date_reservation DESC, r.id DESC'
        );
        $stmt->execute($parameters);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, '
            . 'CASE WHEN r.statut_validation = \'validee\' AND r.statut_paiement = \'payee\' '
            . 'THEN 1 ELSE 0 END AS confirmee, '
            . 'v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
            . 'depart.ville AS depart_ville, depart.nom AS depart_nom, '
            . 'arrivee.ville AS arrivee_ville, arrivee.nom AS arrivee_nom '
            . 'FROM reservations r '
            . 'JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage '
            . 'JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'WHERE c.id_utilisateur = :user_id '
            . 'ORDER BY v.date_depart DESC, v.heure_depart DESC, r.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function book(int $clientId, int $userId, int $voyageId, int $seats): string
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT id FROM clients '
                . 'WHERE id = :client_id AND id_utilisateur = :user_id AND supprime_le IS NULL'
            );
            $stmt->execute(['client_id' => $clientId, 'user_id' => $userId]);
            if ($stmt->fetchColumn() === false) {
                $this->db->rollBack();
                return 'client_unavailable';
            }

            $stmt = $this->db->prepare(
                'SELECT v.statut, v.date_depart, v.heure_depart, v.date_depart_effectif, v.prix, ve.capacite '
                . 'FROM voyages v JOIN vehicules ve ON ve.id = v.id_vehicule '
                . 'WHERE v.id = :id'
            );
            $stmt->execute(['id' => $voyageId]);
            $voyage = $stmt->fetch(PDO::FETCH_ASSOC);
            if (
                !$voyage
                || $voyage['statut'] !== 'programme'
                || $voyage['date_depart_effectif'] !== null
                || strtotime($voyage['date_depart'] . ' ' . $voyage['heure_depart']) <= time()
            ) {
                $this->db->rollBack();
                return 'voyage_unavailable';
            }

            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(nombre_places), 0) FROM reservations "
                . "WHERE id_voyage = :voyage_id AND statut_validation IN ('en_attente', 'validee')"
            );
            $stmt->execute(['voyage_id' => $voyageId]);
            $reservedSeats = (int) $stmt->fetchColumn();
            if ($seats > (int) $voyage['capacite'] - $reservedSeats) {
                $this->db->rollBack();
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
            $reservationId = (int) $this->db->lastInsertId();
            $this->logAction($userId, 'reservation.demandee', 'reservation', $reservationId, [
                'voyage_id' => $voyageId,
                'nombre_places' => $seats,
                'montant_total' => (int) $voyage['prix'] * $seats,
            ]);
            $this->db->commit();

            return 'created';
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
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
                    "INSERT INTO paiements (id_reservation, montant, mode, statut, reference, date_paiement) "
                    . "VALUES (:reservation_id, :amount, 'en_ligne', 'paye', :reference, :paid_at)"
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
