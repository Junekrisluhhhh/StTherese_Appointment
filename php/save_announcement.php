<?php
header('Content-Type: application/json');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

include_once __DIR__ . '/db.php';

$title = trim($_POST['title'] ?? '');
$message = trim($_POST['message'] ?? '');
$start = trim($_POST['start'] ?? '');
$end = trim($_POST['end'] ?? '');
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if (!$title || !$message || !$start || !$end) {
    echo json_encode(['success' => false, 'message' => 'All announcement fields are required.']);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE announcements SET title = ?, message = ?, start_date = ?, end_date = ?, status = ? WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
        exit;
    }
    $status = 'Active';
    $stmt->bind_param('sssssi', $title, $message, $start, $end, $status, $id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        if (function_exists('logAdminAction') && isset($_SESSION['user'])) {
            $adminName = $_SESSION['user']['fullname'] ?? $_SESSION['user']['email'] ?? 'Admin';
            logAdminAction($conn, $adminName, 'Updated announcement', $title);
        }
        echo json_encode(['success' => true, 'message' => 'Announcement updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $conn->error]);
    }
    exit;
}

$stmt = $conn->prepare("INSERT INTO announcements (title, message, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}
$status = 'Active';
$stmt->bind_param('sssss', $title, $message, $start, $end, $status);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    if (function_exists('logAdminAction') && isset($_SESSION['user'])) {
        $adminName = $_SESSION['user']['fullname'] ?? $_SESSION['user']['email'] ?? 'Admin';
        logAdminAction($conn, $adminName, 'Created announcement', $title);
    }
    echo json_encode(['success' => true, 'message' => 'Announcement saved successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Insert failed: ' . $conn->error]);
}
