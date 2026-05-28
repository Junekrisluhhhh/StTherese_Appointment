<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function renderLayout($pageTitle, $content, $role) {
    global $conn;
    if (!isset($conn) || !$conn) {
        require_once __DIR__ . '/db.php';
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/flatpickr.min.css">
    <script src="../assets/js/flatpickr.min.js"></script>
    <script src="../assets/js/chart.umd.min.js"></script>
    <title><?php echo $pageTitle; ?> - Church System</title>
    <style>
        html {
            scroll-behavior: smooth;
        }

        /* Existing Styles */
        body {
            background: url('../image/staff.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            margin: 0;
            display: flex;
            min-height: 100vh;
            font-family: sans-serif;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 300px; 
            height: 100vh;
            position: fixed;
            background-image: url('../image/sidebar.png');
            background-size: cover;
            color: white;
            z-index: 1000;
        }

        .main-content {
            margin-left: 300px; 
            flex: 1;
            display: flex;
            flex-direction: column;
            padding-top: 70px; 
            position: relative; 
        }

        .main-header {
            width: 100%;
            height: 120px; 
            background-image: url('../image/headers.jfif');
            background-size: cover;
            background-position: center;
            box-shadow: 0px 2px 5px rgba(0, 0, 0, 0.2);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center; /* Center content horizontally */
        }

        /* THE UPDATED FONT STYLE FOR THE HEADER */
.main-header h1 {
    color: black;
    margin: 0;
    padding-left: 220px; /* Ensures text is not covered by logo, adjust as needed */
    font-family: 'Montserrat', sans-serif;
    font-weight: 900;
    font-size: 42px;
    letter-spacing: 12px;
    text-transform: uppercase;
    text-shadow: 3px 3px 10px rgba(255, 255, 255, 0.8);
    text-align: center;
}

        .sticky-logo {
            position: absolute;
            top: -40px; 
            left: 40px; 
            width: 200px; 
            z-index: 1100;
            filter: drop-shadow(0px 10px 20px rgba(0, 0, 0, 0.5));
        }

        .content-area {
            padding: 60px 30px;
        }

        .nav-links {
            padding: 30px 40px;
            display: flex;
            flex-direction: column;
            gap: 45px;
        }

        @media (max-width: 992px) {
            body {
                background-attachment: scroll;
            }

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                min-height: auto;
                padding-bottom: 18px;
            }

            .main-content {
                margin-left: 0;
                padding-top: 0;
            }

            .main-header {
                height: auto;
                padding: 40px 20px;
            }

            .sticky-logo {
                top: -35px;
                left: 24px;
                width: 160px;
            }

            .content-area {
                padding: 30px 18px 40px;
            }

            .nav-links {
                padding: 24px 20px;
                gap: 24px;
            }

            .menu-btn {
                font-size: 13px;
                gap: 14px;
            }
        }

        @media (max-width: 640px) {
            .sidebar {
                position: relative;
                width: 100%;
                padding: 20px 16px;
            }

            .main-header h1 {
                font-size: 32px;
                letter-spacing: 8px;
            }

            .content-area {
                padding: 24px 14px 32px;
            }
        }

        .menu-btn {
            display: flex;
            align-items: center;
            gap: 20px; 
            color: black; 
            text-decoration: none;
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            transition: 0.2s ease-in-out;
            cursor: pointer; /* Ensures the hand icon appears on hover */
        }

        .menu-btn:hover {
            opacity: 0.7;
            transform: translateX(5px);
        }

        .sidebar-separator {
            border-top: 1.5px solid rgba(0, 0, 0, 0.8);
            margin: 10px 0;
            width: 100%;
        }

.close-overlay {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 24px;
    cursor: pointer;
    color: #000;
}
/* Schedule Overlay Styling - MOVED TO schedule_modal.php */




.btn-edit-schedule {
    background: #1a4a72;
    color: #fff;
    border: none;
    padding: 14px 26px;
    border-radius: 14px;
    font-weight: 900;
    font-size: 14px;
    cursor: pointer;
    text-transform: uppercase;
    margin: 20px auto 10px;
    display: block;
    box-shadow: 0 5px 10px rgba(0,0,0,0.2);
}
.btn-edit-schedule:hover {
    background: #163a58;
    transform: translateY(-1px);
}
/* Add User Form Styling */
.user-form-field {
    margin-bottom: 20px;
    font-family: 'Montserrat', sans-serif;
    text-align: left;
}
.user-form-field select {
    appearance: none;
    -webkit-appearance: none; 
    -moz-appearance: none;
    padding-right: 40px; 
    width: 100%;
    cursor: pointer;
}
.user-form-field label {
    display: block;
    font-weight: 900;
    font-size: 14px;
    margin-bottom: 8px;
    color: #000;
}

/* Base styles for the rounded inputs */
/* Apply this to all form elements for perfect alignment */
.user-form-field input, 
.user-form-field select {
    width: 100%;             /* Occupies the full width of the beige card */
    box-sizing: border-box;  /* Includes padding in the width calculation */
    padding: 12px 20px;      /* Consistent internal spacing for all placeholders */
    border: none;
    border-radius: 15px;
    font-size: 16px;
    background: #e7e4e4;
    display: block;          /* Ensures they stack properly */
    margin-top: 5px;
}

/* Special handling for the Select/Dropdown to match the padding */
.user-form-field select {
    appearance: none;
    -webkit-appearance: none;
    padding-right: 45px;     /* Extra space so text doesn't hit the thick arrow */
}

/* Wrapper to keep the icons (Eye and Caret) inside the uniform width */
.icon-input-wrap {
    position: relative;
    width: 100%;
}

/* Adjusting padding for input fields that have icons on the right */
.icon-input-wrap input, .icon-input-wrap select {
    padding-right: 40px; 
}

/* Icon positioning */
.eye-icon {
    position: absolute;
    top: 50%;
    right: 15px;
    transform: translateY(-50%);
    color: #666;
    pointer-events: auto; /* Changed from none to auto */
    cursor: pointer;      /* Adds the hand icon on hover */
}
.caret-icon {
    position: absolute;
    top: 50%;
    right: 15px;
    transform: translateY(-50%);
    pointer-events: none; /* Crucial: allows clicks to "pass through" to the dropdown */
    font-size: 18px;      /* Adjust this to make your thick icon look perfect */
    color: #000;
}
/* The distinct black button */
.btn-add-user {
    background: #000;
    color: #fff;
    border: none;
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 900;
    font-size: 14px;
    cursor: pointer;
    text-transform: capitalize; /* "Add", not "ADD" */
    pointer-events: auto; /* ensure the button is clickable */
}
.add-btn {
    background: #000;
    color: #fff;
    padding: 10px 25px;
    border-radius: 10px;
    border: none;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 20px auto 0;
    cursor: pointer;
    box-shadow: 0 4px 8px rgba(0,0,0,0.3);
}
/* This ensures ALL overlays are centered on the whole screen, not just the content area */
/* This is the background dim layer */
.overlay-base {
    display: none; /* Controlled by JS */
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0, 0, 0, 0.6); /* Dims the dashboard */
    backdrop-filter: blur(4px);    /* Adds that modern blur effect */
    
    /* THE CENTERING LOGIC */
    display: none; 
    justify-content: center; 
    align-items: center;
    
    z-index: 5000; /* Higher than sidebar and header */
}

/* This is the actual beige card */
.card-base {
    background: #e3dec9; 
    padding: 35px;
    border-radius: 30px;
    width: 450px;
    position: relative;
    box-shadow: 15px 15px 0px rgba(0, 0, 0, 0.2); 
    /* Ensures the card doesn't jump when the calendar opens */
    overflow: visible; 
}
.card-base h2 {
    text-align: center;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 25px;
    color: #000;
}

.user-form-field label {
    display: block;
    font-weight: 800;
    font-size: 18px;
    color: #000;
    margin-top: 15px;
}
.close-btn {
    position: absolute;
    top: -10px;
    right: -10px;
    background: none;
    border: none;
    font-size: 35px;
    color: #ff3b30; /* Bright red */
    cursor: pointer;
    transition: transform 0.2s;
}

.close-btn:hover {
    transform: scale(1.1);
}



/* Force the calendar to stay inside your beige modal */
.flatpickr-calendar {
    position: absolute !important;
    top: 0;
    left: 0;
    z-index: 99999 !important; /* Higher than your overlay's z-index */
    box-shadow: 0 15px 30px rgba(0,0,0,0.2) !important;
    border: none !important;
}

/* Ensure the wrapper doesn't overflow */
.icon-input-wrap {
    position: relative;
    width: 100%;
    display: flex;
    align-items: center;
}

/* Specific styling for the Manage Table Card */



/* Specific styling for the Feedback Overlay */
.feedback-card {
    width: 1100px; /* Slightly wider to fit two charts side-by-side */
    background-color: #f4eee1; /* Matches the tan background in the photo */
}

.feedback-charts-container {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.chart-box {
    background: #e6dcc6;
    padding: 20px;
    border-radius: 20px;
    box-shadow: 10px 10px 0px rgba(0,0,0,0.05);
    text-align: center;
}

.chart-box h3 {
    font-size: 18px;
    font-weight: 900;
    text-transform: uppercase;
    margin-bottom: 15px;
    letter-spacing: 1px;
}

.chart-box img {
    width: 100%;
    height: auto;
    border-radius: 10px;
}

.recent-feedback-section h3 {
    text-align: center;
    font-weight: 900;
    text-transform: uppercase;
    margin-bottom: 15px;
}

.feedback-list-box {
    background: #e6dcc6; /* Darker tan for the feedback list */
    min-height: 150px;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid #c4b79a;
}
/* Trashbin Specific Card */
.trash-card {
    background-color: #fff;
    width: 1100px;
    height: 600px;
    padding: 30px;
}

.trash-title {
    text-align: center;
    font-weight: 900;
    font-size: 30px;
    letter-spacing: 2px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
}

.trash-separator {
    width: 100%;
    height: 2px;
    background: #444;
    margin: 20px 0;
}

/* Table Styling */
.trash-table-container {
    overflow-y: auto;
    max-height: 450px;
}

.trash-table {
    width: 100%;
    border-collapse: collapse;
    font-family: 'Montserrat', sans-serif;
}

.trash-table thead th {
    background-color: #f0f0f0;
    padding: 15px;
    text-align: left;
    font-weight: 900;
    font-size: 14px;
    letter-spacing: 1px;
    border-bottom: 2px solid #ddd;
}

.trash-table tbody td {
    padding: 15px;
    border-bottom: 1px solid #ddd;
    font-size: 18px; /* Bumped to make it clearly visible */
    color: #000;
    vertical-align: middle;
}

/* User Info Column */
.user-info {
    display: flex;
    flex-direction: column;
}

.appt-id {
    color: #1a4a72;
    font-weight: 800;
    font-size: 14px;
    margin-bottom: 2px;
}

.user-name, 
.trash-table tbody td:nth-child(2) {
    font-size: 18px; 
    font-weight: 900;
    color: #000;
}

/* Status and Button */
.status-not-paid {
    color: #ff4d4d; /* Bright Red */
    font-weight: 900;
    text-transform: capitalize;
}
.status-paid {
    color: #28a745; /* Bright Green */
    font-weight: 900;
    text-transform: capitalize;
}

.restore-btn {
    background-color: #b8c9e0; /* Pale blue from screenshot */
    border: none;
    padding: 8px 15px;
    border-radius: 20px;
    color: #1a4a72;
    font-weight: 800;
    font-size: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.3s;
}

.restore-btn:hover {
    background-color: #1a4a72;
    color: #fff;
}
/* Wide card to accommodate many columns */
.manage-card {
    background-color: #fff;
    width: 1200px; /* Slightly wider for more columns */
    height: 650px;
    padding: 35px;
    border-radius: 20px;
}

/* Table Text Scaling */
.trash-table tbody td {
    padding: 18px 15px;
    border-bottom: 1px solid #eee;
    font-size: 16px;
    color: #000;
}

/* Bold Black Text for Names and Roles */
.trash-table tbody td:nth-child(2),
.trash-table tbody td:nth-child(4) {
    font-weight: 900;
}

/* Reset Password Button Styling */
.reset-btn {
    background-color: #cbdcf0; /* Light blue-grey from image format */
    border: none;
    padding: 8px 18px;
    border-radius: 20px;
    color: #1a4a72;
    font-weight: 900;
    font-size: 11px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    transition: 0.3s;
}

.reset-btn:hover {
    background-color: #d9534f; /* Turns red on hover to signify important action */
    color: #fff;
}
.reset-btn {
    background-color: #cbdcf0;
    border: 1px solid #1a4a72;
    padding: 10px 20px;
    border-radius: 25px;
    color: #1a4a72;
    font-weight: 900;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.reset-btn:hover {
    background-color: #1a4a72;
    color: #fff;
    transform: scale(1.05);
}

    </style>
</head>
<body>
    <?php require_once __DIR__ . '/db.php'; ?>
    <?php $onlinePaymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0')); ?>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2 style="color:black; margin-top: 30px; text-align: center; font-size: 1.2rem; letter-spacing: 1px;">
                <?php echo ($role === 'admin') ? 'Admin Menu' : 'Staff Menu'; ?>
            </h2>
        </div>
        
        <div class="nav-links">
            <a href="javascript:void(0)" class="menu-btn" onclick="toggleProfile()"><i class="fa-regular fa-user-circle"></i> Profile</a><?php if ($role === 'admin'): ?>
                <a href="javascript:void(0)" class="menu-btn" onclick="toggleSchedule()"><i class="fa-regular fa-calendar-check"></i>Fixed Schedules</a>
                <a href="javascript:void(0);" class="menu-btn" onclick="toggleTrashbin()"><i class="fa-regular fa-trash-can"></i> Trash Bin</a>
                <a href="#" class="menu-btn" onclick="toggleAdminActions(); return false;"><i class="fa-solid fa-clock-rotate-left"></i> Action History</a>
                <a href="javascript:void(0)" id="online-payment-toggle" class="menu-btn" onclick="toggleOnlinePayment(); return false;"><i id="online-payment-icon" class="fa-solid fa-toggle-<?= $onlinePaymentEnabled ? 'on' : 'off' ?>"></i> <span id="online-payment-label">Payments <?= $onlinePaymentEnabled ? 'ON' : 'OFF' ?></span></a>
                
                <div class="sidebar-separator"></div> 
                <a href="javascript:void(0);" class="menu-btn" onclick="toggleOverlay('manageAnnouncementOverlay')"> <i class="fa-solid fa-bullhorn"></i> Announcement</a>
                <a href="javascript:void(0);" class="menu-btn" onclick="toggleManageUser()"><i class="fa-solid fa-users-gear"></i> Manage Users</a>
                <a href="javascript:void(0)" class="menu-btn" onclick="toggleAddUser()"><i class="fa-solid fa-user-plus"></i> Add User Account</a>
                <a href="javascript:void(0)" class="menu-btn" onclick="togglePendingPayments()"><i class="fa-solid fa-right-left"></i> Transaction</a>
              
            <?php else: ?>
                  <a href="javascript:void(0)" class="menu-btn" onclick="toggleOverlay('manageAnnouncementOverlay')"> <i class="fa-solid fa-bullhorn"></i> Announcement</a>
                <a href="javascript:void(0);" class="menu-btn" onclick="toggleFeedback()"><i class="fa-regular fa-comment-dots"></i> Feedback</a>
            <?php endif; ?>
            <?php if ($role === 'admin'): ?>
                <a href="javascript:void(0);" class="menu-btn" onclick="toggleFeedback()"><i class="fa-regular fa-comment-dots"></i> Feedback</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="main-content">
        <div class="main-header">
            <img src="../image/logo.png" alt="Logo" class="sticky-logo">
            <h1><?php echo $pageTitle; ?></h1>
        </div>
        
        <div class="content-area">
            <?php echo $content; ?>
        </div>
    </div>

                
<?php require_once __DIR__ . '/db.php'; ?>
<?php $onlinePaymentEnabled = intval(getSetting($conn, 'online_payment_enabled', '0')); ?>
<?php include 'schedule_modal.php'; ?>
<?php include 'appointments_overlays.php'; ?>
<?php include 'announcement_overlays.php'; ?>
<?php if ($role === 'admin'): ?>
    <div id="addUserOverlay" class="overlay-base">
        <div class="card-base" style="width: 480px; background-color: #ffffff; padding: 40px; border-radius: 40px;">
            <button class="close-btn" onclick="toggleAddUser()" style="position: absolute; top: 15px; right: 20px; background: none; border: none; font-size: 30px; color: #ff5252; cursor: pointer;">
                <i class="fa-solid fa-circle-xmark"></i>
            </button>
            
            <h2 style="text-align: center; font-weight: 900; letter-spacing: 3px; margin-bottom: 30px;">ADD USER</h2>
            <form id="addUserForm" autocomplete="off">
                <div class="user-form-field">
                    <label for="addUserFullName">Full Name</label>
                    <input type="text" id="addUserFullName" name="fullname" placeholder="Juan Dela Cruz" autocomplete="name">
                </div>

                <div class="user-form-field">
                    <label for="addUserEmail">Email</label>
                    <input type="email" id="addUserEmail" name="email" placeholder="email@example.com" autocomplete="email">
                </div>

                <div class="user-form-field">
                    <label for="addUserPassword">Password</label>
                    <div class="icon-input-wrap">
                        <input type="password" id="addUserPassword" name="password" placeholder="Password" autocomplete="new-password">
                        <i class="fa-solid fa-eye eye-icon"></i>
                    </div>
                </div>

                <div class="user-form-field">
                    <label for="addUserRole">User Role</label>
                    <div class="icon-input-wrap" style="position: relative;">
                        <select id="addUserRole" name="role">
                            <option value="" disabled selected>Select Role</option>
                            <option value="admin">Admin</option>
                            <option value="staff">Staff</option>
                        </select>
                        <i class="fa-solid fa-caret-down caret-icon"></i>
                    </div>
                </div>

                <div id="addUserMessage" style="margin: 10px 0 0; color: #d9534f; font-size: 0.95rem; min-height: 1.3em;"></div>
                <div style="text-align: center; margin-top: 20px;">
                    <button id="addUserSubmitBtn" type="button" class="btn-add-user" onclick="submitAddUser()">
                        Add <i class="fa-solid fa-plus"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>




<div id="feedbackOverlay" class="schedule-overlay">
    <div class="schedule-card feedback-card">
        <button class="close-sched" onclick="toggleFeedback()">&times;</button>
        <h2 class="sched-title">Feedbacks</h2>
        <div class="sched-separator"></div>

        <div class="sched-scroll-container">
            
            <div class="feedback-charts-container">
                <div class="chart-box">
                    <h3>Ratings All Time</h3>
                    <p style="font-size: 1.2rem; font-weight: bold;">2.3</p>
                    <div id="ratingsChartContainer">
                        <canvas id="ratingsChart"></canvas>
                    </div>
                </div>

                <div class="chart-box">
                    <h3>Helpful (Yes / No)</h3>
                    <p style="font-size: 1.2rem; font-weight: bold;">50%</p>
                    <div id="helpfulChartContainer">
                        <canvas id="helpfulChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="recent-feedback-section">
                <h3>Recent Feedback</h3>
                <div class="feedback-list-box">
                    <p style="text-align: center; color: #666; padding-top: 50px;">
                        No recent feedback entries to display.
                    </p>
                </div>
            </div>
        </div>

        <div class="sched-footer-name">St. Therese of the Child Jesus</div>
    </div>
</div>
<div id="trashbinOverlay" class="schedule-overlay">
    <div class="schedule-card trash-card">
        <button class="close-sched" onclick="toggleTrashbin()">&times;</button>
        
        <h2 class="trash-title">Trashbin <i class="fa-solid fa-trash-can" style="color: #888; font-size: 24px;"></i></h2>
        <div class="trash-separator"></div>

        <div class="trash-table-container">
            <table class="trash-table">
                <thead>
                    <tr>
                        <th style="width: 25%;">USER</th>
                        <th style="width: 15%;">TYPE</th>
                        <th style="width: 25%;">REQUESTED DATE</th>
                        <th style="width: 15%;">STATUS</th>
                        <th style="width: 20%;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        if (!isset($conn)) {
                            include_once 'db.php';
                        }
                        $trashQuery = "SELECT a.*, COALESCE(u.fullname, u.email, 'Unknown') AS customer_name FROM appointments a LEFT JOIN users u ON a.user_id = u.id WHERE a.is_deleted = 1 ORDER BY a.appointment_date DESC";
                        $trashResult = $conn->query($trashQuery);
                        if ($trashResult && $trashResult->num_rows > 0):
                            while ($trashRow = $trashResult->fetch_assoc()):
                                $trashId = intval($trashRow['id']);
                                $trashStatus = isset($trashRow['approved']) ? (intval($trashRow['approved']) === 1 ? 'Approved' : 'Disapproved') : 'Pending';
                    ?>
                    <tr>
                        <td>
                            <div class="user-info">
                                <span class="appt-id">Appt #<?php echo $trashId; ?></span>
                                <span class="user-name"><?php echo htmlspecialchars($trashRow['customer_name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($trashRow['type'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($trashRow['appointment_date'] ?: '-'); ?></td>
                        <td><span class="status-not-paid"><?php echo htmlspecialchars($trashStatus); ?></span></td>
                        <td>
                            <button class="restore-btn" onclick="restoreAppointment(<?php echo $trashId; ?>, this)">
                                RESTORE <i class="fa-solid fa-rotate-left"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; padding: 25px; color:#555;">No deleted appointments found.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
    if (!isset($conn)) {
        include_once 'db.php';
    }
?>
<?php
    $userQuery = "SELECT id, COALESCE(fullname, email, 'Unknown') AS display_name, email, role, contact, birthdate FROM users ORDER BY id ASC";
    $userResult = $conn->query($userQuery);
?>
<div id="manageUserOverlay" class="schedule-overlay">
    <div class="schedule-card manage-card">
        <button class="close-sched" onclick="toggleManageUser()">&times;</button>
        
        <h2 class="trash-title">Manage Users <i class="fa-solid fa-user-pen" style="color: #888; font-size: 24px;"></i></h2>
        <div class="trash-separator"></div>

        <div class="trash-table-container">
            <table class="trash-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>NAME</th>
                        <th>EMAIL</th>
                        <th>ROLE</th>
                        <th>CONTACT</th>
                        <th>BIRTHDATE</th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($userResult && $userResult->num_rows > 0): ?>
                        <?php while ($user = $userResult->fetch_assoc()): ?>
                            <?php $displayName = htmlspecialchars($user['display_name']); ?>
                            <tr>
                                <td><strong><?php echo intval($user['id']); ?></strong></td>
                                <td style="font-weight: 900;"><?php echo $displayName; ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($user['role'])); ?></td>
                                <td><?php echo htmlspecialchars($user['contact']); ?></td>
                                <td><?php echo htmlspecialchars($user['birthdate']); ?></td>
                                <td>
                                    <button class="reset-btn" onclick='resetUserPassword(<?php echo intval($user['id']); ?>, <?php echo json_encode($user['display_name']); ?>)'>
                                        RESET PASSWORD <i class="fa-solid fa-key"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">No users found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="resetPasswordOverlay" class="schedule-overlay">
    <div class="schedule-card" style="max-width: 460px; padding: 28px; text-align: center;">
        <button class="close-sched" onclick="toggleResetPasswordOverlay()" aria-label="Close">&times;</button>
        <h2 style="margin-bottom: 16px;">Temporary Password</h2>
        <p id="resetPasswordMessage" style="margin-bottom: 18px; color: #333; font-size: 0.95rem;"></p>
        <div id="resetPasswordValue" style="background:#f8f9fa; padding:16px; border-radius:16px; margin-bottom:18px; word-break:break-all; font-size:1rem; font-weight:700; color:#111;">-</div>
        <button class="action-btn" type="button" onclick="copyResetPassword()" style="width:100%; margin-bottom:10px;">Copy password</button>
        <button class="action-btn" type="button" onclick="toggleResetPasswordOverlay()" style="width:100%; background:#6c757d;">Close</button>
    </div>
</div>
    <?php include 'profile.php'; ?>

   <script>
window.onlinePaymentEnabled = <?= $onlinePaymentEnabled ? 'true' : 'false' ?>;
document.addEventListener('DOMContentLoaded', function() {
    // 1. Initialize Flatpickr for all date fields
    const pickers = document.querySelectorAll(".datetime-picker");
    pickers.forEach(picker => {
        flatpickr(picker, {
            enableTime: true,
            dateFormat: "m/d/Y h:i K",
            time_24hr: false,
            static: true,              // Pins the calendar to the input box inside the overlay
            monthSelectorType: "static",
            disableMobile: "true",     // Ensures consistent look across devices
            animate: true,
            onReady: function(selectedDates, dateStr, instance) {
                const baseName = instance._input.name || instance._input.id || 'flatpickr';
                if (instance.hourElement) {
                    instance.hourElement.name = baseName + '_hour';
                    instance.hourElement.id = baseName + '_hour';
                }
                if (instance.minuteElement) {
                    instance.minuteElement.name = baseName + '_minute';
                    instance.minuteElement.id = baseName + '_minute';
                }
                if (instance.secondElement) {
                    instance.secondElement.name = baseName + '_second';
                    instance.secondElement.id = baseName + '_second';
                }
            }
        });
    });

    // 2. Logic for the Password Eye Icon
    const eyeIcon = document.querySelector('#addUserOverlay .fa-eye');
    if (eyeIcon) {
        eyeIcon.onclick = function() {
            const passwordInput = this.previousElementSibling;
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                this.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = "password";
                this.classList.replace('fa-eye-slash', 'fa-eye');
            }
        };
    }

    const addUserButton = document.querySelector('.btn-add-user');
    if (addUserButton) {
        addUserButton.addEventListener('click', submitAddUser);
    }

    if (document.getElementById('adminRatingsChart')) {
        loadFeedbackAnalytics('adminRatingsChart', 'adminHelpfulChart', '.admin-feedback-list-box');
    }
});

function submitAddUser() {
    const messageEl = document.getElementById('addUserMessage');
    const fullName = document.getElementById('addUserFullName')?.value.trim() || '';
    const email = document.getElementById('addUserEmail')?.value.trim() || '';
    const password = document.getElementById('addUserPassword')?.value || '';
    const role = document.getElementById('addUserRole')?.value || '';

    if (!fullName || !email || !password || !role) {
        if (messageEl) messageEl.textContent = 'Please fill in all fields and choose a role.';
        return;
    }

    const fullNamePattern = /^[A-Z][a-zA-Z'-]+( [A-Z][a-zA-Z'-]+)+$/;
    if (!fullNamePattern.test(fullName)) {
        if (messageEl) messageEl.textContent = 'Full name must include first and last name, each starting with a capital letter.';
        return;
    }

    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
        if (messageEl) messageEl.textContent = 'Please enter a valid email address.';
        return;
    }

    if (password.length < 8 || !/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password)) {
        if (messageEl) messageEl.textContent = 'Password must be at least 8 characters and include uppercase, lowercase, and numbers.';
        return;
    }

    messageEl.textContent = 'Creating account...';

    const formData = new FormData();
    formData.append('fullname', fullName);
    formData.append('email', email);
    formData.append('password', password);
    formData.append('role', role);

    fetch('add_user_account.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(text => {
        try {
            const data = JSON.parse(text);
            if (data.success) {
                messageEl.style.color = '#198754';
                messageEl.textContent = 'Account added successfully.';
                document.getElementById('addUserFullName').value = '';
                document.getElementById('addUserEmail').value = '';
                document.getElementById('addUserPassword').value = '';
                document.getElementById('addUserRole').value = '';
                setTimeout(() => {
                    toggleAddUser();
                    window.location.reload();
                }, 1200);
            } else {
                messageEl.style.color = '#d9534f';
                messageEl.textContent = data.message || 'Failed to create account.';
            }
        } catch (err) {
            console.error('Invalid JSON from add_user_account.php', text);
            messageEl.style.color = '#d9534f';
            messageEl.textContent = 'Server error while creating account.';
        }
    })
    .catch(err => {
        console.error('Add user request failed', err);
        messageEl.style.color = '#d9534f';
        messageEl.textContent = 'Network error while creating account.';
    });
}

