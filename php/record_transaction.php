<?php
// Enable detailed error output for debugging during development.
// In production, set display_errors to 0 and log errors instead.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../php-errors.log');

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log('[record_transaction] ERROR (' . $errno . '): ' . $errstr . ' at ' . $errfile . ':' . $errline);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $errstr]);
    exit;
});

set_exception_handler(function(Throwable $e) {
    error_log('[record_transaction] EXCEPTION: ' . get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit;
});

try {
    include 'db.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server initialization error']);
    error_log('[record_transaction] DB include failed: ' . $e->getMessage());
    exit;
}

function jsonResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function logTransactionDebug($context, $data = []) {
    error_log('[record_transaction] ' . $context . ' | ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

logTransactionDebug('Request started', ['method' => $_SERVER['REQUEST_METHOD'], 'post_keys' => array_keys($_POST)]);

$sessionRole = strtolower(trim($_SESSION['user']['role'] ?? ''));
if (!isset($_SESSION['user']) || $sessionRole !== 'user') {
    logTransactionDebug('Auth check failed', ['session_user_exists' => isset($_SESSION['user']), 'role' => $sessionRole]);
    jsonResponse(false, 'Unauthorized action.');
}

$userId = intval($_SESSION['user']['id']);

if ($userId <= 0) {
    logTransactionDebug('Invalid user ID', ['user_id' => $userId]);
    jsonResponse(false, 'Invalid user session.');
}

logTransactionDebug('Auth check passed', ['user_id' => $userId]);

$appointmentId = intval($_POST['appointment_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$method = trim($_POST['method'] ?? '');
$reference = trim($_POST['reference_number'] ?? '');

logTransactionDebug('Input parsed', ['appointmentId' => $appointmentId, 'amount' => $amount, 'method' => $method]);

try {
    $onlinePaymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0'));
    logTransactionDebug('Online payment setting retrieved', ['onlinePaymentEnabled' => $onlinePaymentEnabled]);
} catch (Throwable $e) {
    logTransactionDebug('getSetting() failed', ['error' => $e->getMessage()]);
    jsonResponse(false, 'Could not check payment settings: ' . $e->getMessage());
}
$isWalkinMethod = stripos($method, 'walk-in') !== false || stripos($method, 'walkin') !== false || strcasecmp($method, 'CASH') === 0 || strcasecmp($method, 'Over the Counter') === 0;

logTransactionDebug('Walk-in method check', ['method' => $method, 'isWalkinMethod' => $isWalkinMethod]);

if (!$onlinePaymentEnabled && !$isWalkinMethod) {
    jsonResponse(false, 'Online payment is currently disabled. Please pay via walk-in at the parish office.');
}

if ($appointmentId <= 0) {
    jsonResponse(false, 'Invalid appointment identifier.');
}

if ($amount <= 0) {
    jsonResponse(false, 'Payment amount must be greater than zero.');
}

if ($method === '') {
    jsonResponse(false, 'Payment method is required.');
}

if ($reference === '' && $isWalkinMethod) {
    $reference = 'CASH';
}

if ($reference === '' && !$isWalkinMethod) {
    jsonResponse(false, 'Reference number is required for online payment.');
}

$reference = substr(strip_tags($reference), 0, 255);
if ($reference === '') {
    jsonResponse(false, 'Reference number is invalid or empty.');
}

$stmt = $conn->prepare('SELECT id, user_id, price, status FROM appointments WHERE id = ? AND is_deleted = 0 LIMIT 1');
if (!$stmt) {
    logTransactionDebug('Appointment lookup prepare failed', ['appointment_id' => $appointmentId, 'db_error' => $conn->error]);
    jsonResponse(false, 'Database error while validating appointment.');
}
$stmt->bind_param('i', $appointmentId);
$exec_result = $stmt->execute();
logTransactionDebug('Appointment lookup executed', ['exec_result' => $exec_result, 'db_error' => $stmt->error]);
$result = $stmt->get_result();
$appointment = $result ? $result->fetch_assoc() : null;
$stmt->close();

logTransactionDebug('Appointment lookup result', ['appointment_found' => $appointment !== null, 'user_match' => $appointment ? (intval($appointment['user_id']) === $userId) : false]);

if (!$appointment || intval($appointment['user_id']) !== $userId) {
    jsonResponse(false, 'Appointment not found or unauthorized.');
}

$status = 'pending';

logTransactionDebug('About to call recordTransaction', [
    'appointmentId' => $appointmentId,
    'userId' => $userId,
    'amount' => $amount,
    'method' => $method,
    'status' => $status,
    'reference' => $reference
]);

try {
    $recordResult = recordTransaction($conn, $appointmentId, $userId, $amount, $method, $status, $reference);
    logTransactionDebug('recordTransaction returned', ['result' => $recordResult, 'db_error' => $conn->error]);
    
    if (!$recordResult) {
        logTransactionDebug('recordTransaction failed', [
            'appointment_id' => $appointmentId,
            'user_id' => $userId,
            'amount' => $amount,
            'method' => $method,
            'status' => $status,
            'reference' => $reference,
            'db_error' => $conn->error
        ]);
        $dbError = $conn->error ?: 'Unknown database error';
        jsonResponse(false, 'Database error: ' . $dbError);
    }
    
    logTransactionDebug('Payment successfully recorded');
    jsonResponse(true, 'Payment submitted and pending verification.');
} catch (Throwable $e) {
    logTransactionDebug('Unexpected error during transaction save', [
        'exception' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    jsonResponse(false, 'Error: ' . $e->getMessage());
}

exit;
