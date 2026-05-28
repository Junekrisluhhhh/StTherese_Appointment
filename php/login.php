<?php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $_SESSION['login_error'] = 'Email and password are required.';
        header('Location: index.php');
        exit;
    }

    $stmt = $conn->prepare('SELECT id, fullname, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $_SESSION['login_error'] = 'Invalid credentials.';
        header('Location: index.php');
        exit;
    }

    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['fullname'] ?? $user['email'],
        'email' => $user['email'],
        'role' => $user['role'] ?? 'user',
        'fullname' => $user['fullname'] ?? $user['email'],
    ];

    if ($user['role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } elseif ($user['role'] === 'staff') {
        header('Location: staff_dashboard.php');
    } else {
        header('Location: user_dashboard.php');
    }
    exit;
}

// In case someone hits this file directly with GET
header('Location: index.php');
exit;
