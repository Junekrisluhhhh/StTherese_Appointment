<?php
session_start();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'sttherese_appointment');
if ($conn->connect_error) die('Connection failed: ' . $conn->connect_error);

$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
if ($rootUrl === '' || $rootUrl === '/') {
    $rootUrl = '';
}
$imageUrl = $rootUrl . '/image';

$error = '';
$success = '';
$display_error = isset($_GET['error']) ? $_GET['error'] : '';
$display_success = isset($_GET['success']) ? $_GET['success'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    // --- LOGIN LOGIC ---
if ($action === 'login') {
    // Clear stale lockout once elapsed.
    if (isset($_SESSION['lockout_time']) && time() >= $_SESSION['lockout_time']) {
        unset($_SESSION['lockout_time'], $_SESSION['login_attempts']);
    }

    if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
        $seconds_left = $_SESSION['lockout_time'] - time();
        $error = "Too many failed attempts. Please wait " . $seconds_left . " seconds or reset your password.";
        // Trigger the overlay with the remaining time if they refresh
       echo "<script>document.addEventListener('DOMContentLoaded', function() { startCountdown(" . $_SESSION['lockout_time'] . "); });</script>";
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        $login_success = false;
        if ($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();
            $storedPass = $user['password_hash'] ?? '';
            $isPasswordValid = false;

            if (!empty($storedPass)) {
                if (password_verify($password, $storedPass)) {
                    $isPasswordValid = true;
                } elseif ($password === $storedPass) {
                    // fallback for plain-text password entries during transition
                    $isPasswordValid = true;
                }
            }

            if ($isPasswordValid) {
                $login_success = true;
                unset($_SESSION['login_attempts'], $_SESSION['lockout_time']);
                $_SESSION['user'] = $user;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'] ?? 'User';

                $role = strtolower(trim($user['role'] ?? 'user'));
                if ($role === 'admin') {
                    header('Location: admin_dashboard.php');
                } elseif ($role === 'staff') {
                    header('Location: staff_dashboard.php');
                } else {
                    header('Location: user_dashboard.php');
                }
                exit;
            }
        }

        if (!$login_success) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            
            if ($_SESSION['login_attempts'] >= 3) {
                $until = time() + 60;
                $_SESSION['lockout_time'] = $until;
                // Launch the countdown immediately
                echo "<script>document.addEventListener('DOMContentLoaded', function() { startCountdown($until); });</script>";
            } else {
                $remaining = 3 - $_SESSION['login_attempts'];
                $error = "Invalid email or password! ($remaining attempts left)";
            }
        }
    }
}

    // --- REGISTER LOGIC (From register.php) ---
    elseif ($action === 'register') {
        $name = htmlspecialchars(trim($_POST['name']));
        $birthday = $_POST['birthday'];
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $contact = htmlspecialchars(trim($_POST['contact']));
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password'] ?? '');

        if (!preg_match("/^[A-Z][a-z'-]+( [A-Z][a-z'-]+)+$/", $name)) {
            $error = "Full name must have capitalized first and last name (e.g. Juan Dela Cruz)!";
        } elseif ($password !== $confirm_password) {
            $error = "Password and confirmation do not match.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = "This email is already registered.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $role = "user"; // consistent role key
                $stmt = $conn->prepare("INSERT INTO users (fullname, birthdate, email, contact, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $name, $birthday, $email, $contact, $hashedPassword, $role);
                if ($stmt->execute()) {
                    $success = "Registered successfully! Please login using your new account.";
                    echo "<script>document.addEventListener('DOMContentLoaded', function(){ closeM('registerModal'); });</script>";
                } else {
                    $error = "Registration failed.";
                }
            }
        }
    }

    // --- FORGOT PASSWORD LOGIC (From forgot_password.php) ---
    elseif ($action === 'forgot_password') {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $name = htmlspecialchars(trim($_POST['name']));
        $contact = htmlspecialchars(trim($_POST['contact']));
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword !== $confirmPassword) {
            $error = "New password and confirmation do not match.";
        } else {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND fullname=? AND contact=?");
            $stmt->bind_param("sss", $email, $name, $contact);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET password_hash=? WHERE email=?");
                $updateStmt->bind_param("ss", $hashedPassword, $email);
                $updateStmt->execute();
                $success = "Password updated successfully!";
                unset($_SESSION['login_attempts'], $_SESSION['lockout_time']);
            } else {
                $error = "No user found with matching details.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Church Appointment System - Login</title>
    <link rel="stylesheet" href="../assets/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }


        body {
            background-color: #f8f9fa;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            image-rendering: -webkit-optimize-contrast;
        }

        .main-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: linear-gradient(rgba(0, 0, 0, 0.15), rgba(0, 0, 0, 0.15)), url('<?php echo $imageUrl; ?>/backgroundd.jfif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
        }

        .content-area {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: clamp(20px, 5vw, 40px);
            min-height: auto;
        }

        @media (max-width: 768px) {
            .content-area {
                padding: clamp(15px, 4vw, 25px);
            }
        }

        /* Container Shared Styles */
        .login-container {
            width: 95%;
            max-width: 450px;
            padding: clamp(25px, 6vw, 40px);
            border-radius: clamp(25px, 5vw, 40px); 
            position: relative;
            overflow: hidden;
            box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.4); 
            background-image: url('<?php echo $imageUrl; ?>/loginn.png');
            background-size: cover;
            background-position: center;
            text-align: center;
            backdrop-filter: blur(12px);
        }

        .overlay-container {
            width: 95%;
            max-width: 450px;
            padding: clamp(25px, 6vw, 40px);
            border-radius: clamp(25px, 5vw, 40px); 
            position: relative;
            overflow: hidden;
            box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.4); 
            background: none !important;
            background-image: none !important;
            text-align: center;
            backdrop-filter: none !important;
        }

        @media (max-width: 768px) {
            .login-container, .overlay-container {
                width: 90%;
                max-width: 400px;
                padding: clamp(20px, 5vw, 30px);
                box-shadow: 0px 6px 12px rgba(0, 0, 0, 0.3);
            }
        }

        @media (max-width: 480px) {
            .login-container, .overlay-container {
                width: 95%;
                max-width: 100%;
                padding: clamp(15px, 4vw, 25px);
                border-radius: 20px;
                box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
            }
        }

        .login-container::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 0;
        }
        .overlay-container::before {
            content: none;
        }

        .form-content {
            position: relative;
            z-index: 1;
        }

        h1 {
            font-size: clamp(28px, 6vw, 42px);
            color: #1a1a1a;
            margin-bottom: 5px;
            font-family: 'Times New Roman', Times, serif;
            word-wrap: break-word;
        }

        @media (max-width: 480px) {
            h1 {
                font-size: clamp(24px, 5vw, 32px);
            }
        }

        .divider {
            width: 100%;
            height: 2px;
            background-color: #333;
            margin-bottom: 30px;
        }

        .input-group {
            text-align: left;
            margin-bottom: clamp(12px, 3vw, 15px);
        }

        .input-group label {
            display: block;
            margin-bottom: 5px;
            font-size: clamp(12px, 2vw, 14px);
            font-weight: 600;
            color: #333;
        }

        .input-field {
            width: 100%;
            padding: clamp(10px, 2vw, 12px) clamp(12px, 2vw, 15px);
            border: 3px solid #c5a059; 
            border-radius: 25px;
            background-color: #fff;
            font-size: 16px;
            outline: none;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        .input-field.invalid {
            border-color: #e74c3c;
            box-shadow: 0 0 8px rgba(231, 76, 60, 0.35);
        }

        .error-msg {
            color: #e74c3c;
            font-size: 12px;
            margin-top: 4px;
            display: block;
            min-height: 16px;
        }

        .input-field:focus {
            border-color: #a0843d;
            box-shadow: 0 0 5px rgba(197, 160, 89, 0.3);
        }

        .password-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 14px;
            top: 60%;
            transform: translateY(-50%);
            font-size: 0.95rem;
            color: #666;
            cursor: pointer;
            opacity: 0.9;
            transition: color 0.2s ease, opacity 0.2s ease;
            z-index: 3;
        }

        .password-toggle:hover {
            color: #000;
            opacity: 1;
        }

        .password-toggle:hover {
            color: #333;
        }

        @media (max-width: 480px) {
            .input-field {
                font-size: 16px;
                min-height: 44px;
            }
        }

        /* Container for the icons */
        .google-section {
            margin-top: 12px; /* small space between Login and Social section */
        }

        .social-login-container {
            display: flex;
            justify-content: center; /* Center horizontally */
            align-items: center;     /* Center vertically */
            gap: 20px;               /* Space between icons */
            background-color: rgba(255, 255, 255, 0.1); /* Semi-transparent white */
            backdrop-filter: blur(10px); /* Blur effect */
            -webkit-backdrop-filter: blur(10px); /* Safari support */
            padding: 15px 25px;
            border-radius: 50px;      /* Bubble-like rounded corners */
            border: 2px solid #c5a059; /* Brown border line */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); /* Subtle shadow for depth */
            max-width: 220px;         /* Prevents container from stretching too much */
            margin: 20px auto;        /* Center container horizontally */
        }

        /* Individual icon styles */
        .social-login-container .social-icon img {
            width: 40px;
            height: 40px;
            transition: transform 0.3s ease;
        }

        .social-login-container .social-icon:hover img {
            transform: scale(1.2); /* Slight hover zoom */
        }

        .login-btn {
            background-color: #c5a059;
            color: #000;
            padding: clamp(10px, 2vw, 12px) clamp(30px, 5vw, 40px);
            border: none;
            border-radius: 20px;
            font-weight: bold;
            font-size: clamp(14px, 2vw, 16px);
            cursor: pointer;
            text-transform: uppercase;
            margin-top: clamp(15px, 3vw, 20px);
            transition: all 0.3s ease;
            min-height: 44px;
            width: 100%;
        }

        .login-btn:hover {
            background-color: #a0843d;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        @media (max-width: 480px) {
            .social-login-container {
                padding: 12px 20px;
                gap: 15px;
                max-width: 280px;
            }
            
            .social-login-container .social-icon img {
                width: 35px;
                height: 35px;
            }
        }

        .footer-links a, .back-link {
            display: block;
            text-decoration: none;
            color: #333;
            font-size: clamp(12px, 2vw, 14px);
            margin-top: clamp(8px, 2vw, 10px);
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            padding: 5px 0;
        }

        .footer-links a:hover, .back-link:hover {
            color: #c5a059;
            text-decoration: underline;
        }

        /* Overlay Hidden States */
        #register-overlay, #forgot-overlay {
            display: none;
        }

        /* Register/Forgot overlay container proper positioning */
        .ovey-container {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.65);
            z-index: 9999;
            overflow-y: auto;
            padding: clamp(15px, 4vw, 30px);
        }

        .ovey-container .form-content {
            max-width: 480px;
            margin: 60px auto;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        }

        /* Tutorial Overlay Styles */
