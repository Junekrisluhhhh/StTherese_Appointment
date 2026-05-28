<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || !in_array($sessionRole, ['admin', 'staff'], true)) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized action.']);
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid appointment id.']);
    exit;
}

$stmt = $conn->prepare('SELECT a.*, COALESCE(u.fullname, u.email, "Unknown") AS customer_name, u.email AS user_email, u.contact AS user_contact FROM appointments a LEFT JOIN users u ON a.user_id = u.id WHERE a.id = ? LIMIT 1');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$appointment = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$appointment) {
    echo json_encode(['success' => false, 'message' => 'Appointment not found.']);
    exit;
}

$requirements = [];
if (!empty($appointment['requirements'])) {
    $decoded = json_decode($appointment['requirements'], true);
    if (is_array($decoded)) {
        foreach ($decoded as $item) {
            if (is_string($item) && trim($item) !== '') {
                $requirements[] = trim($item);
            }
        }
    } else {
        foreach (array_filter(array_map('trim', explode(',', $appointment['requirements']))) as $item) {
            if ($item !== '') {
                $requirements[] = $item;
            }
        }
    }
}

$requirements = array_values(array_filter(array_map(function ($item) {
    $item = trim($item);
    if ($item === '') {
        return null;
    }
    if (stripos($item, 'uploads/requirements/') !== false) {
        $item = basename($item);
    }
    return $item;
}, $requirements)));

$paid = 0.0;
$txnStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) AS total_paid FROM transactions WHERE appointment_id = ? AND status = 'completed'");
if ($txnStmt) {
    $txnStmt->bind_param('i', $id);
    $txnStmt->execute();
    $txnResult = $txnStmt->get_result();
    if ($txnResult) {
        $paid = floatval($txnResult->fetch_assoc()['total_paid'] ?? 0);
        $txnResult->free();
    }
    $txnStmt->close();
}
$price = floatval($appointment['price'] ?? 0);
$remaining = max(0, $price - $paid);
$currentStatus = strtolower(trim($appointment['status'] ?? ''));
if ($remaining <= 0 && $currentStatus !== 'completed') {
    $completeStmt = $conn->prepare("UPDATE appointments SET status = 'completed', payment_status = 'Complete' WHERE id = ? AND is_deleted = 0");
    if ($completeStmt) {
        $completeStmt->bind_param('i', $id);
        $completeStmt->execute();
        $completeStmt->close();
    }
    $appointment['status'] = 'completed';
    $appointment['payment_status'] = 'Complete';
    $currentStatus = 'completed';
}
$approved = isset($appointment['approved']) ? intval($appointment['approved']) : null;
$statusText = 'PENDING';
if ($appointment['status'] === 'for_payment') {
    $statusText = 'FOR PAYMENT';
} elseif ($appointment['status'] === 'denied') {
    $statusText = 'DENIED';
} elseif ($appointment['status'] === 'completed') {
    $statusText = 'COMPLETED';
} elseif ($approved === 1) {
    $statusText = 'APPROVED';
} elseif ($approved === 0) {
    $statusText = 'DISAPPROVED';
}

$response = [
    'id' => $appointment['id'],
    'customer_name' => $appointment['customer_name'],
    'user_email' => $appointment['user_email'],
    'user_contact' => $appointment['user_contact'],
    'type' => $appointment['type'],
    'reason' => $appointment['reason'] ?? '',
    'appointment_date' => $appointment['appointment_date'] ?? '',
    'approved' => $approved,
    'staff_review' => $appointment['staff_review'] ?? null,
    'status' => $appointment['status'] ?? ($approved === 1 ? 'approved' : ($approved === 0 ? 'denied' : 'pending')),
    'status_text' => $statusText,
    'payment_status' => $appointment['payment_status'] ?? '',
    'price' => $price,
    'paid' => $paid,
    'remaining' => $remaining,
    'requirements' => $requirements,
    'extra_info' => $appointment['extra_info'] ?? '',
    'created_at' => $appointment['created_at'] ?? '',
    'assigned_slot' => $appointment['assigned_slot'] ?? null,
];

echo json_encode(['success' => true, 'appointment' => $response]);
exit;
?>
