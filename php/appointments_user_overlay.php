<?php
// Appointments overlay for user dashboard
if (!isset($conn)) {
    include_once __DIR__ . '/db.php';
}

$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
if ($rootUrl === '' || $rootUrl === '/') {
    $rootUrl = '';
}
$imageUrl = $rootUrl . '/image';

$userId = intval($_SESSION['user']['id'] ?? 0);
if (isset($_GET['action']) && $_GET['action'] == 'get_history') {
    $historyRes = $conn->query("SELECT h.*, a.type AS appointment_type, a.appointment_date, a.price FROM appointment_history h LEFT JOIN appointments a ON h.appointment_id = a.id WHERE h.user_id = $userId ORDER BY h.action_date DESC LIMIT 20");
    $historyItems = [];
    if ($historyRes) {
        while ($row = $historyRes->fetch_assoc()) {
            $historyItems[] = $row;
        }
        $historyRes->free();
    }
    header('Content-Type: application/json');
    echo json_encode($historyItems);
    exit;
}

$res = $conn->query("SELECT * FROM appointments WHERE user_id = $userId ORDER BY appointment_date ASC");
$historyRes = $conn->query("SELECT h.*, a.type AS appointment_type, a.appointment_date, a.price FROM appointment_history h LEFT JOIN appointments a ON h.appointment_id = a.id WHERE h.user_id = $userId ORDER BY h.action_date DESC LIMIT 20");

$appointments = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $pendingTxRes = $conn->query("SELECT COUNT(*) AS cnt FROM transactions WHERE appointment_id = " . intval($row['id']) . " AND status = 'pending'");
        $row['pending_payment_count'] = 0;
        if ($pendingTxRes) {
            $row['pending_payment_count'] = intval($pendingTxRes->fetch_assoc()['cnt'] ?? 0);
            $pendingTxRes->free();
        }

        $row['paid'] = function_exists('getTransactionSum') ? floatval(getTransactionSum($conn, intval($row['id']))) : 0.0;
        $row['remaining'] = max(0.0, floatval($row['price']) - $row['paid']);
        $currentStatus = strtolower(trim($row['status'] ?? ''));
        if ($row['remaining'] <= 0 && $currentStatus !== 'completed') {
            $completeStmt = $conn->prepare("UPDATE appointments SET status = 'completed', payment_status = 'Complete' WHERE id = ? AND is_deleted = 0");
            if ($completeStmt) {
                $completeStmt->bind_param('i', $row['id']);
                $completeStmt->execute();
                $completeStmt->close();
            }
            $row['status'] = 'completed';
            $row['payment_status'] = 'Complete';
        }

        $appointments[] = $row;
    }
    $res->free();
}

usort($appointments, function ($a, $b) {
    $aCompleted = strtolower(trim($a['status'] ?? '')) === 'completed' ? 1 : 0;
    $bCompleted = strtolower(trim($b['status'] ?? '')) === 'completed' ? 1 : 0;
    if ($aCompleted !== $bCompleted) {
        return $aCompleted - $bCompleted;
    }
    return strtotime($a['appointment_date'] ?? '') <=> strtotime($b['appointment_date'] ?? '');
});

$paymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0')) === 1;

$historyItems = [];
if ($historyRes) {
    while ($row = $historyRes->fetch_assoc()) {
        $historyItems[] = $row;
    }
    $historyRes->free();
}
?>

<script>
window.__initialAppointments = <?= json_encode($appointments) ?>;
window.__initialAppointmentHistory = <?= json_encode($historyItems) ?>;
</script>

<style>

      /* Specific background for appointments overlay */
        #appointments-overlay .form-content {
            background-image: url('<?php echo $imageUrl; ?>/loginn.png');
        }
    /* Larger appointment overlay and content for better readability */
    #appointments-overlay .form-content {
        position: relative;
        width: 95%;
        max-width: 1300px;
        min-height: 80vh;
        padding: 25px;
    }

    #appointments-overlay .btn-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 40px;
        height: 40px;
        line-height: 40px;
        text-align: center;
        border: none;
        background: rgba(255,255,255,0.9);
        color: #111;
        border-radius: 50%;
        font-size: 1.3rem;
        cursor: pointer;
        z-index: 20;
        box-shadow: 0 2px 10px rgba(0,0,0,0.12);
    }

    #appointments-overlay .btn-close:hover {
        background: rgba(255,255,255,1);
    }

    #appointments-overlay .tab-buttons button {
        font-size: 1.1rem;
        padding: 12px 22px;
    }

    #appointments-overlay #appointment-section h1,
    #appointments-overlay #history-section h1 {
        font-size: 2.5rem;
    }

    #appointments-overlay .appointment-row,
    #appointments-overlay .appt-left {
        font-size: 1.05rem;
    }

    #appointments-overlay .appointment-row { max-width: 1040px; margin: 0 auto 15px; }
    /* Action Menu Styling */
.appt-actions {
    position: relative;
    display: inline-block;
}

.menu-dots {
    cursor: pointer;
    font-size: 1.5rem;
    padding: 5px 10px;
    color: #888;
}

.actions-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 100%;
    background: white;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border-radius: 6px;
    z-index: 100;
    min-width: 120px;
    border: 1px solid #ddd;
}

.actions-dropdown.show {
    display: block;
}

.actions-dropdown a, .actions-dropdown button {
    display: block;
    width: 100%;
    padding: 10px 15px;
    text-align: left;
    text-decoration: none;
    color: #333;
    font-size: 0.9rem;
    border: none;
    background: none;
    cursor: pointer;
}

.actions-dropdown a:hover, .actions-dropdown button:hover {
    background-color: #f5f5f5;
}

.text-danger { color: #d9534f !important; }

/* Appointment detail modal */
#appointment-detail-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.55);
    z-index: 6000;
    justify-content: center;
    align-items: center;
    padding: 16px;
}

#appointment-detail-overlay.active {
    display: flex;
}

.appointment-detail-card {
    width: 100%;
    max-width: 760px;
    border: 1px solid rgba(0,0,0,0.12);
}

.appointment-detail-card .detail-header {
    border-bottom: 1px solid #e5e5e5;
}

.appointment-detail-card .detail-body {
    min-height: 240px;
    font-size: 0.95rem;
}

