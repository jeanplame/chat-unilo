<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$userId = requireAuth();
$receiverId = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : 0;
$body = trim($_POST['body'] ?? '');

if ($receiverId <= 0 || $receiverId === $userId || $body === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit;
}

$receiverCheck = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
$receiverCheck->execute(['id' => $receiverId]);

if (!$receiverCheck->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Destinataire introuvable.']);
    exit;
}

$stmt = $pdo->prepare(
    'INSERT INTO messages (sender_id, receiver_id, body) VALUES (:sender_id, :receiver_id, :body)'
);
$stmt->execute([
    'sender_id' => $userId,
    'receiver_id' => $receiverId,
    'body' => $body,
]);

echo json_encode(['success' => true]);
