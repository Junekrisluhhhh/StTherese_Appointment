<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php'; // Your database connection file

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

if (!isset($_POST['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing user id.'
    ]);
    exit;
}

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized action.'
    ]);
    exit;
}

$userId = intval($_POST['user_id']);
    
    // 1. Generate a random temporary password
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
    $tempPassword = substr(str_shuffle(str_repeat($chars, 5)), 0, 10);
    
    // 2. Hash the password for the database
    $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);

    // 3. Update the database
    $sql = "UPDATE users SET password_hash = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode([
            'success' => false,
            'message' => 'Database prepare failed: ' . $conn->error
        ]);
        exit;
    }
    $stmt->bind_param("si", $hashedPassword, $userId);

    if ($stmt->execute()) {
        if (function_exists('logAdminAction')) {
            $adminName = $_SESSION['user']['fullname'] ?? $_SESSION['user']['email'] ?? 'Admin';
            $userEmail = '';
            $emailStmt = $conn->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
            if ($emailStmt) {
                $emailStmt->bind_param('i', $userId);
                $emailStmt->execute();
                $emailStmt->bind_result($userEmail);
                $emailStmt->fetch();
                $emailStmt->close();
            }
            logAdminAction($conn, $adminName, 'Reset password', 'User ID ' . $userId . ($userEmail ? ' (' . $userEmail . ')' : ''));
        }
        echo json_encode([
            'success' => true,
            'temp_password' => $tempPassword
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Database update failed: ' . $stmt->error
        ]);
    }
    $stmt->close();
    exit;
?>