.appointment-detail-card .detail-body div {
    margin-bottom: 8px;
}

.appointment-detail-card .detail-footer button {
    min-width: 100px;
}

#detail-status-badge {
    margin-left: auto;
    font-size: 0.8rem;
    padding: 6px 14px;
}

#detail-files a {
    text-decoration: none;
    border-bottom: 1px solid #c2c2c2;
}


.appointment-detail-card {
    background: #fff;
    border-radius: 12px;
    width: 92%;
    max-width: 760px;
    max-height: 85vh;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 12px 28px rgba(0,0,0,0.3);
}

.appointment-detail-card .detail-header,
.appointment-detail-card .detail-footer {
    padding: 12px 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    align-items: center;
}

.appointment-detail-card .detail-header {
    justify-content: space-between;
    gap: 12px;
}

.appointment-detail-card .detail-body {
    padding: 18px 20px;
    overflow-y: auto;
    flex: 1;
}

.appointment-detail-card .detail-header h2 {
    margin: 0;
    font-size: 1.35rem;
}

.status-badge-detail {
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 999px;
    font-size: 0.8rem;
    text-transform: uppercase;
    color: #fff;
}

.status-badge-detail.proceed { background: #28a745; }
.status-badge-detail.denied { background: #d9534f; }
.status-badge-detail.pending { background: #ffc107; color: #222; }

.appointment-detail-card .detail-footer {
    border-top: 1px solid #eee;
    justify-content: flex-start;
    gap: 8px;
}

.appointment-detail-card .detail-footer button {
    min-width: 110px;
    padding: 10px 14px;
    border: none;
    border-radius: 6px;
    font-weight: 700;
    cursor: pointer;
}

.btn-detail-edit {
    background: #0084ff;
    color: #fff;
}

.btn-detail-cancel {
    background: #f05f5f;
    color: #fff;
}

.btn-detail-close {
    border: none;
    background: transparent;
    font-size: 1.5rem;
    cursor: pointer;
}
</style>

<div class="overlay-container" id="appointments-overlay">
    <div class="form-content">
        <span class="btn-close" onclick="hideOverlays()">&times;</span>
        <div class="tab-buttons">
            <button id="appointment-tab" class="tab-button active" data-tab="appointment" onclick="activateAppointmentTab('appointment')">Appointments</button>
            <button id="history-tab" class="tab-button" data-tab="history" onclick="activateAppointmentTab('history')">History</button>
        </div>
        <div class="tab-content-wrapper">
            <div id="appointment-section" class="tab-content active">
                <h1>YOUR APPOINTMENTS</h1>
                <div class="divider"></div>
                <?php if (empty($appointments)): ?>
                    <p style="color: #666;">No appointments found. Click the "BOOK NOW" button to schedule an appointment.</p>
                <?php else: ?>
                    <ul style="list-style: none; padding: 0;">
                    <?php foreach ($appointments as $row): ?>
                        <?php
                        // Auto reject stale pending or payment reservations older than 24h with no submitted transaction
                        $created = isset($row['created_at']) ? strtotime($row['created_at']) : time();
                        $txCount = 0;
                        $transactionTableCheck = $conn->query("SHOW TABLES LIKE 'transactions'");
                        if ($transactionTableCheck && $transactionTableCheck->num_rows > 0) {
                            $pendingTrans = $conn->query("SELECT COUNT(*) AS cnt FROM transactions WHERE appointment_id = " . intval($row['id']) . " AND status != 'denied'");
                            if ($pendingTrans) {
                                $txCount = intval($pendingTrans->fetch_assoc()['cnt'] ?? 0);
                            }
                        }

                        $totalPrice = floatval($row['price'] ?? 0);
                        $actualPaid = 0;
                        $acceptedPaymentCount = 0;
                        if ($transactionTableCheck && $transactionTableCheck->num_rows > 0) {
                            $paidRes = $conn->query("SELECT SUM(amount) AS paid FROM transactions WHERE appointment_id = " . intval($row['id']) . " AND status IN ('accepted','completed')");
                            $actualPaid = floatval($paidRes ? ($paidRes->fetch_assoc()['paid'] ?? 0) : 0);

                            $acceptedRes = $conn->query("SELECT COUNT(*) AS cnt FROM transactions WHERE appointment_id = " . intval($row['id']) . " AND status IN ('accepted','completed')");
                            $acceptedPaymentCount = $acceptedRes ? intval($acceptedRes->fetch_assoc()['cnt'] ?? 0) : 0;
                        }

                        if ((in_array($row['status'], ['pending', 'for_payment'], true) || (intval($row['approved']) === 1 && !$paymentEnabled && $totalPrice > 0 && $actualPaid === 0)) && (time() - $created) > 24 * 3600 && $txCount === 0) {
                            $stmt = $conn->prepare("UPDATE appointments SET status = ?, staff_review = ?, approved = ?, payment_status = ? WHERE id = ? AND is_deleted = 0");
                            if ($stmt) {
                                $deniedStatus = 'denied';
                                $staffReview = 'Auto denied (payment overdue)';
                                $approvedValue = 0;
                                $paymentStatus = 'Incomplete';
                                $stmt->bind_param("ssisi", $deniedStatus, $staffReview, $approvedValue, $paymentStatus, $row['id']);
                                $stmt->execute();
                                $stmt->close();
                            }
                            $row['status'] = 'denied';
                            $row['staff_review'] = 'Auto denied (payment overdue)';
                            $row['approved'] = 0;
                            $row['payment_status'] = 'Incomplete';
                        }

                        $approvalStatus = $row['approved'];
                        $rowStatus = strtolower(trim($row['status'] ?? ''));
                        $remaining = $totalPrice - $actualPaid;
                        $calculatedPaymentStatus = 'Not Paid';
                        if ($actualPaid >= $totalPrice) {
                            $calculatedPaymentStatus = 'Full Paid';
                        } elseif ($actualPaid > 0) {
                            $calculatedPaymentStatus = 'Partial Payment';
                        }
                        $isBooked = $rowStatus === 'booked'
                            || intval($acceptedPaymentCount) > 0
                            || $actualPaid >= $totalPrice
                            || stripos(strval($row['payment_status'] ?? ''), 'complete') !== false;
                        ?>
                        <li class="appointment-item" data-appt-id="<?= intval($row['id']) ?>" onclick="showAppointmentDetails(<?= intval($row['id']) ?>)" style="cursor:pointer; background-color: #f9f9f9; margin-bottom: 15px; padding: 15px; border-radius: 8px; border-left: 4px solid #8b6b4a; display: flex; justify-content: space-between; align-items: center; gap: 15px;<?php if ($rowStatus === 'denied') echo ' border-color: #d9534f; background-color: #ffe9e9;'; ?>">
                            <div class="appt-left" style="flex: 1; min-width: 0;">
                                <div class="appt-info" style="font-weight: bold; color: #333; margin-bottom: 8px;">
                                    <?php echo htmlspecialchars($row['type'] ?? $row['service'] ?? 'Service'); ?> -
                                    <?php $apptDate = $row['appointment_date'] ?? ''; echo $apptDate ? date("F j, Y, g:i A", strtotime($apptDate)) : 'TBA'; ?>
                                </div>

                                <div class="appt-status" style="margin-bottom: 10px;">
                                    <?php if ($rowStatus === 'denied'): ?>
                                        <span class="badge badge-denied">Denied</span>
                                    <?php elseif ($rowStatus === 'completed'): ?>
                                        <span class="badge badge-approved">Completed</span>
                                    <?php elseif ($isBooked): ?>
                                        <span class="badge badge-approved">Booked Successfully</span>
                                    <?php elseif ($rowStatus === 'for_payment'): ?>
                                        <span class="badge badge-approved">For Payment</span>
                                    <?php elseif ($approvalStatus === null): ?>
                                        <span class="badge badge-pending">Pending Review</span>
                                    <?php elseif ($approvalStatus == 1): ?>
                                        <span class="badge badge-approved">Approved</span>
                                    <?php elseif ($approvalStatus == 2): ?>
                                        <span class="badge badge-cancelled">Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge badge-denied">Rejected</span>
                                    <?php endif; ?>

                                    <?php if ($calculatedPaymentStatus === 'Partial Payment'): ?>
                                        <span class="badge badge-approved">Partial Payment</span>
                                    <?php elseif ($calculatedPaymentStatus === 'Full Paid'): ?>
                                        <span class="badge badge-approved">Payment Complete</span>
                                    <?php elseif ($rowStatus === 'for_payment'): ?>
                                        <span class="badge badge-pending">Waiting Payment</span>
                                    <?php else: ?>
                                        <span class="badge badge-not-paid">Unpaid</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($isBooked): ?>
                                    <div class="booked-actions" style="font-size: 0.85em; margin-top: 5px; padding-top: 10px; border-top: 1px solid #ddd; display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                                        <div style="color: #28a745; font-weight:700; margin-right: 10px;">✓ Appointment Booked Successfully</div>
                                        <button type="button" class="view-receipt-btn" data-appt-id="<?= intval($row['id']) ?>" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); viewReceipt(<?= intval($row['id']) ?>)">📄 View Receipt</button>
                                        <button type="button" class="give-feedback-btn" data-appt-id="<?= intval($row['id']) ?>" style="font-size: 0.9em; background:#28a745; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); giveFeedback(<?= intval($row['id']) ?>)">⭐ Give Feedback</button>
                                    </div>
                                <?php elseif ($rowStatus === 'for_payment'): ?>
                                    <div class="payment-amounts" style="font-size: 0.85em; margin-top: 5px; padding-top: 10px; border-top: 1px solid #ddd;">
                                        <div style="color: #d9534f; margin-bottom: 8px;">Remaining: ₱<?= number_format($remaining, 2) ?></div>
                                        <?php if ($paymentEnabled): ?>
                                    <?php if (intval($row['pending_payment_count'] ?? 0) > 0): ?>
                                        <button type="button" class="pay-online-btn" disabled onclick="event.stopPropagation();" style="font-size: 0.9em; background:#999; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:not-allowed;">For Verifying</button>
                                    <?php else: ?>
                                        <button type="button" class="pay-online-btn" data-appt-id="<?= intval($row['id']) ?>" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openPaymentModal(this, <?= intval($row['id']) ?>, <?= number_format($remaining, 2, '.', '') ?>, <?= number_format(floatval($row['price']), 2, '.', '') ?>)">💳 Pay</button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="font-weight: 900; color: #d9534f;">Pay via walk-in (offline)</span>
                                    <div style="margin-top:8px; padding:12px; background:#fff3cd; border-radius:10px; color:#856404; font-weight:700; font-size:0.95rem;">Need to pay via walk-in within 24 hours. Failure to pay will result in automatic denial of the appointment.</div>
                                <?php endif; ?>
                                    </div>
                                <?php elseif ($rowStatus === 'denied'): ?>
                                    <div class="status-alert status-rejected" style="margin-top: 10px;">
                                        <p class="status-alert__text">This appointment has been denied. Please contact the parish for more information.</p>
                                    </div>
                                <?php elseif ($approvalStatus == 1): ?>
                                    <div class="payment-amounts" style="font-size: 0.85em; margin-top: 5px; padding-top: 10px; border-top: 1px solid #ddd;">
                                        <div style="color: #28a745; margin-bottom: 5px;">✓ Paid: ₱<?= number_format($actualPaid, 2) ?></div>
                                        <?php if ($remaining > 0): ?>
                                            <div style="color: #d9534f; margin-bottom: 8px;">Remaining: ₱<?= number_format($remaining, 2) ?></div>
                                            <?php if ($paymentEnabled): ?>
                                                <?php if (intval($row['pending_payment_count'] ?? 0) > 0): ?>
                                                    <button type="button" class="pay-online-btn" disabled onclick="event.stopPropagation();" style="font-size: 0.9em; background:#999; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:not-allowed;">For Verifying</button>
                                                <?php else: ?>
                                                    <button type="button" class="pay-online-btn" data-appt-id="<?= intval($row['id']) ?>" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openPaymentModal(this, <?= intval($row['id']) ?>, <?= number_format($remaining, 2, '.', '') ?>, <?= number_format(floatval($row['price']), 2, '.', '') ?>)">💳 Pay</button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div style="font-weight: 900; color: #d9534f;">Online payment is currently turned off. Please pay via walk-in at the parish office.</div>
                                                <div style="margin-top:8px; padding:12px; background:#fff3cd; border-radius:10px; color:#856404; font-weight:700; font-size:0.95rem;">Need to pay via walk-in within 24 hours. Failure to pay will result in automatic denial of the appointment.</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div style="color: #28a745;">✓ Full payment received</div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="status-alert status-<?= $approvalStatus === 0 ? 'rejected' : ($approvalStatus === 2 ? 'cancelled' : 'awaiting') ?>" style="margin-top: 10px;">
                                        <?php if ($approvalStatus === 0): ?>
                                            <p class="status-alert__text">This appointment has been rejected. Please contact the parish for more information.</p>
                                        <?php elseif ($approvalStatus === 2): ?>
                                            <p class="status-alert__text">This appointment has been cancelled. If you need help, please contact the parish.</p>
                                        <?php else: ?>
                                            <p class="status-alert__text">⏳ Awaiting admin approval. You can pay once your appointment is approved.</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div id="history-section" class="tab-content">
                <h1>APPOINTMENT HISTORY</h1>
                <div class="divider"></div>
                <div id="appointment-history-content" style="max-height: 400px; overflow-y: auto;">
                    <?php if (!empty($historyItems)): ?>
                        <ul style="list-style: none; padding: 0;">
                        <?php foreach ($historyItems as $hist): ?>
                            <?php 
                                $appointmentType = $hist['appointment_type'] ?? ($hist['type'] ?? 'Service');
                                $historyDate = $hist['action_date'] ?? $hist['created_at'] ?? ''; 
                            ?>
                            <li style="padding: 10px; border-bottom: 1px solid #eee; font-size: 0.9em;">
                                <strong><?= htmlspecialchars($appointmentType) ?></strong>
                                <?php if (!empty($historyDate)): ?>
                                    - <?= date("M j, Y", strtotime($historyDate)) ?>
                                <?php endif; ?><br>
                                <span style="color: #666; font-size: 0.85em;">Action: <?= htmlspecialchars($hist['action'] ?? 'Updated') ?></span><br>
                                <span style="color: #666; font-size: 0.85em;">When: <?= !empty($historyDate) ? date("M j, Y g:i A", strtotime($historyDate)) : 'N/A' ?></span>
                            </li>
                        <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="color: #666;">No appointment history available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div id="payment-modal-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.65); z-index:6500; justify-content:center; align-items:center; padding:16px;">
        <div style="background:#fff; border-radius:16px; width:100%; max-width:520px; padding:24px; box-shadow:0 16px 40px rgba(0,0,0,0.25);">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px;">
                <h2 style="margin:0;">Submit Payment</h2>
                <button onclick="closePaymentModal()" style="border:none; background:none; font-size:24px; cursor:pointer;">&times;</button>
            </div>
            <div style="display:grid; gap:14px;">
                <input type="hidden" id="payment-appointment-id" value="">
                <input type="hidden" id="payment-amount-due" value="">
                <input type="hidden" id="payment-price" value="">
                <div>
                    <label for="payment-method">Payment Method</label>
                    <select id="payment-method" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px;" onchange="updatePaymentMethod()">
                        <option value="">Select Payment Method</option>
                        <optgroup label="E-Wallet">
                            <option value="GCash" data-account="GCash: 0917-123-4567">GCash - 0917 123 4567</option>
                            <option value="Maya" data-account="Maya: 0918-123-4567">Maya - 0918 123 4567</option>
                        </optgroup>
                        <optgroup label="Bank Transfer">
                            <option value="Bank - BDO" data-account="BDO: 1234-5678-9012">BDO - 1234-5678-9012</option>
                            <option value="Bank - BPI" data-account="BPI: 2345-6789-0123">BPI - 2345-6789-0123</option>
                            <option value="Bank - Metrobank" data-account="Metrobank: 3456-7890-1234">Metrobank - 3456-7890-1234</option>
                            <option value="Bank - Landbank" data-account="Landbank: 4567-8901-2345">Landbank - 4567-8901-2345</option>
                        </optgroup>
                        <optgroup label="Over the Counter">
                            <option value="Walk-in" data-account="Walk-in / Parish Office">Walk-in / Parish Office</option>
                        </optgroup>
                    </select>
                </div>
                <div>
                    <label for="payment-amount">Amount to Pay</label>
                    <div style="display:flex; gap:10px; align-items:center;">
                        <input id="payment-amount" type="number" min="0.01" step="0.01" placeholder="Enter amount to pay" style="flex:1; padding:10px; border:1px solid #ddd; border-radius:10px;">
                        <button type="button" onclick="useHalfPayment()" style="background:#1a4a72; color:#fff; border:none; border-radius:10px; padding:10px 14px; cursor:pointer; white-space:nowrap;">Use Half</button>
                    </div>
                    <div id="payment-minimum-note" style="font-size:0.92rem; color:#555; margin-top:6px;">Minimum payment required: ₱0.00</div>
                </div>
                <div style="display:flex; justify-content:center; flex-direction:column; align-items:center; gap:10px;">
                    <img id="payment-qr-code" src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=StTheresePayment" alt="QR Code" style="width:200px; height:200px; border-radius:16px; border:1px solid #ddd;">
                    <div style="font-size:0.95rem; text-align:center; color:#333;">
                        If your phone camera is broken, use this account number instead:
                        <div id="payment-account-number" style="font-weight:700; margin-top:6px;">1234-5678-9012</div>
                    </div>
                </div>
                <div>
                    <label for="payment-reference">Reference Number</label>
                    <input id="payment-reference" type="text" placeholder="Enter reference number" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px;">
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:6px;">
                    <button type="button" onclick="closePaymentModal()" style="border:1px solid #999; background:#fff; color:#111; border-radius:10px; padding:10px 18px; cursor:pointer;">Cancel</button>
                    <button type="button" onclick="submitPaymentRequest()" style="background:#1a4a72; color:#fff; border:none; border-radius:10px; padding:10px 18px; cursor:pointer;">Submit Payment</button>
                </div>
            </div>
        </div>
    </div>

    <div id="appointment-detail-overlay" aria-hidden="true">
        <div class="appointment-detail-card">
            <div class="detail-header">
                <h2>Appointment Details</h2>
                <span id="detail-status-badge" class="status-badge-detail pending">Pending</span>
                <button class="btn-detail-close" onclick="hideAppointmentDetails()" aria-label="Close">&times;</button>
            </div>
            <div class="detail-body" id="detail-body">
                <div><strong>Service:</strong> <span id="detail-service"></span></div>
                <div><strong>Date:</strong> <span id="detail-date"></span></div>
                <div><strong>Reason:</strong> <span id="detail-reason"></span></div>
                <div><strong>Price:</strong> <span id="detail-price"></span></div>
                <div><strong>Assigned slot:</strong> <span id="detail-slot"></span></div>
                <div><strong>Extra info:</strong> <span id="detail-extra"></span></div>
                <div style="margin-top: 12px;"><strong>Uploaded Files:</strong></div>
                <div id="detail-files" style="margin-top: 6px; display: flex; flex-direction: column; gap: 6px;"></div>
                <div style="margin-top: 12px;"><strong>Created:</strong> <span id="detail-created"></span></div>
            </div>
            <div class="detail-footer">
                <button type="button" id="detail-edit-btn" class="btn-detail-edit">Edit</button>
                <button type="button" id="detail-cancel-btn" class="btn-detail-cancel">Cancel</button>
            </div>
        </div>
    </div>
</div>

<div id="cancel-confirm-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:11000; justify-content:center; align-items:center;">
    <div style="background:#fff; padding:20px 24px; border-radius:12px; max-width:380px; width:90%; box-shadow:0 12px 28px rgba(0,0,0,0.25); text-align:center;">
        <h3 style="margin:0 0 12px; font-size:1.2rem;">Cancel Appointment</h3>
        <p id="cancel-confirm-text" style="margin:0 0 18px; color:#333;">Are you sure you want to cancel this appointment?</p>
        <div style="display:flex; justify-content:center; gap:10px;">
            <button id="btn-cancel-confirm-no" style="flex:1; padding:10px; border:none; border-radius:8px; background:#ccc; color:#000; font-weight:700;">No</button>
            <button id="btn-cancel-confirm-yes" style="flex:1; padding:10px; border:none; border-radius:8px; background:#d9534f; color:#fff; font-weight:700;">Yes</button>
        </div>
    </div>
</div>

<div id="edit-appointment-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 10000; justify-content: center; align-items: center; padding: 16px;">
    <div class="appointment-detail-card" style="width: 100%; max-width: 600px;">
        <div class="detail-header">
            <h2>Edit Appointment</h2>
            <button onclick="hideEditAppointmentOverlay()" aria-label="Close">&times;</button>
        </div>
        <div class="detail-body">
            <form id="edit-appointment-form">
                <input type="hidden" name="id" id="edit-id">
                <div style="margin-bottom: 12px;">
                    <label for="edit-service">Service</label>
                    <input type="text" id="edit-service" disabled style="width: 100%; padding: 8px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label for="edit-date">Appointment Date</label>
                    <input type="datetime-local" name="appointment_date" id="edit-date" required style="width: 100%; padding: 8px;">
                </div>
                <div style="margin-bottom: 12px;">
                    <label for="edit-reason">Reason</label>
                    <textarea name="reason" id="edit-reason" rows="3" style="width: 100%; padding: 8px;"></textarea>
                </div>
                <div style="margin-bottom: 12px;">
                    <label for="edit-extra">Extra Info</label>
                    <textarea name="extra_info" id="edit-extra" rows="3" style="width: 100%; padding: 8px;"></textarea>
                </div>
                <button type="submit" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 6px;">Save Changes</button>
            </form>
        </div>
    </div>
</div>

<script>
function getAppointmentById(apptId) {
    return (window.__initialAppointments || []).find(a => String(a.id) === String(apptId));
}

function getStatusLabelClass(status, approved) {
    if (typeof status === 'string' && status.trim() !== '') {
        const normalized = status.trim().toLowerCase();
        if (normalized === 'approved' || normalized === 'booked') return {text: 'Booked', className: 'approved'};
        if (normalized === 'denied') return {text: 'Denied', className: 'denied'};
        if (normalized === 'completed') return {text: 'Completed', className: 'approved'};
        if (normalized === 'for_payment') return {text: 'For Payment', className: 'pending'};
    }
    if (approved === null || approved === '' || typeof approved === 'undefined') return {text: 'Pending', className: 'pending'};
    if (String(approved) === '1') return {text: 'Approved', className: 'approved'};
    if (String(approved) === '0') return {text: 'Denied', className: 'denied'};
    return {text: 'Pending', className: 'pending'};
}

function setDetailStatusBadge(status, approved) {
    const badge = document.getElementById('detail-status-badge');
    const result = getStatusLabelClass(status, approved);
    badge.textContent = result.text;
    badge.className = 'status-badge-detail ' + result.className;
}

function formatDateTime(dt) {
    if (!dt) return '-';
    const d = new Date(dt);
    if (isNaN(d)) return dt;
    return d.toLocaleString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
}

function renderFileLinks(requirements) {
    const container = document.getElementById('detail-files');
    container.innerHTML = '';
    if (!requirements) {
        container.textContent = 'No uploaded files.';
        return;
    }

    let files = [];
    if (typeof requirements === 'string') {
        try {
            const parsed = JSON.parse(requirements);
            files = Array.isArray(parsed) ? parsed : [parsed];
        } catch (e) {
            files = requirements.split(',').map(f => f.trim()).filter(Boolean);
        }
    } else if (Array.isArray(requirements)) {
        files = requirements;
    }

    if (files.length === 0) {
        container.textContent = 'No uploaded files.';
        return;
    }

    files.forEach(filePath => {
        if (!filePath) return;
        const low = document.createElement('div');
        const link = document.createElement('a');
        link.href = filePath;
        link.textContent = filePath.split('/').pop() || filePath;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.style.color = '#0063cc';
        link.style.overflow = 'hidden';
        link.style.textOverflow = 'ellipsis';
        link.style.whiteSpace = 'nowrap';
        low.appendChild(link);
        container.appendChild(low);
    });
}

function showAppointmentDetails(apptId) {
    const appt = getAppointmentById(apptId);
    if (!appt) return;

    setDetailStatusBadge(appt.status, appt.approved);
    document.getElementById('detail-service').textContent = appt.type || appt.service || 'N/A';
    document.getElementById('detail-date').textContent = formatDateTime(appt.appointment_date || appt.created_at);
    document.getElementById('detail-reason').textContent = appt.reason || appt.extra_info || 'N/A';
    document.getElementById('detail-price').textContent = '₱' + (parseFloat(appt.price) || 0).toFixed(2);

    const assigned = appt.assigned_slot;
    const defaultSlot = ['0000-00-00 00:00:00', '0000-00-00', '', null, undefined];
    if (assigned && !defaultSlot.includes(assigned)) {
        document.getElementById('detail-slot').textContent = formatDateTime(assigned);
    } else {
        document.getElementById('detail-slot').textContent = formatDateTime(appt.appointment_date || appt.created_at);
    }

    document.getElementById('detail-extra').textContent = appt.extra_info || '-';
    document.getElementById('detail-created').textContent = formatDateTime(appt.created_at);

    renderFileLinks(appt.requirements);

    const overlay = document.getElementById('appointment-detail-overlay');
    overlay.classList.add('active');
    overlay.setAttribute('aria-hidden', 'false');

    const editButton = document.getElementById('detail-edit-btn');
    const cancelButton = document.getElementById('detail-cancel-btn');
    const isDenied = String(appt.status || '').toLowerCase() === 'denied' || String(appt.approved) === '0';
    const isApproved = String(appt.status || '').toLowerCase() === 'approved' || String(appt.approved) === '1';

    if (isDenied) {
        editButton.style.display = 'none';
        cancelButton.style.display = 'none';
    } else if (isApproved) {
        editButton.style.display = 'none';
        cancelButton.style.display = 'inline-block';
    } else {
        editButton.style.display = 'inline-block';
        cancelButton.style.display = 'inline-block';
    }

    editButton.onclick = function() {
        showEditAppointmentOverlay(appt.id);
    };

    cancelButton.onclick = function() {
        showCancelConfirm(appt.id, 0, isApproved);
    };
}

function openPaymentModal(triggerButton, appointmentId, amountDue, price) {
    window.paymentTriggerButton = triggerButton;
    const overlay = document.getElementById('payment-modal-overlay');
    if (!overlay) return;
    const amountDueNumber = parseFloat(amountDue) || 0;
    if (amountDueNumber <= 0) {
        return alert('This appointment is already fully paid.');
    }
    const priceNumber = parseFloat(price) || amountDueNumber;
    const minimumPayment = amountDueNumber > priceNumber / 2 ? priceNumber / 2 : amountDueNumber;

    document.getElementById('payment-appointment-id').value = appointmentId;
    document.getElementById('payment-amount-due').value = amountDueNumber.toFixed(2);
    document.getElementById('payment-price').value = priceNumber.toFixed(2);
    document.getElementById('payment-amount').value = minimumPayment.toFixed(2);
    document.getElementById('payment-reference').value = '';
    document.getElementById('payment-method').value = 'GCash';
    document.getElementById('payment-minimum-note').textContent = amountDueNumber > minimumPayment
        ? `Minimum payment required: ₱${minimumPayment.toFixed(2)} (half of service price)`
        : `Remaining payment: ₱${amountDueNumber.toFixed(2)}`;

    updatePaymentMethod();
    overlay.style.display = 'flex';
}

function useHalfPayment() {
    const amountDue = parseFloat(document.getElementById('payment-amount-due').value) || 0;
    const price = parseFloat(document.getElementById('payment-price').value) || amountDue;
    const halfPayment = amountDue > price / 2 ? price / 2 : amountDue;
    document.getElementById('payment-amount').value = halfPayment.toFixed(2);
    updatePaymentMethod();
}

function updatePaymentMethod() {
    const paymentMethod = document.getElementById('payment-method');
    const selectedOption = paymentMethod.options[paymentMethod.selectedIndex];
    const accountNumber = document.getElementById('payment-account-number');
    const qrCode = document.getElementById('payment-qr-code');
    const amount = parseFloat(document.getElementById('payment-amount').value) || parseFloat(document.getElementById('payment-amount-due').value) || 0;
    const appointmentId = document.getElementById('payment-appointment-id').value || '';

    if (!selectedOption || !selectedOption.value) {
        accountNumber.textContent = 'Please choose a payment option.';
        qrCode.src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent('Appointment+' + appointmentId + '|' + amount);
        return;
    }

    const selectedValue = selectedOption.value;
    const account = selectedOption.getAttribute('data-account') || selectedValue;
    accountNumber.textContent = account;

    if (selectedValue === 'Walk-in') {
        document.getElementById('payment-reference').value = 'CASH';
    }

    const qrData = selectedValue + ' - ' + account + ' Amount: ' + amount.toFixed(2) + ' Ref: ' + appointmentId;
    qrCode.src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrData);
}

function closePaymentModal() {
    const overlay = document.getElementById('payment-modal-overlay');
    if (!overlay) return;
    overlay.style.display = 'none';
}

function submitPaymentRequest() {
    const appointmentId = parseInt(document.getElementById('payment-appointment-id').value, 10);
    const amount = parseFloat(document.getElementById('payment-amount').value);
    const amountDue = parseFloat(document.getElementById('payment-amount-due').value);
    const price = parseFloat(document.getElementById('payment-price').value);
    const method = document.getElementById('payment-method').value;
    const reference = document.getElementById('payment-reference').value.trim();

    if (!appointmentId || isNaN(amount) || amount <= 0) {
        return alert('Please enter a valid amount to pay.');
    }

    if (amount > amountDue) {
        return alert('Payment amount cannot exceed the remaining balance.');
    }

    const minimumRequired = amountDue > price / 2 ? price / 2 : amountDue;
    if (amount < minimumRequired) {
        return alert(`Minimum payment required is ₱${minimumRequired.toFixed(2)}.`);
    }

    if (!reference) {
        return alert('Please enter a reference number.');
    }

    const payButton = (window.paymentTriggerButton && window.paymentTriggerButton instanceof HTMLElement)
        ? window.paymentTriggerButton
        : document.querySelector(`[data-appt-id="${appointmentId}"]`);
    if (payButton && payButton.dataset) {
        payButton.disabled = true;
        payButton.dataset.origText = payButton.textContent;
        payButton.textContent = 'VERIFYING';
    }

    console.log('Payment submission:', { appointmentId, amount, method, reference });

    fetch('record_transaction.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
        },
        credentials: 'same-origin',
        body: new URLSearchParams({ appointment_id: appointmentId, amount: amount, method: method, reference_number: reference })
    })
    .then(async res => {
        const text = await res.text();
        console.log('Payment response status:', res.status, 'text:', text);
        if (!res.ok) {
            console.error('HTTP error', res.status, text);
            throw new Error(`HTTP ${res.status}`);
        }
        try {
            return JSON.parse(text);
        } catch (err) {
            console.error('Payment response parse failed', text);
            throw new Error('Invalid server response.');
        }
    })
    .then(data => {
        console.log('Payment response data:', data);
        if (!data.success) {
            if (payButton) {
                payButton.disabled = false;
                payButton.textContent = payButton.dataset.origText || '💳 Pay';
            }
            return alert(data.message || 'Unable to submit payment.');
        }
        alert(data.message || 'Payment submitted successfully.');
        closePaymentModal();
    })
    .catch(err => {
        if (payButton) {
            payButton.disabled = false;
            payButton.textContent = payButton.dataset.origText || '💳 Pay';
        }
        console.error('Payment submit error:', err.message);
        alert('Error submitting payment: ' + err.message);
    });
}

