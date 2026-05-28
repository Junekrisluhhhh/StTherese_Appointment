<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || !in_array($sessionRole, ['staff', 'admin'], true)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
$decision = trim(strtolower($_POST['decision'] ?? ''));

if ($id <= 0 || !in_array($decision, ['approved', 'denied'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid appointment review data.']);
    exit;
}

if ($decision === 'approved') {
    $staffReview = 'approved';
    $status = 'approved';
    $approvedValue = 1;
    $paymentStatus = 'pending';
} else {
    $staffReview = 'denied';
    $status = 'denied';
    $approvedValue = 0;
    $paymentStatus = 'Denied';
}

$stmt = $conn->prepare("UPDATE appointments SET staff_review = ?, status = ?, approved = ?, payment_status = ? WHERE id = ? AND is_deleted = 0");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('ssisi', $staffReview, $status, $approvedValue, $paymentStatus, $id);
$success = $stmt->execute();
$stmt->close();

if (!$success) {
    echo json_encode(['success' => false, 'message' => 'Unable to update appointment status.']);
    exit;
}

$userId = 0;
$stmt2 = $conn->prepare("SELECT user_id FROM appointments WHERE id = ? LIMIT 1");
if ($stmt2) {
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $stmt2->bind_result($userId);
    $stmt2->fetch();
    $stmt2->close();
}

if ($userId > 0) {
    $msg = $status === 'approved'
        ? "Your appointment #{$id} has been approved by staff."
        : "Your appointment #{$id} has been denied by staff. Please contact the parish office for next steps.";
    createNotification($conn, $userId, intval($_SESSION['user']['id'] ?? 0), $msg);
}

echo json_encode(['success' => true, 'message' => 'Appointment review saved.', 'status' => $status, 'staff_review' => $staffReview]);
exit;