// 3. Overlay Toggle Functions
function toggleOverlay(id) {
    const el = document.getElementById(id);
    if (el) {
        // We use 'flex' instead of 'block' to keep the centering active
        if (el.style.display === 'flex') {
            el.style.display = 'none';
        } else {
            el.style.display = 'flex';
        }
    }
}

// Logic to switch from Manage Table to Add Form


function toggleProfile() { toggleOverlay('profile-overlay'); }
function toggleSchedule() { toggleOverlay('scheduleOverlay'); }
function toggleAppointments() { toggleOverlay('appointmentsOverlay'); }
function togglePendingPayments() { toggleOverlay('pendingPaymentsOverlay'); }
function toggleWalkinAppointments() { toggleOverlay('walkinAppointmentsOverlay'); }
function toggleAddUser() { toggleOverlay('addUserOverlay'); }
function toggleAnnouncement() { toggleOverlay('manageAnnouncementOverlay'); } // Opens Manage first

// Add this toggle function
function toggleAdminActions() {
    toggleOverlay('adminActionsOverlay');
}

function updateOnlinePaymentLabel() {
    const icon = document.getElementById('online-payment-icon');
    const label = document.getElementById('online-payment-label');
    if (!icon || !label) return;
    icon.className = 'fa-solid fa-toggle-' + (window.onlinePaymentEnabled ? 'on' : 'off');
    label.textContent = 'Payments ' + (window.onlinePaymentEnabled ? 'ON' : 'OFF');
}

