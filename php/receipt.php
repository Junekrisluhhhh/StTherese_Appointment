<?php
session_start();
include "db.php";

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
// Dashboard URL
$role = $_SESSION['user']['role'] ?? 'user';
if ($role === 'admin') {
    $dashboard_url = 'admin_dashboard.php';
} elseif ($role === 'staff') {
    $dashboard_url = 'staff_dashboard.php';
} else {
    $dashboard_url = 'user_dashboard.php';
}

// Appointment ID from GET or session
$appointment_id = intval($_GET['appointment_id'] ?? 0);
if ($appointment_id <= 0 && isset($_SESSION['last_appointment_id'])) {
    $appointment_id = intval($_SESSION['last_appointment_id']);
}

if ($appointment_id <= 0) {
    echo "<h2>Receipt: appointment id missing</h2><p>No appointment id provided. Please contact support.</p>";
    exit;
}

// Fetch appointment
$stmt = $conn->prepare("
    SELECT a.*, u.name AS owner_name, u.email AS owner_email,
           COALESCE(a.created_at, a.appointment_date) AS booked_time
    FROM appointments a
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.id = ? AND a.is_deleted = 0
    LIMIT 1
");

if (!$stmt) {
    echo "Database error preparing statement: " . htmlspecialchars($conn->error);
    exit;
}
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$res = $stmt->get_result();
$appt = $res->fetch_assoc();
$stmt->close();

if (!$appt) {
    echo "<h2>Appointment not found</h2><p>No appointment found with id: <strong>" . htmlspecialchars($appointment_id) . "</strong>.</p>";
    exit;
}

// Check ownership
$currentUserId = intval($_SESSION['user']['id']);
if ($appt['user_id'] != $currentUserId) {
    echo "<h2>Permission denied</h2><p>You do not have permission to view this receipt.</p>";
    exit;
}

// Prices & payment
$price = floatval($appt['price']);
$downpayment = round($price / 2, 2);
$formattedTotal = number_format($price, 2);
$formattedDown = number_format($downpayment, 2);
$apptDate = $appt['appointment_date'] ?: 'TBA';
$bookedTime = isset($appt['booked_time']) && $appt['booked_time'] ? date('M d, Y \a\t g:i A', strtotime($appt['booked_time'])) : 'Unknown';
$service = htmlspecialchars($appt['type']);
$apptNumber = intval($appt['id']);
$ownerName = htmlspecialchars($appt['owner_name'] ?? ($_SESSION['user']['name'] ?? 'User'));
$ownerEmail = htmlspecialchars($appt['owner_email'] ?? ($_SESSION['user']['email'] ?? ''));
$feedbackAlreadySubmitted = intval($appt['survey_submitted'] ?? 0);

// Online payment & transaction info
$onlinePaymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0'));
$paidSoFar = getTransactionSum($conn, $apptNumber); 
$isFullyPaid = ($paidSoFar >= ($price - 0.001));

// Calculate remaining balance - show progress toward full price
$remaining = max(0, round($price - $paidSoFar, 2));

// Payment status
$stmtCnt = $conn->prepare("SELECT COUNT(*) FROM transactions WHERE appointment_id = ? AND status = 'pending'");
if ($stmtCnt) {
    $stmtCnt->bind_param("i", $apptNumber);
    $stmtCnt->execute();
    $stmtCnt->bind_result($pendingCount);
    $stmtCnt->fetch();
    $stmtCnt->close();
} else $pendingCount = 0;

if ($isFullyPaid) {
    $paymentStatus = 'Paid';
} elseif ($pendingCount > 0) {
    $paymentStatus = 'Pending Verification';
} elseif ($paidSoFar > 0) {
    $paymentStatus = 'Partial Payment';
} else {
    $paymentStatus = 'Not Paid';
}

// Last completed transaction
$lastCompletedTx = null;
$stmtC = $conn->prepare("SELECT id, appointment_id, user_id, amount, method, status, reference, created_at FROM transactions WHERE appointment_id = ? AND status = 'completed' ORDER BY created_at DESC LIMIT 1");
if ($stmtC) {
    $stmtC->bind_param("i", $apptNumber);
    $stmtC->execute();
    $resC = $stmtC->get_result();
    $lastCompletedTx = $resC->fetch_assoc();
    $stmtC->close();
}

// OR Number
$orNumber = '';
if ($lastCompletedTx) {
    $dt = date('Ymd', strtotime($lastCompletedTx['created_at']));
    $orNumber = sprintf('OR-%s-%04d', $dt, intval($lastCompletedTx['id']));
}

// Feedback redirect counter
if (!isset($_SESSION['feedback_redirect_count'])) $_SESSION['feedback_redirect_count'] = 0;
$redirectCount = $_SESSION['feedback_redirect_count'];
if (isset($_GET['from_feedback']) && $_GET['from_feedback'] == '1') {
    $_SESSION['feedback_redirect_count']++;
    $redirectCount = $_SESSION['feedback_redirect_count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php if ($isFullyPaid) echo 'Official Receipt'; else echo 'Payment Reminder'; ?> — Appointment #<?= $apptNumber ?></title>
<?php
$rootPath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootPath) === 'php') {
    $rootPath = dirname($rootPath);
}
if ($rootPath === '') { $rootPath = '/'; } else { $rootPath = $rootPath . '/'; }
?>
<base href="<?php echo htmlspecialchars($rootPath, ENT_QUOTES, 'UTF-8'); ?>">
<link href="assets/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: url("../image/st therese.jpg") no-repeat center center fixed;
    background-size: cover;
    color: var(--receipt-text);
    margin: 0; padding: 20px;
}
body::before {
    content: "";
    position: fixed; top: 0; left: 0;
    width: 100%; height: 100%;
    background: url("../image/st therese.jpg") no-repeat center center fixed;
    background-size: cover;
    filter: blur(8px); z-index: -1;
    pointer-events: none; opacity: 0.9;
}
.container {
    max-width: 850px; margin: 40px auto;
    background: var(--receipt-container-bg); border-radius: 12px; padding: 35px;
    box-shadow: 0 16px 50px rgba(0,0,0,0.3); border-top: 8px solid var(--receipt-container-border);
    backdrop-filter: blur(10px); position: relative; z-index: 1;
}
.section {
    margin: 22px 0; padding: 20px 25px;
    background: var(--receipt-section-bg); border-radius: 10px;
    border-left: 6px solid var(--receipt-section-border); box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}