function showCancelConfirm(id, paidAmount, nonRefundable = false) {
    const overlay = document.getElementById('cancel-confirm-overlay');
    if (!overlay) return;

    const confirmText = document.getElementById('cancel-confirm-text');
    if (confirmText) {
        confirmText.textContent = nonRefundable
            ? 'This appointment has already been approved and any payment made is not refundable. Do you still want to cancel?'
            : 'Are you sure you want to cancel this appointment?';
    }

    overlay.style.display = 'flex';

    document.getElementById('btn-cancel-confirm-no').onclick = function() {
        hideCancelConfirm();
    };

    document.getElementById('btn-cancel-confirm-yes').onclick = function() {
        hideCancelConfirm();
        cancelAppointmentAjax(id, paidAmount);
    };
}

function hideCancelConfirm() {
    const overlay = document.getElementById('cancel-confirm-overlay');
    overlay.style.display = 'none';
}

function hideAppointmentDetails() {
    const overlay = document.getElementById('appointment-detail-overlay');
    overlay.classList.remove('active');
    overlay.setAttribute('aria-hidden', 'true');
}

function showEditAppointmentOverlay(apptId) {
    const appt = getAppointmentById(apptId);
    if (!appt) return;

    // Ensure appointment details overlay is hidden so the edit panel is on top
    hideAppointmentDetails();

    document.getElementById('edit-id').value = appt.id;
    document.getElementById('edit-service').value = appt.type || appt.service || '';
    document.getElementById('edit-date').value = appt.appointment_date ? new Date(appt.appointment_date).toISOString().slice(0, 16) : '';
    document.getElementById('edit-reason').value = appt.reason || '';
    document.getElementById('edit-extra').value = appt.extra_info || '';

    const overlay = document.getElementById('edit-appointment-overlay');
    overlay.style.display = 'flex';

    setupEditAppointmentForm();
}

