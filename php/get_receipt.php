<?php
session_start();
include 'db.php';

$userId = intval($_SESSION['user']['id'] ?? 0);
$appointmentId = intval($_GET['id'] ?? 0);

if ($userId <= 0 || $appointmentId <= 0) {
    echo '<p>Invalid receipt request.</p>';
    exit;
}

$stmt = $conn->prepare("SELECT a.*, u.fullname, u.email FROM appointments a LEFT JOIN users u ON a.user_id = u.id WHERE a.id = ? AND a.is_deleted = 0 LIMIT 1");
$stmt->bind_param('i', $appointmentId);
$stmt->execute();
$result = $stmt->get_result();
$appointment = $result->fetch_assoc();
$stmt->close();

if (!$appointment || intval($appointment['user_id']) !== $userId) {
    echo '<p>Receipt not found or access denied.</p>';
    exit;
}

$stmt = $conn->prepare("SELECT method, reference, amount, status, created_at FROM transactions WHERE appointment_id = ? ORDER BY created_at DESC");
$stmt->bind_param('i', $appointmentId);
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalPaid = 0;
foreach ($transactions as $tx) {
    $totalPaid += floatval($tx['amount']);
}
?>
<div style="font-family: Arial, sans-serif; color: #222;">
    <div style="text-align: center; margin-bottom: 24px;">
        <h2 style="margin: 0; color: #1a4a72;">ST. THERESE PARISH</h2>
        <p style="margin: 6px 0 0; color: #555;">Appointment Receipt</p>
    </div>
    <div style="border: 1px solid #ddd; border-radius: 12px; padding: 18px; margin-bottom: 18px;">
        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div><strong>Appointment ID:</strong> <?= htmlspecialchars($appointment['id']) ?></div>
            <div><strong>Date:</strong> <?= htmlspecialchars(date('F j, Y', strtotime($appointment['appointment_date']))) ?></div>
            <div><strong>Time:</strong> <?= htmlspecialchars(date('g:i A', strtotime($appointment['appointment_date']))) ?></div>
        </div>
        <div style="margin-top: 12px;">
            <div><strong>Service:</strong> <?= htmlspecialchars($appointment['type'] ?? $appointment['service'] ?? 'N/A') ?></div>
            <div><strong>Customer:</strong> <?= htmlspecialchars($appointment['fullname'] ?: $appointment['email']) ?></div>
            <div><strong>Status:</strong> <?= htmlspecialchars(ucfirst($appointment['status'] ?? '')) ?></div>
        </div>
    </div>
    <div style="border: 1px solid #ddd; border-radius: 12px; padding: 18px;">
        <h3 style="margin-top: 0; color: #1a4a72;">Payment Details</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f7f9fc; text-align: left;">
                    <th style="padding: 10px; border: 1px solid #e3e8ef;">Method</th>
                    <th style="padding: 10px; border: 1px solid #e3e8ef;">Reference</th>
                    <th style="padding: 10px; border: 1px solid #e3e8ef; text-align: right;">Amount</th>
                    <th style="padding: 10px; border: 1px solid #e3e8ef;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                <tr>
                    <td style="padding: 10px; border: 1px solid #e3e8ef;"><?= htmlspecialchars($tx['method']) ?></td>
                    <td style="padding: 10px; border: 1px solid #e3e8ef;"><?= htmlspecialchars($tx['reference']) ?></td>
                    <td style="padding: 10px; border: 1px solid #e3e8ef; text-align: right;">₱<?= number_format(floatval($tx['amount']), 2) ?></td>
                    <td style="padding: 10px; border: 1px solid #e3e8ef;"><?= htmlspecialchars(ucfirst($tx['status'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background: #f7f9fc; font-weight: 700;">
                    <td colspan="2" style="padding: 10px; border: 1px solid #e3e8ef;">Total Paid</td>
                    <td style="padding: 10px; border: 1px solid #e3e8ef; text-align: right;">₱<?= number_format($totalPaid, 2) ?></td>
                    <td style="padding: 10px; border: 1px solid #e3e8ef;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
