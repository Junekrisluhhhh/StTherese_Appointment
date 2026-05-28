<?php
session_start();
header('Content-Type: application/json');

include 'db.php';

if (!isset($_SESSION['user']['id']) || empty($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = intval($_SESSION['user']['id']);

// Ensure the table exists
$conn->query("CREATE TABLE IF NOT EXISTS `appointments` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `type` VARCHAR(191) NOT NULL,
        `reason` TEXT DEFAULT NULL,
        `appointment_date` DATETIME DEFAULT NULL,
        `assigned_slot` INT DEFAULT NULL,
        `extra_info` TEXT DEFAULT NULL,
        `requirements` TEXT DEFAULT NULL,
        `price` DECIMAL(10,2) DEFAULT 0.00,
        `approved` TINYINT(2) DEFAULT NULL,
        `is_deleted` TINYINT(1) DEFAULT 0,
        `payment_status` VARCHAR(50) DEFAULT 'pending',
        `payment_reference` VARCHAR(191) DEFAULT NULL,
        `survey_submitted` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$appointments = [];
$stmt = $conn->prepare("SELECT id, type, reason, appointment_date, status, approved, price, payment_status, requirements, survey_submitted, created_at FROM appointments WHERE user_id = ? AND is_deleted = 0 ORDER BY appointment_date ASC");
$stmt->bind_param("i", $userId);
if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['paid'] = function_exists('getTransactionSum') ? floatval(getTransactionSum($conn, intval($row['id']))) : 0.0;
        $row['remaining'] = max(0.0, floatval($row['price']) - $row['paid']);
        $currentStatus = strtolower(trim($row['status'] ?? ''));
        if ($row['remaining'] <= 0 && $currentStatus !== 'completed') {
            $updateStmt = $conn->prepare("UPDATE appointments SET status = 'completed', payment_status = 'Complete' WHERE id = ? AND is_deleted = 0");
            if ($updateStmt) {
                $updateStmt->bind_param('i', $row['id']);
                $updateStmt->execute();
                $updateStmt->close();
            }
            $row['status'] = 'completed';
        }
        $pendingTxStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM transactions WHERE appointment_id = ? AND status = 'pending'");
        if ($pendingTxStmt) {
            $pendingTxStmt->bind_param('i', $row['id']);
            $pendingTxStmt->execute();
            $pendingTxResult = $pendingTxStmt->get_result();
            $pendingCountRow = $pendingTxResult ? $pendingTxResult->fetch_assoc() : null;
            $row['pending_payment_count'] = intval($pendingCountRow['cnt'] ?? 0);
            $pendingTxStmt->close();
        } else {
            $row['pending_payment_count'] = 0;
        }
        $appointments[] = $row;
    }
}
$stmt->close();

usort($appointments, function ($a, $b) {
    $aCompleted = strtolower(trim($a['status'] ?? '')) === 'completed' ? 1 : 0;
    $bCompleted = strtolower(trim($b['status'] ?? '')) === 'completed' ? 1 : 0;
    if ($aCompleted !== $bCompleted) {
        return $aCompleted - $bCompleted;
    }
    return strtotime($a['appointment_date'] ?? '') <=> strtotime($b['appointment_date'] ?? '');
});

echo json_encode(['success' => true, 'data' => $appointments]);
