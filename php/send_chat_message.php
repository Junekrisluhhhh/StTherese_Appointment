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

$receiverId = intval($_POST['receiver_id'] ?? $_POST['receiverId'] ?? 0);
$message = trim($_POST['message'] ?? $_POST['msg'] ?? '');
if ($receiverId <= 0 || $message === '') {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid message and recipient.']);
    exit;
}

$roleStmt = $conn->prepare('SELECT role FROM users WHERE id = ?');
if (!$roleStmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: unable to prepare role lookup.']);
    exit;
}
$roleStmt->bind_param('i', $receiverId);
$roleStmt->execute();
$receiverResult = $roleStmt->get_result();
$receiverRole = strtolower(trim($receiverResult->fetch_assoc()['role'] ?? ''));
$roleStmt->close();
if ($receiverRole === '') {
    echo json_encode(['success' => false, 'message' => 'Selected recipient does not exist.']);
    exit;
}

if ($userRole === 'user' && $receiverRole !== 'staff') {
    echo json_encode(['success' => false, 'message' => 'Users may only send messages to staff.']);
    exit;
}

if ($userRole === 'staff' && $receiverRole !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Staff may only send messages to users.']);
    exit;
}

$stmt = $conn->prepare('INSERT INTO chats (sender_id, receiver_id, message) VALUES (?, ?, ?)');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('iis', $userId, $receiverId, $message);
$success = $stmt->execute();
$errorMessage = $success ? '' : $stmt->error;
$stmt->close();

echo json_encode(['success' => (bool)$success, 'message' => $success ? 'Message sent.' : 'Failed to send message. ' . $errorMessage]);
exit;
