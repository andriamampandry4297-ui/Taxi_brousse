<?php
require_once __DIR__ . '/../../fonction/util.php';
require_once __DIR__ . '/../../config/database.php';

function e($v)
{
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// Récupération des messages et conversations
$messages = [];
$conversations = [];
$selected_conv = null;
$pdo = Flight::db();
$repo = new UserRepository($pdo);
$svc = new UserService($repo);

if (isset($_SESSION['user']['id'])) {
    $userId = $_SESSION['user']['id'];

    // Récupérer toutes les conversations de l'utilisateur

    $conversations = $svc->Allconversation($userId);

    // Traiter chaque conversation pour déterminer l'autre utilisateur
    foreach ($conversations as &$conv) {
        if ($conv['user_1'] == $userId) {
            $conv['other_user_id'] = $conv['user_2'];
            $conv['other_user_prenom'] = $conv['prenom2'];
        } else {
            $conv['other_user_id'] = $conv['user_1'];
            $conv['other_user_prenom'] = $conv['prenom1'];
        }

        // Récupérer le dernier message de chaque conversation
        $stmtMsg = $pdo->prepare('
            SELECT m.*, u.prenom
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.conversation_id = ?
            ORDER BY m.created_at DESC
            LIMIT 1
        ');
        $stmtMsg->execute([$conv['id']]);
        $lastMsg = $stmtMsg->fetch(PDO::FETCH_ASSOC);
        $conv['last_message'] = $lastMsg ? [
            'content' => $lastMsg['content'],
            'time' => date('H:i', strtotime($lastMsg['created_at'])),
            'sender_prenom' => $lastMsg['prenom']
        ] : null;
    }

    // Si une conversation est sélectionnée (via GET) ou prendre la première
    $selectedConvId = isset($_GET['conv_id']) ? (int) $_GET['conv_id'] :
        (count($conversations) > 0 ? $conversations[0]['id'] : null);

    if ($selectedConvId) {
        // Récupérer les messages de la conversation sélectionnée
        $stmt = $pdo->prepare('
            SELECT m.*, u.prenom 
            FROM messages m 
            JOIN users u ON m.sender_id = u.id 
            WHERE m.conversation_id = ? 
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([$selectedConvId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Trouver la conversation sélectionnée
        foreach ($conversations as $conv) {
            if ($conv['id'] == $selectedConvId) {
                $selected_conv = $conv;
                break;
            }
        }
    }

    // Marquer les messages comme lus
    if ($selectedConvId && $messages) {
        // Vous pouvez ajouter ici la logique pour marquer les messages comme lus
    }
}
?>

<main class="admin-main">
    <div class="container-fluid p-4 p-lg-4">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-0">Messages</h1>
                <p class="text-muted mb-0">Centre de communication en temps réel</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                    <i class="bi bi-plus-lg me-2"></i>Nouveau message
                </button>
            </div>
        </div>

        <!-- Messages Container -->
        <div class="messages-container d-flex">

            <!-- Conversations Sidebar -->
            <div class="messages-sidebar">
                <div class="messages-header p-3 border-bottom">
                    <h5 class="mb-3">Conversations</h5>
                    <div class="search-container">
                        <input type="search" class="form-control" placeholder="Rechercher...">
                        <i class="bi bi-search search-icon"></i>
                    </div>
                </div>

                <!-- Conversations List -->
                <div class="conversations-list">
                    <?php if (empty($conversations)): ?>
                        <div class="text-center p-4">
                            <i class="bi bi-chat-dots fs-1 text-muted"></i>
                            <p class="mt-2">Aucune conversation</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): ?>
                            <a href="?conv_id=<?php echo $conv['id']; ?>"
                                class="conversation-item <?php echo ($selected_conv && $selected_conv['id'] == $conv['id']) ? 'active' : ''; ?>">
                                <div class="conversation-avatar">
                                    <img src="/assets/images/avatar-placeholder.svg"
                                        alt="<?php echo htmlspecialchars($conv['other_user_name']); ?>">
                                </div>
                                <div class="conversation-info flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($conv['other_user_name']); ?>
                                        </h6>
                                        <?php if ($conv['last_message']): ?>
                                            <small class="text-muted"><?php echo $conv['last_message']['time']; ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($conv['last_message']): ?>
                                        <p class="mb-0 text-truncate" style="max-width: 200px;">
                                            <small>
                                                <?php echo htmlspecialchars(
                                                    ($conv['last_message']['sender_prenom'] == $_SESSION['user']['prenom'] ? 'Vous: ' : '') .
                                                    $conv['last_message']['content']
                                                ); ?>
                                            </small>
                                        </p>
                                    <?php else: ?>
                                        <p class="mb-0 text-muted"><small>Aucun message</small></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chat Area -->
            <div class="chat-area">
                <?php if ($selected_conv): ?>
                    <!-- Chat Header -->
                    <div class="chat-header p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <img src="/assets/images/avatar-placeholder.svg" class="rounded-circle me-3" width="40"
                                height="40" alt="<?php echo htmlspecialchars($selected_conv['other_user_name']); ?>">
                            <div>
                                <h6 class="mb-0">
                                    <?php echo htmlspecialchars($selected_conv['other_user_name']); ?>
                                </h6>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Area -->
                    <div class="chat-messages">
                        <?php if (empty($messages)): ?>
                            <div class="text-center p-4">
                                <p class="text-muted">Aucun message dans cette conversation</p>
                                <p>Soyez le premier à envoyer un message !</p>
                            </div>
                        <?php else: ?>
                            <?php $current_date = ''; ?>
                            <?php foreach ($messages as $message): ?>
                                <?php
                                $message_date = date('Y-m-d', strtotime($message['created_at']));
                                if ($message_date != $current_date) {
                                    $current_date = $message_date;
                                    $display_date = date('d/m/Y', strtotime($message_date));
                                    if ($display_date == date('d/m/Y')) {
                                        $display_date = "Aujourd'hui";
                                    } elseif ($display_date == date('d/m/Y', strtotime('-1 day'))) {
                                        $display_date = "Hier";
                                    }
                                    ?>
                                    <div class="date-separator text-center my-3">
                                        <span class="badge bg-light text-dark"><?php echo $display_date; ?></span>
                                    </div>
                                <?php } ?>

                                <div
                                    class="message <?php echo ($message['sender_id'] == $_SESSION['user']['id']) ? 'own-message' : ''; ?>">
                                    <?php if ($message['sender_id'] != $_SESSION['user']['id']): ?>
                                        <span class="message-status">
                                            <?php echo htmlspecialchars($message['prenom']); ?>
                                        </span>
                                        <!-- <img src="/assets/images/avatar-placeholder.svg" class="message-avatar"
                                                        alt="<?php echo htmlspecialchars($message['prenom']); ?>"> -->
                                    <?php endif; ?>
                                    <div class="message-bubble">
                                        <div class="message-content">
                                            <p class="mb-1"><?php echo nl2br(htmlspecialchars($message['content'])); ?>
                                            </p>
                                        </div>
                                        <div class="message-info">
                                            <span
                                                class="message-time"><?php echo date('H:i', strtotime($message['created_at'])); ?></span>
                                            <?php if ($message['sender_id'] == $_SESSION['user']['id']): ?>
                                                <span class="message-status">
                                                    <i class="bi bi-check-all"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($message['sender_id'] == $_SESSION['user']['id']): ?>
                                        <span class="message-status">
                                            Vous
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Message Input Form -->
                    <div class="chat-input p-3 border-top">
                        <form method="POST" action="sendMessage">
                            <input type="hidden" name="conversation_id" value="<?php echo $selected_conv['id']; ?>">
                            <input type="hidden" name="receiver_id" value="<?php echo $selected_conv['other_user_id']; ?>">
                            <div class="input-group">
                                <input v-model="newMessage" @keyup.enter="sendMessage" type="text" name="message"
                                    class="form-control" placeholder="Tapez votre message..." required>
                                <div class="invalid-feedback" x-show="errors.message" x-text="errors.message"
                                    style="display: none;">
                                    <?= e($errors['message'] ?? '') ?>
                                </div>
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-send"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Empty Chat State -->
                    <div class="empty-chat d-flex flex-column justify-content-center align-items-center h-100">
                        <div class="empty-icon mb-3">
                            <i class="bi bi-chat-dots fs-1 text-muted"></i>
                        </div>
                        <h5 class="empty-text mb-2">Sélectionnez une conversation</h5>
                        <p class="text-muted mb-4">Choisissez une conversation existante ou démarrez-en une
                            nouvelle</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>



    </div>

</main>