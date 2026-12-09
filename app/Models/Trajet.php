<?php

final class Trajet
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT t.id, t.gare_depart, t.gare_arrivee, t.distance, t.duree_estimee_min, '
            . 'depart.nom AS depart_nom, depart.ville AS depart_ville, '
            . 'arrivee.nom AS arrivee_nom, arrivee.ville AS arrivee_ville '
            . 'FROM trajets t '
            . 'JOIN gares depart ON depart.id = t.gare_depart '
            . 'JOIN gares arrivee ON arrivee.id = t.gare_arrivee '
            . 'ORDER BY depart.ville, depart.nom, arrivee.ville, arrivee.nom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, gare_depart, gare_arrivee, distance, duree_estimee_min '
            . 'FROM trajets WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

        return $trajet ?: null;
    }

    public function isDuplicate(int $departureId, int $arrivalId, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM trajets '
            . 'WHERE gare_depart = :departure AND gare_arrivee = :arrival';
        $params = ['departure' => $departureId, 'arrival' => $arrivalId];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function hasScheduledVoyages(int $id): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM voyages WHERE id_trajet = :id AND statut = 'programme' LIMIT 1"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO trajets (gare_depart, gare_arrivee, distance, duree_estimee_min) '
            . 'VALUES (:departure, :arrival, :distance, :duration)'
        );
        $stmt->execute([
            'departure' => $values['gare_depart'],
            'arrival' => $values['gare_arrivee'],
            'distance' => $values['distance'],
            'duration' => $values['duree_estimee_min'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare(
            'UPDATE trajets SET gare_depart = :departure, gare_arrivee = :arrival, '
            . 'distance = :distance, duree_estimee_min = :duration WHERE id = :id'
        );
        $stmt->execute([
            'departure' => $values['gare_depart'],
            'arrival' => $values['gare_arrivee'],
            'distance' => $values['distance'],
            'duration' => $values['duree_estimee_min'],
            'id' => $id,
        ]);
    }
}
