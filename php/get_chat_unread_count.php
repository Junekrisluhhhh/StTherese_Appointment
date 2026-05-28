<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';
ensure_chats_table($conn);

$userId = intval($_SESSION['user']['id'] ?? 0);
$userRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!$userId || !in_array($userRole, ['user', 'staff'], true)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM chats WHERE receiver_id = ? AND is_read = 0');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

echo json_encode(['success' => true, 'unread_count' => intval($count)]);
exit;
