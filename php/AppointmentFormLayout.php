<?php
/**
 * AppointmentFormLayout.php  —  Church Appointment Booking System
 *
 * HOW TO RUN IN VS CODE:
 *   1. Open terminal  (Ctrl + `)
 *   2. cd to the folder containing this file AND the background image
 *   3. Run:  php -S localhost:8000
 *   4. Open: http://localhost:8000/AppointmentFormLayout.php
 *
 * REQUIRES: PHP 7.4+   |   Image file: 1775183359150_image.png (same folder)
 *
 * URLs:
 *   ?type=wedding          Wedding (step 1)  ← default
 *   ?type=precana          Pre-Cana Seminar (step 1)
 *   ?type=funeral          Funeral (step 1)
 *   ?type=baptism          Baptism (step 1)
 *   ?type=blessing         Blessing (step 1)
 *   ?type=certification    Certification (single step, no calendar)
 *   ?type=baptism&step=2   Baptism upload page
 *   ?type=precana&step=2   Pre-Cana upload page
 *   ?type=funeral&step=2   Funeral upload page
 */

date_default_timezone_set('Asia/Manila');
session_start();

// Temporary mock user for testing
if (!isset($_SESSION['user'])) {
    $_SESSION['user'] = ['id' => 1, 'name' => 'Test User'];
}

$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
if ($rootUrl === '' || $rootUrl === '/') {
    $rootUrl = '';
}
$imageUrl = $rootUrl . '/image';
$heroBgImage = $imageUrl . '/backgroundd.jfif';
if (!file_exists(__DIR__ . '/../image/backgroundd.jfif')) {
    $heroBgImage = $imageUrl . '/case.jfif';
}

$kioskBgImage = $imageUrl . '/casee.png';
if (!file_exists(__DIR__ . '/../image/casee.png')) {
    $kioskBgImage = $imageUrl . '/case.jfif';
}

include "db.php";
include "service_schedules.php";

// if (!isset($_SESSION['user'])) {
//     header("Location: login.php");
//     exit;
// }

// ── Routing ───────────────────────────────────────────────────────────────────
$type = strtolower(trim($_GET['type'] ?? 'wedding'));
$step = (int)($_GET['step'] ?? 1);

$valid_types = ['wedding', 'precana', 'funeral', 'baptism', 'blessing', 'certification'];
if (!in_array($type, $valid_types, true)) $type = 'wedding';

$two_step_types = ['precana', 'funeral', 'baptism'];
$has_step2      = in_array($type, $two_step_types);

function resolveServiceType(string $type): string {
    $map = [
        'precana' => 'Pre-Cana Seminar',
        'certification' => 'Certificate Requesting',
        'baptism' => 'Baptism',
        'wedding' => 'Wedding',
        'funeral' => 'Funeral',
        'blessing' => 'Blessing',
    ];
    return $map[strtolower(trim($type))] ?? ucfirst(trim($type));
}

$serviceType = resolveServiceType($type);
$baptismType = ($type === 'baptism') ? ($_GET['baptism_type'] ?? $_POST['baptism_type'] ?? 'Regular') : null;
$requestedMonth = $_GET['month'] ?? date('Y-m');
$cal_month = preg_match('/^\d{4}-\d{2}$/', $requestedMonth) ? $requestedMonth : date('Y-m');

// ── Appointment meta ──────────────────────────────────────────────────────────
$meta = [
    'wedding'       => ['script' => 'Wedding',           'info' => 'INFORMATION'],
    'precana'       => ['script' => 'Pre - Cana Seminar', 'info' => 'INFORMATION'],
    'funeral'       => ['script' => 'Funeral',            'info' => 'INFORMATION'],
    'baptism'       => ['script' => 'Baptism',            'info' => 'INFORMATION'],
    'blessing'      => ['script' => 'Blessing',           'info' => 'INFORMATION'],
    'certification' => ['script' => 'Certification',      'info' => 'INFORMATION'],
];
$cur = $meta[$type];

function buildMonthAvailability($conn, $serviceType, $month, $baptismType = null) {
    $calendar = [];
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = date('Y-m');
    }

    list($year, $monthNum) = explode('-', $month);
    $year = intval($year);
    $monthNum = intval($monthNum);
    if ($monthNum < 1 || $monthNum > 12) {
        $year = intval(date('Y'));
        $monthNum = intval(date('m'));
    }

    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $monthNum, $year);
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $monthNum, $day);
        $dayOfWeekName = date('l', strtotime($dateStr));

        $isValidDay = isValidDateForService($dateStr, $serviceType, $baptismType);
        $hasWedding = hasWeddingOnDate($conn, $dateStr);
        $hasFuneral = hasFuneralOnDate($conn, $dateStr);
        $dayBlocked = isDayBlockedByOtherService($conn, $serviceType, $dateStr);

        if ($dayBlocked) {
            $isValidDay = false;
            $reason = ($serviceType === 'Wedding')
                ? 'Funeral scheduled'
                : 'Wedding scheduled';
            $slots = [];
        } elseif (!$isValidDay) {
            $reason = ($serviceType === 'Pre-Cana Seminar')
                ? 'Only 2nd & 4th Saturdays'
                : 'Service not available on this date';
            $slots = [];
        } else {
            $reason = '';
            $slots = getSlotStatus($conn, $serviceType, $dateStr, $baptismType);
        }

        $availableCount = count(array_filter($slots, function ($slot) { return !$slot['isBooked']; }));

        $calendar[$dateStr] = [
            'date' => $dateStr,
            'dayOfWeek' => $dayOfWeekName,
            'day' => $day,
            'available' => $isValidDay && $availableCount > 0,
            'availableCount' => $availableCount,
            'totalSlots' => count($slots),
            'color' => ($isValidDay && $availableCount > 0) ? '#4CAF50' : '#CCCCCC',
            'slots' => $slots,
            'reason' => $reason,
        ];
    }

    return $calendar;
}

$calendar_data = ($type === 'baptism')
    ? buildMonthAvailability($conn, $serviceType, $cal_month, $baptismType)
    : buildMonthAvailability($conn, $serviceType, $cal_month);

if ($type === 'baptism') {
    $calendar_data_special = buildMonthAvailability($conn, $serviceType, $cal_month, 'Special');
}

$cal_year = date('Y', strtotime($cal_month . '-01'));
$cal_total = date('t', strtotime($cal_month . '-01'));
$cal_offset = (int)date('w', strtotime($cal_month . '-01')); // 0=Sun, 1=Mon, etc.
$day_status = [];
foreach ($calendar_data as $date => $data) {
    $day = (int)date('d', strtotime($date));
    $day_status[$day] = $data['available'] ? 'available' : 'booked';
}

$today_date = date('Y-m-d');
$today_day = (int)date('d');
if (isset($calendar_data[$today_date])) {
    $day_status[$today_day] = 'today';
}

$calendar_payload = ($type === 'baptism')
    ? ['Regular' => $calendar_data, 'Special' => $calendar_data_special]
    : ['default' => $calendar_data];

