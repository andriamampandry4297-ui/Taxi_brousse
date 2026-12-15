<?php

final class AdminDashboard
{
    public function __construct(private PDO $db)
    {
    }

    public function getForDate(string $date): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS voyages_programmes, "
            . "COUNT(DISTINCT CASE WHEN v.date_depart_effectif IS NOT NULL OR v.statut = 'termine' "
            . 'THEN v.id_vehicule END) AS vehicules_partis, '
            . "SUM(CASE WHEN v.statut = 'programme' "
            . 'AND v.date_depart_effectif IS NULL '
            . 'THEN 1 ELSE 0 END) AS voyages_en_attente '
            . 'FROM voyages v WHERE v.date_depart = :date AND v.statut != \'annule\''
        );
        $stmt->execute(['date' => $date]);
        $trips = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            'SELECT '
            . "SUM(CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'payee' THEN 1 ELSE 0 END) AS reservations_payees, "
            . "SUM(CASE WHEN r.statut_validation = 'validee' AND r.statut_paiement = 'impayee' THEN 1 ELSE 0 END) AS reservations_impayees, "
            . "SUM(CASE WHEN r.statut_validation = 'annulee' THEN 1 ELSE 0 END) AS reservations_annulees "
            . 'FROM reservations r JOIN voyages v ON v.id = r.id_voyage '
            . 'WHERE v.date_depart = :date'
        );
        $stmt->execute(['date' => $date]);
        $reservations = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM paiements "
            . "WHERE statut = 'paye' AND date(COALESCE(verifie_le, cree_le)) = :date"
        );
        $stmt->execute(['date' => $date]);

        return [
            'voyages_programmes' => (int) $trips['voyages_programmes'],
            'vehicules_partis' => (int) $trips['vehicules_partis'],
            'voyages_en_attente' => (int) $trips['voyages_en_attente'],
            'chiffre_affaires' => (int) $stmt->fetchColumn(),
            'reservations_payees' => (int) $reservations['reservations_payees'],
            'reservations_impayees' => (int) $reservations['reservations_impayees'],
            'reservations_annulees' => (int) $reservations['reservations_annulees'],
        ];
    }
}
