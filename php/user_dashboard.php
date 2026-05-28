<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Church Appointment System</title>
    <link rel="stylesheet" href="../assets/css/all.min.css">
    <?php 
    session_start();
    include "db.php";

    $rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    if (basename($rootUrl) === 'php') {
        $rootUrl = dirname($rootUrl);
    }
    $rootUrl = $rootUrl === '' ? '' : $rootUrl;
    $imageUrl = $rootUrl . '/image';

    $showReminder = false;
    if (!isset($_SESSION['show_reminder'])) {
        $showReminder = true;
        $_SESSION['show_reminder'] = true;
    }

    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
        header("Location: index.php");
        exit;
    }

    $user = $_SESSION['user'];

    // Chat unread count for this user (if table exists)
    $unreadChatCount = 0;
    $tableCheckRes = $conn->query("SHOW TABLES LIKE 'chats'");
    if ($tableCheckRes && $tableCheckRes->num_rows > 0) {
        $msgCountRes = $conn->query("SELECT COUNT(*) AS cnt FROM chats WHERE receiver_id = " . intval($user['id']) . " AND is_read = 0");
        $unreadChatCount = $msgCountRes ? $msgCountRes->fetch_assoc()['cnt'] : 0;
    }

    // Handle profile update if form is submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $contact = $_POST['contact'] ?? '';
        $birthdate = $_POST['birthday'] ?? '';

        $stmt = $conn->prepare("UPDATE users SET fullname=?, email=?, contact=?, birthdate=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $contact, $birthdate, $user['id']);

        if ($stmt->execute()) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['fullname'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['contact'] = $contact;
            $_SESSION['user']['birthdate'] = $birthdate;
            $_SESSION['success'] = "Profile updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update profile.";
        }

        header("Location: user_dashboard.php");
        exit;
    }

    // Fetch appointments and notifications
    $appointmentsTableCheck = $conn->query("SHOW TABLES LIKE 'appointments'");
    if ($appointmentsTableCheck && $appointmentsTableCheck->num_rows > 0) {
        $res = $conn->query("SELECT * FROM appointments WHERE user_id = " . intval($user['id']) . " ORDER BY appointment_date ASC");
    } else {
        $res = false;
        error_log("[user_dashboard] Missing 'appointments' table on DB; user_id=" . intval($user['id']));
    }
    
    // Notification queries (if table exists)
    $notifications = [];
    $unreadNotifCount = 0;
    $notifTableCheck = $conn->query("SHOW TABLES LIKE 'notifications'");
    if ($notifTableCheck && $notifTableCheck->num_rows > 0) {
        $notifRes = $conn->query("SELECT id, user_id, staff_id, message, is_read, created_at FROM notifications WHERE user_id=" . intval($user['id']) . " ORDER BY created_at DESC");
        if ($notifRes) {
            while ($row = $notifRes->fetch_assoc()) {
                $notifications[] = $row;
                if (intval($row['is_read']) === 0) {
                    $unreadNotifCount++;
                }
            }
        }
    }

    // Appointment creation success overlay message
    $appointmentSuccessMessage = '';
    if (!empty($_SESSION['appointment_success'])) {
        $appointmentSuccessMessage = $_SESSION['appointment_success'];
        unset($_SESSION['appointment_success']);
    }

    // Announcement queries (for user dashboard overlay)
    $announcements = [];
    $announcementTableCheck = $conn->query("SHOW TABLES LIKE 'announcements'");
    if ($announcementTableCheck && $announcementTableCheck->num_rows > 0) {
        // include active announcements with valid date window OR legacy/unset dates (0000-00-00)
        $announcementRes = $conn->query("SELECT title, message, start_date, end_date, status FROM announcements WHERE status='Active' AND ( (start_date = '0000-00-00 00:00:00' OR end_date = '0000-00-00 00:00:00' OR start_date = '0000-00-00' OR end_date = '0000-00-00') OR (start_date <= NOW() AND end_date >= NOW()) ) ORDER BY created_at DESC");
        if ($announcementRes) {
            while ($row = $announcementRes->fetch_assoc()) {
                $announcements[] = $row;
            }
        }
    }
    ?>
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        /* Main Body Background (backgroundd.jfif) */
        html, body {
            overflow-x: hidden;
            width: 100%;
        }

        body {
            background-color: #f8f9fa;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            align-items: center;
            image-rendering: -webkit-optimize-contrast;
        }

        .main-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: linear-gradient(rgba(0, 0, 0, 0.1), rgba(0, 0, 0, 0.1)), 
                        url('<?php echo $imageUrl; ?>/backgroundd.jfif');
            background-size: cover; 
            background-position: top center; 
            background-repeat: no-repeat;
            background-attachment: fixed;
            position: relative;
        }



        /* Adjust content area to account for the new section */
        .content-area {
            width: 100%;
            position: relative;
            padding: 80px 50px 40px; /* move content down a bit */
            min-height: calc(100vh - 370px); 
            overflow: hidden;

            /* NEW: Flexbox to center the button horizontally */
            display: flex;
            justify-content: center;
            align-items: flex-start; /* top align so the padding can push down */
        }

        @media (max-width: 1200px) {
            .content-area {
                padding: 70px 40px 35px;
            }
        }

        @media (max-width: 768px) {
            .content-area {
                padding: 60px 30px 30px;
            }
        }

        @media (max-width: 480px) {
            .content-area {
                padding: 40px 20px 20px;
            }
        }

        @media (max-width: 320px) {
            .content-area {
                padding: 30px 15px 15px;
            }
        }

        /* ========================================= */
        /* == START NEW STYLES FOR THE BOOK NOW BUTTON == */
        /* ========================================= */

        .book-now-container {
            display: inline-block; /* Container for relative positioning */
            text-align: center; /* Ensures content centers if button wraps (rare) */
        }

        .book-now-button {
            background-color: #8b6b4a; /* Brown color from image */
            color: #ffffff; /* White text */
            font-size: clamp(20px, 4vw, 32px); /* Bigger text */
            font-weight: bold;
            text-transform: uppercase;
            padding: clamp(15px, 3vw, 28px) clamp(30px, 6vw, 65px); /* Larger button */
            border: none;
            border-radius: 60px; /* Fully rounded corners for pill shape */
            cursor: pointer;
            text-decoration: none; /* Remove underline from link */
            display: inline-flex; /* Align icon and text horizontally */
            align-items: center; /* Center them vertically */
            gap: clamp(10px, 2vw, 20px); /* Space between text and circle icon */
            box-shadow: 0 7px 10px rgba(0, 0, 0, 0.2); /* Stronger depth */
            transition: background-color 0.5s ease, transform 0.5s ease;
        }

        @media (max-width: 1200px) {
            .book-now-button {
                font-size: clamp(18px, 3.5vw, 28px);
                padding: clamp(14px, 2.5vw, 24px) clamp(25px, 5vw, 55px);
                gap: clamp(8px, 1.5vw, 18px);
            }
        }

        @media (max-width: 768px) {
            .book-now-button {
                font-size: clamp(16px, 3vw, 24px);
                padding: clamp(12px, 2vw, 20px) clamp(20px, 4vw, 40px);
                gap: clamp(6px, 1vw, 15px);
            }
        }

        @media (max-width: 480px) {
            .book-now-button {
                font-size: clamp(14px, 2.5vw, 18px);
                padding: clamp(10px, 1.5vw, 15px) clamp(15px, 3vw, 30px);
                gap: clamp(5px, 0.8vw, 10px);
            }
        }

        @media (max-width: 320px) {
            .book-now-button {
                font-size: 12px;
                padding: 8px 20px;
                gap: 8px;
            }
        }

        .book-now-button:hover {
            background-color: #a37d57; /* Slightly lighter shade on hover */
            transform: translateY(-2px); /* Gentle lift effect */
        }

        /* The circle containing the arrow icon */
        .button-icon-circle {
            background-color: #ffffff; /* White circle */
            color: #8b6b4a; /* Brown arrow */
            width: 50px; /* Size of the circle */
            height: 50px;
            border-radius: 50%; /* Circle shape */
            display: flex;
            justify-content: center; /* Center arrow horizontally */
            align-items: center; /* Center arrow vertically */
            font-size: 28px; /* Size of the arrow */
            font-weight: normal; /* Font weight of the arrow symbol */
        }

        @media (max-width: 768px) {
            .button-icon-circle {
                width: 40px;
                height: 40px;
                font-size: 22px;
            }
        }

        @media (max-width: 480px) {
            .button-icon-circle {
                width: 30px;
                height: 30px;
                font-size: 18px;
            }
        }

        /* ========================================= */
        /* == END NEW STYLES FOR THE BOOK NOW BUTTON == */
        /* ========================================= */

        /* Welcome Section Styles */
        .welcome-section {
            width: 100%;
            text-align: center;
            margin-bottom: 40px;
            margin-top: 40px;
            animation: slideDown 0.5s ease-in-out;
        }

        .welcome-section h2 {
            font-size: clamp(40px, 15vw, 150px);
            font-weight: bold;
            color: #ffffff;
            -webkit-text-stroke: 2px #8b6b4a;
            text-stroke: 2px #8b6b4a;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 0;
            line-height: 1.1;
        }

        .welcome-text {
            font-size: clamp(14px, 2vw, 18px);
            color: #555;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .user-display-name {
            font-size: clamp(24px, 5vw, 42px);
            color: #c5a059;
            font-family: 'Times New Roman', Times, serif;
            font-weight: bold;
        }

        @media (max-width: 1200px) {
            .welcome-section h2 {
                font-size: clamp(35px, 12vw, 120px);
            }
        }

        @media (max-width: 768px) {
            .welcome-section {
                margin-bottom: 30px;
                margin-top: 30px;
            }
            .welcome-section h2 {
                font-size: clamp(30px, 10vw, 80px);
                letter-spacing: 1px;
            }
        }

        @media (max-width: 480px) {
            .welcome-section {
                margin-bottom: 20px;
                margin-top: 20px;
            }
            .welcome-section h2 {
                font-size: clamp(25px, 8vw, 60px);
                letter-spacing: 0.5px;
            }
        }

        @media (max-width: 320px) {
            .welcome-section h2 {
                font-size: clamp(20px, 7vw, 50px);
            }
        }

        /* Reduce spacing between welcome and book now button */
        .welcome-section + .content-area {
            padding-top: 0px;
            margin-top: -200px;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Footer Container */
        footer {
            width: 100%;
            min-height: 180px;
            background-image: url('<?php echo $imageUrl; ?>/headers.jfif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: #0a0a0a;
            text-shadow: none;
            padding: 18px 10px;
            position: relative;
            border-top: 2px solid #c5a059;
            flex-shrink: 0;
        }

        @media (max-width: 768px) {
            footer {
                padding: 16px 10px;
                min-height: 180px;
            }
        }

        @media (max-width: 480px) {
            footer {
                padding: 14px 8px;
                min-height: 160px;
            }
        }

        /* Overlay Styling */
        body.overlay-active::before {
            content: '';
            position: fixed;
            inset: 0;
            background: linear-gradient(rgba(0, 0, 0, 0.1), rgba(0, 0, 0, 0.1)), url('<?php echo $imageUrl; ?>/backgroundd.jfif');
            background-size: 100% auto;
            background-position: top center;
            background-repeat: no-repeat;
            opacity: 0;
            pointer-events: none;
            z-index: 500;
            transition: opacity 0.3s ease, filter 0.3s ease;
            transform: translateZ(0);
            filter: blur(0);
        }

        body.overlay-active::before {
            opacity: 1;
            filter: blur(5px);
        }

        .overlay-container {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(0, 0, 0, 0.6);
            z-index: 1001;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
            overflow-y: auto;
        }

        .overlay-container.active {
            display: flex;
        }

        .overlay-container .form-content {
            background: rgba(255, 255, 255, 0.95);
            padding: 24px;
            border-radius: 15px;
            max-width: min(760px, 95vw);
            width: min(720px, 90vw);
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 18px 60px rgba(0, 0, 0, 0.45);
            position: relative;
            animation: slideUp 0.3s ease;
            border: 1px solid rgba(197, 160, 89, 0.3);
        }

        /* Specific size for about overlay */
        #about-overlay .form-content {
            max-width: 800px;
            width: 60%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .form-content h1 {
            font-size: 38px;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .form-content p {
            color: #555;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .divider {
            width: 60px;
            height: 3px;
            background-color: #8b6b4a;
            margin: 15px auto 25px;
        }

        .btn-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            cursor: pointer;
            color: #333;
            transition: color 0.3s;
        }

        .btn-close:hover {
            color: #8b6b4a;
        }

        .back-link {
            display: block;
            text-align: center;
            color: #8b6b4a;
            text-decoration: none;
            margin-top: 20px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #a37d57;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .footer-content {
            display: flex;
            justify-content: flex-end;
            gap: 20px;
            max-width: 420px;
            width: 100%;
            margin: 0 auto;
            align-items: flex-start;
            text-align: left;
            flex-wrap: wrap;
            padding: 0 10px;
        }

        @media (max-width: 992px) {
            .footer-content {
                justify-content: center;
                margin-left: 0;
                padding: 0 10px;
            }
        }

        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 12px;
                padding: 0 12px;
                margin-left: 0;
            }
        }

        @media (max-width: 480px) {
            .footer-content {
                padding: 0 8px;
                gap: 8px;
            }
        }

        .footer-column {
            flex: 0 1 260px;
            min-width: 220px;
        }

        .footer-column {
            flex: 1;
            min-width: 220px;
        }

        .footer-column h3 {
            font-size: clamp(20px, 2vw, 28px);
            margin-bottom: 16px;
            color: #111;
        }

        .footer-column p,
        .footer-column li,
        .footer-column a {
            color: #111;
            text-decoration: none;
            font-size: clamp(12px, 1.1vw, 14px); /* smaller footer font */
        }

        .footer-column ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-column li {
            margin-bottom: 8px;
        }

        .footer-social {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .footer-social a {
            display: inline-flex;
            width: 34px;
            height: 34px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.7);
            color: #000;
            font-size: 18px;
        }

        .footer-search {
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-search input {
            flex: 1;
            border-radius: 30px;
            border: 2px solid #333;
            padding: 8px 12px;
            background: rgba(255,255,255,0.9);
            color: #000;
        }

        .footer-search button {
            border: 2px solid #333;
            background: rgba(255,255,255,0.9);
            border-radius: 30px;
            padding: 8px 14px;
            cursor: pointer;
        }

        @media (max-width: 1200px) {
            .footer-content { margin-left: 280px; }
        }

        @media (max-width: 992px) {
            .footer-content { margin-left: 220px; }
        }

        @media (max-width: 900px) {
            .footer-content {
                flex-direction: row;
                align-items: flex-start;
                justify-content: flex-end;
                gap: 10px;
                padding-right: 10px;
                margin-left: 220px;
                flex-wrap: wrap;
            }
            .footer-column {
                flex: 1;
                min-width: 120px;
                max-width: 200px;
            }
            .footer-column h3 {
                font-size: 16px;
                margin-bottom: 8px;
            }
            .footer-column p,
            .footer-column li,
            .footer-column a {
                font-size: 12px;
            }
        }

        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                margin-left: 0;
                justify-content: center;
                align-items: center;
                gap: 12px;
                padding-right: 10px;
            }
            .footer-column {
                width: 100%;
                max-width: 100%;
                min-width: auto;
            }
        }

        @media (max-width: 600px) {
            .footer-content {
                gap: 5px;
                padding-right: 5px;
            }
            .footer-column {
                min-width: 100px;
                max-width: 150px;
            }
            .footer-column h3 {
                font-size: 14px;
            }
            .footer-column p,
            .footer-column li,
            .footer-column a {
                font-size: 11px;
            }
        }

        /* The Logo Overlaying Body and Footer */
        /* Left side logo in footer */
        .footer-left-overlay {
            position: absolute;
            left: 0;
            bottom: 20px;
            top: auto;
            transform: none;
            z-index: 10;
            max-width: 120px;
        }

        /* Container for the right logo (now moved to left above therese.png) */
        .footer-logo-overlay {
            position: absolute;
            left: 5%;
            bottom: 60px;
            top: auto;
            transform: none;
            z-index: 20;
            max-width: 220px;
        }

        /* The actual Logo Image */
        .footer-logo-overlay img {
            /* Increased size: Min 120px, scales with screen, Max 250px */
            height: clamp(120px, 20vw, 250px);
            width: auto;
            /* Stronger shadow to handle the larger size and maintain "original" color pop */
            filter: drop-shadow(0px 10px 20px rgba(0,0,0,0.6));
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        /* Responsive adjustments for the bigger logo */
        @media (max-width: 768px) {
            .footer-logo-overlay {
                left: 10px; /* Keep on left side */
                top: auto;
                bottom: 60px;
                transform: none; /* Remove centering */
            }

            footer {
                /* Adds extra padding at the top so the text doesn't hit the big logo */
                padding-top: 120px;
            }

            .footer-logo-overlay,
            .footer-left-overlay {
                display: none !important;
            }
        }

        /* Note styling for forms */
        .note {
            background: #f9f9f9;
            border-left: 4px solid #c5a059;
            padding: 15px;
            margin: 15px 0;
            border-radius: 4px;
            font-size: 14px;
            line-height: 1.5;
        }

        .note strong {
            color: #c5a059;
        }

        /* Calendar widget styles */
        .calendar-widget-wrapper {
            margin: 20px 0;
        }

        .calendar-container {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-top: 10px;
        }

        .calendar-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .calendar-nav {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 5px;
            margin: 20px 0;
        }

        .calendar-day {
            padding: 10px;
            text-align: center;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .calendar-day.available {
            background: #4CAF50;
            color: white;
        }

        .calendar-day.booked {
            background: #ccc;
            color: #666;
            cursor: not-allowed;
        }

        .calendar-slots {
            margin-top: 20px;
        }

        .time-slot {
            display: inline-block;
            padding: 8px 12px;
            margin: 5px;
            background: #f0f0f0;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .time-slot.available:hover {
            background: #4CAF50;
            color: white;
        }

        .time-slot.booked {
            background: #ccc;
            color: #666;
            cursor: not-allowed;
        }

        /* Form styles */
        #dynamic-form-container label {
            display: block;
            margin: 15px 0 5px 0;
            font-weight: bold;
            color: #333;
        }

        #dynamic-form-container input,
        #dynamic-form-container select,
        #dynamic-form-container textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            margin-bottom: 10px;
        }

        #dynamic-form-container textarea {
            resize: vertical;
            min-height: 80px;
        }

        #dynamic-form-container input[type="file"] {
            padding: 5px;
        }

        .book-now-btn {
            background: #c5a059;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background 0.3s;
        }

        .book-now-btn:hover {
            background: #a08c4a;
        }

        /* Tab styles for appointments overlay */
        .tab-buttons {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .tab-button {
            background-color: #f0f0f0;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s;
            margin: 0 5px;
        }

        .tab-button.active {
            background-color: #8b6b4a;
            color: white;
        }

        .tab-content-wrapper {
            position: relative;
            min-height: 300px; /* Adjust as needed to contain content */
            background-color: #ffffff;
            border: 2px solid #8b6b4a;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .tab-content {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            display: none;
            opacity: 0;
            z-index: 1;
            transition: opacity 0.3s ease, z-index 0s;
            background-color: #ffffff;
            border-radius: 10px;
            padding: 15px;
            box-sizing: border-box;
        }

        .tab-content.active {
            display: block;
            opacity: 1;
            z-index: 10;
        }

        /* Profile Edit Styles */
        .profile-view, #profileEdit {
            width: 100%;
        }

        .profile-view .username {
            font-size: 24px;
            font-weight: bold;
            color: #8b6b4a;
            margin-bottom: 20px;
            display: block;
        }

        .profile-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .profile-row strong {
            color: #333;
            min-width: 120px;
        }

        .profile-row span {
            color: #666;
            flex: 1;
            text-align: right;
        }

        .profile-row.password-row {
            position: relative;
        }

        .profile-row.password-row a {
            color: #8b6b4a;
            text-decoration: none;
            cursor: pointer;
            font-size: 0.9em;
        }

        .profile-actions, .cancel-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: center;
        }

        .edit-btn {
            background-color: #8b6b4a;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .edit-btn:hover {
            background-color: #a37d57;
        }

        .logout-btn {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background-color: #c9302c;
        }

        #profileEdit form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        #profileEdit label {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        #profileEdit input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        #profileEdit input:focus {
            outline: none;
            border-color: #8b6b4a;
            box-shadow: 0 0 5px rgba(139, 107, 74, 0.3);
        }

        .cancel-btn-cancel {
            background-color: #ddd;
            color: #333;
        }

        .cancel-btn-cancel:hover {
            background-color: #ccc;
        }

        .cancel-btn-confirm {
            background-color: #d9534f;
        }

        .cancel-btn-confirm:hover {
            background-color: #c9302c;
        }

        /* Badge Styles */
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
            margin-right: 8px;
        }

        .badge-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .badge-approved {
            background-color: #d4edda;
            color: #155724;
        }

        .badge-denied {
            background-color: #f8d7da;
            color: #721c24;
        }

        .badge-cancelled {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .badge-not-paid {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Notification Badge */
        .notif-count {
            position: absolute;
            top: -6px;
            right: -8px;
            background-color: #d9534f;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }

        .notification-list {
            display: grid;
            gap: 12px;
            max-height: 420px;
            overflow-y: auto;
            margin-top: 16px;
        }

        .notification-item {
            background: #f8f9fa;
            border: 1px solid #dcdcdc;
            border-radius: 16px;
            padding: 16px;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .notification-item:hover {
            background: #eef2f7;
            transform: translateY(-1px);
        }

        .notification-item.unread {
            border-color: #1a4a72;
            background: #e8f1ff;
        }

        .notification-item .notification-text {
            font-weight: 600;
            color: #212529;
            margin-bottom: 8px;
        }

        .notification-item .notification-meta {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .notification-empty {
            text-align: center;
            padding: 30px 20px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 16px;
            color: #555;
            font-weight: 600;
        }

        .notification-overlay-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
            gap: 10px;
        }

        .btn-clear {
            background: #1a4a72;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
        }

        .btn-clear:hover {
            background: #143556;
        }

        /* Status Alert Styles */
        .status-alert {
            padding: 12px;
            border-radius: 5px;
            margin-top: 10px;
            font-size: 0.9em;
        }

        .status-alert__text {
            margin: 0;
        }

        .status-awaiting {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            color: #856404;
        }

        .status-approved {
            background-color: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }

        .status-rejected {
            background-color: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }

        .status-cancelled {
            background-color: #e2e3e5;
            border-left: 4px solid #6c757d;
            color: #383d41;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1005;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            align-items: center;
            justify-content: center;
        }

        .modal.show,
        .modal.active {
            display: flex;
        }

        .modal-content {
            background-color: #fefefe;
            padding: 30px;
            border: 1px solid #888;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }

        .modal-content h2 {
            color: #8b6b4a;
            margin-top: 0;
        }

        .modal-box {
            background-color: #fefefe;
            padding: 30px;
            border: 1px solid #888;
            border-radius: 10px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }

        .modal-icon {
            font-size: 48px;
            color: #d9534f;
            margin-bottom: 20px;
        }

        .close-btn {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            background: none;
            padding: 0;
            line-height: 1;
        }

        .overlay-container .close-btn,
        .modal .close-btn,
        .modal-content .close-btn,
        .form-content .close-btn {
            position: absolute;
            top: 14px;
            right: 16px;
            z-index: 20;
            color: #333;
            font-size: 26px;
        }

        .close-btn:hover {
            color: #000;
        }

        /* List Styles for Appointments */
        ul {
            list-style: none;
            padding: 0;
        }

        li {
            background-color: #f9f9f9;
            margin-bottom: 15px;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #8b6b4a;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .appt-left {
            flex: 1;
        }

        .appt-info {
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }

        .appt-status {
            margin-bottom: 10px;
        }

        .payment-amounts {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
        }

        .payment-amounts div {
            font-size: 0.9em;
            margin-bottom: 5px;
        }

        .pay-online-btn {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 8px;
            transition: background-color 0.3s;
        }

        .pay-online-btn:hover {
            background-color: #218838;
        }

        .menu-bar {
            position: relative;
        }

        .menu-button {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #8b6b4a;
            padding: 5px;
        }

        .menu-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            padding: 12px 16px;
            z-index: 1;
            border-radius: 5px;
            right: 0;
        }

        .menu-bar:hover .menu-content {
            display: block;
        }

        .menu-content a {
            color: #333;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            border-radius: 3px;
        }

        .menu-content a:hover {
            background-color: #ddd;
        }

        #success-message {
            animation: fadeOut 2s ease-out forwards;
        }

        @keyframes fadeOut {
            100% {
                opacity: 0;
            }
        }

        /* User chat widget */
        .chat-widget {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 12px;
        }

        .chat-toggle {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 18px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, #1a4a72, #23508f);
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 0.02em;
            cursor: pointer;
            box-shadow: 0 18px 38px rgba(0, 0, 0, 0.22);
        }

        .chat-toggle:hover {
            transform: translateY(-1px);
        }

        .chat-toggle .chat-icon {
            font-size: 18px;
        }

        .chat-badge {
            min-width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 8px;
            border-radius: 999px;
            background: #ff5a5f;
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 800;
        }

        .chat-panel {
            display: none;
            width: 360px;
            max-width: 360px;
            max-height: 520px;
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 34px 70px rgba(0, 0, 0, 0.18);
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.08);
            flex-direction: column;
        }

        .chat-panel.active {
            display: flex;
        }

        .chat-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 18px;
            background: #1a4a72;
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        @media (max-width: 768px) {
            .chat-widget {
                bottom: 16px;
                right: 16px;
                left: 16px;
                width: auto;
                max-width: calc(100% - 32px);
                align-items: center;
            }

            .chat-toggle {
                width: 100%;
                justify-content: center;
                padding: 14px 16px;
                border-radius: 20px;
            }

            .chat-panel {
                width: 100%;
                max-width: 100%;
                min-width: 0;
                border-radius: 20px;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.18);
            }

            .chat-close {
                font-size: 22px;
            }

            .chat-input-row {
                flex-direction: column;
                gap: 10px;
            }

            .chat-input-row textarea {
                min-height: 80px;
            }

            .chat-input-row button {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .chat-widget {
                right: 12px;
                left: 12px;
                bottom: 12px;
                max-width: calc(100% - 24px);
            }

            .chat-panel {
                width: 100%;
                max-width: 100%;
                border-radius: 18px;
            }

            .chat-panel-body {
                padding: 14px;
            }

            .chat-panel-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .chat-toggle {
                padding: 12px 14px;
                font-size: 0.95rem;
            }

            .chat-badge {
                min-width: 20px;
                height: 20px;
                font-size: 0.78rem;
            }
        }

        .chat-panel-header .chat-status {
            font-size: 0.82rem;
            color: #d4e5ff;
            margin-left: 8px;
        }

        .chat-close {
            border: none;
            background: transparent;
            color: #ffffff;
            font-size: 22px;
            cursor: pointer;
            line-height: 1;
        }

        .chat-panel-body {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 16px;
            background: #f7f9fc;
            flex: 1;
            overflow: hidden;
        }

        .chat-contact-row {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .chat-contact-row label {
            color: #333333;
            font-size: 0.92rem;
            font-weight: 700;
        }

        .chat-contact-row select {
            width: 100%;
            padding: 10px 12px;
            border-radius: 14px;
            border: 1px solid #d4d9e2;
            background: #ffffff;
            font-size: 0.95rem;
            color: #212529;
        }

        .chat-messages {
            display: grid;
            gap: 10px;
            overflow-y: auto;
            padding-right: 6px;
            flex: 1;
        }

        .chat-message {
            max-width: 78%;
            padding: 12px 14px;
            border-radius: 18px;
            line-height: 1.5;
            font-size: 0.95rem;
            word-break: break-word;
        }

        .chat-message.self {
            align-self: flex-end;
            background: #1a4a72;
            color: #ffffff;
            border-bottom-right-radius: 4px;
        }

        .chat-message.other {
            align-self: flex-start;
            background: #eef2fb;
            color: #1f2937;
            border-bottom-left-radius: 4px;
        }

        .chat-message-time {
            display: block;
            margin-top: 6px;
            font-size: 0.78rem;
            color: #6b7280;
            opacity: 0.85;
        }

        .chat-empty {
            text-align: center;
            color: #6b7280;
            padding: 24px 0;
            font-size: 0.95rem;
        }

        .chat-input-row {
            display: flex;
            gap: 10px;
            align-items: flex-end;
            padding: 14px 16px;
            background: #ffffff;
            border-top: 1px solid #e5e9f2;
        }

        .chat-input-row textarea {
            flex: 1;
            min-height: 56px;
            max-height: 140px;
            border-radius: 16px;
            border: 1px solid #d4d9e2;
            padding: 12px 14px;
            font-size: 0.95rem;
            resize: vertical;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #212529;
        }

        .chat-input-row button {
            border: none;
            border-radius: 16px;
            background: #1a4a72;
            color: #ffffff;
            padding: 12px 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .chat-input-row button:hover {
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

    <div class="main-container" id="top">
    <?php $navType = 'user'; include 'nav_header.php'; ?>

    <div class="welcome-section">
    <h2>Welcome, <span class="user-name"><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Guest'); ?></span>!</h2>
</div>
    
    <div class="book-now-container">
    <a href="javascript:void(0)" onclick="showSection('services-overlay')" class="book-now-button">
        BOOK NOW
       <div class="button-icon-circle">
            &#187; 
        </div>
    </a>
</div>
    <div class="content-area">
        </div>
    </div><!-- end main-container -->

    <!-- Overlay Containers -->
    <div class="overlay-container" id="about-overlay">
    <div class="form-content">
        <span class="btn-close" onclick="hideOverlays()">&times;</span>
        <h1>ABOUT US</h1>
        <div class="divider"></div>
        
        <div class="about-content">
            <h3>Welcome to St. Therese Church</h3>
            <p>
                St. Therese Church in Lahug, Cebu City is dedicated to St. Thérèse of the Child Jesus, 
                affectionately known as “The Little Flower.” The church has been a spiritual haven for 
                thousands of parishioners, offering a peaceful atmosphere for prayer, reflection, and 
                community gatherings. Our mission is to nurture faith, provide guidance, and foster 
                charitable activities that benefit the local community.
            </p>

            <h3>History</h3>
            <p>
                Established decades ago, St. Therese Church was founded to serve the growing Catholic 
                population in Lahug. Over the years, it has hosted countless sacraments, celebrations, 
                and community events. The church architecture combines traditional design with modern 
                comforts, symbolizing our respect for heritage while embracing contemporary worship needs.
            </p>

            <h3>Services</h3>
            <p>
                The church provides regular Holy Masses, Baptism, Weddings, Funerals, and Pre-Cana 
                seminars. We also conduct catechism classes, youth group activities, and spiritual retreats 
                to strengthen the faith of our parishioners. Each service is guided by compassion, 
                community, and a commitment to spiritual growth.
            </p>

            <h3>Community Mission</h3>
            <p>
                Beyond religious activities, St. Therese Church actively participates in community outreach, 
                charity drives, and educational programs. Our parishioners are encouraged to volunteer, 
                share their talents, and support local families in need. We believe that faith is best lived 
                through love and service to others.
            </p>
        </div>

        <a class="back-link" onclick="hideOverlays()">Back to Login</a>
    </div>
</div>


    <?php include 'service.php'; ?>

    <?php include 'profile.php'; ?>

    <div id="booking-form-overlay" class="overlay-container">
        <div class="overlay-content" style="max-width: 800px; background: white; color: black; border: 2px solid #c5a059; position: relative;">
            <button type="button" class="close-btn" onclick="hideOverlays()" aria-label="Close">&times;</button>
            
            <form id="active-booking-form" action="submit_appointment.php" method="POST" enctype="multipart/form-data">
                <div id="dynamic-form-container"></div>
                <button type="submit" class="book-now-btn" style="margin-top: 20px; width: 100%;">Confirm Reservation</button>
            </form>
        </div>
    </div>

    <?php if (!empty($appointmentSuccessMessage)): ?>
        <div id="appointmentSuccessOverlay" class="overlay-container active" style="z-index: 9999;">
            <div class="form-content" style="max-width: 420px; width: 90%; padding: 24px; border-radius: 14px; background: #ffffff; color: #2d2d2d; box-shadow: 0 16px 30px rgba(0,0,0,0.35); border: 2px solid #d4ac4a; text-align: center;">
                <h2 style="margin-top:0;color:#1f5525;">Success! ✅</h2>
                <p style="font-size: 1rem; margin: 12px 0 18px; color:#444;"><?= htmlspecialchars($appointmentSuccessMessage) ?></p>
                <button id="appointmentSuccessOk" style="background:#8b6b4a; color:#fff; border:none; border-radius:10px; padding:10px 18px; font-weight:700; cursor:pointer;">OK</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- ========== Notification Modal ========== -->
    <div id="notifications-overlay" class="modal" style="position:fixed; inset:0; z-index:1001; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
        <div class="modal-content" style="background:white; border-radius:12px; padding:20px; width:min(520px,90%); box-shadow:0 6px 18px rgba(0,0,0,0.35); position:relative; max-height:90vh; overflow:hidden;">
            <span class="close-btn" style="position:absolute; top:10px; right:12px; cursor:pointer; font-size:22px;" onclick="closeNotificationsOverlay()" aria-label="Close">&times;</span>
            <h2 style="margin-top:0;">Notifications</h2>
            <div id="notificationList" class="notification-list">
                <?php if (empty($notifications)): ?>
                    <div class="notification-empty">No notifications yet. Staff updates will appear here in real time.</div>
                <?php else: ?>
                    <?php foreach ($notifications as $notif): ?>
                        <div class="notification-item <?php echo intval($notif['is_read']) === 0 ? 'unread' : 'read'; ?>" data-notif-id="<?php echo intval($notif['id']); ?>" onclick="openNotificationItem(this)">
                            <div class="notification-text"><?php echo htmlspecialchars($notif['message']); ?></div>
                            <div class="notification-meta"><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($notifications)): ?>
            <div class="notification-overlay-actions">
                <button type="button" class="btn-clear" onclick="markAllNotificationsRead()">Mark all as read</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="feedbackModal" class="modal" style="display:none; position:fixed; inset:0; z-index:11002; background:rgba(0,0,0,0.65); justify-content:center; align-items:center;">
        <div class="modal-content" style="background:white; border-radius:12px; padding:24px; width:min(620px,95%); max-height:90vh; overflow-y:auto; box-shadow:0 8px 24px rgba(0,0,0,0.35); position:relative;">
            <span class="close-btn" style="position:absolute; top:12px; right:14px; cursor:pointer; font-size:24px;" onclick="closeFeedbackModal()" aria-label="Close">&times;</span>
            <h2 style="margin-top:0;">Give Feedback</h2>
            <p id="feedbackApptInfo" style="margin:0 0 18px; color:#444; font-weight:600;"></p>
            <form id="feedbackForm" onsubmit="submitFeedbackForm(event)">
                <input type="hidden" id="feedbackAppointmentId" name="appointment_id" value="">
                <input type="hidden" id="feedbackServiceType" name="service_type" value="">
                <div style="margin-bottom:16px;">
                    <label style="font-weight:700; display:block; margin-bottom:8px;">1) How would you rate your appointment experience?</label>
                    <div style="font-size:0.92rem; color:#556374; margin-bottom:10px;">Select a rating from 1 (poor) to 5 (excellent)</div>
                    <div id="feedbackRating" style="display:flex; gap:10px;">
                        <button type="button" class="rating-choice" onclick="selectFeedbackRating(1)" style="width:44px;height:44px;border-radius:50%;border:2px solid #999;background:#fff;color:#111;font-weight:700;">1</button>
                        <button type="button" class="rating-choice" onclick="selectFeedbackRating(2)" style="width:44px;height:44px;border-radius:50%;border:2px solid #999;background:#fff;color:#111;font-weight:700;">2</button>
                        <button type="button" class="rating-choice" onclick="selectFeedbackRating(3)" style="width:44px;height:44px;border-radius:50%;border:2px solid #999;background:#fff;color:#111;font-weight:700;">3</button>
                        <button type="button" class="rating-choice" onclick="selectFeedbackRating(4)" style="width:44px;height:44px;border-radius:50%;border:2px solid #999;background:#fff;color:#111;font-weight:700;">4</button>
                        <button type="button" class="rating-choice" onclick="selectFeedbackRating(5)" style="width:44px;height:44px;border-radius:50%;border:2px solid #999;background:#fff;color:#111;font-weight:700;">5</button>
                    </div>
                    <input type="hidden" id="feedbackRatingInput" name="rating" value="0">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="font-weight:700; display:block; margin-bottom:10px;">2) Was this helpful?</label>
                    <label style="margin-right:20px;"><input type="radio" name="helpful" value="yes" checked> Yes</label>
                    <label><input type="radio" name="helpful" value="no"> No</label>
                </div>

                <div style="margin-bottom:16px;">
                    <label style="font-weight:700; display:block; margin-bottom:10px;">Feedback</label>
                    <textarea id="feedbackComments" name="comments" rows="4" style="width:100%; padding:12px; border:1px solid #ccc; border-radius:10px; resize:vertical;" placeholder="Tell us how we can improve..."></textarea>
                </div>

                <div id="feedbackFormError" style="color:#c0392b; margin-bottom:12px; display:none;"></div>
                <div id="feedbackFormSuccess" style="color:#1f8a3d; margin-bottom:12px; display:none;"></div>

                <button type="submit" id="feedbackSubmitBtn" style="background:#1a4a72; color:#fff; border:none; border-radius:10px; padding:12px 18px; font-weight:700; cursor:pointer;">Submit Feedback</button>
            </form>
        </div>
    </div>

    <div class="overlay-container" id="announcement-overlay">
        <div class="form-content">
            <span class="btn-close" onclick="hideOverlays()">&times;</span>
            <h1>ANNOUNCEMENTS</h1>
            <div class="divider"></div>
            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $ann): ?>
                    <div style="margin-bottom: 14px;">
                        <p><strong><?php echo htmlspecialchars($ann['title']); ?></strong></p>
                        <p style="margin-top: -8px; color: #444; font-size: 0.95rem;">Active from <?php echo date('M j, Y', strtotime($ann['start_date'])); ?> to <?php echo date('M j, Y', strtotime($ann['end_date'])); ?></p>
                        <p><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No published announcements at the moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'appointments_user_overlay.php'; ?>
    <?php include 'schedule_modal.php'; ?>
    <?php include 'footer.php'; ?>

    <div id="appointmentDetailsOverlay" class="modal" style="display:none; position:fixed; inset:0; z-index:11003; background:rgba(0,0,0,0.7); justify-content:center; align-items:center;">
        <div class="modal-content" style="background:#fff; border-radius:16px; padding:26px; width:min(780px,95%); max-height:90vh; overflow-y:auto; box-shadow:0 18px 45px rgba(0,0,0,0.35); position:relative;">
            <span class="close-btn" style="position:absolute; top:14px; right:18px; cursor:pointer; font-size:26px;" onclick="closeAppointmentDetailsOverlay()" aria-label="Close">&times;</span>
            <h2 style="margin-top:0;">Appointment Details</h2>
            <div id="appointmentDetailContent" style="margin-top:18px; font-size:0.97rem; color:#242424;"></div>
            <div style="margin-top:24px; display:flex; flex-wrap:wrap; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-muted" style="padding:10px 18px; border:none; border-radius:10px; background:#e0e0e0; color:#111; cursor:pointer;" onclick="closeAppointmentDetailsOverlay()">Close</button>
            </div>
        </div>
    </div>

    <div id="receiptOverlay" class="modal" style="display:none; position:fixed; inset:0; z-index:11004; background:rgba(0,0,0,0.7); justify-content:center; align-items:center;">
        <div class="modal-content" style="background:#fff; border-radius:16px; padding:26px; width:min(780px,95%); max-height:90vh; overflow-y:auto; box-shadow:0 18px 45px rgba(0,0,0,0.35); position:relative;">
            <span class="close-btn" style="position:absolute; top:14px; right:18px; cursor:pointer; font-size:26px;" onclick="closeReceiptOverlay()" aria-label="Close">&times;</span>
            <h2 style="margin-top:0;">Appointment Receipt</h2>
            <div id="receiptDetailContent" style="margin-top:18px; font-size:0.97rem; color:#242424;"></div>
            <div style="margin-top:24px; display:flex; flex-wrap:wrap; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn-muted" style="padding:10px 18px; border:none; border-radius:10px; background:#e0e0e0; color:#111; cursor:pointer;" onclick="closeReceiptOverlay()">Close</button>
                <button type="button" class="btn-primary" style="padding:10px 18px; border:none; border-radius:10px; background:#1a4a72; color:#fff; cursor:pointer;" onclick="window.print()">Print Receipt</button>
            </div>
        </div>
    </div>

<script>
    // Tab switching for appointments overlay
    document.querySelectorAll('#appointments-overlay .tab-button').forEach(button => {
        button.addEventListener('click', function() {
            const tab = this.getAttribute('data-tab');
            // Remove active from all buttons and contents inside the appointments overlay
            document.querySelectorAll('#appointments-overlay .tab-button').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('#appointments-overlay .tab-content').forEach(content => content.classList.remove('active'));
            // Add active to clicked button and corresponding content
            this.classList.add('active');
            const activeSection = document.getElementById(tab + '-section');
            if (activeSection) {
                activeSection.classList.add('active');
            }

            if (tab === 'appointment' && typeof loadActiveAppointments === 'function') {
                loadActiveAppointments();
            } else if (tab === 'history' && typeof refreshAppointmentHistory === 'function') {
                refreshAppointmentHistory();
            }
        });
    });

    // On page load, handle focus param for direct appointment overlay
    const urlParams = new URLSearchParams(window.location.search);
    const focus = urlParams.get('focus');
    if (focus === 'appointments' || focus === 'history') {
        showSection('appointments-overlay');

        const targetTab = focus === 'history' ? 'history' : 'appointment';
        document.querySelectorAll('#appointments-overlay .tab-button').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('#appointments-overlay .tab-content').forEach(content => content.classList.remove('active'));
        const activeBtn = document.querySelector(`#appointments-overlay .tab-button[data-tab="${targetTab}"]`);
        const activeContent = document.getElementById(`${targetTab}-section`);
        if (activeBtn) activeBtn.classList.add('active');
        if (activeContent) activeContent.classList.add('active');

        if (targetTab === 'appointment' && typeof loadActiveAppointments === 'function') {
            loadActiveAppointments();
        } else if (targetTab === 'history' && typeof refreshAppointmentHistory === 'function') {
            refreshAppointmentHistory();
        }
    }


    function openBookingForm(serviceType) {
        const normalized = serviceType.toLowerCase().trim();
        const typeMap = {
            'pre-cana seminar': 'precana',
            'certificate requesting': 'certification'
        };
        const queryType = typeMap[normalized] || normalized.replace(/\s+/g, '-');
        window.location.href = 'AppointmentFormLayout.php?type=' + encodeURIComponent(queryType);
    }

// Update your existing hideOverlays to reset the view
function hideOverlays() {
    const overlays = [
        'about-overlay', 'scheduleOverlay', 'services-overlay',
        'announcement-overlay', 'appointments-overlay', 'profile-overlay', 'booking-form-overlay'
    ];
    overlays.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    });
    document.body.classList.remove('overlay-active');
    // Show the footer logo overlay again when all overlays are closed
    const footerLogo = document.querySelector('.footer-logo-overlay');
    if (footerLogo) {
        footerLogo.style.display = '';
    }
    // Reset the services view so it starts at the grid next time
    if (typeof backToServices === 'function') {
        setTimeout(backToServices, 300);
    }
}
window.addEventListener('scroll', function() {
    const header = document.querySelector('header');
    if (window.scrollY > 0) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});

