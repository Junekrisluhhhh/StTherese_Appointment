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

$staffId = intval($_GET['staff_id'] ?? 0);
$chatUserId = intval($_GET['user_id'] ?? 0);

if ($userRole === 'user') {
    if ($staffId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing staff id.']);
        exit;
    }
    $roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
    if (!$roleStmt) {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
        exit;
    }
    $roleStmt->bind_param('i', $staffId);
    $roleStmt->execute();
    $receiverRole = strtolower(trim($roleStmt->get_result()->fetch_assoc()['role'] ?? ''));
    $roleStmt->close();
    if ($receiverRole !== 'staff') {
        echo json_encode(['success' => false, 'message' => 'Selected recipient is not a staff member.']);
        exit;
    }
    $participantA = $userId;
    $participantB = $staffId;
} else {
    if ($chatUserId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Missing user id.']);
        exit;
    }
    $roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
    if (!$roleStmt) {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
        exit;
    }
    $roleStmt->bind_param('i', $chatUserId);
    $roleStmt->execute();
    $receiverRole = strtolower(trim($roleStmt->get_result()->fetch_assoc()['role'] ?? ''));
    $roleStmt->close();
    if ($receiverRole !== 'user') {
        echo json_encode(['success' => false, 'message' => 'Selected recipient is not a user.']);
        exit;
    }
    $participantA = $chatUserId;
    $participantB = $userId;
}

$stmt = $conn->prepare(
    'SELECT id, sender_id, receiver_id, message, is_read, created_at FROM chats 
     WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at ASC'
);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('iiii', $participantA, $participantB, $participantB, $participantA);
$stmt->execute();
$result = $stmt->get_result();
$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id' => intval($row['id']),
        'sender_id' => intval($row['sender_id']),
        'receiver_id' => intval($row['receiver_id']),
        'message' => $row['message'],
        'is_read' => intval($row['is_read']),
        'created_at' => $row['created_at'],
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'messages' => $messages]);
exit;