function hideEditAppointmentOverlay() {
    const overlay = document.getElementById('edit-appointment-overlay');
    overlay.style.display = 'none';

    // Keep detail overlay hidden while editing is complete
    hideAppointmentDetails();
}

function setupEditAppointmentForm() {
    const form = document.getElementById('edit-appointment-form');
    form.onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(form);
        fetch('edit_appointment.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                hideEditAppointmentOverlay();
                refreshAppointmentHistory();
                document.getElementById('history-tab').click();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating the appointment.');
        });
    };
}

function initAppointmentDetailBackdrop() {
    const overlay = document.getElementById('appointment-detail-overlay');
    if (!overlay) return;

    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            hideAppointmentDetails();
        }
    });
}

function bindAppointmentItems() {
    document.querySelectorAll('.appointment-item').forEach(item => {
        item.addEventListener('click', function() {
            const apptId = this.getAttribute('data-appt-id');
            showAppointmentDetails(apptId);
        });
    });
}

// Tab switching for appointments overlay
function activateAppointmentTab(tab) {
    const appointmentButtons = document.querySelectorAll('#appointments-overlay .tab-button');
    const tabContents = document.querySelectorAll('#appointments-overlay .tab-content');

    appointmentButtons.forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-tab') === tab);
    });
    tabContents.forEach(content => {
        content.classList.toggle('active', content.id === tab + '-section');
    });

    if (tab === 'appointment' && typeof loadActiveAppointments === 'function') {
        loadActiveAppointments();
    } else if (tab === 'history') {
        refreshAppointmentHistory();
    }
}