// ── Form submission ───────────────────────────────────────────────────────────
$submitted = false;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['_submit'])) {
    $action = $_POST['action'] ?? 'submit';

    // For two-step types (baptism, funeral, precana), allow direct submission if on step 1 or 2
    if ($has_step2) {
      if ($step === 1 && $action === 'submit') {
        // Direct submission from step 1 (allow booking)
        processAppointmentSubmission($_POST);
      } elseif ($action === 'next') {
        // Store step 1 data in session and redirect to step 2
        $selected_date = $_POST['selected_date'] ?? '';
        $selected_time = $_POST['selected_slot'] ?? '';
        if (empty($selected_date) || empty($selected_time)) {
          $error = "Please select both date and time.";
        } else {
          $_SESSION['appointment_step1'] = $_POST;
          header("Location: AppointmentFormLayout.php?type=" . urlencode($type) . "&step=2");
          exit;
        }
      } elseif ($step === 2) {
        // Step 2 submission
        $step1Data = $_SESSION['appointment_step1'] ?? [];
        if (empty($step1Data)) {
          $error = "Session expired. Please start over.";
        } else {
          $postData = array_merge($step1Data, $_POST);
          processAppointmentSubmission($postData);
        }
      }
    } else {
      // Direct submission for services without step 2
      processAppointmentSubmission($_POST);
    }
}

function processAppointmentSubmission($postData) {
    global $conn, $type, $submitted, $error, $success;
    
    $user_id = $_SESSION['user']['id'];
    $appointment_type = $postData['type'] ?? '';
    $selected_date = $postData['selected_date'] ?? '';
    $selected_time = $postData['selected_slot'] ?? '';
    $extra_info = [];

    // Validate required fields
    if (empty($selected_date) || empty($selected_time)) {
        $error = "Please select both date and time.";
        return;
    }

    // Build appointment datetime
    $appointment_datetime = $selected_date . ' ' . $selected_time . ':00';

    // Check if slot is available
    if (isSlotBooked($conn, $appointment_type, $appointment_datetime)) {
        $error = "This time slot is already booked. Please choose another time.";
        return;
    }

    // Collect form data based on type
    switch ($appointment_type) {
        case 'Wedding':
            $extra_info['groom_name'] = trim($postData['groom_name'] ?? '');
            $extra_info['bride_name'] = trim($postData['bride_name'] ?? '');
            if (empty($extra_info['groom_name']) || empty($extra_info['bride_name'])) {
                $error = "Groom and bride names are required.";
                return;
            }
            break;
        case 'Baptism':
            $extra_info['baptism_type'] = $postData['baptism_type'] ?? 'Regular';
            $extra_info['child_name'] = trim($postData['child_name'] ?? '');
            // Handle godparent as array or string
            if (isset($postData['godparent'])) {
              if (is_array($postData['godparent'])) {
                // Remove empty entries and trim each name
                $godparents = array_filter(array_map('trim', $postData['godparent']));
                $extra_info['godparent'] = $godparents;
              } else {
                $extra_info['godparent'] = [trim($postData['godparent'])];
              }
            } else {
              $extra_info['godparent'] = [];
            }
            if (empty($extra_info['child_name']) || empty($extra_info['godparent'])) {
              $error = "Child name and at least one godparent are required.";
              return;
            }
            break;
        case 'Funeral':
            $extra_info['deceased_name'] = trim($postData['deceased_name'] ?? '');
            $extra_info['family_contact'] = trim($postData['family_contact'] ?? '');
            $extra_info['date_of_death'] = $postData['date_of_death'] ?? '';
            $extra_info['funeral_type'] = $postData['funeral_type'] ?? '';
            $extra_info['location'] = trim($postData['funeral_location'] ?? '');
            if (empty($extra_info['deceased_name'])) {
                $error = "Deceased name is required.";
                return;
            }
            break;
        case 'Blessing':
            $extra_info['blessing_type'] = trim($postData['blessing_type'] ?? '');
            $extra_info['location'] = trim($postData['location'] ?? '');
            $extra_info['contact'] = trim($postData['contact'] ?? '');
            if (empty($extra_info['blessing_type']) || empty($extra_info['location'])) {
                $error = "Blessing type and location are required.";
                return;
            }
            break;
        case 'Pre-Cana Seminar':
            $extra_info['groom_name'] = trim($postData['groom_name'] ?? '');
            $extra_info['bride_name'] = trim($postData['bride_name'] ?? '');
            if (empty($extra_info['groom_name']) || empty($extra_info['bride_name'])) {
                $error = "Groom and bride names are required.";
                return;
            }
            break;
        case 'Certificate Requesting':
            $extra_info['full_name'] = trim($postData['fullname'] ?? '');
            $extra_info['cert_type'] = trim($postData['cert_type'] ?? '');
            $extra_info['purpose'] = trim($postData['purpose'] ?? '');
            if (empty($extra_info['full_name'])) {
                $error = "Full name is required.";
                return;
            }
            break;
    }

    if ($error) return;

    // Handle file uploads
    $uploaded_files = [];
    if (isset($_FILES['requirements']) && !empty($_FILES['requirements']['name'][0])) {
        $upload_dir = 'uploads/requirements/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        foreach ($_FILES['requirements']['name'] as $key => $filename) {
            $tmp_name = $_FILES['requirements']['tmp_name'][$key];
            $error_code = $_FILES['requirements']['error'][$key];
            $size = $_FILES['requirements']['size'][$key];

            if ($error_code !== UPLOAD_ERR_OK) {
                $error = "Error uploading file: $filename";
                return;
            }

            if ($size > 5 * 1024 * 1024) {
                $error = "File too large: $filename (max 5MB)";
                return;
            }

            $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'jfif', 'docx'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_ext)) {
                $error = "Invalid file type: $filename (allowed: pdf, jpg, jpeg, png, docx)";
                return;
            }

            $new_name = uniqid() . '.' . $ext;
            $destination = $upload_dir . $new_name;

            if (move_uploaded_file($tmp_name, $destination)) {
                $uploaded_files[] = $destination;
            } else {
                $error = "Failed to move uploaded file: $filename";
                return;
            }
        }
    }

    // Calculate price
    $service_prices = [
        "Wedding" => 15000,
        "Regular Baptism" => 500,
        "Special Baptism" => 2500,
        "Blessing" => 1000,
        "Funeral" => 3000,
        "Certificate Requesting" => 200,
        "Pre-Cana Seminar" => 500
    ];
    $price = 0;
    if ($appointment_type === "Baptism") {
        $price = ($extra_info['baptism_type'] === "Special") ? $service_prices['Special Baptism'] : $service_prices['Regular Baptism'];
    } else {
        $price = $service_prices[$appointment_type] ?? 0;
    }

    // Insert appointment
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO appointments (user_id, type, reason, appointment_date, extra_info, price, requirements, is_deleted) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
        $json_extra = json_encode($extra_info);
        $json_files = json_encode($uploaded_files);
        $reason = '';
        $stmt->bind_param("issssis", $user_id, $appointment_type, $reason, $appointment_datetime, $json_extra, $price, $json_files);
        $stmt->execute();
        $appointment_id = $conn->insert_id;

        // Log appointment creation
        $action_desc = "CREATED new appointment - Type: {$appointment_type}, Scheduled: {$appointment_datetime}";
        $log_stmt = $conn->prepare("INSERT INTO appointment_history (appointment_id, user_id, action) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iis", $appointment_id, $user_id, $action_desc);
        $log_stmt->execute();

        $conn->commit();
        $submitted = true;
        $success = "Appointment booked successfully!";
        
        // Clear session data
        unset($_SESSION['appointment_step1']);

    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to save appointment: " . $e->getMessage();
    }
}

