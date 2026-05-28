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
$validDecisions = [
    'accepted' => 'accepted',
    'accept' => 'accepted',
    'approved' => 'accepted',
    'approve' => 'accepted',
    'denied' => 'denied',
    'deny' => 'denied',
    'disapproved' => 'denied',
    'disapprove' => 'denied'
];

if ($id <= 0 || !isset($validDecisions[$decision])) {
    echo json_encode(['success' => false, 'message' => 'Invalid transaction action.']);
    exit;
}

$decision = $validDecisions[$decision];

$stmt = $conn->prepare('SELECT appointment_id FROM transactions WHERE id = ? LIMIT 1');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result ? $result->fetch_assoc() : null;
$stmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Transaction not found.']);
    exit;
}

$status = $decision === 'accepted' ? 'accepted' : 'denied';
if ($status === 'accepted') {
    $transactionStatus = 'accepted';
} else {
    $transactionStatus = 'denied';
}
$stmt = $conn->prepare('UPDATE transactions SET status = ? WHERE id = ?');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('si', $transactionStatus, $id);
$success = $stmt->execute();
$stmt->close();

if (!$success) {
    echo json_encode(['success' => false, 'message' => 'Unable to update transaction.']);
    exit;
}

if ($status === 'accepted') {
    $appointmentId = intval($row['appointment_id']);

    $stmt2 = $conn->prepare('SELECT price, user_id FROM appointments WHERE id = ? LIMIT 1');
    $price = 0;
    $userId = 0;
    if ($stmt2) {
        $stmt2->bind_param('i', $appointmentId);
        $stmt2->execute();
        $stmt2->bind_result($price, $userId);
        $stmt2->fetch();
        $stmt2->close();
    }

    $paid = getTransactionSum($conn, $appointmentId);
    $paymentStatus = 'Partial Payment';
    $newStatus = 'booked';
    if ($paid >= floatval($price)) {
        $paymentStatus = 'Complete';
        $newStatus = 'completed';
    }

    $stmt3 = $conn->prepare('UPDATE appointments SET status = ?, payment_status = ?, approved = ?, staff_review = ? WHERE id = ? AND is_deleted = 0');
    if ($stmt3) {
        $approvedValue = 1;
        $staffReview = 'Payment accepted';
        $stmt3->bind_param('sisii', $newStatus, $paymentStatus, $approvedValue, $staffReview, $appointmentId);
        $stmt3->execute();
        $stmt3->close();
    }

    if ($userId > 0) {
        $action = 'Payment accepted by staff';
        $logStmt = $conn->prepare('INSERT INTO appointment_history (appointment_id, user_id, action) VALUES (?, ?, ?)');
        if ($logStmt) {
            $logStmt->bind_param('iis', $appointmentId, $userId, $action);
            $logStmt->execute();
            $logStmt->close();
        }
        createNotification($conn, $userId, intval($_SESSION['user']['id'] ?? 0), "Your payment for appointment #{$appointmentId} has been accepted.");
    }
} else {
    $appointmentId = intval($row['appointment_id']);
    $stmt3 = $conn->prepare('UPDATE appointments SET status = ?, payment_status = ?, approved = ?, staff_review = ? WHERE id = ? AND is_deleted = 0');
    if ($stmt3) {
        $staffReview = 'Payment denied by staff';
        $approvedValue = 0;
        $deniedStatus = 'denied';
        $deniedPaymentStatus = 'Denied';
        $stmt3->bind_param('sisii', $deniedStatus, $deniedPaymentStatus, $approvedValue, $staffReview, $appointmentId);
        $stmt3->execute();
        $stmt3->close();
    }

    if ($row['appointment_id']) {
        $stmt2 = $conn->prepare('SELECT user_id FROM appointments WHERE id = ? LIMIT 1');
        if ($stmt2) {
            $stmt2->bind_param('i', $appointmentId);
            $stmt2->execute();
            $stmt2->bind_result($userId);
            $stmt2->fetch();
            $stmt2->close();
        }
        if ($userId > 0) {
            $action = 'Payment denied by staff';
            $logStmt = $conn->prepare('INSERT INTO appointment_history (appointment_id, user_id, action) VALUES (?, ?, ?)');
            if ($logStmt) {
                $logStmt->bind_param('iis', $appointmentId, $userId, $action);
                $logStmt->execute();
                $logStmt->close();
            }
            createNotification($conn, $userId, intval($_SESSION['user']['id'] ?? 0), "Your payment for appointment #{$appointmentId} has been denied. Please contact the parish office.");
        }
    }
    $stmt = $conn->prepare('UPDATE transactions SET status = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
        $stmt->close();
    }
}

echo json_encode(['success' => true, 'message' => 'Transaction updated.', 'status' => $status]);
exit;