// Make appointment tab active in overlay by default
function setAppointmentOverlayTab(defaultTab = 'appointment') {
    const appointmentBtn = document.querySelector('#appointments-overlay .tab-button[data-tab="appointment"]');
    const historyBtn = document.querySelector('#appointments-overlay .tab-button[data-tab="history"]');
    const appointmentSection = document.getElementById('appointment-section');
    const historySection = document.getElementById('history-section');

    if (!appointmentBtn || !historyBtn || !appointmentSection || !historySection) {
        return;
    }

    if (defaultTab === 'history') {
        appointmentBtn.classList.remove('active');
        historyBtn.classList.add('active');
        appointmentSection.classList.remove('active');
        historySection.classList.add('active');
    } else {
        appointmentBtn.classList.add('active');
        historyBtn.classList.remove('active');
        appointmentSection.classList.add('active');
        historySection.classList.remove('active');
    }
}

// Handle navigation with overlays
window.handleNav = function(section) {
    const overlayMap = {
        'about': 'about-overlay',
        'schedule': 'scheduleOverlay',
        'services': 'services-overlay',
        'announcement': 'announcement-overlay',
        'appointments': 'appointments-overlay',
        'profile': 'profile-overlay',
        'notifications': 'notifications-overlay'
    };

    if (!overlayMap[section]) return;

    const sectionId = overlayMap[section];
    showSection(sectionId);

    if (sectionId === 'appointments-overlay') {
        setAppointmentOverlayTab('appointment');
        if (typeof loadActiveAppointments === 'function') {
            loadActiveAppointments();
        }
    }

    if (sectionId === 'notifications-overlay') {
        loadNotificationList();
    }
};

