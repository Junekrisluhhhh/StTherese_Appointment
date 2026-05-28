<?php
session_start();
include_once 'db.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$message = '';
$onlinePaymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0')) === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newValue = isset($_POST['online_payment_enabled']) && $_POST['online_payment_enabled'] === '1' ? '1' : '0';
    $saveSuccess = setSetting($conn, 'online_payment_enabled', $newValue);
    if ($saveSuccess) {
        $onlinePaymentEnabled = intval($newValue) === 1;
        $message = 'Online payment option has been updated to ' . ($onlinePaymentEnabled ? 'ON' : 'OFF') . '.';
        if (function_exists('logAdminAction')) {
            logAdminAction($conn, $_SESSION['user']['name'] ?? $_SESSION['user']['email'] ?? 'Admin', 'Toggle online payment', $onlinePaymentEnabled ? 'ON' : 'OFF');
        }
    } else {
        $message = 'Unable to update payment option. Please try again.';
    }

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $saveSuccess,
            'message' => $message,
            'onlinePaymentEnabled' => $onlinePaymentEnabled
        ]);
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Option</title>
    <link rel="stylesheet" href="../assets/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/</style>bootstrap.min.css">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f4f6f8;
            font-family: Arial, Helvetica, sans-serif;
        }
        .card {
            width: min(600px, calc(100% - 32px));
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 18px 40px rgba(0,0,0,0.12);
            padding: 32px;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 999px;
            font-weight: 700;
            letter-spacing: 0.4px;
            color: #fff;
        }
        .status-on { background: #28a745; }
        .status-off { background: #dc3545; }
        .notice {
            margin-top: 16px;
            padding: 12px 16px;
            border-radius: 14px;
            background: #e9f7ef;
            color: #175f34;
        }
        .btn-toggle {
            width: 100%;
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 16px;
            font-weight: 700;
            border: none;
            cursor: pointer;
        }
        .btn-back {
            display: inline-block;
            margin-top: 16px;
            text-decoration: none;
            color: #1a4a72;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1 style="font-size: 28px; margin-bottom: 8px;">Online Payment Control</h1>
        <p style="color: #555; margin-top: 0;">Use this admin setting to enable or disable online payments for appointment bookings.</p>

        <?php if ($message): ?>
            <div class="notice"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div style="margin: 22px 0; display: flex; align-items: center; gap: 12px;">
            <span class="status-pill <?php echo $onlinePaymentEnabled ? 'status-on' : 'status-off'; ?>">
                <i class="fa-solid fa-toggle-<?php echo $onlinePaymentEnabled ? 'on' : 'off'; ?>"></i>
                Online Payments are <?php echo $onlinePaymentEnabled ? 'ON' : 'OFF'; ?>
            </span>
        </div>

        <form method="post" action="Payment_option.php">
            <input type="hidden" name="online_payment_enabled" value="<?php echo $onlinePaymentEnabled ? '0' : '1'; ?>">
            <button type="submit" class="btn-toggle" style="background: <?php echo $onlinePaymentEnabled ? '#dc3545' : '#28a745'; ?>; color: #fff;">
                Turn <?php echo $onlinePaymentEnabled ? 'OFF' : 'ON'; ?> Online Payments
            </button>
        </form>

        <div class="notice" style="background: #fff3cd; color: #66512c;">
            <?php if ($onlinePaymentEnabled): ?>
                Staff and users can now submit online payment confirmations. Online payment buttons will appear across the user interface.
            <?php else: ?>
                Online payment links are disabled. Users will see walk-in payment instructions instead and cannot submit online payment requests.
            <?php endif; ?>
        </div>

        <a href="admin_dashboard.php" class="btn-back">&larr; Back to Admin Dashboard</a>
    </div>
</body>
</html>
