<?php

final class Gare
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT id, nom, ville FROM gares ORDER BY ville, nom, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCities(): array
    {
        return $this->db->query('SELECT DISTINCT ville FROM gares ORDER BY ville')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nom, ville FROM gares WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $gare = $stmt->fetch(PDO::FETCH_ASSOC);

        return $gare ?: null;
    }

    public function isDuplicate(string $name, string $city, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM gares WHERE nom = :name AND ville = :city';
        $params = ['name' => $name, 'city' => $city];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $values): int
    {
        $stmt = $this->db->prepare('INSERT INTO gares (nom, ville) VALUES (:nom, :ville)');
        $stmt->execute(['nom' => $values['nom'], 'ville' => $values['ville']]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare('UPDATE gares SET nom = :nom, ville = :ville WHERE id = :id');
        $stmt->execute(['nom' => $values['nom'], 'ville' => $values['ville'], 'id' => $id]);
    }

    public function isUsed(int $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM trajets WHERE gare_depart = :id OR gare_arrivee = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }

    public function deleteIfUnused(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            if ($this->isUsed($id)) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare('DELETE FROM gares WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->db->commit();

            return $deleted;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