window.showSection = function(sectionId) {
    const aliasMap = {
        'schedule-overlay': 'scheduleOverlay',
        'schedule': 'scheduleOverlay'
    };
    if (aliasMap[sectionId]) {
        sectionId = aliasMap[sectionId];
    }

    // List of all possible overlays
    const overlays = [
        'about-overlay', 'scheduleOverlay', 'schedule-overlay', 'services-overlay',
        'announcement-overlay', 'appointments-overlay', 'profile-overlay', 'booking-form-overlay', 'notifications-overlay'
    ];

    // Hide every overlay in the list
    overlays.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    });

    // Hide the footer logo overlay when any overlay is open
    const footerLogo = document.querySelector('.footer-logo-overlay');
    if (footerLogo) {
        footerLogo.style.display = 'none';
    }

    // Show the requested one
    const target = document.getElementById(sectionId);
    if (target) {
        if (target.style.display === 'none') {
            target.style.display = '';
        }
        target.classList.add('active');
        document.body.classList.add('overlay-active');

        if (sectionId === 'appointments-overlay') {
            setAppointmentOverlayTab('appointment');
            if (typeof loadActiveAppointments === 'function') {
                loadActiveAppointments();
            }
        }
    }
}

// Load active appointments and render inside #appointment-section
async function renderAppointmentsList(appointments) {
    const appointmentDateToString = (appointmentDate) => {
        if (!appointmentDate) return { date: 'TBA', time: 'TBA' };
        const dt = new Date(appointmentDate);
        if (isNaN(dt.getTime())) return { date: 'TBA', time: 'TBA' };
        return {
            date: dt.toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' }),
            time: dt.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' })
        };
    };

    const section = document.getElementById('appointment-section');
    if (!section) return;

    const onlinePaymentEnabled = <?php echo intval(getSetting($conn, 'online_payment_enabled', '0')); ?> === 1;

    const headerHtml = `
        <h1>YOUR APPOINTMENT</h1>
        <div class="divider"></div>
    `;

    if (!Array.isArray(appointments) || appointments.length === 0) {
        section.innerHTML = `${headerHtml}<p>No active appointments found.</p>`;
        return;
    }

    const listHTML = appointments.map(item => {
        const serviceType = item.type || item.service_type || 'Service';
        const appointmentParts = appointmentDateToString(item.appointment_date);
        const remainingAmount = Number(item.remaining || 0);
        const hasPendingPayment = Number(item.pending_payment_count || 0) > 0;
        const isBooked = item.status === 'booked' || Number(item.paid || 0) > 0 || remainingAmount <= 0;
        let statusLabel = isBooked ? 'Booked Successfully' : 'Pending';

        if (!isBooked) {
            if (item.status === 'booked') {
                statusLabel = 'Booked Successfully';
            } else if (item.approved === 1 || String(item.approved) === '1') {
                statusLabel = 'Approved';
            } else if (item.approved === 0 || String(item.approved) === '0') {
                statusLabel = 'Rejected';
            } else if (item.approved === 2 || String(item.approved) === '2') {
                statusLabel = 'Cancelled';
            }
        }

        const remainingAmountFormatted = remainingAmount.toFixed(2);
        let payButtonHtml = '';
        let receiptButtonHtml = '';
        let feedbackHtml = '';

        if (onlinePaymentEnabled && !isBooked && (item.approved === 1 || String(item.approved) === '1') && remainingAmount > 0) {
            if (hasPendingPayment) {
                payButtonHtml = `<div style="margin-top: 10px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <button type="button" class="pay-online-btn booked-receipt-btn" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openPaymentModal(this, ${item.id}, ${remainingAmountFormatted}, ${Number(item.price || remainingAmount).toFixed(2)})">💳 Pay</button>
                    <span style="font-size: 0.9em; font-weight:700; color:#d9534f;">Remaining: ₱${remainingAmountFormatted}</span>
                </div>`;
            } else {
                payButtonHtml = `<div style="margin-top: 10px;">
                    <button type="button" class="pay-online-btn" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openPaymentModal(this, ${item.id}, ${remainingAmountFormatted}, ${Number(item.price || remainingAmount).toFixed(2)})">💳 Pay</button>
                </div>`;
            }
        }

        if (isBooked && Number(item.paid || 0) > 0) {
            if (parseInt(item.survey_submitted, 10) === 1) {
                receiptButtonHtml = `<div style="margin-top: 10px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <button type="button" class="pay-online-btn" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); viewReceipt(${item.id})">📄 View Receipt</button>
                    <div style="font-size: 0.9em; font-weight: 700; color: #2d6a4f;">Feedback submitted ✔</div>
                </div>`;
            } else {
                receiptButtonHtml = `<div style="margin-top: 10px; display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
                    <button type="button" class="pay-online-btn" style="font-size: 0.9em; background:#1a4a72; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); viewReceipt(${item.id})">📄 View Receipt</button>
                    <button type="button" class="pay-online-btn" style="font-size: 0.9em; background:#007bff; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openFeedbackModal(${item.id}, '${serviceType.replace(/'/g, "\\'")}')">⭐ Give Feedback</button>
                </div>`;
            }
        } else if (!isBooked && statusLabel === 'Approved') {
            if (parseInt(item.survey_submitted, 10) === 1) {
                feedbackHtml = `<div style="margin-top: 10px; font-weight: 700; color: #2d6a4f;">Feedback submitted ✔</div>`;
            } else {
                feedbackHtml = `<div style="margin-top: 10px;">
                    <button type="button" class="pay-online-btn" style="font-size: 0.9em; background:#007bff; color:#fff; padding:8px 14px; border:none; border-radius:8px; cursor:pointer;" onclick="event.stopPropagation(); openFeedbackModal(${item.id}, '${serviceType.replace(/'/g, "\\'")}')">Give Feedback</button>
                </div>`;
            }
        }

        return `
            <div class="appointment-row" data-appt-id="${item.id}" style="margin-bottom: 12px; padding: 12px; border: 1px solid #ddd; border-radius: 8px; background: #fff; cursor: pointer;" onclick="showAppointmentDetails(${item.id})">
                <div><strong>Service:</strong> ${serviceType}</div>
                <div><strong>Date:</strong> ${appointmentParts.date}</div>
                <div><strong>Time:</strong> ${appointmentParts.time}</div>
                <div><strong>Status:</strong> <span class="appointment-status-label">${statusLabel}</span></div>
                ${payButtonHtml}
                ${receiptButtonHtml}
                ${feedbackHtml}
            </div>
        `;
    }).join('');

    section.innerHTML = `${headerHtml}${listHTML}`;

    window.addEventListener('storage', function(event) {
        if (event.key !== 'appointmentStatusUpdate' || !event.newValue) return;
        try {
            const payload = JSON.parse(event.newValue);
            if (!payload || !payload.id) return;
            const statusText = payload.status === 'approved' ? 'Approved' : (payload.status === 'denied' ? 'Rejected' : 'Pending');
            updateUserAppointmentRowStatus(parseInt(payload.id, 10), statusText);
        } catch (e) {
            console.error('Invalid appointment status update', e);
        }
    });
}