function initAppointmentsOverlayTabs() {
    document.querySelectorAll('#appointments-overlay .tab-button').forEach(button => {
        button.addEventListener('click', function() {
            const tab = this.getAttribute('data-tab');
            activateAppointmentTab(tab);
        });
    });

    const urlParams = new URLSearchParams(window.location.search);
    const focus = urlParams.get('focus');
    if (focus === 'appointments' || focus === 'history') {
        showSection('appointments-overlay');
        const targetTab = focus === 'history' ? 'history' : 'appointment';
        activateAppointmentTab(targetTab);
    }
    bindAppointmentItems();
    initAppointmentDetailBackdrop();
}

document.addEventListener('DOMContentLoaded', initAppointmentsOverlayTabs);
// Toggle the menu dropdown
function toggleActionMenu(event, id) {
    event.stopPropagation();
    // Close all other open menus first
    document.querySelectorAll('.actions-dropdown').forEach(d => {
        if(d.id !== 'dropdown-' + id) d.classList.remove('show');
    });
    document.getElementById('dropdown-' + id).classList.toggle('show');
}

// Close menus if clicking anywhere else
window.onclick = function(event) {
    if (!event.target.matches('.menu-dots')) {
        document.querySelectorAll('.actions-dropdown').forEach(d => d.classList.remove('show'));
    }
}

