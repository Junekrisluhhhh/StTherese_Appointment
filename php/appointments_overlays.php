<?php
// Assumes $role is set when included via layout.php
$role = $role ?? 'staff';
include_once __DIR__ . '/db.php';

$appointments = [];
$transactions = [];
$walkinAppointments = [];

$isAdminView = ($role === 'admin');
$apptGridTemplate = $isAdminView ? 'grid-template-columns: 1.5fr 1fr 1.2fr 1.5fr 1.5fr 1fr;' : '';

if (isset($conn)) {
    $appointmentsSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0
        ORDER BY a.appointment_date ASC";

    $appointmentsResult = $conn->query($appointmentsSql);
    if ($appointmentsResult) {
        while ($row = $appointmentsResult->fetch_assoc()) {
            $appointments[] = $row;
        }
        $appointmentsResult->free();
    }

    $transactionSql = "SELECT t.*, a.type AS appointment_type, a.status AS appointment_status, a.staff_review AS appointment_staff_review, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM transactions t
        LEFT JOIN appointments a ON t.appointment_id = a.id
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY t.created_at DESC";
    $transactionResult = $conn->query($transactionSql);
    if ($transactionResult) {
        while ($row = $transactionResult->fetch_assoc()) {
            $transactions[] = $row;
        }
        $transactionResult->free();
    }

    $walkinSql = "SELECT DISTINCT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name, t.method AS payment_method"
        . " FROM appointments a"
        . " LEFT JOIN users u ON a.user_id = u.id"
        . " INNER JOIN transactions t ON t.appointment_id = a.id"
        . " WHERE a.is_deleted = 0 AND (t.method LIKE '%Walk-in%' OR t.method LIKE '%walkin%' OR t.method LIKE '%CASH%' OR t.method LIKE '%Over the Counter%' OR t.method LIKE '%Parish Office%')"
        . " ORDER BY a.appointment_date ASC";
    $walkinResult = $conn->query($walkinSql);
    if ($walkinResult) {
        while ($row = $walkinResult->fetch_assoc()) {
            $walkinAppointments[] = $row;
        }
        $walkinResult->free();
    }
}
?>

<style>
/* Appointments and pending approval overlay styles */
.appointments-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    z-index: 4000;
    justify-content: center;
    align-items: center;
    overflow-y: auto;
    padding: 20px 0;
}

.appointments-card {
    background: #fff;
    width: 95%;
    max-width: 1200px;
    border-radius: 20px;
    position: relative;
    padding: 30px;
    box-shadow: 15px 15px 0px rgba(0,0,0,0.2);
    max-height: calc(100vh - 40px);
    overflow-y: auto;
}

.appt-title {
    text-align: center;
    font-weight: 900;
    font-size: 28px;
    letter-spacing: 5px;
    text-transform: uppercase;
    margin: 10px 0 30px;
}

.appt-search-container {
    display: flex;
    justify-content: center;
    margin-bottom: 20px;
}

