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

if ($userRole === 'user') {
    $staffId = intval($_POST['staff_id'] ?? 0);
    if ($staffId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing staff id.']);
        exit;
    }
    $stmt = $conn->prepare('UPDATE chats SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?');
    $stmt->bind_param('ii', $staffId, $userId);
} else {
    $chatUserId = intval($_POST['user_id'] ?? 0);
    if ($chatUserId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing user id.']);
        exit;
    }
    $stmt = $conn->prepare('UPDATE chats SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?');
    $stmt->bind_param('ii', $chatUserId, $userId);
}

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$success = $stmt->execute();
$stmt->close();

echo json_encode(['success' => (bool)$success]);
exit;
