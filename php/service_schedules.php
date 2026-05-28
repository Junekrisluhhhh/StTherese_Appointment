<?php
// service_schedules.php - shared schedule utilities for appointments and calendar API
// Must be included after db.php (for $conn) in scripts that use it.

// Default schedule map (fallback when table is empty)
$FIXED_SCHEDULES = [
    'Wedding' => [
        'days' => 'Mon-Sat',
        'times' => ['9:00 AM', '10:30 AM', '1:00 PM', '2:30 PM', '4:00 PM'],
        'min_advance_days' => 21,
    ],
    'Funeral' => [
        'days' => 'Mon-Sun',
        'times' => [
            'weekday' => ['9:00 AM','10:00 AM','11:00 AM','1:00 PM','2:00 PM','3:00 PM'],
            'sunday' => ['12:00 PM','12:45 PM','1:30 PM']
        ],
        'min_advance_days' => 0,
    ],
    'Blessing' => [
        'days' => 'Mon-Sun',
        'times' => ['9:00 AM','10:00 AM','11:00 AM','12:00 PM','1:00 PM','2:00 PM','3:00 PM','4:00 PM'],
        'min_advance_days' => 21,
    ],
    'Pre-Cana Seminar' => [
        'days' => '2nd & 4th Saturday',
        'times' => ['7:00 AM','8:00 AM','9:00 AM','10:00 AM','11:00 AM','1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM'],
        'min_advance_days' => 0,
    ],
    'Baptism Regular' => [
        'days' => 'Sunday',
        'times' => ['8:30 AM','9:30 AM','10:30 AM','11:30 AM'],
        'min_advance_days' => 0,
    ],
    'Baptism Special' => [
        'days' => 'Mon-Sun',
        'times' => ['9:00 AM','10:00 AM','11:00 AM','2:00 PM','3:00 PM','4:00 PM'],
        'min_advance_days' => 0,
    ],
    'Certificate Requesting' => [
        'days' => 'Mon-Sun',
        'times' => [],
        'min_advance_days' => 0,
    ],
];

// Read service_schedules table and merge with defaults
if (!function_exists('load_service_schedules')) {
function load_service_schedules($conn) {
    global $FIXED_SCHEDULES;

    $result = $conn->query("SHOW TABLES LIKE 'service_schedules'");
    if (!$result || $result->num_rows === 0) {
        return $FIXED_SCHEDULES;
    }

    $scheduleRes = $conn->query("SELECT * FROM service_schedules");
    if (!$scheduleRes) {
        return $FIXED_SCHEDULES;
    }

    $schedules = [];
    while ($row = $scheduleRes->fetch_assoc()) {
        $service = trim($row['service'] ?? '');
        if ($service === '') continue;

        $times = parse_schedule_times($row['times'] ?? '');
        $schedules[$service] = [
            'days' => $row['days'] ?? $FIXED_SCHEDULES[$service]['days'] ?? 'Mon-Sun',
            'times' => $times,
            'min_advance_days' => intval($row['min_advance'] ?? ($FIXED_SCHEDULES[$service]['min_advance_days'] ?? 0)),
        ];
    }

    // merge defaults
    foreach ($FIXED_SCHEDULES as $service => $data) {
        if (!isset($schedules[$service])) {
            $schedules[$service] = $data;
        }
    }

    return $schedules;
}
}

if (!function_exists('parse_schedule_times')) {
function parse_schedule_times($timesString) {
    $timesString = trim($timesString);
    if ($timesString === '') {
        return [];
    }

    // If already JSON-like array
    if ($timesString[0] === '[' && $timesString[strlen($timesString)-1] === ']') {
        $decoded = json_decode($timesString, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }

    // Convert pipe-separated segments like "Mon-Fri: 6:30 AM, 12:15 PM|Sat: ..."
    $parts = preg_split('/\|/', $timesString);
    $parsed = [];

    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') continue;
        if (strpos($part, ':') !== false && preg_match('/^(.*?):\s*(.*)$/', $part, $m)) {
            // left can be day spec, right is times
            $dayPart = trim($m[1]);
            $timePart = trim($m[2]);
            $times = array_map('trim', explode(',', $timePart));
            $parsed[$dayPart] = $times;
        } else {
            // whole list
            $times = array_map('trim', explode(',', $part));
            $parsed = array_merge($parsed, $times);
        }
    }

    return $parsed;
}
}

if (!function_exists('normalize_service_key')) {
function normalize_service_key($serviceType, $baptismType = null) {
    if (strtolower($serviceType) === 'baptism') {
        if (strtolower($baptismType) === 'special') {
            return 'Baptism Special';
        }
        return 'Baptism Regular';
    }
    return $serviceType;
}
}

