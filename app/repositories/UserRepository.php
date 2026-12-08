<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email) {
    $st = $this->pdo->prepare("SELECT 1 FROM users WHERE email=? LIMIT 1");
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
  }

  public function create( $prenom, $email): array|string{
    
    $st = $this->pdo->prepare("
      INSERT INTO users( prenom, email)
      VALUES(?,?)
    ");
    $st->execute([ (string) $prenom, (string) $email ]);
    return $this->pdo->lastInsertId();
  }

  /// 
  public function log(string $prenom, string $email): string|array {
{
    $st = $this->pdo->prepare(
        "SELECT id,prenom FROM users WHERE email=? LIMIT 1"
    );

    $st->execute([(string) $email]);
    $user = $st->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return $this->create( $prenom, $email);
    }

    // if (!password_verify($password, $user['password_hash'])) {
    //     return "Mot de passe incorrect";
    // }
    return (string) $user['id'];
}

}

public function getConversationByUserId(int $userId): array {
    $st = $this->pdo->prepare("SELECT c.*, 
              u1.prenom as prenom1,
              u2.prenom as prenom2
        FROM conversations c
        JOIN users u1 ON c.user_1 = u1.id
        JOIN users u2 ON c.user_2 = u2.id
        WHERE c.user_1 = ? OR c.user_2 = ?
        ORDER BY c.created_at DESC");
    $st->execute([$userId, $userId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

public function addMessage(array $input): bool|string {
    $st = $this->pdo->prepare("INSERT INTO messages (conversation_id, sender_id, content) VALUES (?, ?, ?)");
    return $st->execute([
        (int)$input['conversation_id'], 
        (int)$_SESSION['user']['id'], 
        (string)$input['message']
    ]);
  }

}  