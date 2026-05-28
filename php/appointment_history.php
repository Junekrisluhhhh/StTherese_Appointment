<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$user = $_SESSION['user'];

// Check if viewing detailed history for a specific appointment
$showDetails = false;
$appointmentDetails = null;
if (isset($_GET['id'])) {
    $appointmentId = intval($_GET['id']);
    // Verify the appointment belongs to the user and get details
    $stmt = $conn->prepare("
        SELECT a.*, u.name,
               COALESCE(SUM(t.amount), 0) AS paid_amount
        FROM appointments a 
        JOIN users u ON a.user_id = u.id 
        LEFT JOIN transactions t ON a.id = t.appointment_id AND t.status = 'completed'
        WHERE a.id = ? AND a.user_id = ?
        GROUP BY a.id
    ");
    $stmt->bind_param("ii", $appointmentId, $user['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $appointmentDetails = $result->fetch_assoc();
        $showDetails = true;
    }
    $stmt->close();
}

// Get all user's appointments
$stmt = $conn->prepare("SELECT * FROM appointments WHERE user_id = ? ORDER BY appointment_date DESC");
$stmt->bind_param("i", $user['id']);
$stmt->execute();
$appointments = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment History</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url("../image/st therese.jpg") no-repeat center center fixed;
            background-size: cover;
            color: #DFD0B8;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 30px;
            margin: 0;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #35383dbe;
            padding: 25px 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.4);
        }
        h2, h3 {
            color: #DFD0B8;
        }
        .appointment {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #DFD0B8;
        }
        .appointment-info p {
            margin: 4px 0;
            font-size: 1.1rem;
            color: #FFD369;
        }
        .history-list {
            list-style-type: none;
            padding-left: 0;
            max-height: 250px;
            overflow-y: auto;
            margin-top: 10px;
        }
        .history-list li {
            background-color: #222831;
            border-left: 5px solid #DFD0B8;
            margin-bottom: 10px;
            padding: 12px 20px;
            border-radius: 6px;
            transition: background-color 0.3s ease;
            cursor: default;
        }
        .history-list li:hover {
            background-color: #2a2f36;
        }
        .history-action {
            font-weight: 700;
            font-size: 1.05rem;
            margin-bottom: 5px;
            color: #FFD369;
        }
        .history-date {
            font-size: 0.9rem;
            color: #a1a1a1;
            font-style: italic;
        }
        .no-history {
            color: #EF476F;
            font-weight: 600;
            margin: 10px 0;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            text-decoration: none;
            color: #DFD0B8;
            font-weight: 700;
            font-size: 1rem;
            border: 2px solid #DFD0B8;
            padding: 8px 18px;
            border-radius: 6px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        .back-link a:hover {
            background-color: #DFD0B8;
            color: #222831; 
        }
        a.details-link {
            display: inline-block;
            margin-top: 6px;
            font-size: 0.9rem;
            color: #DFD0B8;
            font-weight: 600;
            text-decoration: underline;
        }
        a.details-link:hover {
            color: #FFD369;
        }
        /* Details Modal (match admin dashboard modal) */
        .details-modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            justify-content: center;
            align-items: center;
            z-index: 4000;
            padding: 20px;
        }

        .details-modal.open { display: flex; }

        .details-content {
            background: linear-gradient(145deg, rgba(34, 40, 49, 0.98), rgba(20, 25, 32, 0.95));
            padding: 35px 40px;
            width: 600px;
            max-width: 95%;
            border-radius: 14px;
            max-height: 90%;
            overflow-y: auto;
            color: #dfd0b8;
            border: 1px solid #FFB800;
            position: relative;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.8);
        }

        .details-content .close-btn {
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            color: #FFB800;
            cursor: pointer;
        }

        .details-content h2 {
            color: #FFB800;
            font-size: 26px;
            margin-bottom: 25px;
            border-bottom: 2px solid #FFB800;
            padding-bottom: 15px;
            text-align: center;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 16px;
            margin-bottom: 20px;
            font-size: 18px;
        }

        .detail-label { font-weight: 700; color: #FFB800; font-size: 18px; }
        .detail-value { color: #dfd0b8; font-size: 18px; }

        .details-content a { color: #007bff; font-weight: 700; text-decoration: underline; }

        .close-modal { position: absolute; top: 15px; right: 20px; font-size: 2rem; color: #FFB800; }

        /* Light mode support */
        html[data-theme="light"] .detail-value,
        body.light-mode .detail-value {
            color: #111;
        }

        html[data-theme="light"] .detail-value a,
        body.light-mode .detail-value a {
            color: #007bff;
            font-weight: 700;
            text-decoration: underline;
        }

        html[data-theme="light"] .details-modal,
        body.light-mode .details-modal {
            background: rgba(0,0,0,0.35);
        }

        html[data-theme="light"] .details-content,
        body.light-mode .details-content {
            background: #ffffff;
            color: #111;
            border-color: rgba(0,0,0,0.12);
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        html[data-theme="light"] .details-content .close-btn,
        body.light-mode .details-content .close-btn {
            color: #003366;
        }

        html[data-theme="light"] .details-content h2,
        body.light-mode .details-content h2 {
            color: #003366;
            border-bottom-color: #003366;
        }

        html[data-theme="light"] .detail-label,
        body.light-mode .detail-label {
            color: #003366;
        }

        html[data-theme="light"] .req-link,
        body.light-mode .req-link {
            color: #007bff;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .details-content {
                padding: 25px 20px;
                width: 95%;
                font-size: 16px;
            }
            .details-grid {
                grid-template-columns: 1fr;
                gap: 12px;
                font-size: 16px;
            }
            .detail-label, .detail-value {
                font-size: 16px;
            }
        }

        /* Status and payment classes */
        .pending, .approved, .denied {
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 18px;
            display: inline-block;
        }
        .pending { background-color: #ff6b6b; color: #fff; }
        .approved { background-color: #00ffcc; color: #000; }
        .denied { background-color: #ee5253; color: #fff; }
        .payment-full { color: #5FD68D; font-weight: 900; font-size: 22px; }
        .payment-half { color: #fcbf49; font-weight: 900; font-size: 22px; }
        .payment-notpaid { color: #D66B5F; font-weight: 900; font-size: 22px; }

        /* Requirement link styling */
        .req-link {
            color: #ffffff;
            text-decoration: underline;
            font-weight: 600;
        }
        .req-link:hover {
            color: #cccccc;
        }
    </style>
    <link rel="stylesheet" href="../css/theme.css">
    <script src="../js/theme-toggle.js" defer></script>
    <script>
      // Persist theme selection (light/dark) across refreshes
      (function () {
        try {
          const saved = localStorage.getItem('theme');
          if (saved === 'dark' || saved === 'light') {
            document.documentElement.setAttribute('data-theme', saved);
            document.body.classList.toggle('dark-mode', saved === 'dark');
            document.body.classList.toggle('light-mode', saved === 'light');
          }
        } catch (e) {
          // ignore localStorage errors
        }
      })();
    </script>
</head>
<body>
<div class="container">
    <h2>Your Appointment Histories</h2>

    <?php if ($appointments->num_rows === 0): ?>
        <p>No appointments found.</p>
    <?php else: ?>  
        <?php while ($appt = $appointments->fetch_assoc()): ?>
            <div class="appointment">
                <h3>Appointment #<?= htmlspecialchars($appt['id']) ?></h3>
                <div class="appointment-info">
                    <p><strong>Type:</strong> <?= htmlspecialchars($appt['type']) ?></p>
                    <p><strong>Date:</strong> <?= date("F j, Y, g:i A", strtotime($appt['appointment_date'])) ?></p>
                </div>
                <?php
                // Get history for this appointment
                $stmt = $conn->prepare("SELECT * FROM appointment_history WHERE appointment_id = ? ORDER BY action_date DESC");
                $stmt->bind_param("i", $appt['id']);
                $stmt->execute();
                $history = $stmt->get_result();
                ?>
                <?php if ($history->num_rows === 0): ?>
                    <p class="no-history">No history records for this appointment.</p>
                <?php else: ?>
                    <ul class="history-list">
                        <?php while ($row = $history->fetch_assoc()): ?>
                            <li>
                                <div class="history-action"><?= htmlspecialchars($row['action']) ?></div>
                                <div class="history-date"><?= date('F j, Y, g:i A', strtotime($row['action_date'])) ?></div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php endif; ?>
                <a class="details-link" href="appointment_history.php?id=<?= intval($appt['id']) ?>">View Detailed History</a>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>

    <div class="back-link">
        <a href="dashboard.php">← Back to Dashboard</a>
    </div>
</div>

<!-- Details Modal -->
<?php if ($showDetails && $appointmentDetails): ?>
<div id="detailsModal" class="details-modal open">
    <div class="details-content">
        <h2>Appointment Details</h2>
        <div class="details-grid">
            <div class="detail-label">Parishioner Name:</div>
            <div class="detail-value"><?= htmlspecialchars($appointmentDetails['name']) ?></div>
            <div class="detail-label">Service Type:</div>
            <div class="detail-value"><?= htmlspecialchars($appointmentDetails['type']) ?></div>
            <div class="detail-label">Requested Date:</div>
            <div class="detail-value"><?= htmlspecialchars($appointmentDetails['appointment_date']) ?></div>
            <div class="detail-label">Status:</div>
            <div class="detail-value">
                <?php
                    $approvalStatus = $appointmentDetails['approved'];
                    if ($approvalStatus === null) echo '<span class="pending">Pending</span>';
                    elseif ($approvalStatus == 1) echo '<span class="approved">Approved</span>';
                    elseif ($approvalStatus == 2) echo '<span class="denied">Cancelled</span>';
                    else echo '<span class="denied">Denied</span>';
                ?>
            </div>
            <div class="detail-label">Payment Status:</div>
            <div class="detail-value">
                <?php 
                    $totalPrice = floatval($appointmentDetails['price'] ?? 0);
                    $paidAmount = floatval($appointmentDetails['paid_amount'] ?? 0);
                    $remaining = $totalPrice - $paidAmount;
                    
                    $paymentStatus = $appointmentDetails['payment_status'] ?? 'Not Paid';
                    if ($remaining <= 0) {
                        $displayStatus = 'Full Paid';
                        $class = 'payment-full';
                    } elseif ($paidAmount > 0) {
                        $displayStatus = 'Partial Payment';
                        $class = 'payment-half';
                    } else {
                        $displayStatus = 'Not Paid';
                        $class = 'payment-notpaid';
                    }
                ?>
                <span class="payment-status <?= $class ?>"><?= htmlspecialchars($displayStatus) ?></span>
                <br>
                <small>
                    <strong>Paid:</strong> ₱<?= number_format($paidAmount, 2) ?> | 
                    <strong>Remaining:</strong> ₱<?= number_format($remaining, 2) ?>
                </small>
            </div>
            <div class="detail-label">Extra Information:</div>
            <div class="detail-value">
                <?php 
                    if (!empty($appointmentDetails['extra_info'])) {
                        $extra = json_decode($appointmentDetails['extra_info'], true);
                        if (is_array($extra)) {
                            echo "<ul>";
                            foreach ($extra as $key => $value) {
                                echo "<li><strong>" . htmlspecialchars(ucwords(str_replace('_',' ',$key))) . ":</strong> " . htmlspecialchars($value) . "</li>";
                            }
                            echo "</ul>";
                        } else echo "<p>" . htmlspecialchars($appointmentDetails['extra_info']) . "</p>";
                    } else echo "<p><em>None</em></p>";
                ?>
            </div>
            <div class="detail-label">Requirements:</div>
            <div class="detail-value">
                <?php
                $requirements = !empty($appointmentDetails['requirements']) ? json_decode($appointmentDetails['requirements'], true) : [];
                if ($requirements && is_array($requirements)) {
                    echo "<ul>";
                    foreach ($requirements as $file) {
                        echo "<li><a class='req-link' href='" . htmlspecialchars($file) . "' target='_blank'>View Document</a></li>";
                    }
                    echo "</ul>";
                } else {
                    echo "<p><em>None</em></p>";
                }
                ?>
            </div>
        </div>
        <button class="close-btn" onclick="closeDetails()">✖</button>
    </div>
</div>
<?php endif; ?>

<script>
function closeDetails() {
    window.location.href = 'appointment_history.php';
}
</script>
</body>
</html>