// HTML escape helper — ENT_QUOTES only (works on PHP 7.4+)
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$back_url = ($step === 2)
    ? 'AppointmentFormLayout.php?type=' . urlencode($type) . '&step=1'
    : 'user_dashboard.php';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cur['script']) ?> — Church Appointment</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Montserrat:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════════════════════════
   RESET & BASE
═══════════════════════════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
sup { font-size: .72em; }

:root {
  --gold:         #d4960a;
  --orange:       #e85b1a;
  --orange-dark:  #cf4d12;
  --ink:          #111111;
  --ink-soft:     #333333;
  --border:       #c0c0c0;
  --slot-green:   #43a047;
  --slot-red:     #e53935;
  --slot-grey:    #9e9e9e;
  --fs:           'Dancing Script', cursive;
  --fb:           'Montserrat', sans-serif;
  --r:            10px;
  --rs:           5px;
  --sh:           0 2px 12px rgba(0,0,0,.14);
}

/* ═══════════════════════════════════════════════════════════════
   FULL-SCREEN BACKGROUND — church image fills entire page
═══════════════════════════════════════════════════════════════ */
html {
  height: 100%;
}

body {
  margin: 0;
  padding: 0;
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  /* Use a web-friendly relative path */
  background: url('<?php echo htmlspecialchars($heroBgImage); ?>') no-repeat center center fixed;
  background-size: cover;
}

/* Add a single overlay to the page wrap to darken the background */
.page-wrap {
  width: 100%;
  min-height: 100vh;
  background-color: transparent;
  display: flex;
  justify-content: center;
  padding: 40px 16px;
  box-sizing: border-box;
}

/* ═══════════════════════════════════════════════════════════════
   KIOSK PANEL
═══════════════════════════════════════════════════════════════ */
.kiosk {
  position: relative;
  background: rgba(255, 255, 255, 0.78);
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 24px;
  box-shadow: 0 18px 40px rgba(0, 0, 0, 0.24);
  width: 100%;
  max-width: 1000px;
  padding: 40px;
  color: #111111;
  backdrop-filter: blur(10px);
}
.kiosk-bg {
  position: absolute;
  inset: 0;
  z-index: -1;
  background-image: url('<?php echo htmlspecialchars($kioskBgImage); ?>');
  background-size: cover;
  background-position: center top;
  background-color: transparent;
  background-blend-mode: normal;
}

