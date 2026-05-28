<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
    exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = trim($_POST['role'] ?? '');

if ($fullname === '' || $email === '' || $role === '') {
    echo json_encode(['success' => false, 'message' => 'Full name, email, and role are required.']);
    exit;
}

if (!preg_match("/^[A-Z][a-zA-Z'-]+( [A-Z][a-zA-Z'-]+)+$/", $fullname)) {
    echo json_encode(['success' => false, 'message' => 'Full name must include first and last name, each starting with a capital letter.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

$allowedRoles = ['admin', 'staff'];
if (!in_array($role, $allowedRoles, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user role.']);
    exit;
}

// Generate temporary password if not provided
$tempPassword = $password;
if ($tempPassword === '') {
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
    $tempPassword = substr(str_shuffle(str_repeat($chars, 5)), 0, 10);
} elseif (strlen($tempPassword) < 8 || !preg_match('/[A-Z]/', $tempPassword) || !preg_match('/[a-z]/', $tempPassword) || !preg_match('/[0-9]/', $tempPassword)) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters and include uppercase, lowercase, and numbers.']);
    exit;
}

// Prevent duplicate email accounts.
$check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
if (!$check) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$check->bind_param('s', $email);
$check->execute();
$checkResult = $check->get_result();
if ($checkResult && $checkResult->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'An account with that email already exists.']);
    $check->close();
    exit;
}
$check->close();

$passwordHash = password_hash($tempPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare('INSERT INTO users (fullname, email, contact, password_hash, role) VALUES (?, ?, ?, ?, ?)');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$contact = '';
$stmt->bind_param('sssss', $fullname, $email, $contact, $passwordHash, $role);

if ($stmt->execute()) {
    if (function_exists('logAdminAction')) {
        $adminName = $_SESSION['user']['fullname'] ?? $_SESSION['user']['email'] ?? 'Admin';
        logAdminAction($conn, $adminName, 'Created user account', $email . ' (' . $role . ')');
    }
    echo json_encode(['success' => true, 'message' => 'User account created successfully.', 'temp_password' => $tempPassword]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database insert failed: ' . $stmt->error]);
}
$stmt->close();
$conn->close();
exit;
?>