.total { font-size: 19px; font-weight: 700; color: var(--receipt-text); margin-top:8px; }
.note { color: var(--receipt-note); font-size: 14px; line-height: 1.7; }
.paybox { display: flex; gap: 15px; margin-top: 25px; flex-wrap: wrap; justify-content: center; }
.btn { padding: 12px 22px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; transition: 0.2s; }
.btn-muted { background: var(--receipt-button-bg); color: var(--receipt-button-fg); font-weight: 600; }
.btn-muted:hover { background: var(--receipt-button-hover); }
.status-badge { padding: 8px 12px; border-radius: 8px; font-weight: 700; display: inline-block; }
.status-paid { background: var(--receipt-status-paid-bg); color: var(--receipt-status-paid-fg); }
.status-partial { background: var(--receipt-status-partial-bg); color: var(--receipt-status-partial-fg); }
.status-pending { background: var(--receipt-status-pending-bg); color: var(--receipt-status-pending-fg); }
.status-unpaid { background: var(--receipt-status-unpaid-bg); color: var(--receipt-status-unpaid-fg); }
.church { color: var(--receipt-church); }
.modal-backdrop { z-index: 1040 !important; }
.modal { z-index: 1050 !important; pointer-events:auto; }
.modal-dialog { pointer-events:auto; }

