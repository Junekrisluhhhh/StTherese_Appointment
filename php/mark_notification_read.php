<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || $sessionRole !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
    exit;
}

$notificationId = intval($_POST['notification_id'] ?? 0);
$userId = intval($_SESSION['user']['id']);
if ($notificationId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid notification ID.']);
    exit;
}

ensure_notifications_table($conn);
$stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('ii', $notificationId, $userId);
$success = $stmt->execute();
$stmt->close();

echo json_encode(['success' => (bool)$success]);
exit;
