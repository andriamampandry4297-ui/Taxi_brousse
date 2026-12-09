<?php

final class Reservation
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, r.statut, '
            . 'r.annulee_le, c.nom AS client_nom, c.prenom AS client_prenom, '
            . 'v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
            . 'depart.ville AS depart_ville, arrivee.ville AS arrivee_ville '
            . 'FROM reservations r '
            . 'JOIN clients c ON c.id = r.id_client '
            . 'JOIN voyages v ON v.id = r.id_voyage '
            . 'JOIN trajets t ON t.id = v.id_trajet '
            . 'JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'ORDER BY r.date_reservation DESC, r.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, r.statut, '
            . 'r.annulee_le, v.date_depart, v.heure_depart, v.statut AS voyage_statut, '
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
                $this->db->rollBack();
                return 'voyage_unavailable';
            }

            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(nombre_places), 0) FROM reservations "
                . "WHERE id_voyage = :voyage_id AND statut IN ('en_attente', 'confirmee')"
            );
            $stmt->execute(['voyage_id' => $voyageId]);
            $reservedSeats = (int) $stmt->fetchColumn();
            if ($seats > (int) $voyage['capacite'] - $reservedSeats) {
                $this->db->rollBack();
                return 'insufficient_seats';
            }

            $stmt = $this->db->prepare(
                'INSERT INTO reservations '
                . '(id_client, id_voyage, nombre_places, montant_total, statut, cree_par) '
                . 'VALUES (:client_id, :voyage_id, :seats, :amount, :status, :created_by)'
            );
            $stmt->execute([
                'client_id' => $clientId,
                'voyage_id' => $voyageId,
                'seats' => $seats,
                'amount' => (int) $voyage['prix'] * $seats,
                'status' => 'en_attente',
                'created_by' => $userId,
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
}
