<?php
$host = 'localhost';
$db = 'sttherese_appointment';
$user = 'root';
$pass = ''; // change if using password

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure UTF-8 support
$conn->set_charset('utf8mb4');

// --- Settings and Transactions helpers ---
if (!function_exists('ensure_settings_table')) {
function ensure_settings_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS settings (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `skey` VARCHAR(191) NOT NULL UNIQUE,
        `svalue` TEXT DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    @ $conn->query("ALTER TABLE settings ADD COLUMN IF NOT EXISTS skey VARCHAR(191) NOT NULL UNIQUE;");
    @ $conn->query("ALTER TABLE settings ADD COLUMN IF NOT EXISTS svalue TEXT DEFAULT NULL;");
}
}

if (!function_exists('getSetting')) {
function getSetting($conn, $key, $default = null) {
    ensure_settings_table($conn);
    $stmt = $conn->prepare("SELECT svalue FROM settings WHERE skey = ? LIMIT 1");
    if (!$stmt) return $default;
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $val = null;
    $stmt->bind_result($val);
    if ($stmt->fetch()) {
        $stmt->close();
        return $val;
    }
    $stmt->close();
    return $default;
}
}

if (!function_exists('setSetting')) {
function setSetting($conn, $key, $value) {
    ensure_settings_table($conn);
    $stmt = $conn->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
    if (!$stmt) return false;
    $stmt->bind_param("ss", $key, $value);
    $res = $stmt->execute();
    $stmt->close();
    return $res;
}
}

