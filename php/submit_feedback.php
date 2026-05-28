<?php
session_start();
include 'db.php';
header('Content-Type: application/json; charset=utf-8');

$userId = intval($_SESSION['user']['id'] ?? 0);
$appointmentId = intval($_POST['appointment_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$helpful = trim(strtolower($_POST['helpful'] ?? ''));
$comments = trim($_POST['comments'] ?? '');

if ($userId <= 0 || $appointmentId <= 0 || $rating < 1 || $rating > 5 || !in_array($helpful, ['yes', 'no'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid feedback submission.']);
    exit;
}

$conn->query("CREATE TABLE IF NOT EXISTS feedback (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    helpful ENUM('yes','no') NOT NULL,
    message TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$stmt = $conn->prepare('SELECT id FROM appointments WHERE id = ? AND user_id = ? AND is_deleted = 0 AND survey_submitted = 0 AND (status = "booked" OR approved = 1) LIMIT 1');
$stmt->bind_param('ii', $appointmentId, $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Appointment not eligible for feedback.']);
    exit;
}
$stmt->close();

$stmt = $conn->prepare('INSERT INTO feedback (appointment_id, user_id, rating, helpful, message) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('iiiss', $appointmentId, $userId, $rating, $helpful, $comments);
$success = $stmt->execute();
$stmt->close();

if ($success) {
    $update = $conn->prepare('UPDATE appointments SET survey_submitted = 1 WHERE id = ? LIMIT 1');
    $update->bind_param('i', $appointmentId);
    $update->execute();
    $update->close();
    echo json_encode(['success' => true, 'message' => 'Feedback submitted successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save feedback.']);
}