.amount-paid { color: var(--receipt-status-paid-fg); font-weight: 600; }
.remaining-balance { color: var(--receipt-status-unpaid-fg); font-weight: 600; }
.receipt-note-box { margin-top: 15px; padding: 12px; background: var(--receipt-note-box-bg); border-left: 4px solid var(--receipt-status-paid-bg); border-radius: 4px; }
.receipt-reference { font-size: 0.9em; color: var(--receipt-note); margin-top: 5px; }
.receipt-or { color: var(--receipt-status-paid-fg); font-weight: 700; }
.btn-primary { background: var(--receipt-button-bg); color: var(--receipt-button-fg); }
.modal-custom { background: var(--panel-bg); border: 2px solid var(--accent); border-radius: 15px; color: var(--fg); }
.account-info { margin-top: 10px; font-size: 11px; color: var(--fg); background: var(--panel-bg); padding: 8px; border-radius: 4px; display: none; }
.qr-box { background: var(--panel-bg); border: 1px solid rgba(255,255,255,0.12); }
</style>
<link rel="stylesheet" href="../css/theme.css">
<script src="../js/theme-toggle.js" defer></script>
</head>
<body>
<div class="container">
    <div class="header d-flex justify-content-between align-items-center mb-3">
        <div>
            <div class="title fs-4 fw-bold"><?php if ($isFullyPaid) echo 'Official Receipt'; else echo 'Payment Reminder'; ?></div>
            <div class="church fw-semibold">St. Therese Church</div>
        </div>
        <div class="text-end">
            <div class="small">Issued to</div>
            <div><?= $ownerName ?></div>
            <div class="small"><?= $ownerEmail ?></div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end; margin-bottom:12px;">
        <?php
        $statusClass = [
            'Paid' => 'status-paid',
            'Partial Payment' => 'status-partial',
            'Pending Verification' => 'status-pending',
            'Not Paid' => 'status-unpaid'
        ][$paymentStatus] ?? 'status-unpaid';
        ?>
        <div class="status-badge <?= $statusClass ?>">
            Status: <?= $paymentStatus ?><?php if($paymentStatus=='Pending Verification') echo " ($pendingCount)"; ?>
        </div>
    </div>

    <div class="section">
        <div class="fw-bold text-warning mb-2">Appointment #<?= $apptNumber ?></div>
        <div><strong>Booked:</strong> <?= htmlspecialchars($bookedTime) ?></div>
        <div><strong>Scheduled:</strong> <?= htmlspecialchars($apptDate) ?></div>
        <div class="mt-2 pt-2 border-top border-secondary">
            <div><strong>Service:</strong> <?= $service ?></div>
            <div><strong>Details:</strong> <?= nl2br(htmlspecialchars($appt['reason'] ?? 'N/A')) ?></div>
        </div>
    </div>

    <div class="section">
        <div class="total">💰 Total Fee: ₱<?= $formattedTotal ?></div>
        <div class="mt-2 pt-2 border-top border-secondary">
            <div style="font-size: 16px; margin: 10px 0;">
                <div class="amount-paid">✓ Amount Paid: ₱<?= number_format($paidSoFar, 2) ?></div>
            </div>
            <div style="font-size: 16px; margin: 10px 0;">
                <div class="remaining-balance">⏳ Remaining Balance: ₱<?= number_format($remaining, 2) ?></div>
            </div>
            <?php if ($lastCompletedTx): 
                // Show CASH as reference when online payment is disabled
                $displayReference = (!$onlinePaymentEnabled) ? 'CASH' : htmlspecialchars($lastCompletedTx['reference']);
            ?>
            <div class="receipt-note-box">
                <div><strong>Last Payment:</strong> ₱<?= number_format($lastCompletedTx['amount'], 2) ?> via <?= htmlspecialchars($lastCompletedTx['method']) ?></div>
                <div class="receipt-reference">Reference: <?= $displayReference ?></div>
            </div>
            <?php endif; ?>
            <?php if ($orNumber): ?>
            <div class="receipt-note-box">
                <div class="receipt-or"><strong>Official Receipt No:</strong> <?= htmlspecialchars($orNumber) ?></div>
            </div>
        <?php endif; ?>
        <?php if (!$onlinePaymentEnabled && $remaining > 0): ?>
            <div class="receipt-note-box" style="border-left-color: #f0ad4e;">
                <strong>Notice:</strong> Online payment is currently turned off. Please pay via walk-in within 24 hours to confirm your booking.
            </div>
        <?php endif; ?>
        </div>
    </div>

    <div class="paybox">
        <button type="button" class="btn btn-muted" onclick="handleDashboardRedirect()">Back to Dashboard</button>
        <?php if ($remaining>0 && !$isFullyPaid && $pendingCount==0 && $onlinePaymentEnabled): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#paymentOverlay">PAY ONLINE / CONFIRM</button>
        <?php elseif($pendingCount>0): ?>
            <div class="text-warning fw-bold p-2 border border-warning rounded">Verification Pending</div>
        <?php endif; ?>
        <a href="AppointmentFormLayout.php?type=wedding&success=1&appointment_id=<?= $apptNumber ?>" class="btn btn-muted">Give Feedback</a>
    </div>
</div>