// Warning Logic for Cancellation
function confirmCancellation(id, paidAmount) {
    // kept for backward compatibility; prefer showCancelConfirm from UI buttons
    showCancelConfirm(id, paidAmount);
}

function cancelAppointmentAjax(appointmentId, paidAmount = 0) {
    fetch('cancel_appointment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'id=' + encodeURIComponent(appointmentId)
    })
    .then(async response => {
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (parseError) {
            console.error('cancelAppointmentAjax parse error:', parseError, 'response text:', text);
            throw new Error('Server returned invalid response.');
        }

        if (!response.ok) {
            throw new Error(data && data.message ? data.message : 'Server error: ' + response.status);
        }

        return data;
    })
    .then(data => {
        if (data && data.success) {
            alert(data.message || 'Appointment cancelled successfully.');
            refreshAppointmentHistory();
            if (typeof loadActiveAppointments === 'function') {
                loadActiveAppointments();
            }
            const historyTab = document.getElementById('history-tab');
            if (historyTab) historyTab.click();
        } else {
            const msg = data && data.message ? data.message : 'Unknown error while cancelling appointment.';
            alert('Error: ' + msg);
        }
    })
    .catch(error => {
        console.error('cancelAppointmentAjax error:', error);
        alert('An error occurred while cancelling the appointment: ' + error.message);
    });
}

