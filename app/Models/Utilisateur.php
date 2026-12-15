
<?php

class Utilisateur
{
    private PDO $db;

    // Connexion à la base de données
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Afficher tous les utilisateurs
    public function getAll(): array
    {
        $sql = "SELECT * FROM utilisateurs ORDER BY id_utilisateur DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Rechercher un utilisateur par ID
    public function getById(int $id): array|false
    {
        $sql = "SELECT * FROM utilisateurs WHERE id_utilisateur = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Ajouter un utilisateur
    public function create(array $data): bool
    {
        $sql = "INSERT INTO utilisateurs
                (nom, email, mot_de_passe_hash, role)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['nom'],
            $data['email'],
            password_hash($data['mot_de_passe'], PASSWORD_DEFAULT),
            $data['role']
        ]);
    }

    // Modifier un utilisateur
    public function update(int $id, array $data, ?int $actorId = null): bool
    {
        $stmt = $this->db->prepare('SELECT role FROM utilisateurs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $oldRole = $stmt->fetchColumn();
        if ($oldRole === false) return false;
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE utilisateurs SET nom = :nom, email = :email, role = :role WHERE id = :id');
            $ok = $stmt->execute(['nom' => $data['nom'], 'email' => $data['email'], 'role' => $data['role'], 'id' => $id]);
            if ($oldRole !== $data['role']) {
                (new AuditLog($this->db))->record($actorId, 'utilisateur.role_modifie', 'utilisateur', $id,
                    ['ancien_role' => $oldRole, 'nouveau_role' => $data['role']]);
            }
            $this->db->commit();
            return $ok;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    // Supprimer un utilisateur
    public function delete(int $id, ?int $actorId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM utilisateurs WHERE id = :id');
            $stmt->execute(['id' => $id]);
            if ($stmt->rowCount() > 0) (new AuditLog($this->db))->record($actorId, 'utilisateur.suppression_definitive', 'utilisateur', $id);
            $this->db->commit();
            return $stmt->rowCount() > 0;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    // Rechercher par email
    public function getByEmail(string $email): array|false
    {
        $sql = "SELECT * FROM utilisateurs WHERE email = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