function updateUserAppointmentRowStatus(apptId, statusText) {
    const row = document.querySelector(`.appointment-row[data-appt-id="${apptId}"]`);
    if (!row) return;
    const statusLabel = row.querySelector('.appointment-status-label');
    if (statusLabel) {
        statusLabel.textContent = statusText;
    }
    if (window.__initialAppointments) {
        const item = window.__initialAppointments.find(a => parseInt(a.id, 10) === apptId);
        if (item) {
            item.status = statusText.toLowerCase();
            item.approved = statusText === 'Approved' ? 1 : (statusText === 'Rejected' ? 0 : item.approved);
        }
    }
}

async function loadActiveAppointments() {
    const section = document.getElementById('appointment-section');
    if (!section) return;

    const headerHtml = `
        <h1>YOUR APPOINTMENT</h1>
        <div class="divider"></div>
    `;

    section.innerHTML = `${headerHtml}<p>Loading active appointments...</p>`;

    if (window.__initialAppointments && Array.isArray(window.__initialAppointments) && window.__initialAppointments.length > 0) {
        await renderAppointmentsList(window.__initialAppointments);
    }

    try {
        const endpoint = new URL('get_active_appointments.php', window.location.href);
        const response = await fetch(endpoint, { cache: 'no-store' });
        if (!response.ok) {
            throw new Error(`Server Error (${response.status})`);
        }

        const data = await response.json();
        const appointments = Array.isArray(data.data) ? data.data : [];
        // store fetched in global cache for next render
        window.__initialAppointments = appointments;
        await renderAppointmentsList(appointments);
    } catch (error) {
        console.error('loadActiveAppointments error:', error);
        const fallbackAppointments = Array.isArray(window.__initialAppointments) ? window.__initialAppointments : [];
        if (fallbackAppointments.length > 0) {
            await renderAppointmentsList(fallbackAppointments);
            return;
        }
        section.innerHTML = `${headerHtml}<p>Error loading appointments. Please try again.</p>`;
    }
}

