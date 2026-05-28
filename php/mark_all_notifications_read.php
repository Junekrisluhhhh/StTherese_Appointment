<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || $sessionRole !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
    exit;
}

$userId = intval($_SESSION['user']['id']);
ensure_notifications_table($conn);
$stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('i', $userId);
$success = $stmt->execute();
$stmt->close();

echo json_encode(['success' => (bool)$success]);
exit;