function refreshAppointmentHistory() {
    const container = document.getElementById('appointment-history-content');
    if (!container) return;
    container.innerHTML = '<p style="color: #666;">Loading appointment history...</p>';

    fetch('appointments_user_overlay.php?action=get_history')
        .then(response => response.json())
        .then(data => {
            if (!Array.isArray(data) || data.length === 0) {
                data = Array.isArray(window.__initialAppointmentHistory) ? window.__initialAppointmentHistory : [];
            }

            if (!Array.isArray(data) || data.length === 0) {
                container.innerHTML = '<p style="color: #666;">No appointment history available yet.</p>';
                return;
            }

            let html = '<ul style="list-style: none; padding: 0;">';
            data.forEach(hist => {
                const status = hist.is_deleted == 1 ? 'Cancelled' : (hist.extra_info && hist.extra_info.includes('edited') ? 'Edited' : 'Created');
                const dateVal = hist.appointment_date || hist.created_at || hist.action_date;
                const date = dateVal ? new Date(dateVal).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : 'N/A';
                const created = dateVal ? new Date(dateVal).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) + ' ' + new Date(dateVal).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true }) : 'N/A';
                html += `<li style="padding: 10px; border-bottom: 1px solid #eee; font-size: 0.9em;">\n                    <strong>${hist.type || hist.appointment_type || 'Service'}</strong> - ${date}<br>\n                    <span style="color: #666; font-size: 0.85em;">Action: ${hist.action || status}</span><br>\n                    <span style="color: #666; font-size: 0.85em;">When: ${created}</span>\n                </li>`;
            });
            html += '</ul>';
            container.innerHTML = html;
        })
        .catch(error => {
            console.error('Error refreshing history:', error);
            if (container) {
                container.innerHTML = '<p style="color: #d9534f;">Unable to load history. Please try again.</p>';
            }
        });
}

