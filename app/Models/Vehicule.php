<?php

final class Vehicule
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT id, immatriculation, marque, modele, capacite, statut '
            . 'FROM vehicules ORDER BY immatriculation'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, immatriculation, marque, modele, capacite, statut '
            . 'FROM vehicules WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $vehicule = $stmt->fetch(PDO::FETCH_ASSOC);

        return $vehicule ?: null;
    }

    public function registrationExists(string $registration, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM vehicules WHERE immatriculation = :registration';
        $params = ['registration' => $registration];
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
        $stmt = $this->db->prepare(
            'INSERT INTO vehicules (immatriculation, marque, modele, capacite, statut) '
            . 'VALUES (:registration, :brand, :model, :capacity, :status)'
        );
        $stmt->execute($this->parameters($values));

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $values): void
    {
        $stmt = $this->db->prepare(
            'UPDATE vehicules SET immatriculation = :registration, marque = :brand, '
            . 'modele = :model, capacite = :capacity, statut = :status WHERE id = :id'
        );
        $parameters = $this->parameters($values);
        $parameters['id'] = $id;
        $stmt->execute($parameters);
    }

    private function parameters(array $values): array
    {
        return [
            'registration' => strtoupper($values['immatriculation']),
            'brand' => $values['marque'] === '' ? null : $values['marque'],
            'model' => $values['modele'] === '' ? null : $values['modele'],
            'capacity' => $values['capacite'],
            'status' => $values['statut'],
        ];
    }
}