function closeAppointmentSuccess() {
    const overlay = document.getElementById('appointmentSuccessOverlay');
    if (!overlay) return;

    overlay.classList.remove('active');
    overlay.style.display = 'none';
    document.body.classList.remove('overlay-active');
}

function showAppointmentDetails(apptId) {
    const appointment = findAppointmentById(apptId);
    if (appointment) {
        openAppointmentDetailsOverlay(appointment);
        return;
    }

    fetch('get_active_appointments.php', { cache: 'no-store' })
        .then(res => res.ok ? res.json() : Promise.reject(res.statusText))
        .then(data => {
            if (data.success && Array.isArray(data.data)) {
                window.__initialAppointments = data.data;
                const appointment = findAppointmentById(apptId);
                if (appointment) {
                    openAppointmentDetailsOverlay(appointment);
                }
            }
        })
        .catch(err => console.error('Failed to load appointment details', err));
}

function findAppointmentById(apptId) {
    if (!window.__initialAppointments || !Array.isArray(window.__initialAppointments)) {
        return null;
    }

    return window.__initialAppointments.find(a => String(a.id) === String(apptId)) || null;
}

function openAppointmentDetailsOverlay(item) {
    const appointmentDate = item.appointment_date ? new Date(item.appointment_date) : null;
    const formattedDate = appointmentDate && !isNaN(appointmentDate.getTime()) ? appointmentDate.toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' }) : 'TBA';
    const formattedTime = appointmentDate && !isNaN(appointmentDate.getTime()) ? appointmentDate.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' }) : 'TBA';
    const remaining = Number(item.remaining || 0).toFixed(2);
    const paid = Number(item.paid || 0).toFixed(2);
    const price = Number(item.price || 0).toFixed(2);
    const statusText = item.status === 'booked' || ((item.approved === 1 || String(item.approved) === '1') && Number(item.remaining || 0) <= 0)
        ? 'Booked Successfully'
        : (item.status ? String(item.status).charAt(0).toUpperCase() + String(item.status).slice(1) : (item.approved === 1 || String(item.approved) === '1' ? 'Approved' : item.approved === 0 || String(item.approved) === '0' ? 'Rejected' : item.approved === 2 || String(item.approved) === '2' ? 'Cancelled' : 'Pending'));
    const paymentStatus = Number(item.remaining || 0) <= 0 ? 'Paid in Full' : (Number(item.paid || 0) > 0 ? 'Partial Payment' : 'Pending Payment');

    const html = `
        <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:14px;">
            <div><strong>Appointment ID:</strong> ${item.id}</div>
            <div><strong>Status:</strong> ${statusText}</div>
            <div><strong>Service:</strong> ${item.type || item.service_type || 'Service'}</div>
            <div><strong>Booked Date:</strong> ${formattedDate}</div>
            <div><strong>Booked Time:</strong> ${formattedTime}</div>
            <div><strong>Payment Status:</strong> ${paymentStatus}</div>
            <div><strong>Total Amount:</strong> ₱${price}</div>
            <div><strong>Paid Amount:</strong> ₱${paid}</div>
            <div><strong>Remaining Balance:</strong> ₱${remaining}</div>
            <div style="grid-column: span 2;"><strong>Reason:</strong> ${item.reason || '-'}</div>
            <div style="grid-column: span 2;"><strong>Extra Info:</strong> ${item.extra_info || '-'}</div>
            <div style="grid-column: span 2;"><strong>Created At:</strong> ${item.created_at || '-'}</div>
        </div>
    `;

    const container = document.getElementById('appointmentDetailContent');
    if (container) {
        container.innerHTML = html;
    }

    const overlay = document.getElementById('appointmentDetailsOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
    }
}