/* ═══════════════════════════════════════════════════════════════
   BACK BUTTON
═══════════════════════════════════════════════════════════════ */
.back-btn {
  position: absolute;
  top: 14px;
  left: 14px;
  z-index: 30;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #1a1a1a;
  color: #fff;
  text-decoration: none;
  border: none;
  border-radius: 6px;
  padding: 7px 15px 7px 11px;
  font-family: var(--fb);
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: background .15s;
  letter-spacing: .01em;
}
.back-btn:hover { background: #3a3a3a; }

/* ═══════════════════════════════════════════════════════════════
   APPOINTMENT HEADING
═══════════════════════════════════════════════════════════════ */
.appt-heading { padding-top: 50px; margin-bottom: 8px; }

.appt-script {
  display: block;
  font-family: var(--fs);
  font-weight: 700;
  font-size: 52px;
  color: var(--ink);
  line-height: 1.05;
}
.appt-info {
  display: block;
  font-family: var(--fb);
  font-weight: 800;
  font-size: 14px;
  letter-spacing: .14em;
  color: var(--ink);
  margin-top: 1px;
}

/* Step-2 centered heading */
.step2-heading { text-align: center; padding-top: 16px; margin-bottom: 8px; }
.step2-script {
  display: block;
  font-family: var(--fs);
  font-weight: 700;
  font-size: 46px;
  color: var(--ink);
  line-height: 1.05;
}
.step2-rule-title {
  display: block;
  font-weight: 700;
  font-size: 13px;
  letter-spacing: .09em;
  color: var(--ink);
  border-bottom: 2px solid var(--ink);
  padding-bottom: 5px;
  margin: 6px auto 0;
  text-align: center;
}

/* ═══════════════════════════════════════════════════════════════
   TWO-COLUMN LAYOUT  (most step-1 forms)
═══════════════════════════════════════════════════════════════ */
.layout-2col {
  display: grid;
  grid-template-columns: minmax(0, 430px) minmax(0, 1fr);
  gap: 20px;
  padding: 0 22px 80px 22px; /* bottom padding leaves room for buttons */
  align-items: start;
}

/* ── Left panel ── */
.left-panel {
  display: flex;
  flex-direction: column;
}

/* Scrollable for Baptism */
.left-panel.scrollable .fields-area {
  max-height: 420px;
  overflow-y: scroll;
  padding-right: 6px;
  scrollbar-width: thin;
  scrollbar-color: #aaa #ddd;
}
.left-panel.scrollable .fields-area::-webkit-scrollbar { width: 8px; }
.left-panel.scrollable .fields-area::-webkit-scrollbar-track { background: #e5e5e5; border-radius: 4px; }
.left-panel.scrollable .fields-area::-webkit-scrollbar-thumb { background: #aaa; border-radius: 4px; }

/* ── Right column ── */
.right-col {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding-top: 50px; /* aligns top of calendar with form fields */
}

/* ═══════════════════════════════════════════════════════════════
   FORM FIELDS
═══════════════════════════════════════════════════════════════ */
.field-label {
  display: block;
  font-size: 13px;
  font-weight: 700;
  color: var(--ink);
  margin: 10px 0 4px;
}
.field-label:first-child { margin-top: 0; }

.field-input, .field-select {
  background: rgb(255, 255, 255);
  border: 1px solid rgb(255, 255, 255);
  color: #000000;
  height: 40px;
  width: 75%;
}
.field-input:focus{
  background: rgba(221, 216, 216, 0.1);
  border-color: var(--gold);
}

.field-select:focus {
  border-color: var(--gold);
  box-shadow: 0 0 0 3px rgba(212,150,10,.18);
}

.field-select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 32px;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23666'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 10px center;
  background-color: rgba(255,255,255,0.95);
  cursor: pointer;
}

.field-date-wrap { position: relative; }
.field-date-icon {
  position: absolute;
  right: 9px; top: 50%;
  transform: translateY(-50%);
  font-size: 15px;
  pointer-events: none;
}
.field-date-wrap .field-input { padding-right: 34px; }

/* ═══════════════════════════════════════════════════════════════
   PINNED NOTE BOXES
═══════════════════════════════════════════════════════════════ */
.note-box {
  background: rgba(0, 0, 0, 0.3);
  border: none;
  border-left: 4px solid var(--gold);
  border-radius: 8px;
  color: #eee;
  box-shadow: none;
}
.note-box.has-title::before {
  content: attr(data-title);
  display: block;
  text-align: center;
  font-weight: 800;
  font-size: 12px;
  color: var(--ink);
  margin-bottom: 7px;
  letter-spacing: .06em;
}
.pin {
  position: absolute;
  top: -18px;
  left: 6px;
  font-size: 26px;
  line-height: 1;
  filter: drop-shadow(1px 2px 2px rgba(0,0,0,.3));
  pointer-events: none;
}
.note-box ul { padding-left: 17px; }
.note-box li { margin-bottom: 3px; line-height: 1.45; }
.note-box p  { line-height: 1.55; }
.note-box strong { color: var(--ink); }

.legend     { margin-top: 7px; line-height: 1.8; }
.leg-green  { color: #2e7d32; font-weight: 700; }
.leg-grey   { color: #757575; font-weight: 700; }
.leg-red    { color: #c62828; font-weight: 700; }

/* ═══════════════════════════════════════════════════════════════
   GODPARENT ROWS  (Baptism)
═══════════════════════════════════════════════════════════════ */
.godparent-rows { display: flex; flex-direction: column; gap: 5px; }
.godparent-row  { display: flex; align-items: center; gap: 8px; }
.godparent-row .field-input { flex: 1; }

.add-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #222;
  color: #fff;
  border: none;
  border-radius: 5px;
  padding: 6px 13px;
  font-family: var(--fb);
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  transition: background .14s;
  white-space: nowrap;
  margin-top: 8px;
}
.add-btn:hover { background: #444; }

.remove-btn {
  background: #c62828;
  color: #fff;
  border: none;
  border-radius: 4px;
  padding: 5px 9px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  flex-shrink: 0;
  transition: background .14s;
}
.remove-btn:hover { background: #b71c1c; }

/* ═══════════════════════════════════════════════════════════════
   CALENDAR
═══════════════════════════════════════════════════════════════ */
.calendar {
  background: rgba(255,255,255,0.97);
  border-radius: var(--r);
  overflow: hidden;
  box-shadow: 0 4px 20px rgba(0,0,0,.18);
}
.cal-header {
  background: #111;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 11px 16px;
}
.cal-month { font-size: 18px; font-weight: 800; letter-spacing: .04em; }
.cal-year  { font-size: 18px; font-weight: 800; }
.cal-nav-btn {
  background: none;
  border: none;
  color: #fff;
  font-size: 22px;
  cursor: pointer;
  padding: 2px 8px;
  border-radius: 4px;
  line-height: 1;
  transition: background .12s;
}
.cal-nav-btn:hover { background: rgba(255,255,255,.18); }

.cal-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
  padding: 8px 10px 10px;
}
.cal-dow {
  text-align: center;
  font-size: 10px;
  font-weight: 700;
  color: #777;
  padding: 2px 0 5px;
  letter-spacing: .05em;
}
.cal-day {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  font-size: 12px;
  font-weight: 500;
  color: #333;
  cursor: pointer;
  user-select: none;
  transition: background .14s, color .14s, transform .14s;
}
.cal-day:hover:not(.cal-empty):not(.cal-booked) {
  background: #ff8a65;
  color: #fff;
  transform: translateY(-1px);
}
.cal-day.cal-selected { outline: 3px solid #111; outline-offset: 2px; }
.cal-empty  { cursor: default; }
.cal-today  { background: #555; color: #fff; font-weight: 700; }
.cal-avail  { background: #43a047; color: #fff; font-weight: 700; }
.cal-booked { background: var(--slot-red); color: #fff; font-weight: 700; cursor: not-allowed; pointer-events: none; }

/* ═══════════════════════════════════════════════════════════════
   TIME SLOTS
═══════════════════════════════════════════════════════════════ */
.slots-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--ink);
  margin-bottom: 7px;
}
.slots-grid { display: flex; flex-direction: column; gap: 5px; }
.slots-row  { display: flex; gap: 5px; }

.slot-btn {
  flex: 1;
  padding: 7px 2px;
  border: none;
  border-radius: 5px;
  font-family: var(--fb);
  font-size: 11px;
  font-weight: 700;
  color: #fff;
  cursor: pointer;
  text-align: center;
  transition: filter .12s, transform .1s;
}
.slot-btn:active:not(:disabled) { transform: scale(.95); }
.slot-green { background: var(--slot-green); }
.slot-green:hover:not(:disabled) { background: #ff7043; filter: brightness(1.05); }
.slot-grey  { background: var(--slot-grey); cursor: not-allowed; }
.slot-red   { background: var(--slot-red);  cursor: not-allowed; pointer-events: none; }
.slot-red:hover { opacity: 1; }
.slot-selected { outline: 3px solid #111; outline-offset: 2px; }

/* ═══════════════════════════════════════════════════════════════
   CERTIFICATION LAYOUT  (no calendar)
═══════════════════════════════════════════════════════════════ */
.cert-layout {
  display: grid;
  grid-template-columns: minmax(0,1fr) 300px;
  gap: 24px;
  padding: 0 22px 24px 22px;
  align-items: start;
}
.cert-right {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding-top: 60px;
}

/* ═══════════════════════════════════════════════════════════════
   STEP-2 SINGLE-COLUMN LAYOUT
═══════════════════════════════════════════════════════════════ */
.layout-single {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 0 40px 30px;
  gap: 16px;
}

/* ═══════════════════════════════════════════════════════════════
   UPLOAD PANEL
═══════════════════════════════════════════════════════════════ */
.upload-panel {
  background: rgba(255,255,255,0.96);
  border: 1.5px solid #ccc;
  border-radius: var(--r);
  padding: 16px 20px;
  box-shadow: var(--sh);
  width: 100%;
}
.upload-panel-title {
  font-size: 14px;
  font-weight: 700;
  color: var(--ink);
  margin-bottom: 12px;
}
.upload-dropzone {
  display: flex;
  align-items: center;
  gap: 14px;
  border: 1.5px solid #ccc;
  border-radius: var(--rs);
  padding: 13px 16px;
  background: rgba(245,245,245,.88);
  cursor: pointer;
  transition: border-color .15s;
}
.upload-dropzone:hover { border-color: var(--gold); }
.choose-files-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: #e0e0e0;
  border: 1px solid #bbb;
  border-radius: 4px;
  padding: 6px 14px;
  font-family: var(--fb);
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  pointer-events: none;
}
.upload-file-name, .file-name { color: #111; font-size: 13px; }
.upload-hint { font-size: 11px; color: #888; margin-top: 8px; }
input[type=file].hidden-input { display: none; }

/* ═══════════════════════════════════════════════════════════════
   GUIDELINES PANEL  (step-2)
═══════════════════════════════════════════════════════════════ */
.guide-panel {
  position: relative;
  background: rgba(255,255,255,0.97);
  border: 1px solid #d5d5d5;
  border-radius: var(--r);
  padding: 16px 22px;
  width: 100%;
  max-width: 640px;
  box-shadow: var(--sh);
}
.guide-panel-title {
  text-align: center;
  font-weight: 800;
  font-size: 13px;
  letter-spacing: .06em;
  margin-bottom: 10px;
  color: var(--ink);
}
.guide-panel ul { padding-left: 20px; }
.guide-panel li { font-size: 13px; margin-bottom: 5px; line-height: 1.5; color: var(--ink-soft); }

/* ═══════════════════════════════════════════════════════════════
   BUTTONS
═══════════════════════════════════════════════════════════════ */
.btn-submit {
  position: relative;
  margin: 40px auto 0;
  display: block;
  width: 280px;
  height: 56px;
  border-radius: 28px;
  background: #a37e46; 
  color: #ffffff; /* Ensures text remains readable */
  border: none;
  font-weight: 700;
  letter-spacing: 1px;
  transition: all 0.3s ease;
  cursor: pointer;
}

.btn-submit:hover {
  transform: translateY(-2px);
  
  /* 2. Change the hover color (usually a slightly lighter or darker shade) */
  background: #d1ba53; 
  
  /* 3. Match the shadow color to your new button color */
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.91); 
}
.btn-submit:active { transform: translateY(0); }

.btn-next {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #111;
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 9px 20px;
  font-family: var(--fb);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  text-decoration: none;
  letter-spacing: .02em;
  transition: background .14s, color .14s, box-shadow .14s;
}
.btn-next:hover {
  background: #d1ba53;
  color: #111;
  box-shadow: 0 6px 14px rgba(0, 0, 0, 0.18);
}

/* Button containers — sit below the grid */
.btn-bar {
  padding: 14px 22px 22px;
  display: flex;
  justify-content: center;
}
.btn-bar.right {
  justify-content: flex-end;
}

/* ═══════════════════════════════════════════════════════════════
   SUCCESS OVERLAY
═══════════════════════════════════════════════════════════════ */
.success-overlay {
  display: none;
  position: fixed;    /* fixed so it covers the whole screen */
  inset: 0;
  z-index: 500;
  background: rgba(40,25,5,.55);
  backdrop-filter: blur(5px);
  align-items: center;
  justify-content: center;
}
.success-overlay.active { display: flex; }

.success-modal {
  position: relative;
  background: #f0ede8;
  border-radius: 16px;
  width: min(470px, 90vw);
  padding: 46px 44px 42px;
  text-align: center;
  box-shadow: 0 24px 70px rgba(0,0,0,.45);
  animation: pop .3s cubic-bezier(.34,1.56,.64,1) both;
}
.success-close-btn {
  position: absolute;
  top: 18px;
  right: 18px;
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 50%;
  background: rgba(0,0,0,.08);
  color: #222;
  font-size: 22px;
  font-weight: 700;
  cursor: pointer;
  line-height: 1;
  transition: background .14s, transform .14s;
}
.success-close-btn:hover {
  background: rgba(0,0,0,.16);
  transform: translateY(-1px);
}
@keyframes pop {
  from { transform: scale(.82); opacity: 0; }
  to   { transform: scale(1);   opacity: 1; }
}
.success-title {
  font-size: 30px;
  font-weight: 800;
  color: var(--ink);
  letter-spacing: -.01em;
}
.success-check { font-size: 32px; vertical-align: middle; margin-left: 5px; }
.success-hr    { height: 1.5px; background: #c8c4bc; margin: 18px auto; width: 82%; }
.success-body  { font-size: 14px; line-height: 1.8; color: #4a4540; }
</style>
</head>
<body>


<?php if ($submitted || !empty($error)): ?>
<script>
window.__autoShowModal = true;
window.__modalType = '<?= $submitted ? 'success' : 'error' ?>';
window.__modalMessage = '<?= e($submitted ? $success : $error) ?>';
if (window.__modalType === 'success') {
  setTimeout(function() {
    window.location.href = 'user_dashboard.php';
  }, 2000); // 2 seconds
}
</script>
<?php endif; ?>

<!-- ═══════════════════════════ SUCCESS/ERROR OVERLAY ═══════════════════════════ -->
<div class="success-overlay" id="successOverlay">
  <div class="success-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <button type="button" class="success-close-btn" aria-label="Close" onclick="hideModal()">×</button>
    <div class="success-title" id="modalTitle">
      Success! <span class="success-check">✅</span>
    </div>
    <div class="success-hr"></div>
    <p class="success-body" id="modalBody">
      Your appointment is now pending admin review.<br>
      Once approved, you'll be able to pay online.<br>
      You'll be receiving a notification when your<br>
      appointment is approved or rejected.
    </p>
  </div>
</div>

<!-- ═══════════════════════════ PAGE WRAP ═══════════════════════════ -->
<div class="page-wrap">
<div class="kiosk" id="kiosk">
  <div class="kiosk-bg"></div>

  <!-- BACK BUTTON -->
  <a href="<?= e($back_url) ?>" class="back-btn" aria-label="Go back">
    &#8592; Back
  </a>

  <?php
  /* ═══════════════════════════════════════════════════════════════
     BRANCH A — STEP 2  (upload / guidelines)
  ═══════════════════════════════════════════════════════════════ */
  if ($step === 2 && $has_step2):
  ?>

  <div class="layout-single">
    <div class="step2-heading" style="width:100%;">
      <span class="step2-script" style="text-align:center;"><?= e($cur['script']) ?></span>
      <?php if ($type === 'baptism'): ?>
        <span class="step2-rule-title">Baptism Guidelines</span>
      <?php elseif ($type === 'precana'): ?>
        <span class="step2-rule-title">Pre - Cana Guidelines:</span>
      <?php elseif ($type === 'funeral'): ?>
        <span class="step2-rule-title">Funeral Requirements</span>
      <?php endif; ?>
    </div>

    <form action="#" method="POST" enctype="multipart/form-data" style="display:contents;">
      <input type="hidden" name="_submit" value="1">
      <input type="hidden" name="type"   value="<?= e($serviceType) ?>">
      <input type="hidden" name="step"   value="2">

      <div class="guide-panel">
        <div class="pin" aria-hidden="true">📌</div>
        <?php if ($type === 'baptism'): ?>
          <div class="guide-panel-title">REGULAR BAPTISM</div>
          <ul>
            <li>Only Sundays</li>
            <li>Times: 8:30 AM – 9:00 AM, 9:30 – 10:00 AM, 10:30 AM – 11:30 AM.</li>
            <li>Registration is on the day (Sunday)</li>
            <li>Parents, Sponsors, and guests must wear proper attire</li>
            <li>Sponsors must be Catholic.</li>
          </ul>
        <?php elseif ($type === 'precana'): ?>
          <ul>
            <li>Limited to 10 couples per day.</li>
            <li>Available only on 2<sup>nd</sup> and 4<sup>th</sup> Saturday of the Month</li>
            <li>Time: 7:00 AM to 5:00 PM</li>
            <li>Bring ID and relevant documents</li>
          </ul>
        <?php elseif ($type === 'funeral'): ?>
          <div class="guide-panel-title">FUNERAL REQUIREMENTS REMINDER</div>
          <ul>
            <li>Must be scheduled at least 3 weeks ahead.</li>
            <li>Authorization from the family.</li>
            <li>Any other supporting documents required by the church</li>
          </ul>
        <?php endif; ?>
      </div>

      <div class="upload-panel" style="max-width:700px;">
        <div class="upload-panel-title">Upload Requirements:</div>
        <label class="upload-dropzone" for="step2_files">
          <input type="file" class="hidden-input" id="step2_files" name="requirements[]"
                 multiple accept=".pdf,.jpg,.jpeg,.png"
                 onchange="setFileName('step2_fname', this)">
          <span class="choose-files-btn">Choose Files <span style="font-size:15px;">⬆</span></span>
          <span class="upload-file-name" id="step2_fname">No file chosen</span>
        </label>
        <p class="upload-hint">Attached all required documents ( PDF format)</p>
      </div>

      <button type="submit" class="btn-submit">SUBMIT</button>
    </form>
  </div>

  <?php
  /* ═══════════════════════════════════════════════════════════════
     BRANCH B — CERTIFICATION  (unique layout, no calendar)
  ═══════════════════════════════════════════════════════════════ */
  elseif ($type === 'certification'):
  ?>

  <div class="cert-layout">
    <div class="left-panel">
      <div class="appt-heading">
        <span class="appt-script"><?= e($cur['script']) ?></span>
        <span style="font-weight:800;font-size:14px;letter-spacing:.12em;display:block;margin:4px 0 12px;">INFORMATION</span>
      </div>

      <div style="margin-bottom: 20px; text-align: center;">
        <label for="serviceTypeSelect" style="display: block; margin-bottom: 5px; font-weight: 600;">Change Service Type:</label>
        <select id="serviceTypeSelect" onchange="changeServiceType(this.value)" style="padding: 8px; border-radius: 5px; border: 1px solid #ccc;">
          <option value="wedding" <?= $type === 'wedding' ? 'selected' : '' ?>>Wedding</option>
          <option value="baptism" <?= $type === 'baptism' ? 'selected' : '' ?>>Baptism</option>
          <option value="funeral" <?= $type === 'funeral' ? 'selected' : '' ?>>Funeral</option>
          <option value="precana" <?= $type === 'precana' ? 'selected' : '' ?>>Pre-Cana Seminar</option>
          <option value="blessing" <?= $type === 'blessing' ? 'selected' : '' ?>>Blessing</option>
          <option value="certification" <?= $type === 'certification' ? 'selected' : '' ?>>Certificate Requesting</option>
        </select>
      </div>

      <form action="#" method="POST" enctype="multipart/form-data" id="certForm">
        <input type="hidden" name="_submit" value="1">
        <input type="hidden" name="type"   value="certification">

        <label class="field-label">Full name:</label>
        <div style="display:grid;grid-template-columns:64px 1fr;gap:7px;">
          <select class="field-select" name="name_prefix">
            <option value=""></option>
            <option>Mr.</option><option>Ms.</option><option>Mrs.</option>
          </select>
          <input class="field-input" type="text" name="fullname">
        </div>

        <label class="field-label">Type of Certificate:</label>
        <input class="field-input" type="text" name="cert_type" placeholder="e.g. Baptismal Certificate">

        <div style="display:grid;grid-template-columns:160px 1fr;gap:12px;">
          <div>
            <label class="field-label">Date:</label>
            <div class="field-date-wrap">
              <input class="field-input" type="date" name="cert_date">
              <span class="field-date-icon">📅</span>
            </div>
          </div>
          <div>
            <label class="field-label">Purpose:</label>
            <input class="field-input" type="text" name="purpose">
          </div>
        </div>

        <div class="note-box has-title" data-title="REQUIREMENTS" style="margin-top:24px;">
          <div class="pin" aria-hidden="true">📌</div>
          <ul>
            <li>Valid ID</li>
            <li>Original Birth Certificates</li>
          </ul>
        </div>
      </form>
    </div>

    <div class="cert-right">
      <div class="upload-panel">
        <div class="upload-panel-title">Upload Requirements:</div>
        <label class="upload-dropzone" for="cert_files">
          <input type="file" class="hidden-input" id="cert_files" name="requirements[]"
                 form="certForm" multiple accept=".pdf,.jpg,.jpeg,.png"
                 onchange="setFileName('cert_fname', this)">
          <span class="choose-files-btn">Choose Files <span style="font-size:14px;">⬆</span></span>
          <span class="upload-file-name" id="cert_fname">No file chosen</span>
        </label>
        <p class="upload-hint">Attached all required documents ( PDF format)</p>
      </div>
      <div style="text-align:center;">
        <button type="submit" class="btn-submit">SUBMIT</button>
      </div>
    </div>
  </div>

  <?php
  /* ═══════════════════════════════════════════════════════════════
     BRANCH C — ALL OTHER STEP-1 FORMS  (two-column with calendar)
  ═══════════════════════════════════════════════════════════════ */
  else:
  ?>

  <div class="layout-2col">

    <!-- ── LEFT: heading + fields + notes ── -->
    <div class="left-panel <?= ($type === 'baptism') ? 'scrollable' : '' ?>">
      <div class="appt-heading">
        <span class="appt-script"><?= e($cur['script']) ?></span>
        <span class="appt-info"><?= e($cur['info']) ?></span>
      </div>

      <div style="margin-bottom: 20px; text-align: center;">
        <label for="serviceTypeSelect" style="display: block; margin-bottom: 5px; font-weight: 600;">Select Service Type:</label>
        <select id="serviceTypeSelect" onchange="changeServiceType(this.value)" style="padding: 8px; border-radius: 5px; border: 1px solid #ccc;">
          <option value="wedding" <?= $type === 'wedding' ? 'selected' : '' ?>>Wedding</option>
          <option value="baptism" <?= $type === 'baptism' ? 'selected' : '' ?>>Baptism</option>
          <option value="funeral" <?= $type === 'funeral' ? 'selected' : '' ?>>Funeral</option>
          <option value="precana" <?= $type === 'precana' ? 'selected' : '' ?>>Pre-Cana Seminar</option>
          <option value="blessing" <?= $type === 'blessing' ? 'selected' : '' ?>>Blessing</option>
          <option value="certification" <?= $type === 'certification' ? 'selected' : '' ?>>Certificate Requesting</option>
        </select>
      </div>

      <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data" id="apptForm">
        <input type="hidden" name="_submit"       value="1">
        <input type="hidden" name="type"          value="<?= e($serviceType) ?>">
        <input type="hidden" name="selected_date" id="hiddenDate" value="">
        <input type="hidden" name="selected_slot" id="hiddenSlot" value="">

        <?php if ($type === 'baptism'): ?><div class="fields-area"><?php endif; ?>

        <?php /* ─── WEDDING ─── */ if ($type === 'wedding'): ?>

          <label class="field-label">Groom's Name:</label>
          <input class="field-input" type="text" name="groom_name">

          <label class="field-label">Bride's Name:</label>
          <input class="field-input" type="text" name="bride_name">

          <label class="field-label">Upload Requirements:</label>
          <input type="file" name="requirements[]" multiple accept=".pdf,.jpg,.jpeg,.png,.jfif,.docx" onchange="setFileName('fileNameSpan-requirements', this)">
          <span id="fileNameSpan-requirements" class="file-name">No file chosen</span>

          <div class="note-box has-title" data-title="NOTE" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>Fixed Times : 9:00 AM, 10:30 AM, 1:00 PM, 2:30 PM, 4:00 PM</li>
              <li>Monday to Saturday only</li>
              <li>&nbsp;</li>
            </ul>
            <div class="legend">
              <span class="leg-green">GREEN</span> = Available<br>
              <span class="leg-grey">GREY</span> = Unavailable<br>
              <span class="leg-red">RED</span> = Fully booked
            </div>
          </div>

          <div class="note-box" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <p>RESERVATION FEE: Php 15,000 ( 50% downpayment, non-refundable )<br>
               Must schedule at least 3 weeks ahead.</p>
          </div>

        <?php /* ─── PRE-CANA ─── */ elseif ($type === 'precana'): ?>

          <label class="field-label">Groom's Name:</label>
          <input class="field-input" type="text" name="groom_name">

          <label class="field-label">Bride's Name:</label>
          <input class="field-input" type="text" name="bride_name">

          <label class="field-label">Upload Requirements:</label>
          <input type="file" name="requirements[]" multiple accept=".pdf,.jpg,.jpeg,.png,.jfif,.docx" onchange="setFileName('fileNameSpan-requirements', this)">
          <span id="fileNameSpan-requirements" class="file-name">No file chosen</span>

          <div class="note-box has-title" data-title="NOTE" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>Only 2<sup>nd</sup> and 4<sup>th</sup> Saturday of each month</li>
              <li>Maximum 10 copies per date</li>
            </ul>
            <div class="legend">
              <span class="leg-green">GREEN</span> = Available<br>
              <span class="leg-grey">GREY</span> = Unavailable<br>
              <span class="leg-red">RED</span> = Fully booked
            </div>
            <p style="margin-top:7px;"><strong>RESERVATION FEE: Php 500</strong></p>
          </div>

        <?php /* ─── FUNERAL ─── */ elseif ($type === 'funeral'): ?>

          <label class="field-label">Funeral Type:</label>
          <select class="field-select" name="funeral_type">
            <option value=""></option>
            <option>Requiem Mass</option>
            <option>Funeral Service</option>
            <option>Memorial Mass</option>
          </select>

          <label class="field-label">Deceased Name:</label>
          <input class="field-input" type="text" name="deceased_name">

          <label class="field-label">Date of Death:</label>
          <div class="field-date-wrap">
            <input class="field-input" type="date" name="date_of_death">
            <span class="field-date-icon">📅</span>
          </div>

          <label class="field-label">Upload Requirements:</label>
          <input type="file" name="requirements[]" multiple accept=".pdf,.jpg,.jpeg,.png,.jfif,.docx" onchange="setFileName('fileNameSpan-requirements', this)">
          <span id="fileNameSpan-requirements" class="file-name">No file chosen</span>

          <div class="note-box has-title" data-title="NOTE" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>Sunday Times: 12:00 PM, 12:45 PM, 1:30 PM</li>
              <li>Mon-Sat Times: 9:00 AM, 10:00 AM, 11:00 AM, 1:00 PM, 2:00 PM, 3:00 PM</li>
              <li>RESERVATION FEE: Php 1,000.</li>
            </ul>
            <div class="legend">
              <span class="leg-green">GREEN</span> = Available<br>
              <span class="leg-grey">GREY</span> = Unavailable<br>
              <span class="leg-red">RED</span> = Fully booked
            </div>
          </div>

        <?php /* ─── BLESSING ─── */ elseif ($type === 'blessing'): ?>

          <label class="field-label">Blessing Type:</label>
          <select class="field-select" name="blessing_type">
            <option value=""></option>
            <option>House Blessing</option>
            <option>Vehicle Blessing</option>
            <option>Business Blessing</option>
            <option>Land / Lot Blessing</option>
          </select>

          <label class="field-label">Contact number (+63):</label>
          <input class="field-input" type="tel" name="contact" placeholder="+63">

          <label class="field-label">Location:</label>
          <input class="field-input" type="text" name="location">

          <label class="field-label">Upload Requirements:</label>
          <input type="file" name="requirements[]" multiple accept=".pdf,.jpg,.jpeg,.png,.jfif,.docx" onchange="setFileName('fileNameSpan-requirements', this)">
          <span id="fileNameSpan-requirements" class="file-name">No file chosen</span>

          <div class="note-box has-title" data-title="NOTE" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>Fixed Times: 9:00 AM, 10:00 AM, 11:00 AM, 1:00 PM, 2:00 PM, 3:00 PM, 4:00 PM</li>
              <li>Any Day (Mon-Sun)</li>
            </ul>
            <div class="legend">
              <span class="leg-green">GREEN</span> = Available<br>
              <span class="leg-grey">GREY</span> = Unavailable<br>
              <span class="leg-red">RED</span> = Fully booked
            </div>
          </div>

          <div class="note-box has-title" data-title="BLESSING GUIDELINES" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>RESERVATION FEE: Php 1,000.</li>
              <li>Must be scheduled at least 3 weeks ahead.</li>
              <li>Provide exact location and landmark.</li>
              <li>Ensure someone is present during the blessing.</li>
            </ul>
          </div>

        <?php /* ─── BAPTISM ─── */ elseif ($type === 'baptism'): ?>

          <label class="field-label">Baptism Type:</label>
          <select class="field-select" name="baptism_type" onchange="refreshCalendarForBaptismType()">
            <option value="Regular"<?= $baptismType === 'Regular' ? ' selected' : '' ?>>Regular Baptism</option>
            <option value="Special"<?= $baptismType === 'Special' ? ' selected' : '' ?>>Private Baptism</option>
          </select>

          <label class="field-label">Child's Full Name:</label>
          <input class="field-input" type="text" name="child_name">

          <label class="field-label">God Parent</label>
          <div class="godparent-rows" id="godparentRows">
            <div class="godparent-row">
              <input class="field-input" type="text" name="godparent[]" placeholder="Godparent name">
            </div>
          </div>
          <button type="button" class="add-btn" onclick="addGodparent()">
            Add <span style="font-size:15px;line-height:1;">+</span>
          </button>

          <label class="field-label">Upload Requirements:</label>
        <input type="file" name="requirements[]" multiple accept=".pdf,.jpg,.jpeg,.png,.jfif,.docx" onchange="setFileName('fileNameSpan-requirements', this)">
        <span id="fileNameSpan-requirements" class="file-name">No file chosen</span>
        
          <div class="note-box has-title" data-title="NOTE" style="margin-top:24px;">
            <div class="pin" aria-hidden="true">📌</div>
            <ul>
              <li>Regular baptism is available on Sundays only.</li>
              <li>Times: 8:30 AM – 9:00 AM, 9:30 AM – 10:00 AM, 10:30 AM – 11:30 AM.</li>
              <li>Requirements upload will be requested on the next step.</li>
            </ul>
          </div>

          <div style="height:60px;"></div><!-- triggers scroll -->

        <?php endif; ?>

        <?php if ($type === 'baptism'): ?></div><?php endif; ?>
      </form>
    </div><!-- /left-panel -->

    <!-- ── RIGHT: Calendar + Slots ── -->
    <div class="right-col">
      <div class="calendar">
        <div class="cal-header">
          <button class="cal-nav-btn" type="button" aria-label="Previous month">&#8249;</button>
          <span class="cal-month"><?= e(date('F', strtotime($cal_month . '-01'))) ?></span>
          <span class="cal-year"><?= e($cal_year) ?></span>
          <button class="cal-nav-btn" type="button" aria-label="Next month">&#8250;</button>
        </div>
        <div class="cal-grid" role="grid" id="calendarGrid">
          <?php foreach(['S','M','T','W','T','F','S'] as $d): ?>
            <div class="cal-dow"><?= $d ?></div>
          <?php endforeach; ?>
          <?php for ($i = 0; $i < $cal_offset; $i++): ?>
            <div class="cal-day cal-empty"></div>
          <?php endfor; ?>
          <?php for ($d = 1; $d <= $cal_total; $d++):
            $st  = $day_status[$d] ?? null;
            $cls = 'cal-day';
            if ($st === 'today')     $cls .= ' cal-today';
            elseif ($st === 'available') $cls .= ' cal-avail';
            elseif ($st === 'booked')    $cls .= ' cal-booked';
            $dateAttr = $cal_month . '-' . str_pad($d, 2, '0', STR_PAD_LEFT);
            $disabledAttr = ($st === 'booked') ? 'aria-disabled="true"' : 'tabindex="0"';
            $clickAttr = ($st === 'available') ? 'onclick="selectDay(this)"' : '';
          ?>
            <div class="<?= $cls ?>"
                 data-date="<?= $dateAttr ?>"
                 <?= $disabledAttr ?>
                 <?= $clickAttr ?>><?= $d ?></div>
          <?php endfor; ?>
        </div>
      </div>

      <div>
        <div class="slots-title">Available Slot:</div>
        <div class="slots-grid" id="slotsGrid">
          <div class="slots-row">
            <div style="color:#666; padding:12px 0;">Select a date to see available slots.</div>
          </div>
        </div>
      </div>
    </div><!-- /right-col -->

  </div><!-- /layout-2col -->

  <!-- Navigation buttons — outside the grid so they don't affect layout -->
<div class="btn-bar right">
        <button type="submit" form="apptForm" name="action" value="<?= $has_step2 ? 'next' : 'submit' ?>" class="btn-submit">
          SUBMIT
        </button>
      </div>

  <?php endif; /* end branch C */ ?>

</div><!-- /kiosk -->
</div><!-- /page-wrap -->

<script>
'use strict';

window.__calendarDataByType = <?= json_encode($calendar_payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
window.__currentMonth = '<?= $cal_month ?>';
window.__todayDate = '<?= date('Y-m-d') ?>';

function getCalendarData() {
  if (window.__calendarDataByType.default) {
    return window.__calendarDataByType.default;
  }

  var select = document.querySelector('select[name="baptism_type"]');
  var type = select ? select.value || 'Regular' : 'Regular';
  return window.__calendarDataByType[type] || window.__calendarDataByType['Regular'];
}

function updateCalendarUI() {
  var data = getCalendarData();
  document.querySelectorAll('.cal-day').forEach(function(cell) {
    var date = cell.dataset.date;
    if (!date) return;
    cell.classList.remove('cal-avail', 'cal-booked');
    var dayData = data[date];
    if (dayData && dayData.available) {
      cell.classList.add('cal-avail');
    } else {
      cell.classList.add('cal-booked');
    }
    if (date === window.__todayDate) {
      cell.classList.add('cal-today');
    }
  });
}

function refreshCalendarForBaptismType() {
  if (_activeDay) {
    _activeDay.classList.remove('cal-selected');
    _activeDay = null;
  }
  if (_activeSlot) {
    _activeSlot.classList.remove('slot-selected');
    _activeSlot = null;
  }
  var hiddenDate = document.getElementById('hiddenDate');
  var hiddenSlot = document.getElementById('hiddenSlot');
  if (hiddenDate) hiddenDate.value = '';
  if (hiddenSlot) hiddenSlot.value = '';
  updateCalendarUI();
  renderSlotsForDate();
}

function renderSlotsForDate(date) {
  var slotsGrid = document.getElementById('slotsGrid');
  if (!slotsGrid) return;

  slotsGrid.innerHTML = '';
  if (!date) {
    slotsGrid.innerHTML = '<div class="slots-row"><div style="color:#666; padding:12px 0;">Select a date to see available slots.</div></div>';
    return;
  }

  var data = getCalendarData()[date];
  if (!data) {
    slotsGrid.innerHTML = '<div class="slots-row"><div style="color:#666; padding:12px 0;">This date is not available. Choose another date.</div></div>';
    return;
  }

  if (data.slots.length === 0) {
    var message = data.reason || 'No time slots are available for this date.';
    slotsGrid.innerHTML = '<div class="slots-row"><div style="color:#666; padding:12px 0;">' + message + '</div></div>';
    return;
  }

  data.slots.forEach(function(slot) {
    var row = document.createElement('div');
    row.className = 'slots-row';

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = slot.time;
    btn.className = 'slot-btn ' + (slot.isBooked ? 'slot-red' : 'slot-green');
    btn.disabled = slot.isBooked;

    if (!slot.isBooked) {
      btn.addEventListener('click', function() {
        selectSlot(btn, slot.time);
      });
    }

    row.appendChild(btn);
    slotsGrid.appendChild(row);
  });
}

function changeMonth(direction) {
  var parts = window.__currentMonth.split('-').map(Number);
  var year = parts[0];
  var month = parts[1] + direction;
  if (month < 1) {
    month = 12;
    year -= 1;
  } else if (month > 12) {
    month = 1;
    year += 1;
  }

  var nextMonth = year + '-' + String(month).padStart(2, '0');
  var url = new URL(window.location.href);
  url.searchParams.set('month', nextMonth);

  var select = document.querySelector('select[name="baptism_type"]');
  if (select && select.value) {
    url.searchParams.set('baptism_type', select.value);
  }

  window.location.href = url.toString();
}

function setupMonthNavigation() {
  document.querySelectorAll('.cal-nav-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      changeMonth(btn.getAttribute('aria-label') === 'Next month' ? 1 : -1);
    });
  });
}

/* ── Modal overlay ───────────────────────────────────────── */
function showModal(type, message) {
  const overlay = document.getElementById('successOverlay');
  const title = document.getElementById('modalTitle');
  const body = document.getElementById('modalBody');

  if (type === 'error') {
    title.innerHTML = 'Error <span class="success-check">❌</span>';
    title.style.color = '#d9534f';
  } else {
    title.innerHTML = 'Success! <span class="success-check">✅</span>';
    title.style.color = '';
  }

  body.textContent = message;
  overlay.classList.add('active');
}

function hideModal() {
  document.getElementById('successOverlay').classList.remove('active');
}

if (typeof window.__autoShowModal !== 'undefined' && window.__autoShowModal) {
  showModal(window.__modalType, window.__modalMessage);
}

document.getElementById('successOverlay').addEventListener('click', function(e) {
  if (e.target === this) this.classList.remove('active');
});

document.addEventListener('DOMContentLoaded', function() {
  updateCalendarUI();
  renderSlotsForDate(document.getElementById('hiddenDate') ? document.getElementById('hiddenDate').value : '');
  setupMonthNavigation();
});

/* ── Slot selection ────────────────────────────────────────── */
var _activeSlot = null;
function selectSlot(btn, time) {
  if (btn.disabled) return;
  if (_activeSlot) _activeSlot.classList.remove('slot-selected');
  btn.classList.add('slot-selected');
  _activeSlot = btn;
  var h = document.getElementById('hiddenSlot');
  if (h) h.value = time;
}

/* ── Calendar day selection ────────────────────────────────── */
var _activeDay = null;
function selectDay(cell) {
  if (cell.classList.contains('cal-booked') || cell.classList.contains('cal-empty')) return;
  if (_activeDay) {
    _activeDay.classList.remove('cal-selected');
  }
  _activeDay = cell;
  _activeDay.classList.add('cal-selected');

  var selectedDate = cell.dataset.date || '';
  var h = document.getElementById('hiddenDate');
  if (h) h.value = selectedDate;

  var hiddenSlot = document.getElementById('hiddenSlot');
  if (hiddenSlot) {
    hiddenSlot.value = '';
  }
  if (_activeSlot) {
    _activeSlot.classList.remove('slot-selected');
    _activeSlot = null;
  }

  renderSlotsForDate(selectedDate);
}

/* ── Godparent add rows ─────────────────────────────────────── */
function addGodparent() {
  var c = document.getElementById('godparentRows');
  if (!c) return;
  var row = document.createElement('div');
  row.className = 'godparent-row';
  row.innerHTML = '<input class="field-input" type="text" name="godparent[]" placeholder="Godparent name">'
                + '<button type="button" class="remove-btn" onclick="this.parentElement.remove()">&#10005;</button>';
  c.appendChild(row);
  row.querySelector('input').focus();
}

/* ── File input name display ───────────────────────────────── */
function setFileName(spanId, input) {
  var span = document.getElementById(spanId);
  if (!span) return;
  span.textContent = input.files.length === 0 ? 'No file chosen'
    : input.files.length === 1 ? input.files[0].name
    : input.files.length + ' files selected';
}

function changeServiceType(newType) {
  window.location.href = 'AppointmentFormLayout.php?type=' + encodeURIComponent(newType);
}
</script>
</body>
</html>
