<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

include 'db.php';

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || !in_array($sessionRole, ['staff', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Ensure surveys table exists
$conn->query("CREATE TABLE IF NOT EXISTS `surveys` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `appointment_id` INT DEFAULT 0,
    `user_id` INT NOT NULL,
    `service_type` VARCHAR(100) DEFAULT NULL,
    `rating` TINYINT NOT NULL,
    `nps` TINYINT NOT NULL,
    `helpful` ENUM('yes','no') DEFAULT 'no',
    `reasons` TEXT,
    `comments` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$ratingCounts = array_fill(1, 5, 0);
$helpfulYes = 0;
$helpfulNo = 0;
$recentFeedback = [];

$ratingStmt = $conn->prepare("SELECT rating, COUNT(*) AS cnt FROM surveys WHERE rating BETWEEN 1 AND 5 GROUP BY rating");
if ($ratingStmt) {
    $ratingStmt->execute();
    $result = $ratingStmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rating = intval($row['rating']);
        if ($rating >= 1 && $rating <= 5) {
            $ratingCounts[$rating] = intval($row['cnt']);
        }
    }
    $ratingStmt->close();
}

$helpfulStmt = $conn->prepare("SELECT helpful, COUNT(*) AS cnt FROM surveys GROUP BY helpful");
if ($helpfulStmt) {
    $helpfulStmt->execute();
    $result = $helpfulStmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if ($row['helpful'] === 'yes') {
            $helpfulYes = intval($row['cnt']);
        } else {
            $helpfulNo = intval($row['cnt']);
        }
    }
    $helpfulStmt->close();
}

$commentsStmt = $conn->prepare("SELECT appointment_id, service_type, rating, helpful, comments, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') AS created_at FROM surveys ORDER BY created_at DESC LIMIT 10");
if ($commentsStmt) {
    $commentsStmt->execute();
    $result = $commentsStmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recentFeedback[] = [
            'appointment_id' => intval($row['appointment_id']),
            'service_type' => $row['service_type'],
            'rating' => intval($row['rating']),
            'helpful' => $row['helpful'],
            'comments' => trim($row['comments']),
            'created_at' => $row['created_at']
        ];
    }
    $commentsStmt->close();
}

echo json_encode([
    'success' => true,
    'rating_counts' => $ratingCounts,
    'helpful_yes' => $helpfulYes,
    'helpful_no' => $helpfulNo,
    'recent_feedback' => $recentFeedback
]);