if (!function_exists('getTimeSlots')) {
function getTimeSlots($serviceType, $baptismType = null, $date = null) {
    $key = normalize_service_key($serviceType, $baptismType);
    $schedules = load_service_schedules($GLOBALS['conn']);

    if (!isset($schedules[$key])) {
        return [];
    }

    $data = $schedules[$key];
    $times = $data['times'];

    // For funeral, handle separate sunday/weekday times if present
    if ($key === 'Funeral' && is_array($times)) {
        if ($date) {
            $dow = (int)date('w', strtotime($date));
            if ($dow === 0 && isset($times['Sun']) || $dow === 0 && isset($times['Sunday'])) {
                return $times['Sun'] ?? $times['Sunday'];
            }
            if ($dow === 0 && isset($times['sunday'])) {
                return $times['sunday'];
            }
            if ($dow === 0 && isset($times['sun'])) {
                return $times['sun'];
            }
            if ($dow === 0) {
                return $data['times']['sunday'] ?? $data['times']['Sun'] ?? $data['times']['Sunday'] ?? ['12:00 PM','12:45 PM','1:30 PM'];
            }
            return $data['times']['weekday'] ?? $data['times']['Weekday'] ?? $data['times']['weekdays'] ?? ['9:00 AM','10:00 AM','11:00 AM','1:00 PM','2:00 PM','3:00 PM'];
        }
    }

    // If times is structured map per days, and we have date
    if ($date && is_array($times) && isset($times['Sunday']) && isset($times['Monday'])) {
        $dow = date('l', strtotime($date));
        if (isset($times[$dow])) {
            return $times[$dow];
        }
    }

    if (is_array($times)) {
        // flatten if associative, else return as is
        $isAssoc = array_keys($times) !== range(0, count($times)-1);
        if ($isAssoc) {
            // take default time list if one exists
            if (isset($times['default'])) {
                return $times['default'];
            }
            return array_merge(...array_values($times));
        }

        return $times;
    }

    return [];
}
}

if (!function_exists('isValidDateForService')) {
function isValidDateForService($date, $serviceType, $baptismType = null) {
    if (!$date) return false;
    $timestamp = strtotime($date);
    if (!$timestamp) return false;

    $today = strtotime(date('Y-m-d'));
    if ($timestamp < $today) {
        return false;
    }

    $dow = (int)date('w', $timestamp); // 0=Sun
    $key = normalize_service_key($serviceType, $baptismType);

    switch ($key) {
        case 'Wedding':
            return $dow >= 1 && $dow <= 6; // Mon-Sat
        case 'Funeral':
            return true;
        case 'Pre-Cana Seminar':
            if ($dow !== 6) return false;
            $dayOfMonth = (int)date('j', $timestamp);
            $weekOfMonth = intval(ceil($dayOfMonth / 7));
            return in_array($weekOfMonth, [2,4]);
        case 'Baptism Regular':
            return $dow === 0;
        case 'Baptism Special':
            return true;
        case 'Blessing':
            return true;
        case 'Certificate Requesting':
            return true;
        default:
            return true;
    }
}
}

if (!function_exists('hasWeddingOnDate')) {
function hasWeddingOnDate($conn, $date) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE DATE(appointment_date) = ? AND type = 'Wedding' AND is_deleted = 0");
    if (!$stmt) return false;
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return intval($res['cnt'] ?? 0) > 0;
}
}

if (!function_exists('hasFuneralOnDate')) {
function hasFuneralOnDate($conn, $date) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE DATE(appointment_date) = ? AND type = 'Funeral' AND is_deleted = 0");
    if (!$stmt) return false;
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return intval($res['cnt'] ?? 0) > 0;
}
}

if (!function_exists('isDayBlockedByOtherService')) {
function isDayBlockedByOtherService($conn, $serviceType, $date) {
    if (strcasecmp($serviceType, 'Wedding') === 0) {
        return hasFuneralOnDate($conn, $date);
    }
    if (strcasecmp($serviceType, 'Funeral') === 0) {
        return hasWeddingOnDate($conn, $date);
    }
    return false;
}
}

if (!function_exists('isSlotBooked')) {
function isSlotBooked($conn, $serviceType, $appointmentDateTime) {
    if (!$appointmentDateTime) return false;
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointments WHERE appointment_date = ? AND type = ? AND is_deleted = 0");
    if (!$stmt) return false;
    $stmt->bind_param('ss', $appointmentDateTime, $serviceType);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return intval($res['cnt'] ?? 0) > 0;
}
}

if (!function_exists('getSlotStatus')) {
function getSlotStatus($conn, $serviceType, $date, $baptismType = null) {
    $availableTimes = getTimeSlots($serviceType, $baptismType, $date);
    $dayBlocked = isDayBlockedByOtherService($conn, $serviceType, $date);

    if ($dayBlocked) {
        return [];
    }

    $slots = [];
    foreach ($availableTimes as $time) {
        $dateTime = $date . ' ' . date('H:i:s', strtotime($time));
        $booked = isSlotBooked($conn, $serviceType, $dateTime);
        $slots[] = [
            'time' => $time,
            'datetime' => $dateTime,
            'isBooked' => $booked,
        ];
    }

    return $slots;
}
}
