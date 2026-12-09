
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
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE utilisateurs
                SET nom = ?, email = ?, role = ?
                WHERE id_utilisateur = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['nom'],
            $data['email'],
            $data['role'],
            $id
        ]);
    }

    // Supprimer un utilisateur
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM utilisateurs
                WHERE id_utilisateur = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([$id]);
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