#tutorialOverlay {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.85);
    z-index: 3000;
    overflow-y: auto;
    padding: clamp(10px, 3vw, 20px);
}

.tutorial-content {
    background: white;
    max-width: 900px;
    margin: clamp(30px, 5vh, 50px) auto;
    padding: clamp(20px, 4vw, 30px);
    border-radius: 20px;
    position: relative;
}

.btn-cancel {
    position: absolute;
    top: 15px; right: 20px;
    background: none; border: none;
    font-size: clamp(20px, 4vw, 24px); 
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-cancel:hover {
    color: #c5a059;
    transform: scale(1.2);
}

/* Responsive Grid for Steps */
.tutorial-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: clamp(15px, 3vw, 20px);
    margin-top: 20px;
}

.step-card {
    text-align: center;
    padding: clamp(12px, 2vw, 15px);
    border: 1px solid #eee;
    border-radius: 15px;
    transition: all 0.3s ease;
}

.step-card:hover {
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

/* Prevent Zoom/Distortion on Step Images */
.step-card img {
    width: 100%;
    height: clamp(100px, 20vw, 150px);
    object-fit: contain;
    margin-bottom: clamp(8px, 2vw, 10px);
}

@media (max-width: 768px) {
    .tutorial-grid {
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    }
}

@media (max-width: 480px) {
    .tutorial-grid {
        grid-template-columns: 1fr;
    }
}
/* Position the Close button in the top-right of the overlay panel */
/* Overlays appear on top of the login view */
.overlay-container {
    display: none; 
    position: fixed;
    inset: 0;
    margin: auto;
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    z-index: 2000;
    background-color: rgba(0, 0, 0, 0.6);
    align-items: center;
    justify-content: center;
    text-align: center;
    overflow-y: auto;
}

.overlay-container .form-content {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    padding: clamp(20px, 4vw, 30px);
    max-width: min(760px, 95vw);
    width: min(720px, 90vw);
    max-height: 85vh;
    overflow-y: auto;
    box-shadow: 0px 12px 30px rgba(0,0,0,0.25);
    border: 1px solid rgba(197, 160, 89, 0.3);
    position: relative;
}

@media (max-width: 768px) {
    .overlay-container {
        width: 90%;
        max-width: 500px;
        max-height: 85vh;
        padding: clamp(20px, 5vw, 30px);
        box-shadow: 0px 6px 12px rgba(0, 0, 0, 0.3);
    }
}

@media (max-width: 480px) {
    .overlay-container {
        width: 95%;
        max-width: 100%;
        max-height: 80vh;
        padding: clamp(15px, 4vw, 25px);
        border-radius: 20px;
        box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
        top: 50%;
    }
}

body::before {
    content: "";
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
    opacity: 0;
    filter: none;
}

body.overlay-active {
    overflow: hidden;
}

body.overlay-active .main-container {
    filter: blur(5px);
}

body.overlay-active .content-area,
body.overlay-active nav,
body.overlay-active .login-container {
    pointer-events: none;
}

header {
    z-index: 1000;
}

.overlay-container {
    z-index: 2000;
    pointer-events: auto;
}

/* Background Dimmer (Optional but recommended) */
/* Add this if you want the background to darken when an overlay is open */
.modal-backdrop {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1500;
}

.btn-close {
    position: absolute;
    top: clamp(10px, 2vw, 15px);
    right: clamp(10px, 2vw, 15px);
    font-size: clamp(24px, 5vw, 32px);
    font-weight: bold;
    color: #333;
    cursor: pointer;
    z-index: 10;
    transition: all 0.3s ease;
    padding: 5px;
    line-height: 1;
}

.btn-close:hover {
    color: #c5a059;
    transform: scale(1.2);
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
/* Footer Container */
footer {
    width: 100%;
    min-height: 180px;
    background-image: url('image/footer.jfif');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    color: #0a0a0a;
    /* text-shadow removed for sharper footer text */
    text-shadow: none;
    padding: 18px 10px;
    position: relative;
    border-top: 2px solid #c5a059;
    flex-shrink: 0;
}

.footer-content {
    display: flex;
    justify-content: flex-end;
    gap: 20px;
    max-width: 920px;
    margin: 0 auto;
    align-items: flex-start;
    text-align: left;
    flex-wrap: nowrap;
    margin-left: 340px; /* avoid overlapping left logo and keep content on the right */
    transition: margin-left 0.2s ease;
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
    /* Keep logos visible on mobile */
    /* .footer-logo-overlay, .footer-left-overlay {
        display: none;
    } */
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
    left: 20px;
    bottom: 20px;
    top: auto;
    transform: none;
    z-index: 10;
}

/* Container for the right logo (now moved to left above therese.png) */
.footer-logo-overlay {
    position: absolute;
    left: 20px;
    bottom: 110px;
    top: auto;
    transform: none;
    z-index: 20;
}

@media (max-width: 768px) {
    .footer-logo-overlay,
    .footer-left-overlay {
        display: none !important;
    }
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
        bottom: 50px;
        transform: none; /* Remove centering */
    }
    
    footer {
        /* Adds extra padding at the top so the text doesn't hit the big logo */
        padding-top: 120px; 
    }
}
    </style>
</head>
<body>

    <div class="main-container">
    <?php $navType = 'index'; include 'nav_header.php'; ?>

    <div class="content-area">
        <div class="login-container" id="login-view">
            <div class="form-content">
                <h1>WELCOME!</h1>
                <div class="divider"></div>
                <?php if ($error): ?>
                    <div style="color: red; margin-bottom: 10px; text-align: center;"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div style="color: green; margin-bottom: 10px; text-align: center;"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="input-group">
                        <label for="login-email">Email</label>
                        <input id="login-email" type="email" name="email" class="input-field" placeholder="Email Address" autocomplete="email" required>
                    </div>
                    <div class="input-group password-wrapper">
                        <label for="login-password">Password</label>
                        <input id="login-password" type="password" name="password" class="input-field" placeholder="Password" autocomplete="current-password" required>
                        <i class="fa-solid fa-eye-slash password-toggle" data-target="login-password" aria-label="Toggle password visibility"></i>
                    </div>
                    <button type="submit" class="login-btn">LOG IN</button>
                    <div class="google-section">
                        <p>or Sign up using</p>
                        <div class="social-login-container">
                            <a href="https://accounts.google.com/signup" class="social-icon" title="Sign up with Google">
                                <img src="https://fonts.gstatic.com/s/i/productlogos/googleg/v6/24px.svg" alt="Google">
                            </a>
                            <a href="https://www.facebook.com/signup" class="social-icon" title="Sign up with Facebook">
                                <img src="https://img.icons8.com/fluency/96/facebook-new.png" alt="Facebook">
                            </a>
                            <a href="https://www.instagram.com/accounts/signup" class="social-icon" title="Sign up with Instagram">
                                <img src="https://img.icons8.com/fluency/96/instagram-new.png" alt="Instagram">
                            </a>
                        </div>
                    </div>
                    <div class="footer-links">
                        <a onclick="showSection('register-overlay')">Create an account</a>
                        <a onclick="showSection('forgot-overlay')">Forgot Password?</a>
                    </div>
                </form>
            </div>
        </div>

<div id="lockoutOverlay" class="overlay" style="display: none;">
    <div class="modal-content-custom text-center">
        <button class="btn-cancel" onclick="closeM('lockoutOverlay')">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <i class="fas fa-user-lock mb-3" style="font-size: 4rem; color: #ff4d4d;"></i>
        <h2 style="color: #ff4d4d;">Access Restricted</h2>
        <p>You have entered the wrong credentials 3 times.</p>
        <p>Please wait <strong id="timerDisplay">60</strong> seconds.</p>
        
        <button type="button" class="btn-primary-custom" onclick="openM('forgotModal'); closeM('lockoutOverlay')">
            FORGOT PASSWORD?
        </button>
    </div>
</div>



    </div>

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
    </div>
</div>

    <?php include 'service.php'; ?>

    <?php
    $announcements = [];
    $annTable = $conn->query("SHOW TABLES LIKE 'announcements'");
    if ($annTable && $annTable->num_rows > 0) {
        $annRes = $conn->query("SELECT title, message, start_date, end_date, status FROM announcements WHERE status = 'Active' ORDER BY start_date DESC");
        if ($annRes) {
            while ($row = $annRes->fetch_assoc()) {
                $announcements[] = $row;
            }
        }
    }
    ?>

    <div class="overlay-container" id="announcements-overlay">
        <div class="form-content">
            <span class="btn-close" onclick="hideOverlays()">&times;</span>
            <h1>ANNOUNCEMENTS</h1>
            <div class="divider"></div>
            <?php if (empty($announcements)): ?>
                <p>There are no announcements at this time.</p>
            <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                    <p><strong><?php echo htmlspecialchars($ann['title']); ?></strong><br>
                        <?php echo nl2br(htmlspecialchars($ann['message'])); ?><br>
                        <small><?php echo date('M d, Y h:i A', strtotime($ann['start_date'])); ?> - <?php echo date('M d, Y h:i A', strtotime($ann['end_date'])); ?></small>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="overlay-container" id="tutorial-overlay">
        <div class="form-content">
            <span class="btn-close" onclick="hideOverlays()">&times;</span>
            <h1>TUTORIAL</h1>
            <div class="divider"></div>
            <div class="tutorial-grid">
                <div class="step-card">
                    <img src="<?php echo $imageUrl; ?>/create.jfif" alt="Create Account">
                    <p>1. Create an account.</p>
                </div>
                <div class="step-card">
                    <img src="<?php echo $imageUrl; ?>/loginform.jfif" alt="Log In">
                    <p>2. Log in.</p>
                </div>
                <div class="step-card">
                    <img src="<?php echo $imageUrl; ?>/servicess.jfif" alt="Choose Service">
                    <p>3. Choose a service and book your appointment.</p>
                </div>
            </div>
        </div>
    </div>
</div>

    </div><!-- end main-container -->

<div class="overlay-container" id="register-overlay">
    <div class="form-content">
        <span class="btn-close" onclick="hideOverlays()">&times;</span>
        <h1>JOIN US</h1>
        <div class="divider"></div>
        <form action="" method="POST" id="register-form">
            <input type="hidden" name="action" value="register">
            <div class="input-group">
                <label for="register-fullname">Full Name</label>
                <input id="register-fullname" type="text" name="name" class="input-field" placeholder="Full Name" autocomplete="name" required>
                <span class="error-msg" id="fullname-error"></span>
            </div>
            
            <div class="input-group">
                <label for="register-contact">Contact Number</label>
                <input id="register-contact" type="tel" name="contact" class="input-field" placeholder="09XXXXXXXXX" autocomplete="tel" required>
                <span class="error-msg" id="contact-error"></span>
            </div>

            <div class="input-group">
                <label for="register-birthdate">Birthdate</label>
                <input id="register-birthdate" type="date" name="birthday" class="input-field" required>
            </div>

            <div class="input-group">
                <label for="register-email">Email</label>
                <input id="register-email" type="email" name="email" class="input-field" placeholder="Email Address" autocomplete="email" required>
            </div>

            <div class="input-group password-wrapper">
                <label for="register-password">Password</label>
                <input id="register-password" type="password" name="password" class="input-field" placeholder="Password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye-slash password-toggle" data-target="register-password" aria-label="Toggle password visibility"></i>
                <span class="error-msg" id="password-error"></span>
            </div>

            <div class="input-group password-wrapper">
                <label for="register-confirm-password">Confirm Password</label>
                <input id="register-confirm-password" type="password" name="confirm_password" class="input-field" placeholder="Confirm Password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye-slash password-toggle" data-target="register-confirm-password" aria-label="Toggle password visibility"></i>
                <span class="error-msg" id="confirm-password-error"></span>
            </div>

            <button type="submit" class="login-btn">SIGN UP</button>
        </form>
    </div>
</div>

<div class="overlay-container" id="forgot-overlay">
    <div class="form-content">
        <span class="btn-close" onclick="hideOverlays()">&times;</span>
        <h1>RESET</h1>
        <div class="divider"></div>
        <p style="font-size: 14px; margin-bottom: 20px;">Enter your email to receive reset instructions.</p>
        <form id="reset-form" action="" method="POST">
            <input type="hidden" name="action" value="forgot_password">
            <div class="input-group">
                <label for="reset-name">Full Name</label>
                <input id="reset-name" type="text" name="name" class="input-field" placeholder="Full Name" autocomplete="name" required>
            </div>
            <div class="input-group">
                <label for="reset-contact">Contact Number</label>
                <input id="reset-contact" type="tel" name="contact" class="input-field" placeholder="09XXXXXXXXX" autocomplete="tel" required>
            </div>
            <div class="input-group">
                <label for="reset-email">Email</label>
                <input id="reset-email" type="email" name="email" class="input-field" placeholder="Email Address" autocomplete="email" required>
            </div>
            <div class="input-group password-wrapper">
                <label for="reset-new-password">New Password</label>
                <input id="reset-new-password" type="password" name="new_password" class="input-field" placeholder="New Password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye-slash password-toggle" data-target="reset-new-password" aria-label="Toggle password visibility"></i>
            </div>
            <div class="input-group password-wrapper">
                <label for="reset-confirm-password">Confirm New Password</label>
                <input id="reset-confirm-password" type="password" name="confirm_password" class="input-field" placeholder="Confirm New Password" autocomplete="new-password" required>
                <i class="fa-solid fa-eye-slash password-toggle" data-target="reset-confirm-password" aria-label="Toggle password visibility"></i>
            </div>
            <button type="submit" class="login-btn">RESET PASSWORD</button>
            <a class="back-link" onclick="hideOverlays()">Back to Login</a>
        </form>
    </div>
</div>

<?php include 'schedule_modal.php'; ?>
<?php include 'footer.php'; ?>

</body>

<script>
    if (typeof mgt !== 'undefined') {
        console.log(mgt); // Check if mgt exists
        if (mgt && typeof mgt.clearMarks === 'function') {
            console.log(typeof mgt.clearMarks); // Should say "function"
        }
    }

    function showSection(sectionId) {
        // List of all possible views
        const sections = [
            'login-view', 'register-overlay', 'forgot-overlay', 
            'about-overlay', 'scheduleOverlay', 'services-overlay', 
            'announcements-overlay', 'tutorial-overlay'
        ];

        // Hide every div in the list
        sections.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = 'none';
        });

        // Show the requested one
        const target = document.getElementById(sectionId);
        if (target) {
            // overlays use flex for centering
            if (target.classList.contains('overlay-container') || target.classList.contains('schedule-overlay')) {
                target.style.display = 'flex';
            } else {
                target.style.display = 'block';
            }
        }

        // Overlay active state for blur effect
        if (sectionId === 'register-overlay' || sectionId === 'forgot-overlay') {
            document.body.classList.add('overlay-active');
        } else {
            document.body.classList.remove('overlay-active');
        }
    }

    // Helper to return to main login
    function hideOverlays() {
        showSection('login-view');
    }

    // Standardizes the call if you use showOverlay elsewhere
    function showOverlay(id) {
        showSection(id);
    }

    // Handle search functionality
    document.getElementById('search-btn').addEventListener('click', function() {
        const query = document.getElementById('site-search').value.trim();
        if (query) {
            // Open Google search with site-specific query
            window.open('https://www.google.com/search?q=' + encodeURIComponent(query + ' church appointment system'), '_blank');
        } else {
            alert('Please enter a search term.');
        }
    });

    // Close overlay when clicking outside the modal content
    document.querySelectorAll('.overlay-container').forEach(overlay => {
        overlay.addEventListener('click', function(event) {
            if (event.target === this) {
                hideOverlays();
            }
        });
    });

    function setError(input, message) {
        input.classList.add('invalid');
        const span = document.getElementById(input.id + '-error');
        if (span) span.textContent = message;
    }

    function clearError(input) {
        input.classList.remove('invalid');
        const span = document.getElementById(input.id + '-error');
        if (span) span.textContent = '';
    }

    function validateFullName(value) {
        if (!value) return 'Full Name is required.';

        // Allow title-case names like "John Doe" or "Mary Ann" with each word capitalized.
        const words = value.trim().split(/\s+/);
        const validName = words.every(word => /^[A-Z][a-z]+$/.test(word));

        if (!validName) {
            return 'Full Name must be in Title Case (e.g. John Doe) with capitalized first letters.';
        }

        return '';
    }

    function validateContact(value) {
        const phoneRegex = /^09\d{9}$/;
        if (!value) return 'Contact number is required.';
        if (!phoneRegex.test(value)) return 'Contact must be 09XXXXXXXXX (11 digits).';
        return '';
    }

    function validateEmail(value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!value) return 'Email is required.';
        if (!emailRegex.test(value)) return 'Invalid email address.';
        return '';
    }

    function validatePassword(value) {
        const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{8,}$/;
        if (!value) return 'Password is required.';
        if (!passwordRegex.test(value)) return 'At least 8 chars, upper/lowercase, number, special char.';
        return '';
    }

    function validateConfirmPassword(value, password) {
        if (!value) return 'Confirm password is required.';
        if (value !== password) return 'Passwords do not match.';
        return '';
    }

    const registerForm = document.getElementById('register-form');
    const fullnameInput = document.getElementById('register-fullname');
    const contactInput = document.getElementById('register-contact');
    const emailInput = document.getElementById('register-email');
    const passwordInput = document.getElementById('register-password');
    const confirmPasswordInput = document.getElementById('register-confirm-password');

    fullnameInput.addEventListener('input', function() {
        const err = validateFullName(this.value.trim());
        err ? setError(this, err) : clearError(this);
    });

    contactInput.addEventListener('input', function() {
        const err = validateContact(this.value.trim());
        err ? setError(this, err) : clearError(this);
    });

    emailInput.addEventListener('input', function() {
        const err = validateEmail(this.value.trim());
        err ? setError(this, err) : clearError(this);
    });

    passwordInput.addEventListener('input', function() {
        const err = validatePassword(this.value);
        err ? setError(this, err) : clearError(this);

        // re-check confirm field when password changes
        if (confirmPasswordInput.value) {
            const confErr = validateConfirmPassword(confirmPasswordInput.value, this.value);
            confErr ? setError(confirmPasswordInput, confErr) : clearError(confirmPasswordInput);
        }
    });

    confirmPasswordInput.addEventListener('input', function() {
        const err = validateConfirmPassword(this.value, passwordInput.value);
        err ? setError(this, err) : clearError(this);
    });

    registerForm.addEventListener('submit', function(e) {
        const errors = [];

        const fnErr = validateFullName(fullnameInput.value.trim());
        const cErr = validateContact(contactInput.value.trim());
        const eErr = validateEmail(emailInput.value.trim());
        const pErr = validatePassword(passwordInput.value);
        const cpErr = validateConfirmPassword(confirmPasswordInput.value, passwordInput.value);

        fnErr ? (setError(fullnameInput, fnErr), errors.push(fnErr)) : clearError(fullnameInput);
        cErr ? (setError(contactInput, cErr), errors.push(cErr)) : clearError(contactInput);
        eErr ? (setError(emailInput, eErr), errors.push(eErr)) : clearError(emailInput);
        pErr ? (setError(passwordInput, pErr), errors.push(pErr)) : clearError(passwordInput);
        cpErr ? (setError(confirmPasswordInput, cpErr), errors.push(cpErr)) : clearError(confirmPasswordInput);

        if (errors.length > 0) {
            e.preventDefault();
        }
    });

    // Show/hide password icon behavior
    document.querySelectorAll('.password-toggle').forEach(function(toggle) {
        const targetId = toggle.getAttribute('data-target');
        const input = document.getElementById(targetId);

        if (!input) return;

        const ensureToggleVisible = () => {
            toggle.style.display = 'inline-block';
        };

        // Keep icon visible even when typing
        input.addEventListener('input', ensureToggleVisible);

        toggle.addEventListener('click', function() {
            const isPassword = (input.type === 'password');
            input.type = isPassword ? 'text' : 'password';

            // Use remove/add instead of toggle for reliable icon switching
            if (isPassword) {
                toggle.classList.remove('fa-eye-slash');
                toggle.classList.add('fa-eye');
            } else {
                toggle.classList.remove('fa-eye');
                toggle.classList.add('fa-eye-slash');
            }
            ensureToggleVisible();
        });

        // Initialize state
        if (input.type === 'password') {
            toggle.classList.add('fa-eye-slash');
            toggle.classList.remove('fa-eye');
        } else {
            toggle.classList.add('fa-eye');
            toggle.classList.remove('fa-eye-slash');
        }
    });

    // Forgot/Reset modal functionality
    const resetForm = document.getElementById('reset-form');
    const resetNameInput = document.getElementById('reset-name');
    const resetContactInput = document.getElementById('reset-contact');
    const resetEmailInput = document.getElementById('reset-email');
    const resetNewPasswordInput = document.getElementById('reset-new-password');

    resetForm.addEventListener('submit', function(e) {
        const name = resetNameInput.value.trim();
        const contact = resetContactInput.value.trim();
        const email = resetEmailInput.value.trim();
        const newPassword = resetNewPasswordInput.value;

        let errors = [];

        if (!name) errors.push('Name is required.');
        if (!contact || !/^09\d{9}$/.test(contact)) errors.push('Valid contact number is required.');
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Valid email is required.');
        if (!newPassword || newPassword.length < 6) errors.push('Password must be at least 6 characters.');

        if (errors.length > 0) {
            e.preventDefault();
            alert(errors.join('\n'));
            return;
        }

        // Proceed with submission
    });


    // Login lockout countdown function
    function startCountdown(until) {
        const loginBtn = document.querySelector('.login-btn');
        const countdownInterval = setInterval(function() {
            const now = Math.floor(Date.now() / 1000);
            const remaining = until - now;
            
            if (remaining <= 0) {
                clearInterval(countdownInterval);
                loginBtn.disabled = false;
                loginBtn.textContent = 'LOGIN';
                loginBtn.style.backgroundColor = '#4CAF50';
            } else {
                loginBtn.disabled = true;
                loginBtn.textContent = `Wait ${remaining}s`;
                loginBtn.style.backgroundColor = '#ccc';
            }
        }, 1000);
    }

    // Check for existing lockout on page load
    document.addEventListener('DOMContentLoaded', function() {
        <?php
        if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
            echo "startCountdown(" . $_SESSION['lockout_time'] . ");";
        }
        ?>
    });
    
   // Add event listeners to all service buttons
document.querySelectorAll('.service-btn').forEach(function(button) {
    button.addEventListener('click', function() {
        // 1. Hide the current services overlay
        hideOverlays();
        
        // 2. Alert the user
        alert("Please log in first to book a " + this.textContent + " service.");
        
        // 3. Ensure the login view is visible
        showSection('login-view');
    });
});
</script>

</body>
</html>