function closeAppointmentDetailsOverlay() {
    const overlay = document.getElementById('appointmentDetailsOverlay');
    if (!overlay) return;
    overlay.style.display = 'none';
}

function viewReceipt(apptId) {
    const appointment = findAppointmentById(apptId);
    if (appointment) {
        fillReceiptOverlay(appointment);
    }
}

function fillReceiptOverlay(item) {
    const appointmentDate = item.appointment_date ? new Date(item.appointment_date) : null;
    const formattedDate = appointmentDate && !isNaN(appointmentDate.getTime()) ? appointmentDate.toLocaleDateString('en-PH', { year: 'numeric', month: 'long', day: 'numeric' }) : 'TBA';
    const formattedTime = appointmentDate && !isNaN(appointmentDate.getTime()) ? appointmentDate.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit' }) : 'TBA';
    const price = Number(item.price || 0).toFixed(2);
    const paid = Number(item.paid || 0).toFixed(2);
    const remaining = Number(item.remaining || 0).toFixed(2);
    const status = item.status ? item.status.charAt(0).toUpperCase() + item.status.slice(1) : (String(item.approved) === '1' ? 'Approved' : 'Pending');
    const paymentStatus = Number(remaining) <= 0 ? 'Paid in Full' : (Number(paid) > 0 ? 'Partial Payment' : 'Pending Payment');
    const noteText = Number(remaining) <= 0 ? 'This receipt is ready for printing.' : 'Partial payment has been made. Please settle the remaining balance to complete the payment.';

    const html = `
        <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:14px;">
            <div><strong>Appointment ID:</strong> ${item.id}</div>
            <div><strong>Status:</strong> ${status}</div>
            <div><strong>Service:</strong> ${item.type || item.service_type || 'Service'}</div>
            <div><strong>Booked Date:</strong> ${formattedDate}</div>
            <div><strong>Booked Time:</strong> ${formattedTime}</div>
            <div><strong>Payment Status:</strong> ${paymentStatus}</div>
            <div><strong>Total Amount:</strong> ₱${price}</div>
            <div><strong>Paid Amount:</strong> ₱${paid}</div>
            <div><strong>Remaining Balance:</strong> ₱${remaining}</div>
        </div>
        <div style="margin-top:20px; padding:18px; background:#f7f7f7; border-radius:14px; border:1px solid #e1e1e1; color:#333;">
            <strong>Receipt Note:</strong>
            <p style="margin-top:8px; line-height:1.6;">${noteText}</p>
        </div>
    `;

    const container = document.getElementById('receiptDetailContent');
    if (container) {
        container.innerHTML = html;
    }

    const overlay = document.getElementById('receiptOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
    }
}

function closeReceiptOverlay() {
    const overlay = document.getElementById('receiptOverlay');
    if (!overlay) return;
    overlay.style.display = 'none';
}

