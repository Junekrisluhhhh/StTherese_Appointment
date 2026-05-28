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
$unreadOnly = isset($_GET['count_only']) && intval($_GET['count_only']) === 1;

ensure_notifications_table($conn);

if ($unreadOnly) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
        exit;
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($unreadCount);
    $stmt->fetch();
    $stmt->close();

    echo json_encode(['success' => true, 'unread_count' => intval($unreadCount)]);
    exit;
}

$stmt = $conn->prepare('SELECT id, staff_id, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();

echo json_encode(['success' => true, 'notifications' => $notifications]);
exit;
