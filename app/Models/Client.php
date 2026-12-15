<?php

final class Client
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countActive(string $search): int
    {
        [$where, $params] = $this->searchCondition($search);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM clients' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getActivePage(
        string $search,
        string $sortKey,
        string $direction,
        int $limit,
        int $offset
    ): array {
        $sortColumns = [
            'nom' => 'nom',
            'prenom' => 'prenom',
            'telephone' => 'telephone',
        ];
        $sortColumn = $sortColumns[$sortKey] ?? 'nom';
        $sortDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        [$where, $params] = $this->searchCondition($search);

        $stmt = $this->db->prepare(
            'SELECT id, id_utilisateur, nom, prenom, telephone, cree_le '
            . 'FROM clients' . $where
            . ' ORDER BY ' . $sortColumn . ' ' . $sortDirection . ', id ASC'
            . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, id_utilisateur, nom, prenom, telephone, cree_le '
            . 'FROM clients WHERE id = :id AND supprime_le IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        return $client ?: null;
    }

    public function getActiveByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, id_utilisateur, nom, prenom, telephone '
            . 'FROM clients WHERE id_utilisateur = :user_id AND supprime_le IS NULL LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        return $client ?: null;
    }

    public function getReservations(int $clientId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.date_reservation, r.nombre_places, r.montant_total, '
            . 'r.statut_validation, r.statut_paiement, '
            . 'COALESCE(p.montant_paye, 0) AS montant_paye, '
            . 'v.date_depart, v.heure_depart, g1.ville AS ville_depart, g2.ville AS ville_arrivee '
            . 'FROM reservations r '
            . 'LEFT JOIN voyages v ON v.id = r.id_voyage '
            . 'LEFT JOIN trajets t ON t.id = v.id_trajet '
            . 'LEFT JOIN gares g1 ON g1.id = t.gare_depart '
            . 'LEFT JOIN gares g2 ON g2.id = t.gare_arrivee '
            . 'LEFT JOIN (SELECT id_reservation, SUM(montant) AS montant_paye FROM paiements '
            . "WHERE statut = 'paye' GROUP BY id_reservation) p ON p.id_reservation = r.id "
            . 'WHERE r.id_client = :client_id ORDER BY r.date_reservation DESC, r.id DESC'
        );
        $stmt->execute(['client_id' => $clientId]);
        $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($reservations as &$reservation) {
            $reservation['montant_paye'] = (int) $reservation['montant_paye'];
            $solde = max(0, (int) $reservation['montant_total'] - $reservation['montant_paye']);
            $reservation['solde'] = $solde;
            $reservation['statut_paiement'] = $reservation['montant_paye'] === 0
                ? 'impayee'
                : ($solde === 0 ? 'payee' : 'partielle');
        }
        unset($reservation);

        return $reservations;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO clients (id_utilisateur, nom, prenom, telephone) '
            . 'VALUES (NULL, :nom, :prenom, :telephone)'
        );
        $stmt->execute([
            'nom' => $values['nom'],
            'prenom' => $values['prenom'] === '' ? null : $values['prenom'],
            'telephone' => $values['telephone'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values, ?int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE clients SET nom = :nom, prenom = :prenom, telephone = :telephone '
                . 'WHERE id = :id AND supprime_le IS NULL'
            );
            $stmt->execute([
                'nom' => $values['nom'],
                'prenom' => $values['prenom'] === '' ? null : $values['prenom'],
                'telephone' => $values['telephone'],
                'id' => $id,
            ]);

            if ($userId !== null) {
                $stmt = $this->db->prepare('UPDATE utilisateurs SET nom = :nom WHERE id = :id');
                $stmt->execute(['nom' => $values['nom'], 'id' => $userId]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function hasUpcomingReservation(int $clientId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM reservations r "
            . "JOIN voyages v ON v.id = r.id_voyage "
            . "WHERE r.id_client = :client_id "
            .             "AND r.statut_validation IN ('en_attente', 'validee') "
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

    public function softDelete(int $id, ?int $userId, ?int $actorId = null): bool
    {
        $this->db->beginTransaction();
        try {
            if ($this->hasUpcomingReservation($id)) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                'UPDATE clients SET supprime_le = :deleted_at '
                . 'WHERE id = :id AND supprime_le IS NULL'
            );
            $stmt->execute(['deleted_at' => date('Y-m-d H:i:s'), 'id' => $id]);

            if ($userId !== null) {
                $stmt = $this->db->prepare('UPDATE utilisateurs SET actif = 0 WHERE id = :id');
                $stmt->execute(['id' => $userId]);
            }
            (new AuditLog($this->db))->record($actorId, 'client.suppression_logique', 'client', $id);
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function searchCondition(string $search): array
    {
        $where = ' WHERE supprime_le IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= ' AND (nom LIKE :q_nom OR prenom LIKE :q_prenom OR telephone LIKE :q_tel)';
            $like = '%' . $search . '%';
            $params = ['q_nom' => $like, 'q_prenom' => $like, 'q_tel' => $like];
        }

        return [$where, $params];
    }
}
