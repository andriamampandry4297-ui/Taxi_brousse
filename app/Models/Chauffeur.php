<?php

final class Chauffeur
{
    public function __construct(private PDO $db)
    {
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT ch.id, ch.id_utilisateur, ch.telephone, ch.numero_permis, '
            . 'u.nom, u.email, u.actif '
            . 'FROM chauffeurs ch JOIN utilisateurs u ON u.id = ch.id_utilisateur '
            . 'ORDER BY u.nom, ch.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ch.id, ch.id_utilisateur, ch.telephone, ch.numero_permis, u.nom, u.email, u.actif '
            . 'FROM chauffeurs ch JOIN utilisateurs u ON u.id = ch.id_utilisateur '
            . 'WHERE ch.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $chauffeur = $stmt->fetch(PDO::FETCH_ASSOC);

        return $chauffeur ?: null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM utilisateurs WHERE email = :email COLLATE NOCASE LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    public function permitExists(string $permit): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM chauffeurs WHERE numero_permis = :permit LIMIT 1'
        );
        $stmt->execute(['permit' => $permit]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $values): int
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) '
                . 'VALUES (:nom, :email, :password_hash, :role)'
            );
            $stmt->execute([
                'nom' => $values['nom'],
                'email' => strtolower($values['email']),
                'password_hash' => password_hash($values['mot_de_passe'], PASSWORD_DEFAULT),
                'role' => 'chauffeur',
            ]);
            $userId = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                'INSERT INTO chauffeurs (id_utilisateur, telephone, numero_permis) '
                . 'VALUES (:user_id, :telephone, :permit)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'telephone' => $values['telephone'],
                'permit' => $values['numero_permis'],
            ]);
            $this->db->commit();

            return (int) $this->db->lastInsertId();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                return 0;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET actif = :active '
            . 'WHERE role = :role AND id = '
            . '(SELECT id_utilisateur FROM chauffeurs WHERE id = :chauffeur_id)'
        );
        $stmt->execute([
            'active' => $active ? 1 : 0,
            'role' => 'chauffeur',
            'chauffeur_id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }
}
