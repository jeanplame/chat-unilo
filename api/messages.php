<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$userId = requireAuth();
$contactId = isset($_GET['contact']) ? (int) $_GET['contact'] : 0;

if ($contactId <= 0 || $contactId === $userId) {
    http_response_code(400);
    echo json_encode(['messages' => []]);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, sender_id, receiver_id, body, DATE_FORMAT(created_at, "%H:%i") AS created_at
     FROM messages
     WHERE (sender_id = :uid AND receiver_id = :contact)
        OR (sender_id = :contact AND receiver_id = :uid)
     ORDER BY created_at ASC'
);
$stmt->execute([
    'uid' => $userId,
    'contact' => $contactId,
]);
$messages = $stmt->fetchAll();

$markReadStmt = $pdo->prepare(
    'UPDATE messages
     SET is_read = 1
     WHERE sender_id = :contact AND receiver_id = :uid AND is_read = 0'
);
$markReadStmt->execute([
    'uid' => $userId,
    'contact' => $contactId,
]);

echo json_encode(['messages' => $messages], JSON_UNESCAPED_UNICODE);
