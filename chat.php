<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$userId = requireAuth();
$currentUserName = $_SESSION['full_name'] ?? 'Utilisateur';

$usersStmt = $pdo->prepare(
    'SELECT u.id, u.full_name,
        (SELECT m.body FROM messages m
         WHERE (m.sender_id = :uid AND m.receiver_id = u.id)
            OR (m.sender_id = u.id AND m.receiver_id = :uid)
         ORDER BY m.created_at DESC LIMIT 1) AS last_message,
        (SELECT COUNT(*) FROM messages m
         WHERE m.sender_id = u.id AND m.receiver_id = :uid AND m.is_read = 0) AS unread_count
     FROM users u
     WHERE u.id <> :uid
     ORDER BY unread_count DESC, u.full_name ASC'
);
$usersStmt->execute(['uid' => $userId]);
$contacts = $usersStmt->fetchAll();

$selectedContactId = isset($_GET['contact']) ? (int) $_GET['contact'] : 0;
if ($selectedContactId === 0 && $contacts) {
    $selectedContactId = (int) $contacts[0]['id'];
}

$selectedContact = null;
foreach ($contacts as $contact) {
    if ((int) $contact['id'] === $selectedContactId) {
        $selectedContact = $contact;
        break;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chat Unilo - Messagerie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/style.css" rel="stylesheet">
</head>
<body class="chat-page">
<nav class="navbar navbar-expand-lg bg-white border-bottom">
    <div class="container-fluid px-4">
        <span class="navbar-brand fw-bold text-primary">Chat Unilo</span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small">Connecté : <strong><?= sanitize((string) $currentUserName) ?></strong></span>
            <a class="btn btn-sm btn-outline-secondary" href="/logout.php">Déconnexion</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4 px-3 px-md-4">
    <div class="row g-3 chat-layout">
        <aside class="col-lg-4 col-xl-3">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-white border-0 pb-0">
                    <h2 class="h6 mb-0">Conversations</h2>
                </div>
                <div class="list-group list-group-flush conversation-list">
                    <?php if (!$contacts): ?>
                        <div class="p-4 text-muted small">Aucun utilisateur pour le moment. Créez d'autres comptes pour commencer à discuter.</div>
                    <?php endif; ?>

                    <?php foreach ($contacts as $contact): ?>
                        <?php $active = (int) $contact['id'] === $selectedContactId; ?>
                        <a href="/chat.php?contact=<?= (int) $contact['id'] ?>"
                           class="list-group-item list-group-item-action conversation-item <?= $active ? 'active' : '' ?>">
                            <div class="d-flex w-100 justify-content-between align-items-center gap-2">
                                <h6 class="mb-1"><?= sanitize($contact['full_name']) ?></h6>
                                <?php if ((int) $contact['unread_count'] > 0): ?>
                                    <span class="badge rounded-pill text-bg-primary"><?= (int) $contact['unread_count'] ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="mb-0 small text-truncate"><?= sanitize((string) ($contact['last_message'] ?? 'Aucun message')) ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>

        <section class="col-lg-8 col-xl-9">
            <div class="card border-0 shadow-sm chat-card">
                <?php if (!$selectedContact): ?>
                    <div class="card-body d-flex align-items-center justify-content-center text-muted">
                        Sélectionnez un contact pour démarrer une discussion.
                    </div>
                <?php else: ?>
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="h6 mb-0"><?= sanitize($selectedContact['full_name']) ?></h2>
                            <small class="text-muted">Messagerie instantanée</small>
                        </div>
                        <i class="bi bi-chat-dots-fill text-primary"></i>
                    </div>
                    <div class="card-body chat-messages" id="chatMessages"></div>
                    <div class="card-footer bg-white">
                        <form id="messageForm" class="d-flex gap-2">
                            <input type="hidden" name="receiver_id" value="<?= (int) $selectedContactId ?>">
                            <input type="text" name="body" id="messageInput" class="form-control" placeholder="Tapez votre message..." maxlength="1000" required>
                            <button class="btn btn-primary" type="submit">Envoyer</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php if ($selectedContact): ?>
<script>
const receiverId = <?= (int) $selectedContactId ?>;
const messagesContainer = document.getElementById('chatMessages');
const form = document.getElementById('messageForm');
const input = document.getElementById('messageInput');

function renderMessage(message) {
    const isMine = Number(message.sender_id) !== receiverId;
    const wrapper = document.createElement('div');
    wrapper.className = `d-flex ${isMine ? 'justify-content-end' : 'justify-content-start'} mb-2`;

    const bubble = document.createElement('div');
    bubble.className = `message-bubble ${isMine ? 'mine' : 'theirs'}`;
    const text = document.createElement('p');
    text.className = 'mb-1';
    text.textContent = message.body;

    const time = document.createElement('small');
    time.textContent = message.created_at;

    bubble.appendChild(text);
    bubble.appendChild(time);

    wrapper.appendChild(bubble);
    return wrapper;
}

async function fetchMessages(scrollToBottom = false) {
    const response = await fetch(`/api/messages.php?contact=${receiverId}`);
    const data = await response.json();

    messagesContainer.innerHTML = '';

    if (!data.messages.length) {
        messagesContainer.innerHTML = '<p class="text-muted small mb-0">Aucun message pour le moment.</p>';
        return;
    }

    data.messages.forEach((message) => {
        messagesContainer.appendChild(renderMessage(message));
    });

    if (scrollToBottom) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const body = input.value.trim();
    if (!body) {
        return;
    }

    const formData = new FormData(form);

    const response = await fetch('/api/send_message.php', {
        method: 'POST',
        body: formData
    });

    const data = await response.json();

    if (data.success) {
        input.value = '';
        fetchMessages(true);
    }
});

fetchMessages(true);
setInterval(fetchMessages, 3000);
</script>
<?php endif; ?>
</body>
</html>
