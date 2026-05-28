<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';
ensure_chats_table($conn);

$userId = intval($_SESSION['user']['id'] ?? 0);
$userRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!$userId || $userRole !== 'staff') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$stmt = $conn->prepare(
    "SELECT u.id, COALESCE(NULLIF(u.fullname,''), u.email) AS name,
        SUM(CASE WHEN c.sender_id = u.id AND c.receiver_id = ? AND c.is_read = 0 THEN 1 ELSE 0 END) AS unread_count,
        MAX(c.created_at) AS last_message_at
    FROM chats c
    JOIN users u ON (u.id = c.sender_id AND c.sender_id != ?) OR (u.id = c.receiver_id AND c.receiver_id != ?)
    WHERE u.role = 'user' AND (c.receiver_id = ? OR c.sender_id = ?)
    GROUP BY u.id
    ORDER BY last_message_at DESC"
);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
$stmt->bind_param('iiiii', $userId, $userId, $userId, $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = [
        'id' => intval($row['id']),
        'name' => trim($row['name'] ?: 'Unknown User'),
        'unread_count' => intval($row['unread_count']),
        'last_message_at' => $row['last_message_at'],
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'users' => $users]);
exit;
