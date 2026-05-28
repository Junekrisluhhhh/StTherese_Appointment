<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

$userId = intval($_SESSION['user']['id'] ?? 0);
$userRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!$userId || $userRole !== 'user') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$stmt = $conn->prepare("SELECT id, fullname, email FROM users WHERE role = 'staff' ORDER BY fullname ASC");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->execute();
$result = $stmt->get_result();
$staff = [];
while ($row = $result->fetch_assoc()) {
    $staff[] = [
        'id' => intval($row['id']),
        'name' => trim($row['fullname'] ?: $row['email']),
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'staff' => $staff]);
exit;
