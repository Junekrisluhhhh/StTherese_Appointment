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

$action = trim($_POST['action'] ?? '');
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid appointment id.']);
    exit;
}

if ($action !== 'delete' && $action !== 'restore') {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    exit;
}

$isDeleted = $action === 'delete' ? 1 : 0;
if ($action === 'delete') {
    $stmt = $conn->prepare('UPDATE appointments SET is_deleted = 1, status = ?, staff_review = ? WHERE id = ?');
    $statusValue = 'deleted';
    $reviewValue = 'Deleted by admin';
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param('ssi', $statusValue, $reviewValue, $id);
} else {
    $stmt = $conn->prepare("UPDATE appointments SET is_deleted = 0, status = CASE WHEN status = 'deleted' THEN 'pending' ELSE status END WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param('i', $id);
}
if ($stmt->execute()) {
    if (function_exists('logAdminAction')) {
        $adminName = $_SESSION['user']['fullname'] ?? $_SESSION['user']['email'] ?? 'Admin';
        $verb = $action === 'delete' ? 'Deleted appointment' : 'Restored appointment';
        logAdminAction($conn, $adminName, $verb, 'Appointment #' . $id);
    }
    echo json_encode(['success' => true, 'message' => ($action === 'delete' ? 'Appointment moved to Trashbin.' : 'Appointment restored.')]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
}
$stmt->close();
exit;
?>