function openFeedbackModal(appointmentId, serviceType) {
    const appointment = findAppointmentById(appointmentId);
    if (appointment && parseInt(appointment.survey_submitted, 10) === 1) {
        return;
    }
    const modal = document.getElementById('feedbackModal');
    if (!modal) return;
    document.getElementById('feedbackAppointmentId').value = appointmentId;
    document.getElementById('feedbackServiceType').value = serviceType || '';
    document.getElementById('feedbackApptInfo').textContent = `Appointment #${appointmentId} • ${serviceType}`;
    document.getElementById('feedbackComments').value = '';
    document.getElementById('feedbackFormError').style.display = 'none';
    document.getElementById('feedbackFormSuccess').style.display = 'none';
    selectFeedbackRating(5);
    modal.style.display = 'flex';
}

function closeFeedbackModal() {
    const modal = document.getElementById('feedbackModal');
    if (!modal) return;
    modal.style.display = 'none';
}

function selectFeedbackRating(value) {
    const ratingButtons = document.querySelectorAll('#feedbackRating .rating-choice');
    ratingButtons.forEach(btn => {
        btn.style.background = '#fff';
        btn.style.color = '#111';
        btn.style.borderColor = '#999';
    });
    const selectedButton = document.querySelector(`#feedbackRating .rating-choice:nth-child(${value})`);
    if (selectedButton) {
        selectedButton.style.background = '#1a4a72';
        selectedButton.style.color = '#fff';
        selectedButton.style.borderColor = '#1a4a72';
    }
    document.getElementById('feedbackRatingInput').value = value;
}

async function submitFeedbackForm(event) {
    event.preventDefault();
    const appointmentId = document.getElementById('feedbackAppointmentId').value;
    const rating = document.getElementById('feedbackRatingInput').value;
    const helpful = document.querySelector('input[name="helpful"]:checked')?.value || 'yes';
    const comments = document.getElementById('feedbackComments').value.trim();
    const serviceType = document.getElementById('feedbackServiceType').value || '';
    const errorEl = document.getElementById('feedbackFormError');
    const successEl = document.getElementById('feedbackFormSuccess');
    errorEl.style.display = 'none';
    successEl.style.display = 'none';

    if (!rating || parseInt(rating, 10) < 1 || parseInt(rating, 10) > 5) {
        errorEl.textContent = 'Please select a rating from 1 to 5.';
        errorEl.style.display = 'block';
        return;
    }

    const body = new URLSearchParams();
    body.append('survey_submit', '1');
    body.append('ajax', '1');
    body.append('appointment_id', appointmentId);
    body.append('rating', rating);
    body.append('nps', '0');
    body.append('helpful', helpful);
    body.append('reasons[]', '');
    body.append('comments', comments);
    body.append('service_type', serviceType);

    const submitBtn = document.getElementById('feedbackSubmitBtn');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';

    try {
        const response = await fetch('submit_feedback.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        });
        const result = await response.json();
        if (!result.success) {
            throw new Error(result.message || 'Unable to submit feedback.');
        }
        successEl.textContent = result.message || 'Feedback submitted successfully.';
        successEl.style.display = 'block';
        if (window.__initialAppointments) {
            const item = window.__initialAppointments.find(a => parseInt(a.id, 10) === parseInt(appointmentId, 10));
            if (item) item.survey_submitted = 1;
            renderAppointmentsList(window.__initialAppointments);
        }
        setTimeout(closeFeedbackModal, 1200);
    } catch (error) {
        errorEl.textContent = error.message || 'Failed to submit feedback.';
        errorEl.style.display = 'block';
        console.error('Feedback submit error:', error);
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Feedback';
    }
}

// Auto-close appointment success overlay after 5 seconds if visible
if (document.readyState === 'loading') {
    const overlays = [
        'about-overlay', 'schedule-overlay', 'services-overlay',
        'announcement-overlay', 'appointments-overlay', 'profile-overlay', 'booking-form-overlay'
    ];
    
    overlays.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    });
    
    document.body.classList.remove('overlay-active');
}

// Handle search functionality
const searchBtn = document.getElementById('search-btn');
const siteSearch = document.getElementById('site-search');
if (searchBtn && siteSearch) {
    searchBtn.addEventListener('click', function() {
        const query = siteSearch.value.trim();
        if (query) {
            window.open('https://www.google.com/search?q=' + encodeURIComponent(query + ' church appointment system'), '_blank');
        } else {
            alert('Please enter a search term.');
        }
    });
}

// Placeholder functions for calendar initialization - implement as needed
function initWeddingCalendar(minDate) {
    console.log('initWeddingCalendar called with minDate:', minDate);
    // TODO: Implement wedding calendar logic
}

function handleBaptismTypeChange() {
    console.log('handleBaptismTypeChange called');
    // TODO: Implement baptism type change logic
}

function initBlessingCalendar(minDate) {
    console.log('initBlessingCalendar called with minDate:', minDate);
    // TODO: Implement blessing calendar logic
}

function initFuneralCalendar() {
    console.log('initFuneralCalendar called');
    // TODO: Implement funeral calendar logic
}

function initPreCanaCalendar() {
    console.log('initPreCanaCalendar called');
    // TODO: Implement Pre-Cana calendar logic
}

function updateCertificateDateLabel() {
    console.log('updateCertificateDateLabel called');
    // TODO: Implement certificate date label update logic
}

function openNotifModal(message) {
    const modal = document.getElementById('notifModal');
    const msg = document.getElementById('notifMessage');
    const time = document.getElementById('notifTime');
    if (!modal || !msg || !time) return;

    msg.textContent = message || 'You have a new notification.';
    time.textContent = new Date().toLocaleString('en-PH', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
    modal.style.display = 'flex';
}

function closeNotifModal() {
    const modal = document.getElementById('notifModal');
    if (!modal) return;
    modal.style.display = 'none';
}

// Close overlays when clicking outside
document.addEventListener('click', function(event) {
    if (event.target.classList.contains('overlay-container')) {
        hideOverlays();
    }

    if (event.target.id === 'notifications-overlay') {
        closeNotificationsOverlay();
    }
});

function openNotificationItem(element) {
    const notificationId = element?.dataset?.notifId;
    if (!notificationId) return;
    const message = element.querySelector('.notification-text')?.textContent || '';
    const time = element.querySelector('.notification-meta')?.textContent || '';

    element.classList.remove('unread');
    markNotificationRead(notificationId);

    const detailModal = document.createElement('div');
    detailModal.className = 'modal';
    detailModal.style.cssText = 'display:flex; position:fixed; inset:0; z-index:1100; background:rgba(0,0,0,0.55); justify-content:center; align-items:center;';
    detailModal.innerHTML = `
        <div style="background:#fff; border-radius:16px; padding:24px; width:min(520px,88%); box-shadow:0 10px 28px rgba(0,0,0,0.25); position:relative;">
            <span style="position:absolute; top:14px; right:16px; cursor:pointer; font-size:24px; font-weight:700;" id="notificationDetailClose">&times;</span>
            <h3 style="margin-top:0;">Notification</h3>
            <p style="margin:16px 0 8px; font-size:1rem; color:#222;">${message}</p>
            <div style="font-size:0.9rem; color:#6c757d;">${time}</div>
            <button type="button" style="margin-top:20px; background:#1a4a72; color:#fff; border:none; padding:10px 16px; border-radius:10px; cursor:pointer;">Close</button>
        </div>
    `;

    detailModal.addEventListener('click', function(e) {
        if (e.target === detailModal || e.target.id === 'notificationDetailClose') {
            document.body.removeChild(detailModal);
        }
    });

    const closeBtn = detailModal.querySelector('button');
    if (closeBtn) closeBtn.addEventListener('click', () => document.body.removeChild(detailModal));
    document.body.appendChild(detailModal);
}

function closeNotificationsOverlay() {
    const overlay = document.getElementById('notifications-overlay');
    if (!overlay) return;
    overlay.style.display = 'none';
    overlay.classList.remove('active');
    document.body.classList.remove('overlay-active');
}

async function markNotificationRead(notificationId) {
    try {
        await fetch('mark_notification_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `notification_id=${encodeURIComponent(notificationId)}`
        });
        refreshNotificationBadge();
    } catch (error) {
        console.error('markNotificationRead error:', error);
    }
}

async function markAllNotificationsRead() {
    try {
        const response = await fetch('mark_all_notifications_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
        });
        if (response.ok) {
            document.querySelectorAll('.notification-item.unread').forEach(item => item.classList.remove('unread'));
            refreshNotificationBadge();
        }
    } catch (error) {
        console.error('markAllNotificationsRead error:', error);
    }
}

async function refreshNotificationBadge() {
    try {
        const response = await fetch('get_notifications.php?count_only=1', { cache: 'no-store' });
        if (!response.ok) return;
        const data = await response.json();
        const badge = document.getElementById('notificationBadge');
        if (!badge) return;
        const unreadCount = parseInt(data.unread_count || 0, 10);
        badge.textContent = unreadCount > 0 ? unreadCount : '';
        badge.style.display = unreadCount > 0 ? 'flex' : 'none';
    } catch (error) {
        console.error('refreshNotificationBadge error:', error);
    }
}

async function loadNotificationList() {
    try {
        const response = await fetch('get_notifications.php', { cache: 'no-store' });
        if (!response.ok) return;
        const data = await response.json();
        if (!data.success) return;

        const list = document.getElementById('notificationList');
        if (!list) return;

        if (!Array.isArray(data.notifications) || data.notifications.length === 0) {
            list.innerHTML = '<div class="notification-empty">No notifications yet. Staff updates will appear here in real time.</div>';
            return;
        }

        list.innerHTML = data.notifications.map(notif => {
            const readClass = parseInt(notif.is_read, 10) === 0 ? 'unread' : 'read';
            const createdAt = new Date(notif.created_at || '').toLocaleString('en-PH', { year:'numeric', month:'short', day:'numeric', hour:'2-digit', minute:'2-digit' });
            return `
                <div class="notification-item ${readClass}" data-notif-id="${notif.id}" onclick="openNotificationItem(this)">
                    <div class="notification-text">${notif.message}</div>
                    <div class="notification-meta">${createdAt}</div>
                </div>
            `;
        }).join('');

        refreshNotificationBadge();
    } catch (error) {
        console.error('loadNotificationList error:', error);
    }
}