function toggleOnlinePayment() {
    const nextValue = window.onlinePaymentEnabled ? '0' : '1';
    const formData = new URLSearchParams();
    formData.append('online_payment_enabled', nextValue);

    fetch('Payment_option.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            return alert(data.message || 'Unable to update payment option.');
        }
        window.onlinePaymentEnabled = data.onlinePaymentEnabled === true;
        updateOnlinePaymentLabel();
        alert(data.message || 'Payment option updated.');
    })
    .catch(err => {
        console.error('Online payment toggle failed', err);
        alert('Failed to update payment option.');
    });
}

// Function to hide overlays (used by profile close button)
function hideOverlays() {
    const profileOverlay = document.getElementById('profile-overlay');
    if (profileOverlay) {
        profileOverlay.style.display = 'none';
    }
}

// Update your window.onclick to include the new ID
window.onclick = function(event) {
    const ids = [
        'profile-overlay', 
        'scheduleOverlay',
        'appointmentsOverlay', 
        'pendingPaymentsOverlay', 
        'addUserOverlay',
        'announcementOverlay',
        'manageAnnouncementOverlay',
        'adminActionsOverlay',
        'resetPasswordOverlay'
    ];
    
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (el && event.target == el) {
            el.style.display = "none";
        }
    });
}
function toggleFeedback() {
    const overlay = document.getElementById('feedbackOverlay');
    if (overlay.style.display === 'flex') {
        overlay.style.display = 'none';
    } else {
        overlay.style.display = 'flex';
        loadFeedbackAnalytics();
    }
}

