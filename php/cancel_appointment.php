<?php
session_start();
include "db.php";

// Only allow logged-in users with role 'user'
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in.']);
        exit;
    }
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$userName = $_SESSION['user']['name'] ?? 'User';
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$idSource = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idSource = intval($_POST['id'] ?? 0);
} elseif (isset($_GET['id'])) {
    $idSource = intval($_GET['id']);
}

if (!$idSource) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid appointment ID.']);
        exit;
    }
    $_SESSION['error'] = "Invalid appointment ID.";
    header("Location: user_dashboard.php");
    exit;
}

$appointment_id = $idSource;

// Verify the appointment belongs to the logged-in user and fetch appointment details
$stmt = $conn->prepare("SELECT id, type, appointment_date, price FROM appointments WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Appointment not found or you do not have permission to cancel it.']);
        exit;
    }
    $_SESSION['error'] = "Appointment not found or you do not have permission to cancel it.";
    header("Location: user_dashboard.php");
    exit;
}

$appt = $result->fetch_assoc();
$stmt->close();

// Mark appointment as cancelled (do not delete)
$stmt = $conn->prepare("UPDATE appointments SET approved = 2, payment_status = 'Cancelled' WHERE id = ?");
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$stmt->close();

// Log the cancellation in appointment history
$action = "Cancelled by user";
$stmt = $conn->prepare("INSERT INTO appointment_history (appointment_id, user_id, action) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $appointment_id, $user_id, $action);
$stmt->execute();
$stmt->close();

// Send notification to all staff/admin members
$appointmentType = htmlspecialchars($appt['type'] ?? 'Unknown');
$appointmentDate = htmlspecialchars(date('F j, Y, g:i A', strtotime($appt['appointment_date'])));
$appointmentPrice = htmlspecialchars(number_format($appt['price'] ?? 0, 2));
$notifMsg = "Appointment #$appointment_id cancelled by user {$userName}. Type: {$appointmentType}, Scheduled: {$appointmentDate}, Fee: ₱{$appointmentPrice}. Any payments made will be forfeited.";

// Insert notification for admin (recipient 0 = broadcast to all staff)
$stmt = $conn->prepare("INSERT INTO notifications (user_id, staff_id, message) VALUES (0, 0, ?)");
$stmt->bind_param("s", $notifMsg);
$stmt->execute();
$stmt->close();

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Appointment cancelled successfully.']);
    exit;
}

$_SESSION['success'] = "Appointment cancelled successfully. Staff has been notified. Any payments made will be forfeited.";
header("Location: user_dashboard.php");
exit;
?>