window.addEventListener('load', refreshNotificationBadge);

// Profile Edit Functionality
document.addEventListener('DOMContentLoaded', function() {
    const editProfileBtn = document.getElementById('editProfileBtn');
    const changePasswordLink = document.getElementById('changePasswordLink');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const cancelPasswordBtn = document.getElementById('cancelPasswordBtn');
    const profileView = document.querySelector('.profile-view');
    const profileEdit = document.getElementById('profileEdit');
    const changePasswordForm = document.getElementById('changePasswordForm');

    // Edit Profile button
    if (editProfileBtn) {
        editProfileBtn.addEventListener('click', function() {
            profileView.style.display = 'none';
            profileEdit.style.display = 'block';
        });
    }

    // Cancel Edit button
    if (cancelEditBtn) {
        cancelEditBtn.addEventListener('click', function() {
            profileEdit.style.display = 'none';
            profileView.style.display = 'block';
        });
    }

    // Change Password link
    if (changePasswordLink) {
        changePasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            profileView.style.display = 'none';
            changePasswordForm.style.display = 'block';
        });
    }

    // Cancel Password button
    if (cancelPasswordBtn) {
        cancelPasswordBtn.addEventListener('click', function() {
            changePasswordForm.style.display = 'none';
            profileView.style.display = 'block';
        });
    }

    // Close profile overlay functionality
    const profileOverlay = document.getElementById('profile-overlay');
    if (profileOverlay) {
        const closeButtons = profileOverlay.querySelectorAll('.btn-close');
        closeButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                // Reset to profile view when closing
                if (profileEdit) profileEdit.style.display = 'none';
                if (changePasswordForm) changePasswordForm.style.display = 'none';
                if (profileView) profileView.style.display = 'block';
            });
        });
    }
});

let userChatOpen = false;
let userChatSelectedStaffId = 0;
let userChatPollInterval = null;

function initUserChat() {
    const initialCount = <?php echo intval($unreadChatCount); ?>;
    setUserChatBadge(initialCount);
    refreshUserChatBadge();
}

function toggleUserChat() {
    const panel = document.getElementById('chatPanel');
    if (!panel) return;
    userChatOpen = !panel.classList.contains('active');
    if (userChatOpen) {
        openUserChat();
    } else {
        closeUserChat();
    }
}

function openUserChat() {
    refreshUserChatBadge();
    const panel = document.getElementById('chatPanel');
    if (!panel) return;
    panel.classList.add('active');
    panel.removeAttribute('aria-hidden');
    panel.inert = false;
    const chatToggleBtn = document.getElementById('chatToggleBtn');
    if (chatToggleBtn) chatToggleBtn.setAttribute('aria-expanded', 'true');
    startUserChatPolling();
    if (!userChatSelectedStaffId) {
        loadStaffList();
    } else {
        loadUserMessages();
    }
}

function closeUserChat() {
    const panel = document.getElementById('chatPanel');
    if (!panel) return;
    panel.classList.remove('active');
    panel.setAttribute('aria-hidden', 'true');
    panel.inert = true;
    const chatToggleBtn = document.getElementById('chatToggleBtn');
    if (chatToggleBtn) {
        chatToggleBtn.setAttribute('aria-expanded', 'false');
        if (panel.contains(document.activeElement)) {
            chatToggleBtn.focus();
        }
    }
    stopUserChatPolling();
}

async function loadStaffList() {
    const select = document.getElementById('chatStaffSelect');
    const messagesEl = document.getElementById('chatMessages');
    if (!select || !messagesEl) return;

    try {
        const response = await fetch('get_staff_list.php', { cache: 'no-store' });
        const data = await response.json();
        if (!data.success) {
            messagesEl.innerHTML = '<div class="chat-empty">Unable to load staff contacts.</div>';
            return;
        }

        if (!Array.isArray(data.staff) || data.staff.length === 0) {
            select.innerHTML = '<option value="">No staff available</option>';
            messagesEl.innerHTML = '<div class="chat-empty">No staff members are available right now.</div>';
            return;
        }

        select.innerHTML = data.staff.map(staff => `<option value="${staff.id}">${staff.name}</option>`).join('');
        if (!userChatSelectedStaffId || !data.staff.some(staff => staff.id === userChatSelectedStaffId)) {
            userChatSelectedStaffId = data.staff[0].id;
            select.value = userChatSelectedStaffId;
        } else {
            select.value = userChatSelectedStaffId;
        }
        await loadUserMessages();
    } catch (error) {
        console.error('Staff list load failed', error);
        messagesEl.innerHTML = '<div class="chat-empty">Unable to load staff contacts.</div>';
    }
}

function changeChatStaff() {
    const select = document.getElementById('chatStaffSelect');
    if (!select) return;
    userChatSelectedStaffId = parseInt(select.value, 10) || 0;
    if (userChatSelectedStaffId) {
        loadUserMessages();
    }
}

async function loadUserMessages() {
    const chatContainer = document.getElementById('chatMessages');
    if (!chatContainer || !userChatSelectedStaffId) return;

    try {
        const response = await fetch(`get_chat_messages.php?staff_id=${encodeURIComponent(userChatSelectedStaffId)}`, { cache: 'no-store' });
        const data = await response.json();
        if (!data.success) {
            chatContainer.innerHTML = '<div class="chat-empty">Unable to load messages.</div>';
            return;
        }

        renderUserMessages(Array.isArray(data.messages) ? data.messages : []);
        markUserChatRead();
    } catch (error) {
        console.error('Load user messages failed', error);
        chatContainer.innerHTML = '<div class="chat-empty">Unable to load messages.</div>';
    }
}

function renderUserMessages(messages) {
    const chatContainer = document.getElementById('chatMessages');
    if (!chatContainer) return;

    if (!Array.isArray(messages) || messages.length === 0) {
        chatContainer.innerHTML = '<div class="chat-empty">No messages yet. Send a note to staff and they will reply here.</div>';
        return;
    }

    chatContainer.innerHTML = messages.map(message => {
        const isSelf = parseInt(message.sender_id, 10) === <?php echo intval($user['id']); ?>;
        const messageClass = isSelf ? 'chat-message self' : 'chat-message other';
        const createdAt = new Date(message.created_at || '').toLocaleString('en-PH', {
            year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
        });
        return `
            <div class="${messageClass}">
                <div>${escapeHtml(message.message)}</div>
                <span class="chat-message-time">${createdAt}</span>
            </div>
        `;
    }).join('');

    chatContainer.scrollTop = chatContainer.scrollHeight;
}

async function sendUserChatMessage() {
    const textarea = document.getElementById('chatInput');
    if (!textarea) return;
    const message = textarea.value.trim();
    if (!message) return;
    if (!userChatSelectedStaffId) {
        alert('Please select a staff contact first.');
        return;
    }

    try {
        const response = await fetch('send_chat_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ receiver_id: userChatSelectedStaffId, message })
        });
        const data = await response.json();
        if (!data.success) {
            alert(data.message || 'Unable to send message.');
            return;
        }

        textarea.value = '';
        await loadUserMessages();
        await refreshUserChatBadge();
    } catch (error) {
        console.error('Send message failed', error);
        alert('Unable to send message.');
    }
}

function handleUserEnterKey(event) {
    if (event.key === 'Enter' && !event.shiftKey && !event.ctrlKey && !event.altKey) {
        event.preventDefault();
        sendUserChatMessage();
    }
}

async function markUserChatRead() {
    if (!userChatSelectedStaffId) return;
    try {
        await fetch('mark_chat_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ staff_id: userChatSelectedStaffId })
        });
        refreshUserChatBadge();
    } catch (error) {
        console.error('Mark chat read failed', error);
    }
}

async function refreshUserChatBadge() {
    try {
        const response = await fetch('get_chat_unread_count.php', { cache: 'no-store' });
        const data = await response.json();
        if (!data.success) return;
        setUserChatBadge(parseInt(data.unread_count || 0, 10));
    } catch (error) {
        console.error('Refresh chat badge failed', error);
    }
}

function setUserChatBadge(count) {
    const badge = document.getElementById('chatToggleBadge');
    if (!badge) return;
    badge.textContent = count > 0 ? count : '';
    badge.style.display = count > 0 ? 'inline-flex' : 'none';
}

function startUserChatPolling() {
    if (userChatPollInterval) return;
    userChatPollInterval = setInterval(() => {
        if (userChatOpen) {
            loadUserMessages();
            refreshUserChatBadge();
        }
    }, 6000);
}

function stopUserChatPolling() {
    if (!userChatPollInterval) return;
    clearInterval(userChatPollInterval);
    userChatPollInterval = null;
}

function escapeHtml(text) {
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

window.addEventListener('DOMContentLoaded', initUserChat);
</script>

<div id="chatWidget" class="chat-widget">
    <button id="chatToggleBtn" class="chat-toggle" type="button" aria-expanded="false" onclick="toggleUserChat()">
        <span class="chat-icon"><i class="fa-solid fa-comments"></i></span>
        Chat with Staff
        <span id="chatToggleBadge" class="chat-badge" style="display: <?php echo intval($unreadChatCount) > 0 ? 'inline-flex' : 'none'; ?>;">
            <?php echo intval($unreadChatCount) > 0 ? intval($unreadChatCount) : ''; ?>
        </span>
    </button>
    <div id="chatPanel" class="chat-panel" aria-hidden="true" inert>
        <div class="chat-panel-header">
            <div>
                <span><i class="fa-solid fa-comment-dots"></i> Support Messenger</span>
                <span class="chat-status">Staff is ready to help</span>
            </div>
            <button type="button" class="chat-close" onclick="toggleUserChat()">×</button>
        </div>
        <div class="chat-panel-body">
            <div class="chat-contact-row">
                <label for="chatStaffSelect">Chat with</label>
                <select id="chatStaffSelect" onchange="changeChatStaff()"></select>
            </div>
            <div id="chatMessages" class="chat-messages">
                <div class="chat-empty">Loading conversations...</div>
            </div>
        </div>
        <div class="chat-input-row">
            <textarea id="chatInput" placeholder="Write your message..." rows="2" onkeydown="handleUserEnterKey(event)"></textarea>
            <button type="button" onclick="sendUserChatMessage()">Send</button>
        </div>
    </div>
</div>

</body>
</html>