let ratingsChartInstance = null;
let helpfulChartInstance = null;

async function loadFeedbackAnalytics(ratingsChartId = 'ratingsChart', helpfulChartId = 'helpfulChart', listSelector = '.feedback-list-box') {
    try {
        const response = await fetch('get_feedback_stats.php', { cache: 'no-store' });
        if (!response.ok) {
            throw new Error('Unable to load feedback data.');
        }
        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'Unable to load feedback data.');
        }

        const ratingsLabels = ['1', '2', '3', '4', '5'];
        const ratingsCounts = [1,2,3,4,5].map(value => data.rating_counts[value] || 0);
        const ratingsCanvas = document.getElementById(ratingsChartId);
        if (!ratingsCanvas) return;
        const ratingsCtx = ratingsCanvas.getContext('2d');

        if (ratingsChartInstance) {
            ratingsChartInstance.destroy();
        }
        ratingsChartInstance = new Chart(ratingsCtx, {
            data: {
                labels: ratingsLabels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Responses',
                        data: ratingsCounts,
                        backgroundColor: '#1a4a72',
                        borderRadius: 8,
                        borderWidth: 0
                    },
                    {
                        type: 'line',
                        label: 'Trend',
                        data: ratingsCounts,
                        borderColor: '#ffc107',
                        backgroundColor: 'rgba(255,193,7,0.25)',
                        tension: 0.35,
                        fill: false,
                        pointRadius: 6,
                        pointBackgroundColor: '#ffc107'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                devicePixelRatio: 1,
                resizeDelay: 200,
                transitions: {
                    active: { animation: false },
                    show: { animation: false },
                    hide: { animation: false },
                    resize: { animation: false }
                },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: { beginAtZero: true, precision: 0 }
                }
            }
        });

        const helpfulCanvas = document.getElementById(helpfulChartId);
        if (!helpfulCanvas) return;
        const helpfulCtx = helpfulCanvas.getContext('2d');
        const helpfulData = [data.helpful_yes, data.helpful_no];
        if (helpfulChartInstance) {
            helpfulChartInstance.destroy();
        }
        helpfulChartInstance = new Chart(helpfulCtx, {
            type: 'pie',
            data: {
                labels: ['Yes', 'No'],
                datasets: [{
                    data: helpfulData,
                    backgroundColor: ['#28a745', '#dc3545']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                devicePixelRatio: 1,
                resizeDelay: 200,
                transitions: {
                    active: { animation: false },
                    show: { animation: false },
                    hide: { animation: false },
                    resize: { animation: false }
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: context => `${context.label}: ${context.raw}` } }
                }
            }
        });

        const listBox = document.querySelector(listSelector);
        if (!listBox) return;
        if (!Array.isArray(data.recent_feedback) || data.recent_feedback.length === 0) {
            listBox.innerHTML = '<p style="text-align:center; color:#666; padding-top:50px;">No recent feedback entries to display.</p>';
            return;
        }
        listBox.innerHTML = data.recent_feedback.map(entry => `
            <div style="padding: 14px 16px; margin-bottom: 12px; background: #fcf8f3; border-radius: 12px; border: 1px solid #e2ddcf;">
                <div style="font-weight: 700; margin-bottom: 6px;">Appointment #${entry.appointment_id} • ${entry.service_type || 'Service'}</div>
                <div style="font-size:0.95rem; margin-bottom: 6px;">Rating: ${entry.rating} • Helpful: ${entry.helpful.toUpperCase()}</div>
                <div style="font-size:0.95rem; color:#333;">${entry.comments ? entry.comments : '<em>No comment provided.</em>'}</div>
                <div style="font-size:0.85rem; color:#666; margin-top:8px;">${entry.created_at}</div>
            </div>
        `).join('');
    } catch (err) {
        console.error(err);
        const listBox = document.querySelector('.feedback-list-box');
        if (listBox) {
            listBox.innerHTML = '<p style="text-align:center; color:#c0392b; padding-top:50px;">Unable to load feedback analytics.</p>';
        }
    }
}