if (!function_exists('ensure_transactions_table')) {
function ensure_transactions_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS transactions (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `appointment_id` INT NOT NULL,
        `user_id` INT NOT NULL,
        `amount` DECIMAL(10,2) NOT NULL,
        `method` VARCHAR(50) DEFAULT 'online',
        `status` VARCHAR(50) DEFAULT 'completed',
        `reference` VARCHAR(255) DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

if (!function_exists('ensure_notifications_table')) {
function ensure_notifications_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `staff_id` INT DEFAULT 0,
        `message` TEXT NOT NULL,
        `is_read` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

if (!function_exists('createNotification')) {
function createNotification($conn, $user_id, $staff_id, $message) {
    ensure_notifications_table($conn);
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, staff_id, message) VALUES (?, ?, ?)");
    if (!$stmt) return false;
    $stmt->bind_param("iis", $user_id, $staff_id, $message);
    $res = $stmt->execute();
    $stmt->close();
    return $res;
}
}

if (!function_exists('recordTransaction')) {
function recordTransaction($conn, $appointment_id, $user_id, $amount, $method = 'online', $status = 'completed', $reference = null) {
    ensure_transactions_table($conn);
    
    // Validate and cast all parameters
    $appointment_id = (int)$appointment_id;
    $user_id = (int)$user_id;
    $amount = (float)$amount;
    $method = (string)$method;
    $status = (string)$status;
    $reference = (string)($reference === null ? '' : $reference);
    
    // Validate critical values
    if ($appointment_id <= 0 || $user_id <= 0 || $amount <= 0) {
        error_log('[recordTransaction] Invalid parameters: appointment_id=' . $appointment_id . ' user_id=' . $user_id . ' amount=' . $amount);
        return false;
    }
    
    $stmt = $conn->prepare("INSERT INTO transactions (appointment_id, user_id, amount, method, status, reference) VALUES (?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        error_log('[recordTransaction] Prepare failed: ' . $conn->error);
        return false;
    }
    
    $stmt->bind_param("iidsss", $appointment_id, $user_id, $amount, $method, $status, $reference);
    $res = $stmt->execute();
    
    if (!$res) {
        $error = $stmt->error ? $stmt->error : $conn->error;
        error_log('[recordTransaction] Execute failed: ' . $error . ' | params: appointment_id=' . $appointment_id . ' user_id=' . $user_id . ' amount=' . $amount . ' method=' . $method);
    }
    
    $stmt->close();
    return $res;
}
}

if (!function_exists('getTransactionSum')) {
function getTransactionSum($conn, $appointment_id) {
    ensure_transactions_table($conn);
    $stmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE appointment_id = ? AND status IN ('accepted','completed')");
    if (!$stmt) return 0;
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $sum = 0;
    $stmt->bind_result($sum);
    $stmt->fetch();
    $stmt->close();
    return floatval($sum);
}
}

if (!function_exists('getLastTransaction')) {
function getLastTransaction($conn, $appointment_id) {
    ensure_transactions_table($conn);
    $stmt = $conn->prepare("SELECT id, appointment_id, user_id, amount, method, status, reference, created_at FROM transactions WHERE appointment_id = ? ORDER BY created_at DESC LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
}

if (!function_exists('ensure_users_table')) {
function ensure_users_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(191) DEFAULT NULL,
        `fullname` VARCHAR(191) DEFAULT NULL,
        `email` VARCHAR(191) NOT NULL UNIQUE,
        `contact` VARCHAR(50) DEFAULT NULL,
        `password` VARCHAR(255) DEFAULT NULL,
        `password_hash` VARCHAR(255) DEFAULT NULL,
        `role` VARCHAR(50) DEFAULT 'user',
        `birthdate` DATE DEFAULT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

if (!function_exists('ensure_appointments_table')) {
function ensure_appointments_table($conn) {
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
        `staff_review` VARCHAR(50) DEFAULT NULL,
        `status` VARCHAR(50) DEFAULT 'pending',
        `is_deleted` TINYINT(1) DEFAULT 0,
        `payment_status` VARCHAR(50) DEFAULT 'pending',
        `payment_reference` VARCHAR(191) DEFAULT NULL,
        `survey_submitted` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    // Ensure compatibility columns exist (for legacy DBs)
    @ $conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS reason TEXT DEFAULT NULL;");
    @ $conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS survey_submitted TINYINT(1) DEFAULT 0;");
    @ $conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS staff_review VARCHAR(50) DEFAULT NULL;");
    @ $conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS status VARCHAR(50) DEFAULT 'pending';");
}
}

if (!function_exists('ensure_announcements_table')) {
function ensure_announcements_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `announcements` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `message` TEXT NOT NULL,
        `start_date` DATETIME NOT NULL,
        `end_date` DATETIME NOT NULL,
        `status` VARCHAR(50) DEFAULT 'Active',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

if (!function_exists('ensure_chats_table')) {
function ensure_chats_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS chats (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `sender_id` INT NOT NULL,
        `receiver_id` INT NOT NULL,
        `message` TEXT NOT NULL,
        `is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

if (!function_exists('ensure_admin_actions_table')) {
    function ensure_admin_actions_table($conn) {
        $conn->query("CREATE TABLE IF NOT EXISTS `admin_actions` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `admin_name` VARCHAR(255) NOT NULL,
            `action` VARCHAR(255) NOT NULL,
            `target` VARCHAR(255) DEFAULT NULL,
            `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }
}

if (!function_exists('logAdminAction')) {
    function logAdminAction($conn, $adminName, $action, $target = null) {
        ensure_admin_actions_table($conn);
        $stmt = $conn->prepare('INSERT INTO admin_actions (admin_name, action, target) VALUES (?, ?, ?)');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('sss', $adminName, $action, $target);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}

if (!function_exists('getAppointmentReference')) {
function getAppointmentReference($conn, $appointment_id) {
    // ensure column exists (best-effort)
    @ $conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(191) DEFAULT NULL;");

    $stmt = $conn->prepare("SELECT payment_reference FROM appointments WHERE id = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $ref = null;
    $stmt->bind_result($ref);
    if ($stmt->fetch()) {
        $stmt->close();
        if ($ref && trim($ref) !== '') return $ref;
    } else {
        $stmt->close();
    }

    // generate a friendly reference and save it
    $newRef = 'OR-' . date('Ymd') . '-' . str_pad((string)$appointment_id, 4, '0', STR_PAD_LEFT);
    $up = $conn->prepare("UPDATE appointments SET payment_reference = ? WHERE id = ?");
    if ($up) {
        $up->bind_param("si", $newRef, $appointment_id);
        $up->execute();
        $up->close();
    }
    return $newRef;
}
}

// ========== Available Slots Table ==========
if (!function_exists('ensure_available_slots_table')) {
function ensure_available_slots_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `available_slots` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `slot_datetime` DATETIME NOT NULL,
        `capacity` INT DEFAULT 1,
        `is_booked` TINYINT(1) DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

// ========== Slot Services Mapping Table ==========
if (!function_exists('ensure_slot_services_table')) {
function ensure_slot_services_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS `slot_services` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `slot_id` INT NOT NULL,
        `service_type` VARCHAR(191) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (slot_id) REFERENCES available_slots(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}
}

// Call these table creation functions at startup
ensure_users_table($conn);
ensure_appointments_table($conn);
ensure_announcements_table($conn);
ensure_chats_table($conn);
ensure_notifications_table($conn);
ensure_admin_actions_table($conn);
ensure_available_slots_table($conn);
ensure_slot_services_table($conn);
?>