function viewReceipt(apptId) {
    fetch('get_receipt.php?id=' + encodeURIComponent(apptId))
        .then(response => response.text())
        .then(html => {
            const modal = document.createElement('div');
            modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.75); z-index: 10000; display: flex; justify-content: center; align-items: center; padding: 20px;';
            modal.innerHTML = `
                <div style="background:#fff; border-radius:18px; width:100%; max-width:720px; max-height:90vh; overflow:auto; padding:24px; position:relative;">
                    <button onclick="this.closest('div').parentElement.remove()" style="position:absolute; top:16px; right:16px; border:none; background:none; font-size:28px; cursor:pointer;">&times;</button>
                    ${html}
                </div>
            `;
            document.body.appendChild(modal);
        })
        .catch(error => {
            console.error('Error loading receipt:', error);
            alert('Unable to load receipt. Please try again.');
        });
}

function giveFeedback(apptId) {
    const modal = document.createElement('div');
    modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.75); z-index: 10000; display: flex; justify-content: center; align-items: center; padding: 20px;';
    modal.innerHTML = `
        <div style="background:#fff; border-radius:18px; width:100%; max-width:520px; max-height:90vh; overflow:auto; padding:24px; position:relative;">
            <button onclick="this.closest('div').parentElement.remove()" style="position:absolute; top:16px; right:16px; border:none; background:none; font-size:28px; cursor:pointer;">&times;</button>
            <h2 style="margin-top:0;">Give Feedback</h2>
            <form id="feedback-form" style="display:grid; gap:14px;">
                <input type="hidden" name="appointment_id" value="${apptId}">
                <div>
                    <label style="font-weight:700;">Rating</label>
                    <div style="display:flex; gap:8px;">${[1,2,3,4,5].map(star => `
                        <label style="cursor:pointer; font-size:24px;">
                            <input type="radio" name="rating" value="${star}" style="display:none;">
                            ⭐
                        </label>
                    `).join('')}</div>
                </div>
                <div>
                    <label style="font-weight:700;">Helpful?</label>
                    <div style="display:flex; gap:16px; align-items:center;">
                        <label><input type="radio" name="helpful" value="yes"> Yes</label>
                        <label><input type="radio" name="helpful" value="no"> No</label>
                    </div>
                </div>
                <div>
                    <label style="font-weight:700;">Message</label>
                    <textarea name="message" rows="4" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px;"></textarea>
                </div>
                <button type="submit" style="background:#1a4a72; color:#fff; border:none; border-radius:10px; padding:12px 16px; cursor:pointer;">Submit Feedback</button>
            </form>
        </div>
    `;
    document.body.appendChild(modal);

    modal.querySelector('#feedback-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('submit_feedback.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Thank you for your feedback!');
                modal.remove();
            } else {
                alert(data.message || 'Unable to submit feedback.');
            }
        })
        .catch(error => {
            console.error('Feedback submit error:', error);
            alert('Error submitting feedback. Please try again.');
        });
    });
}
</script>