// toggleEditSchedule() moved to schedule_modal.php
function toggleTrashbin() {
    const trashOverlay = document.getElementById('trashbinOverlay');
    if (trashOverlay.style.display === 'flex') {
        trashOverlay.style.display = 'none';
    } else {
        trashOverlay.style.display = 'flex';
    }
}
function toggleManageUser() {
    const overlay = document.getElementById('manageUserOverlay');
    if (overlay.style.display === 'flex') {
        overlay.style.display = 'none';
    } else {
        overlay.style.display = 'flex';
    }
}





function toggleResetPasswordOverlay(show = false) {
    const overlay = document.getElementById('resetPasswordOverlay');
    if (!overlay) return;
    overlay.style.display = show ? 'flex' : 'none';
}

function showResetPasswordOverlay(tempPassword, userName) {
    const messageEl = document.getElementById('resetPasswordMessage');
    const valueEl = document.getElementById('resetPasswordValue');
    if (!messageEl || !valueEl) {
        alert('Temporary password: ' + tempPassword);
        return;
    }
    messageEl.textContent = 'Temporary password for ' + userName + ' has been updated in the database.';
    valueEl.textContent = tempPassword;
    toggleResetPasswordOverlay(true);
}

function copyResetPassword() {
    const valueEl = document.getElementById('resetPasswordValue');
    if (!valueEl) return;

    const password = valueEl.textContent || '';
    if (!password) return;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(password).then(() => {
            alert('Temporary password copied to clipboard.');
        }).catch(() => {
            alert('Unable to copy automatically. Please copy manually.');
        });
    } else {
        const tempInput = document.createElement('textarea');
        tempInput.value = password;
        tempInput.style.position = 'fixed';
        tempInput.style.left = '-9999px';
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand('copy');
        document.body.removeChild(tempInput);
        alert('Temporary password copied to clipboard.');
    }
}

function resetUserPassword(userId, userName) {
    if (!confirm("Reset password for " + userName + "?")) return;

    const formData = new FormData();
    formData.append('user_id', userId);

    fetch('reset_password_logic.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        try {
            const data = JSON.parse(text);
            if (data.success) {
                showResetPasswordOverlay(data.temp_password, userName);
            } else {
                alert("Error: " + (data.message || 'Unable to reset password.'));
            }
        } catch (err) {
            console.error("Server sent back invalid JSON:", text);
            alert("Server error. Check the browser console.");
        }
    })
    .catch(err => {
        console.error('Reset password request failed', err);
        alert('Network error while resetting password.');
    });
}
</script>
</body>
</html>
<?php
}
?>