<!-- Payment Overlay Modal -->
<div class="modal fade" id="paymentOverlay" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content modal-custom">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title text-warning">Secure Payment Portal</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4 align-items-start">
                    <div class="col-md-4 text-center">
                        <div class="p-3 rounded qr-box" style="display:inline-block;">
                            <img id="qrCode" src="" style="width:200px;height:200px;" alt="QR Code">
                            <p class="mt-2 mb-0 fw-bold text-dark" style="font-size:13px;">SCAN TO PAY</p>
                            <div id="accountInfo" class="account-info">
                                <strong>Account:</strong>
                                <div id="accountNumber" style="margin-top:5px; word-break:break-all;"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <form method="post" action="pay.php">
                            <input type="hidden" name="appointment_id" value="<?= $apptNumber ?>">
                            <div class="mb-3">
                                <label class="small text-warning" for="paymentMethod">Payment Method</label>
                                <select name="method" id="paymentMethod" required class="form-select bg-dark text-white border-secondary" onchange="updateQRCode()">
                                    <option value="">Select Payment Method</option>
                                    <optgroup label="E-Wallet">
                                        <option value="E-Wallet - GCash" data-account="09171234567" data-name="GCash">GCash - 0917 123 4567</option>
                                        <option value="E-Wallet - Maya" data-account="09181234567" data-name="Maya">Maya - 0918 123 4567</option>
                                    </optgroup>
                                    <optgroup label="Bank Transfer">
                                        <option value="Bank - BDO" data-account="BDO: 123-456-789-0" data-name="BDO">BDO - 123-456-789-0</option>
                                        <option value="Bank - BPI" data-account="BPI: 098-765-432-1" data-name="BPI">BPI - 098-765-432-1</option>
                                        <option value="Bank - Metrobank" data-account="Metrobank: 654-321-987-0" data-name="Metrobank">Metrobank - 654-321-987-0</option>
                                        <option value="Bank - Landbank" data-account="Landbank: 789-012-345-6" data-name="Landbank">Landbank - 789-012-345-6</option>
                                    </optgroup>
                                    <optgroup label="Over the Counter">
                                        <option value="Over the Counter" data-account="Walk-in / Parish Office" data-name="Walk-in">Walk-in / Parish Office</option>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="small text-warning" for="amountField">Amount Paid (₱)</label>
                                <input type="number" id="amountField" name="amount" step="0.01" class="form-control bg-dark text-white border-secondary" value="<?= $remaining ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="small text-warning" for="referenceField">Reference Number</label>
                                <input type="text" id="referenceField" name="reference" class="form-control bg-dark text-white border-secondary" placeholder="Enter reference number (GCash / Bank). Use 'CASH' for walk-in" onchange="handleReferenceChange()">
                            </div>
                            <button type="submit" class="btn btn-success w-100 fw-bold">SUBMIT PAYMENT</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function handleDashboardRedirect() {
    window.location.href = '<?= $dashboard_url ?>';
}

function updateQRCode() {
    const method = document.getElementById('paymentMethod');
    const selectedOption = method.options[method.selectedIndex];
    const account = selectedOption.getAttribute('data-account');
    const methodName = selectedOption.getAttribute('data-name');
    const amount = document.getElementById('amountField').value || '<?= $remaining ?>';
    
    if (!methodName) {
        document.getElementById('qrCode').src = '';
        document.getElementById('accountInfo').style.display = 'none';
        return;
    }
    
    // Auto-fill reference for Walk-in payment
    if (methodName === 'Walk-in') {
        document.getElementById('referenceField').value = 'CASH';
    }
    
    // Generate QR code data for each payment method
    let qrData = '';
    switch(methodName) {
        case 'GCash':
            qrData = 'GCash:' + account + ' Amount:' + amount + ' Ref:' + '<?= $apptNumber ?>';
            break;
        case 'Maya':
            qrData = 'Maya:' + account + ' Amount:' + amount + ' Ref:' + '<?= $apptNumber ?>';
            break;
        case 'BDO':
        case 'BPI':
        case 'Metrobank':
        case 'Landbank':
            qrData = methodName + ':' + account + ' Amount:' + amount + ' Ref:' + '<?= $apptNumber ?>';
            break;
        case 'Walk-in':
            qrData = 'Walk-in Payment Appointment #<?= $apptNumber ?> Amount:' + amount;
            break;
        default:
            qrData = method.value + ' Amount:' + amount + ' Ref:' + '<?= $apptNumber ?>';
    }
    
    // Generate QR code image
    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(qrData);
    document.getElementById('qrCode').src = qrUrl;
    
    // Display account information
    if (methodName !== 'Walk-in') {
        document.getElementById('accountNumber').textContent = account;
        document.getElementById('accountInfo').style.display = 'block';
    } else {
        document.getElementById('accountInfo').style.display = 'none';
    }
}

function handleReferenceChange() {
    // Called when user manually changes reference field
    // Can add custom validation here if needed
}

// Update QR code when amount changes
document.getElementById('amountField').addEventListener('change', updateQRCode);

document.addEventListener('DOMContentLoaded', function() {
    const apptId = "<?= $apptNumber ?>";

    // Show feedback only once, after 2 minutes (120000 ms)
    if (!localStorage.getItem('feedback_seen_' + apptId)) {
        setTimeout(() => {
            const feedbackModalElem = document.getElementById('feedbackModal');
            if (feedbackModalElem) {
                const feedbackModal = new bootstrap.Modal(feedbackModalElem);
                feedbackModal.show();
            } else {
                // fallback: redirect to feedback page if modal not used
                window.location.href = 'AppointmentFormLayout.php?type=wedding&success=1&appointment_id=<?= $apptNumber ?>&from_feedback=1';
            }
            // Mark as seen
            localStorage.setItem('feedback_seen_' + apptId, 'true');
        }, 120000); // 2 minutes in milliseconds
    }
    
    // Set default QR code when modal opens
    document.getElementById('paymentOverlay').addEventListener('shown.bs.modal', function() {
        // Set default to GCash if no method selected
        if (!document.getElementById('paymentMethod').value) {
            document.getElementById('paymentMethod').value = 'E-Wallet - GCash';
            updateQRCode();
        }
    });
});
</script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
