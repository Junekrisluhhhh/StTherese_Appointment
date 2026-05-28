<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$debug = [
    'session_exists' => isset($_SESSION),
    'user_exists' => isset($_SESSION['user']),
    'user_id' => isset($_SESSION['user']['id']) ? intval($_SESSION['user']['id']) : null,
    'user_role' => isset($_SESSION['user']['role']) ? strtolower(trim($_SESSION['user']['role'])) : null,
    'post_data' => [
        'appointment_id' => intval($_POST['appointment_id'] ?? 0),
        'amount' => floatval($_POST['amount'] ?? 0),
        'method' => trim($_POST['method'] ?? ''),
        'reference_number' => trim($_POST['reference_number'] ?? '')
    ],
    'server_info' => [
        'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        'php_version' => phpversion(),
        'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB'
    ]
];

echo json_encode($debug, JSON_PRETTY_PRINT);
?>
