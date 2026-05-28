<?php
include 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$current_password = trim($_POST['current_password'] ?? '');
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

if (!$user_id || !$current_password || !$new_password || !$confirm_password) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'New password and confirmation do not match.']);
    exit;
}

$stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($dbPasswordHash);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}
$stmt->close();

if (!password_verify($current_password, $dbPasswordHash)) {
    echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
    exit;
}

$newHash = password_hash($new_password, PASSWORD_DEFAULT);
$update = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
$update->bind_param('si', $newHash, $user_id);
if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not update password.']);
}
$update->close();
$conn->close();