.appt-search-input {
    width: 100%;
    max-width: 560px;
    padding: 12px 16px;
    border: 1px solid #ccc;
    border-radius: 14px;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.appt-search-input:focus {
    border-color: #1a4a72;
    box-shadow: 0 0 0 3px rgba(26, 74, 114, 0.12);
}

.appt-table { width: 100%; border-collapse: collapse; }
.appt-header, .pending-header { background: #eeeeee; display: grid; padding: 15px; border-radius: 10px 10px 0 0; font-weight: 900; font-size: 13px; text-align: center; }
.appt-header, .appt-row { grid-template-columns: 1.5fr 1fr 1.2fr 1.5fr 1.5fr 1fr 1fr; }
.pending-header, .pending-row { grid-template-columns: 0.8fr 1.2fr 1fr 1.2fr 1.2fr 1.5fr; }
.appt-row { display: grid; padding: 20px 10px; border-bottom: 1px solid #ddd; align-items: center; text-align: center; font-size: 13px; }
.user-info { font-weight: 900; color: #1a4a72; text-align: left; padding-left: 10px; }
.user-info span { display: block; color: #000; font-size: 12px; }
.status-badge { background: #00c853; color: white; padding: 5px 15px; border-radius: 20px; font-weight: 900; display: inline-block; margin-bottom: 5px; }
.status-badge.disapproved { background: #ff5252; }
.status-badge.pending { background: #ffc107; color: #000; }
.appt-row.status-pending { background: #fff8e1; }
.appt-row.status-approved { background: #e8f5ff; }
.appt-row.status-completed { background: #e8f9ec; }
.appt-row.status-denied { background: #ffe8e8; }
.payment-info { font-size: 11px; font-weight: 700; }
.paid { color: #00c853; }
.rem { color: #ff5252; }
.payment-action input { width: 100px; padding: 5px; border: 1px solid #999; text-align: center; margin-bottom: 5px; }
.btn-record, .btn-approve, .btn-disapprove, .btn-done { border: none; border-radius: 5px; font-size: 11px; font-weight: 700; cursor: pointer; }
.btn-record { background: #2962ff; color: white; padding: 5px 10px; }
.btn-approve { background: #00c853; color: #fff; padding: 6px 12px; margin-right: 5px; }
.btn-disapprove { background: #ff5252; color: #fff; padding: 6px 12px; }
.btn-done { background: #1a4a72; color: white; padding: 10px 20px; border-radius: 10px; }
.admin-view-only { color: #555; font-weight: 700; }
.details-link { color: #1a4a72; text-decoration: none; font-weight: 900; display: flex; align-items: center; justify-content: center; gap: 5px; }
.action-icon-btn { border: none; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; margin: 0 4px; transition: all 0.2s ease; }
.action-icon-btn.approve { background: #00c853; color: #fff; }
.action-icon-btn.approve:hover { background: #00a840; box-shadow: 0 0 8px rgba(0,200,83,0.5); }
.action-icon-btn.disapprove { background: #ff5252; color: #fff; }
.action-icon-btn.disapprove:hover { background: #ff1744; box-shadow: 0 0 8px rgba(255,82,82,0.5); }
.action-icon-btn.edit-action { background: #ffc107; color: #000; }
.action-icon-btn.edit-action:hover { background: #ffb300; box-shadow: 0 0 8px rgba(255,193,7,0.5); }

.action-cell {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.txn-selected-status {
    font-weight: 800;
    margin-right: 8px;
}

.txn-selected-status.accepted {
    color: #28a745;
}

.txn-selected-status.denied {
    color: #d9534f;
}

.txn-edit-btn {
    border: none;
    background: transparent;
    color: #1a4a72;
    cursor: pointer;
    font-size: 1rem;
    padding: 0 4px;
}

.btn-delete {
    background: transparent;
    border: none;
    color: #d9534f;
    cursor: pointer;
    font-size: 18px;
    padding: 8px;
}
.btn-delete:hover {
    color: #af2e2e;
}
.action-cell {
    display: flex;
    align-items: center;
    gap: 8px;
    justify-content: center;
    flex-wrap: wrap;
}
.action-cell .action-status {
    font-size: 0.78rem;
    font-weight: 700;
    color: #333;
    min-width: 100px;
}
.action-cell .action-controls {
    display: none;
    gap: 4px;
    align-items: center;
}
.action-cell.editing .action-controls {
    display: flex;
}
.action-icon-btn.edit-action {
    min-width: 40px;
    min-height: 40px;
    width: 40px;
    height: 40px;
    border-radius: 50%;
}
.action-icon-btn.selected {
    box-shadow: 0 0 0 3px rgba(0, 201, 83, 0.25);
}
.highlight {
    background: #fff8e1 !important;
}
.appointment-details-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.75);
    z-index: 4500;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
.details-card {
    background: #fff;
    border-radius: 20px;
    max-width: 900px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    padding: 30px;
    position: relative;
}
.details-card h3 {
    margin-top: 0;
    font-size: 26px;
    letter-spacing: 3px;
}
.details-row {
    display: grid;
    grid-template-columns: 180px 1fr;
    gap: 12px 25px;
    margin-bottom: 15px;
}
.details-row .label {
    font-weight: 900;
    color: #222;
}
.details-row .value {
    color: #333;
}
.details-files {
    list-style: none;
    padding: 0;
    margin: 0;
}
.details-files li {
    margin-bottom: 8px;
}
.details-files a {
    color: #1a4a72;
    font-weight: 700;
    text-decoration: none;
}
.details-files a:hover {
    text-decoration: underline;
}
.details-files li {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    background: #f6fbff;
    border: 1px solid #d7eaf7;
    border-radius: 12px;
}
.details-files li:last-child {
    margin-bottom: 0;
}
.details-files li::before {
    content: '\f15b';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    color: #1a4a72;
}
.requirements-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #e7f1ff;
    color: #0f3c72;
    border: 1px solid #c5dcf3;
    padding: 7px 12px;
    border-radius: 999px;
    font-size: 0.92rem;
    font-weight: 700;
}
.requirements-empty {
    color: #6c757d;
    font-style: italic;
}
.close-detail-btn {
    position: absolute;
    top: 18px;
    right: 18px;
    border: none;
    background: transparent;
    font-size: 26px;
    cursor: pointer;
    color: #444;
}
</style>

<div id="appointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleAppointments()">
            <i class="fa-solid fa-circle-xmark"></i>
        </button>
        <h2 class="appt-title">ALL APPOINTMENTS</h2>
        <div class="appt-search-container">
            <input id="appointmentSearchInput" type="text" class="appt-search-input" placeholder="Search appointments by user, service, date, status, payment, or requirements..." oninput="filterAppointments()" />
        </div>

        <div class="appt-table" id="appointmentsTable">
            <div class="appt-header" style="<?php echo $apptGridTemplate; ?>">
                <div>User</div>
                <div>Service</div>
                <div>Requested Date</div>
                <div>Status & Payment Info</div>
                <?php if (!$isAdminView): ?>
                    <div>Payment Action</div>
                <?php endif; ?>
                <div>Requirements</div>
                <div>Actions</div>
            </div>

            <?php if (empty($appointments)): ?>
                <div class="appt-row">
                    <div style="grid-column: 1 / -1; font-weight: 700; color: #333; padding-top: 20px;">
                        No appointments found.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($appointments as $appt): 
                    $apptId = intval($appt['id']);
                    $approved = isset($appt['approved']) ? intval($appt['approved']) : null;
                    $staffReview = isset($appt['staff_review']) ? trim($appt['staff_review']) : null;
                    $statusKey = strtolower(trim($appt['status'] ?? ''));
                    $statusText = 'PENDING';
                    $statusClass = '';

                    if ($statusKey === 'for_payment') {
                        $statusText = 'FOR PAYMENT';
                        $statusClass = 'pending';
                    } elseif ($statusKey === 'denied') {
                        $statusText = 'DENIED';
                        $statusClass = 'disapproved';
                    } elseif ($statusKey === 'completed') {
                        $statusText = 'COMPLETED';
                        $statusClass = 'approved';
                    } elseif ($approved === 1) {
                        $statusText = 'APPROVED';
                        $statusClass = 'approved';
                    } elseif ($approved === 0) {
                        $statusText = 'DISAPPROVED';
                        $statusClass = 'disapproved';
                    } else {
                        $statusText = 'PENDING';
                        $statusClass = 'pending';
                    }

                    $rowClass = is_null($staffReview) ? ' highlight' : '';
                    if ($statusKey === 'for_payment' || $statusKey === 'pending') {
                        $rowClass .= ' status-pending';
                    } elseif ($statusKey === 'completed') {
                        $rowClass .= ' status-completed';
                    } elseif ($statusKey === 'denied' || $statusKey === 'disapproved' || $approved === 0) {
                        $rowClass .= ' status-denied';
                    } elseif ($statusKey === 'approved' || $approved === 1) {
                        $rowClass .= ' status-approved';
                    }
                    $price = floatval($appt['price'] ?? 0.00);
                    $paid = function_exists('getTransactionSum') ? floatval(getTransactionSum($conn, $apptId)) : 0.00;
                    $remaining = max(0, $price - $paid);
                    if ($remaining <= 0 && $statusKey !== 'completed') {
                        $statusKey = 'completed';
                        $appt['status'] = 'completed';
                        $appt['payment_status'] = 'Complete';
                        $updateStmt = $conn->prepare("UPDATE appointments SET status = 'completed', payment_status = 'Complete' WHERE id = ? AND is_deleted = 0");
                        if ($updateStmt) {
                            $updateStmt->bind_param('i', $apptId);
                            $updateStmt->execute();
                            $updateStmt->close();
                        }
                        $statusText = 'COMPLETED';
                        $statusClass = 'approved';
                    }
                    $paymentStatus = $appt['payment_status'] ?? 'pending';
                    $paymentRemark = 'Incomplete';
                    if ($paid >= $price) {
                        $paymentRemark = 'Complete';
                    } elseif ($paid > 0) {
                        $paymentRemark = 'Partial Payment';
                    } elseif (in_array($statusKey, ['pending','for_payment']) && strtotime($appt['created_at'] ?? 'now') + 24 * 3600 < time()) {
                        $paymentRemark = 'Incomplete';
                    }
                    $requirementText = !empty($appt['requirements']) ? htmlspecialchars($appt['requirements']) : '-';
                    $processedData = '0';
                    if ($statusKey === 'completed') {
                        $processedData = '2';
                    } elseif ($statusKey === 'denied' || $approved === 0) {
                        $processedData = '3';
                    } elseif ($statusKey === 'approved' || $approved === 1) {
                        $processedData = '1';
                    }
                ?>
                <div class="appt-row<?php echo $rowClass; ?>" data-appt-id="<?php echo $apptId; ?>" data-appt-date="<?php echo htmlspecialchars($appt['appointment_date'] ?: $appt['created_at'] ?? ''); ?>" data-processed="<?php echo $processedData; ?>" style="<?php echo $apptGridTemplate; ?>">
                    <div class="user-info">
                        <div>Appt #<?php echo $apptId; ?></div>
                        <span><?php echo htmlspecialchars($appt['customer_name']); ?></span>
                    </div>
                    <div><?php echo htmlspecialchars($appt['type'] ?: 'N/A'); ?></div>
                    <div><?php echo htmlspecialchars($appt['appointment_date'] ?: '-'); ?></div>
                    <div>
                        <div class="status-badge<?php echo $statusClass ? ' ' . $statusClass : ''; ?><?php echo ($statusText === 'DISAPPROVED' ? ' disapproved' : ''); ?>"><?php echo $statusText; ?></div>
                        <div class="payment-info">
                            <span class="paid">Paid: <?php echo number_format($paid, 2); ?></span><br>
                            <span class="rem">Rem: <?php echo number_format($remaining, 2); ?></span><br>
                            <span class="payment-remark"><?php echo htmlspecialchars($paymentRemark); ?></span>
                        </div>
                    </div>
                    <?php if (!$isAdminView): ?>
                    <div class="payment-action">
                        <?php if ($remaining <= 0 || $statusKey === 'completed'): ?>
                            <span style="color:green; font-weight:900; display:block; margin-bottom:5px;">PAID</span>
                            <label for="payment-amount-<?php echo $apptId; ?>">Payment Amount</label>
                            <input type="text" id="payment-amount-<?php echo $apptId; ?>" placeholder="Paid" class="payment-input" autocomplete="off" value="<?= number_format($remaining, 2) ?>" readonly disabled />
                            <button class="btn-record" disabled style="background:#999; cursor:not-allowed;">Record Payment</button>
                        <?php else: ?>
                            <span style="color:red; font-weight:900; display:block; margin-bottom:5px;">NOT PAID</span>
                            <label for="payment-amount-<?php echo $apptId; ?>">Payment Amount</label>
                            <input type="text" id="payment-amount-<?php echo $apptId; ?>" placeholder="Enter Amount" class="payment-input" autocomplete="off" />
                            <button class="btn-record" onclick="recordPayment(this)">Record Payment</button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <a href="#" class="details-link" onclick="event.preventDefault(); showAppointmentDetails(<?php echo $apptId; ?>);">
                            <i class="fa-solid fa-circle-info"></i> Details
                        </a>
                    </div>
                    <div>
                        <?php if ($role === 'admin'): ?>
                            <button class="btn-delete" onclick="deleteAppointment(<?php echo $apptId; ?>, this)" title="Delete appointment">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php elseif ($role === 'staff'): ?>
                            <div class="action-cell" data-status="<?php echo $approved === 1 ? 'approved' : ($approved === 0 ? 'disapproved' : 'pending'); ?>">
                                <div class="action-status"><?php echo $approved === 1 ? 'Approved' : ($approved === 0 ? 'Disapproved' : 'No action yet'); ?></div>
                                <button class="action-icon-btn edit-action" onclick="editAppointmentStatus(<?php echo $apptId; ?>)" title="Edit appointment status">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <div class="action-controls">
                                    <button class="action-icon-btn approve<?php echo $approved === 1 ? ' selected' : ''; ?>" onclick="quickReviewAppointment(<?php echo $apptId; ?>, 'approve', this)" title="Approve appointment">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                    <button class="action-icon-btn disapprove<?php echo $approved === 0 ? ' selected' : ''; ?>" onclick="quickReviewAppointment(<?php echo $apptId; ?>, 'deny', this)" title="Disapprove appointment">
                                        <i class="fa-solid fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <span class="admin-view-only">VIEW ONLY</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="appointmentDetailsOverlay" class="appointment-details-overlay">
    <div class="details-card">
        <button class="close-detail-btn" onclick="toggleAppointmentDetails(false)">×</button>
        <h3>Appointment Details</h3>
        <div id="detailsContent">
            <div class="details-row"><div class="label">Appointment ID</div><div class="value" id="detailApptId"></div></div>
            <div class="details-row"><div class="label">User</div><div class="value" id="detailUser"></div></div>
            <div class="details-row"><div class="label">Email</div><div class="value" id="detailEmail"></div></div>
            <div class="details-row"><div class="label">Service Type</div><div class="value" id="detailType"></div></div>
            <div class="details-row"><div class="label">Requested Date</div><div class="value" id="detailDate"></div></div>
            <div class="details-row"><div class="label">Status</div><div class="value" id="detailStatus"></div></div>
            <div class="details-row"><div class="label">Staff Review</div><div class="value" id="detailStaffReview"></div></div>
            <div class="details-row"><div class="label">Payment Status</div><div class="value" id="detailPaymentStatus"></div></div>
            <div class="details-row"><div class="label">Price</div><div class="value" id="detailPrice"></div></div>
            <div class="details-row"><div class="label">Paid</div><div class="value" id="detailPaid"></div></div>
            <div class="details-row"><div class="label">Remaining</div><div class="value" id="detailRemaining"></div></div>
            <div class="details-row"><div class="label">Reason</div><div class="value" id="detailReason"></div></div>
            <div class="details-row"><div class="label">Extra Info</div><div class="value" id="detailExtra"></div></div>
            <div class="details-row"><div class="label">Requirements</div><div class="value"><ul class="details-files" id="detailRequirements"></ul></div></div>
            <div class="details-row"><div class="label">Created At</div><div class="value" id="detailCreatedAt"></div></div>
            <div class="details-row" id="detailReviewActionsWrapper" style="display:none; gap: 10px;">
                <div class="label">Staff Actions</div>
                <div class="value" id="detailReviewActions">
                    <button class="btn-approve" id="approveAppointmentBtn" onclick="reviewAppointment('approve')">✔ Approve</button>
                    <button class="btn-disapprove" id="denyAppointmentBtn" onclick="reviewAppointment('deny')">✖ Deny</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="pendingPaymentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="togglePendingPayments()"><i class="fa-solid fa-circle-xmark"></i></button>
        <h2 class="appt-title">TRANSACTIONS</h2>

        <div class="pending-header">
            <div>APPT#</div><div>CUSTOMER</div><div>AMOUNT</div><div>METHOD</div><div>STATUS</div><div>ACTIONS</div>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="pending-row" style="display: grid; grid-template-columns: 0.8fr 1.2fr 1fr 1.2fr 1.2fr 1.5fr; padding: 15px; border-bottom: 1px solid #ddd;">
                <div style="grid-column: 1 / -1; text-align: center; font-weight: 700;">No transactions found.</div>
            </div>
        <?php else: ?>
            <?php foreach ($transactions as $txn): 
                $txnId = intval($txn['id']);
                $apptId = intval($txn['appointment_id']);
                $txnStatus = strtolower(trim($txn['status'] ?? 'pending'));
                $displayStatus = $txnStatus === 'completed' ? 'accepted' : $txnStatus;
                $rowHighlight = $displayStatus === 'pending' ? ' highlight' : '';
                $amount = floatval($txn['amount'] ?? 0.00);
                $method = htmlspecialchars($txn['method'] ?? 'N/A');
                $customerName = htmlspecialchars($txn['customer_name']);
                $labelStatus = strtoupper($displayStatus);
            ?>
            <div class="pending-row<?php echo $rowHighlight; ?>" data-txn-id="<?php echo $txnId; ?>" style="display: grid; grid-template-columns: 0.8fr 1.2fr 1fr 1.2fr 1.2fr 1.5fr; padding: 15px; border-bottom: 1px solid #ddd;">
                <div><?php echo $apptId; ?></div>
                <div><?php echo $customerName; ?></div>
                <div><?php echo number_format($amount, 2); ?></div>
                <div><?php echo $method; ?></div>
                <div><?php echo $labelStatus; ?></div>
                <div class="action-cell">
                    <?php if ($role === 'staff'): ?>
                        <?php if ($displayStatus === 'pending'): ?>
                            <button class="btn-approve" onclick="transactionAction(<?php echo $txnId; ?>, 'accepted')">✔ Accept</button>
                            <button class="btn-disapprove" onclick="transactionAction(<?php echo $txnId; ?>, 'denied')">✖ Deny</button>
                        <?php else: ?>
                            <?php if ($displayStatus === 'accepted'): ?>
                                <button class="btn-approve" disabled style="cursor: default; opacity: 0.9;">✔ Accepted</button>
                            <?php else: ?>
                                <button class="btn-disapprove" disabled style="cursor: default; opacity: 0.9;">✖ Denied</button>
                            <?php endif; ?>
                            <button type="button" class="txn-edit-btn" onclick="enableTransactionEdit(<?php echo $txnId; ?>)">✎</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="admin-view-only">VIEW ONLY</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div id="walkinAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleWalkinAppointments()"><i class="fa-solid fa-circle-xmark"></i></button>
        <h2 class="appt-title">WALK-IN APPOINTMENTS</h2>

        <div class="appt-table" style="grid-template-columns: 1.5fr 1fr 1.2fr 1fr 1.5fr 1fr 1fr;">
            <div class="appt-header" style="grid-template-columns: 1.5fr 1fr 1.2fr 1fr 1.5fr 1fr 1fr;">
                <div>User</div>
                <div>Service</div>
                <div>Requested Date</div>
                <div>Payment Method</div>
                <div>Status & Payment Info</div>
                <div>Requirements</div>
                <div>Actions</div>
            </div>
            <?php if (empty($walkinAppointments)): ?>
                <div class="appt-row" style="grid-template-columns: 1.5fr 1fr 1.2fr 1fr 1.5fr 1fr 1fr;">
                    <div style="grid-column: 1 / -1; font-weight: 700; color: #333; padding-top: 20px; text-align: center;">
                        No walk-in appointments found.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($walkinAppointments as $appt):
                    $apptId = intval($appt['id']);
                    $approved = isset($appt['approved']) ? intval($appt['approved']) : null;
                    $statusKey = strtolower(trim($appt['status'] ?? ''));
                    $statusText = 'PENDING';
                    $statusClass = '';
                    if ($statusKey === 'for_payment') {
                        $statusText = 'FOR PAYMENT';
                        $statusClass = 'pending';
                    } elseif ($statusKey === 'denied') {
                        $statusText = 'DENIED';
                        $statusClass = 'disapproved';
                    } elseif ($statusKey === 'completed') {
                        $statusText = 'COMPLETED';
                        $statusClass = 'approved';
                    } elseif ($approved === 1) {
                        $statusText = 'APPROVED';
                        $statusClass = 'approved';
                    } elseif ($approved === 0) {
                        $statusText = 'DISAPPROVED';
                        $statusClass = 'disapproved';
                    }
                    $price = floatval($appt['price'] ?? 0.00);
                    $paid = function_exists('getTransactionSum') ? floatval(getTransactionSum($conn, $apptId)) : 0.00;
                    $remaining = max(0, $price - $paid);
                    $paymentRemark = $paid >= $price ? 'Complete' : ($paid > 0 ? 'Partial Payment' : 'Incomplete');
                    $requirementCount = 0;
                    if (!empty($appt['requirements'])) {
                        $decodedRequirements = json_decode($appt['requirements'], true);
                        if (is_array($decodedRequirements)) {
                            $requirementCount = count(array_filter($decodedRequirements, function ($item) {
                                return is_string($item) && trim($item) !== '';
                            }));
                        } else {
                            $requirementCount = count(array_filter(array_map('trim', explode(',', $appt['requirements']))));
                        }
                    }
                ?>
                <div class="appt-row" style="grid-template-columns: 1.5fr 1fr 1.2fr 1fr 1.5fr 1fr 1fr;">
                    <div class="user-info">
                        <div>Appt #<?php echo $apptId; ?></div>
                        <span><?php echo htmlspecialchars($appt['customer_name']); ?></span>
                    </div>
                    <div><?php echo htmlspecialchars($appt['type'] ?: 'N/A'); ?></div>
                    <div><?php echo htmlspecialchars($appt['appointment_date'] ?: '-'); ?></div>
                    <div><?php echo htmlspecialchars($appt['payment_method'] ?? 'Walk-in'); ?></div>
                    <div>
                        <div class="status-badge<?php echo $statusClass ? ' ' . $statusClass : ''; ?><?php echo ($statusText === 'DISAPPROVED' ? ' disapproved' : ''); ?>"><?php echo $statusText; ?></div>
                        <div class="payment-info">
                            <span class="paid">Paid: <?php echo number_format($paid, 2); ?></span><br>
                            <span class="rem">Rem: <?php echo number_format($remaining, 2); ?></span><br>
                            <span class="payment-remark"><?php echo htmlspecialchars($paymentRemark); ?></span>
                        </div>
                    </div>
                    <div>
                        <?php if ($requirementCount > 0): ?>
                            <span class="requirements-badge"><?php echo $requirementCount; ?> file<?php echo $requirementCount === 1 ? '' : 's'; ?> uploaded</span>
                        <?php else: ?>
                            <span class="requirements-empty">No files</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <a href="#" class="details-link" onclick="event.preventDefault(); showAppointmentDetails(<?php echo $apptId; ?>);">
                            <i class="fa-solid fa-circle-info"></i> Details
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const currentRole = '<?php echo $role; ?>';
function setStatusBadge(row, status) {
    const badge = row.querySelector('.status-badge');
    if (!badge) return;
    badge.textContent = status;
    badge.classList.toggle('disapproved', status === 'DISAPPROVED');
    badge.classList.toggle('approved', status === 'APPROVED');
    badge.classList.toggle('pending', status === 'PENDING');
}

function approveAppointment(button) {
    const row = button.closest('.appt-row');
    if (!row) return;
    setStatusBadge(row, 'APPROVED');
}

function disapproveAppointment(button) {
    const row = button.closest('.appt-row');
    if (!row) return;
    setStatusBadge(row, 'DISAPPROVED');
}

function recordPayment(button) {
    const row = button.closest('.appt-row');
    if (!row) return;
    const input = row.querySelector('.payment-input');
    if (!input) return;

    const amount = parseFloat(input.value.replace(/,/g, ''));
    if (isNaN(amount) || amount <= 0) {
        alert('Please enter a valid payment amount');
        return;
    }

    const paidSpan = row.querySelector('.paid');
    const unpaidSpan = row.querySelector('.rem');

    const currentPaid = parseFloat(paidSpan.textContent.replace(/[^0-9.]/g, '')) || 0;
    const currentRem = parseFloat(unpaidSpan.textContent.replace(/[^0-9.]/g, '')) || 0;

    const nowPaid = currentPaid + amount;
    const nowRem = Math.max(0, currentRem - amount);

    paidSpan.textContent = 'Paid: ' + nowPaid.toFixed(2);
    unpaidSpan.textContent = 'Rem: ' + nowRem.toFixed(2);

    if (nowRem === 0) {
        row.querySelector('.payment-action span').textContent = 'PAID';
        row.querySelector('.payment-action span').style.color = '#00c853';
        row.querySelector('.payment-action span').style.fontWeight = '900';
    }

    input.value = '';
}

function showAppointmentDetails(apptId) {
    fetch('appointment_details.php?id=' + encodeURIComponent(apptId), {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            alert(data.message || 'Unable to load appointment details.');
            return;
        }

        const appt = data.appointment;
        document.getElementById('detailApptId').textContent = appt.id;
        document.getElementById('detailUser').textContent = appt.customer_name;
        document.getElementById('detailEmail').textContent = appt.user_email;
        document.getElementById('detailType').textContent = appt.type || 'N/A';
        document.getElementById('detailDate').textContent = appt.appointment_date || '-';
        document.getElementById('detailStatus').textContent = appt.status_text || 'PENDING';
        document.getElementById('detailStaffReview').textContent = appt.staff_review ? appt.staff_review.toUpperCase() : 'N/A';
        document.getElementById('detailPaymentStatus').textContent = appt.payment_status || 'N/A';
        document.getElementById('detailPrice').textContent = appt.price.toFixed(2);
        document.getElementById('detailPaid').textContent = appt.paid.toFixed(2);
        document.getElementById('detailRemaining').textContent = appt.remaining.toFixed(2);
        document.getElementById('detailReason').textContent = appt.reason || '-';
        document.getElementById('detailExtra').textContent = appt.extra_info || '-';
        document.getElementById('detailCreatedAt').textContent = appt.created_at || '-';

        const requirementsList = document.getElementById('detailRequirements');
        requirementsList.innerHTML = '';
        if (appt.requirements && appt.requirements.length > 0) {
            const requirementsBasePath = window.location.pathname.includes('/php/') ? 'uploads/requirements/' : 'php/uploads/requirements/';
            appt.requirements.forEach(item => {
                const fileName = String(item || '').trim();
                if (!fileName) return;
                const plainName = fileName.replace(/^.*[\\/]/, '');
                const link = document.createElement('a');
                if (/^https?:\/\//i.test(fileName)) {
                    link.href = fileName;
                } else {
                    link.href = requirementsBasePath + encodeURIComponent(plainName);
                }
                link.target = '_blank';
                link.textContent = plainName;
                const listItem = document.createElement('li');
                listItem.appendChild(link);
                requirementsList.appendChild(listItem);
            });
        } else {
            const listItem = document.createElement('li');
            listItem.textContent = 'No uploaded files available.';
            requirementsList.appendChild(listItem);
        }

        const actionsWrapper = document.getElementById('detailReviewActionsWrapper');
        if (actionsWrapper) {
            const showActions = currentRole === 'staff';
            actionsWrapper.style.display = showActions ? 'grid' : 'none';
        }

        window.__currentAppointmentDetailId = appt.id;
        toggleAppointmentDetails(true);
    })
    .catch(err => {
        console.error('Error loading appointment details', err);
        alert('Error loading appointment details.');
    });
}

function reviewAppointment(action) {
    const apptId = window.__currentAppointmentDetailId;
    if (!apptId) {
        return alert('Appointment id not available.');
    }
    const decision = action === 'approve' ? 'approved' : 'denied';
    fetch('appointment_review.php', {
        method: 'POST',
        body: new URLSearchParams({ id: apptId, decision })
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            return alert(data.message || 'Unable to update appointment review.');
        }
        alert('Appointment review saved.');
        const row = document.querySelector('.appt-row[data-appt-id="' + apptId + '"]');
        if (row) {
            const badge = row.querySelector('.status-badge');
            if (badge) {
                badge.textContent = data.status === 'approved' ? 'APPROVED' : (data.status === 'denied' ? 'DISAPPROVED' : data.status.toUpperCase());
                badge.classList.remove('pending', 'approved', 'disapproved');
                if (data.status === 'denied') badge.classList.add('disapproved');
                else if (data.status === 'approved') badge.classList.add('approved');
                else badge.classList.add('pending');
            }
            const actionCell = row.querySelector('.action-cell');
            if (actionCell) {
                const statusText = actionCell.querySelector('.action-status');
                if (statusText) {
                    statusText.textContent = data.status === 'approved' ? 'Approved' : 'Disapproved';
                }
                actionCell.dataset.status = data.status === 'approved' ? 'approved' : 'disapproved';
                const approveBtn = actionCell.querySelector('.action-icon-btn.approve');
                const denyBtn = actionCell.querySelector('.action-icon-btn.disapprove');
                if (approveBtn) approveBtn.classList.toggle('selected', data.status === 'approved');
                if (denyBtn) denyBtn.classList.toggle('selected', data.status === 'denied');
            }
            row.setAttribute('data-processed', '1');
            reorderAppointmentRows();
        }
        const actionsWrapper = document.getElementById('detailReviewActionsWrapper');
        if (actionsWrapper) actionsWrapper.style.display = 'none';
        broadcastAppointmentStatusUpdate(apptId, data.status);
    })
    .catch(err => {
        console.error('Review appointment failed', err);
        alert('Error updating appointment review.');
    });
}

function editAppointmentStatus(apptId) {
    const row = document.querySelector('.appt-row[data-appt-id="' + apptId + '"]');
    if (!row) return;
    const actionCell = row.querySelector('.action-cell');
    if (!actionCell) return;
    actionCell.classList.toggle('editing');
    const editButton = actionCell.querySelector('.edit-action');
    if (editButton) {
        editButton.title = actionCell.classList.contains('editing') ? 'Close edit mode' : 'Edit appointment status';
    }
}

function broadcastAppointmentStatusUpdate(apptId, status) {
    if (!window.localStorage) return;
    const payload = { id: apptId, status: status, timestamp: Date.now() };
    try {
        localStorage.setItem('appointmentStatusUpdate', JSON.stringify(payload));
        window.setTimeout(() => {
            if (localStorage.getItem('appointmentStatusUpdate') === JSON.stringify(payload)) {
                localStorage.removeItem('appointmentStatusUpdate');
            }
        }, 500);
    } catch (e) {
        console.error('Unable to broadcast appointment status update.', e);
    }
}

function quickReviewAppointment(apptId, action, buttonEl) {
    const decision = action === 'approve' ? 'approved' : 'denied';
    fetch('appointment_review.php', {
        method: 'POST',
        body: new URLSearchParams({ id: apptId, decision })
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            return alert(data.message || 'Unable to update appointment.');
        }
        
        const row = document.querySelector('.appt-row[data-appt-id="' + apptId + '"]');
        const actionCell = buttonEl ? buttonEl.closest('.action-cell') : (row ? row.querySelector('.action-cell') : null);
        const statusLabel = decision === 'approved' ? 'Approved' : 'Disapproved';

        if (row) {
            const badge = row.querySelector('.status-badge');
            if (badge) {
                badge.textContent = data.status === 'approved' ? 'APPROVED' : (data.status === 'denied' ? 'DISAPPROVED' : data.status.toUpperCase());
                badge.classList.remove('pending', 'approved', 'disapproved');
                if (data.status === 'denied') badge.classList.add('disapproved');
                else if (data.status === 'approved') badge.classList.add('approved');
                else badge.classList.add('pending');
            }
        }

        if (actionCell) {
            const statusText = actionCell.querySelector('.action-status');
            if (statusText) {
                statusText.textContent = statusLabel;
            }
            actionCell.dataset.status = decision;
            const approveBtn = actionCell.querySelector('.action-icon-btn.approve');
            const denyBtn = actionCell.querySelector('.action-icon-btn.disapprove');
            if (approveBtn) approveBtn.classList.toggle('selected', decision === 'approved');
            if (denyBtn) denyBtn.classList.toggle('selected', decision === 'denied');
            actionCell.classList.remove('editing');
        }

        if (row) {
            row.classList.remove('highlight');
            row.setAttribute('data-processed', '1');
        }

        reorderAppointmentRows();
        
        if (window.__currentAppointmentDetailId === apptId) {
            toggleAppointmentDetails(false);
        }

        broadcastAppointmentStatusUpdate(apptId, decision);
        
        alert(`Appointment ${action === 'approve' ? 'approved' : 'disapproved'} successfully!`);
    })
    .catch(err => {
        console.error('Error updating appointment', err);
        alert('Error updating appointment.');
    });
}

function enableTransactionEdit(transactionId) {
    const txnRow = document.querySelector('.pending-row[data-txn-id="' + transactionId + '"]');
    if (!txnRow) return;
    const statusCell = txnRow.children[4];
    const actionCell = txnRow.querySelector('.action-cell');
    if (statusCell) {
        statusCell.textContent = 'PENDING';
    }
    if (!actionCell) return;
    actionCell.innerHTML = '<button class="btn-approve" onclick="transactionAction(' + transactionId + ', \'accepted\')">✔ Accept</button>' +
        '<button class="btn-disapprove" onclick="transactionAction(' + transactionId + ', \'denied\')">✖ Deny</button>';
}

function transactionAction(transactionId, decision) {
    fetch('transaction_action.php', {
        method: 'POST',
        body: new URLSearchParams({ id: transactionId, decision })
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            return alert(data.message || 'Unable to update transaction.');
        }
        alert('Transaction updated.');
        const txnRow = document.querySelector('.pending-row[data-txn-id="' + transactionId + '"]');
        if (txnRow) {
            txnRow.classList.remove('highlight');
            const statusCell = txnRow.children[4];
            const actionCell = txnRow.querySelector('.action-cell');
            const statusText = data.status === 'accepted' ? 'ACCEPTED' : 'DENIED';
            if (statusCell) statusCell.textContent = statusText;
            if (actionCell) {
                if (data.status === 'accepted') {
                    txnRow.remove();
                    const remainingRows = document.querySelectorAll('#pendingPaymentsOverlay .pending-row');
                    if (remainingRows.length === 0) {
                        const placeholder = document.createElement('div');
                        placeholder.className = 'pending-row';
                        placeholder.style.cssText = 'display:grid;grid-template-columns:0.8fr 1.2fr 1fr 1.2fr 1.2fr 1.5fr;padding:15px;border-bottom:1px solid #ddd;';
                        placeholder.innerHTML = '<div style="grid-column:1 / -1; text-align:center; font-weight:700;">No transactions found.</div>';
                        const card = document.querySelector('#pendingPaymentsOverlay .appointments-card');
                        if (card) card.appendChild(placeholder);
                    }
                    return;
                }
                actionCell.innerHTML = '<button class="btn-disapprove" disabled style="cursor: default; opacity: 0.9;">✖ Denied</button>' +
                    '<button type="button" class="txn-edit-btn" onclick="enableTransactionEdit(' + transactionId + ')">✎</button>';
            }
        }
    })
    .catch(err => {
        console.error('Transaction action failed', err);
        alert('Error updating transaction.');
    });
}

function toggleAppointmentDetails(show) {
    const overlay = document.getElementById('appointmentDetailsOverlay');
    if (!overlay) return;
    overlay.style.display = show ? 'flex' : 'none';
}

function deleteAppointment(apptId, button) {
    if (!confirm('Move appointment #' + apptId + ' to Trashbin?')) return;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', apptId);

    fetch('trash_action.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const row = button.closest('.appt-row');
            if (row) row.remove();
            alert('Appointment moved to Trashbin.');
        } else {
            alert(data.message || 'Unable to delete appointment.');
        }
    })
    .catch(err => {
        console.error('Delete appointment failed', err);
        alert('Error deleting appointment.');
    });
}

function restoreAppointment(apptId, button) {
    if (!confirm('Restore appointment #' + apptId + ' from Trashbin?')) return;

    const formData = new FormData();
    formData.append('action', 'restore');
    formData.append('id', apptId);

    fetch('trash_action.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const row = button.closest('tr');
            if (row) row.remove();
            alert('Appointment restored from Trashbin.');
        } else {
            alert(data.message || 'Unable to restore appointment.');
        }
    })
    .catch(err => {
        console.error('Restore appointment failed', err);
        alert('Error restoring appointment.');
    });
}

function confirmPayment(button) {
    const row = button.closest('.pending-row');
    if (!row) return;
    alert('Payment verification requested for appt ' + row.children[0].textContent.trim());
}

// Make sure staff controls are enabled and admin ones are read-only on open
function filterAppointments() {
    const query = (document.getElementById('appointmentSearchInput')?.value || '').trim().toLowerCase();
    const rows = Array.from(document.querySelectorAll('#appointmentsTable .appt-row'));
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = query === '' || text.includes(query) ? '' : 'none';
    });
}

function reorderAppointmentRows() {
    const table = document.getElementById('appointmentsTable');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('.appt-row'));
    rows.sort((a, b) => {
        const aProcessed = parseInt(a.getAttribute('data-processed') || '0', 10);
        const bProcessed = parseInt(b.getAttribute('data-processed') || '0', 10);
        if (aProcessed !== bProcessed) return aProcessed - bProcessed;
        const aDate = new Date(a.getAttribute('data-appt-date') || '');
        const bDate = new Date(b.getAttribute('data-appt-date') || '');
        return aDate - bDate;
    });
    rows.forEach(row => table.appendChild(row));
}

function initAppointmentOverlay() {
    if ('<?php echo $role; ?>' === 'admin') {
        document.querySelectorAll('.btn-approve, .btn-disapprove, .btn-record').forEach(btn => {
            btn.disabled = true;
            btn.style.cursor = 'not-allowed';
            btn.style.opacity = '0.6';
        });
    }
    reorderAppointmentRows();
}

document.addEventListener('DOMContentLoaded', initAppointmentOverlay);
</script>
