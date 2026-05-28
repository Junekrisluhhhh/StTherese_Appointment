<?php
include_once 'db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Action for Staff to Approve/Deny Appointment
    if ($action === 'staff_review') {
        $id = intval($_POST['id']);
        $review = $_POST['review']; // 'approved' or 'denied'
        $status = ($review === 'approved') ? 'for_payment' : 'denied';

        $stmt = $conn->prepare("UPDATE appointments SET staff_review = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssi", $review, $status, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
        exit;
    }

    // Action for Staff to Accept/Deny Payment
    if ($action === 'validate_transaction') {
        $txnId = intval($_POST['transaction_id']);
        $validation = $_POST['validation']; // 'accepted' or 'denied'
        
        $conn->begin_transaction();
        try {
            // Update Transaction Status
            $stmt = $conn->prepare("UPDATE transactions SET payment_status = ? WHERE id = ?");
            $stmt->bind_param("si", $validation, $txnId);
            $stmt->execute();

            // If payment is accepted, mark appointment as completed
            if ($validation === 'accepted') {
                $stmt2 = $conn->prepare("UPDATE appointments SET status = 'completed' WHERE id = (SELECT appointment_id FROM transactions WHERE id = ?)");
                $stmt2->bind_param("i", $txnId);
                $stmt2->execute();
            }

            $conn->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}
