<?php
class MessageController
{
    public static function showMessage()
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/register');
            return;
        }
        $userId = $_SESSION['user']['id'];

        $pdo = Flight::db();

        // Récupérer les conversations de l'utilisateur
        $stmt = $pdo->prepare("SELECT * FROM conversations WHERE user_1 = ? OR user_2 = ?");
        $stmt->execute([$userId, $userId]);
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les messages de la première conversation (par défaut)
        $messages = [];
        if (!empty($conversations)) {
            $convId = $conversations[0]['id'];
            $stmt = $pdo->prepare("SELECT m.*, u.prenom FROM messages m JOIN users u ON m.sender_id = u.id WHERE conversation_id = ? ORDER BY m.created_at ASC");
            $stmt->execute([$convId]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        Flight::render('pages/view', [
            'conversations' => $conversations,
            'messages' => $messages,
            'userId' => $userId,
            'v' => 'message.php',
            'errors' => []
        ]);
    }

    public static function sendMessage(): void
    {
    $pdo = Flight::db();
    $repo = new UserRepository($pdo);
    $svc = new UserService($repo);

    $req = Flight::request();

    $input = [
      'conversation_id' => $req->data->conversation_id,
      'receiver_id' => $req->data->receiver_id,
      'message' => $req->data->message
    ];

    $res =$svc->sendingMessage($input);
   if(!$res){
        $erreur = "Erreur lors de l'envoi du message.";
    }
    Flight::render('pages/view', [
        'conversations' => $svc->Allconversation($_SESSION['user']['id']),
        'messages' => [],
        'userId' => $_SESSION['user']['id'],
        'v' => 'message.php',
        'errors' => ['message' => $erreur ?? '']
     ]);

    }
}