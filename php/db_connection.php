<?php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'sttherese_appointment';

// Create connection
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Ensure UTF-8 support
$conn->set_charset('utf8mb4');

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
?>
