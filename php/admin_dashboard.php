<?php
require_once 'layout.php';

$pageTitle = "ADMIN DASHBOARD";
$role = "admin";

$bookingStats = $conn->query("SELECT COUNT(*) AS total,
    SUM(CASE WHEN approved = 1 THEN 1 ELSE 0 END) AS approved_count,
    SUM(CASE WHEN approved = 0 THEN 1 ELSE 0 END) AS denied_count,
    SUM(CASE WHEN approved IS NULL THEN 1 ELSE 0 END) AS pending_count
    FROM appointments")->fetch_assoc();

$totalAppointments = intval($bookingStats['total'] ?? 0);
$approvedAppointments = intval($bookingStats['approved_count'] ?? 0);
$deniedAppointments = intval($bookingStats['denied_count'] ?? 0);
$pendingAppointments = intval($bookingStats['pending_count'] ?? 0);

$financialStats = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN status = 'accepted' THEN amount END), 0) AS revenue_collected,
    COALESCE(SUM(CASE WHEN status = 'pending' THEN amount END), 0) AS pending_amount,
    COUNT(*) AS transaction_count
    FROM transactions")->fetch_assoc();

$revenueCollected = floatval($financialStats['revenue_collected'] ?? 0);
$pendingAmount = floatval($financialStats['pending_amount'] ?? 0);
$totalTransactions = intval($financialStats['transaction_count'] ?? 0);

$attendanceStats = $conn->query("SELECT 
    COALESCE(SUM(CASE WHEN appointment_date <= NOW() AND approved = 1 THEN 1 END), 0) AS past_bookings,
    COALESCE(SUM(CASE WHEN appointment_date > NOW() AND approved = 1 THEN 1 END), 0) AS upcoming_bookings
    FROM appointments")->fetch_assoc();

$pastBookings = intval($attendanceStats['past_bookings'] ?? 0);
$upcomingBookings = intval($attendanceStats['upcoming_bookings'] ?? 0);

$serviceCounts = [];
$serviceCountResult = $conn->query("SELECT type, COUNT(*) AS cnt FROM appointments WHERE is_deleted = 0 GROUP BY type");
if ($serviceCountResult) {
    while ($row = $serviceCountResult->fetch_assoc()) {
        $serviceCounts[$row['type']] = intval($row['cnt']);
    }
}

$weddingCount = intval($serviceCounts['Wedding'] ?? 0);
$baptismCount = intval($serviceCounts['Baptism'] ?? 0);
$precanaCount = intval($serviceCounts['Pre-Cana Seminar'] ?? 0);
$certificateCount = intval($serviceCounts['Certificate Requesting'] ?? 0);
$blessingCount = intval($serviceCounts['Blessing'] ?? 0);
$funeralCount = intval($serviceCounts['Funeral'] ?? 0);

// Get walk-in appointments count
$walkinCount = 0;
$walkinResult = $conn->query("SELECT COUNT(DISTINCT a.id) AS total FROM appointments a LEFT JOIN transactions t ON a.id = t.appointment_id WHERE a.is_deleted = 0 AND (t.method LIKE '%Walk-in%' OR t.method LIKE '%walkin%' OR t.method LIKE '%CASH%' OR t.method LIKE '%Over the Counter%' OR t.method LIKE '%Parish Office%')");
if ($walkinResult) {
    $walkinCount = intval($walkinResult->fetch_assoc()['total'] ?? 0);
}

$transactionLabel = number_format($totalTransactions) . ' total';
$walkinLabel = number_format($walkinCount) . ' total';

$content = '
<div id="heroSection" class="main-dashboard-view">
    <div class="admin-grid-container">
        <div class="grid-row top-row">
            <a href="javascript:void(0)" class="dash-card" onclick="toggleSchedule()">Fixed Schedule</a>
            <a href="javascript:void(0)" class="dash-card" onclick="toggleAppointments()">
                <div>All Appointments</div>
                <div class="dash-card-count">'.number_format($totalAppointments).' total</div>
            </a>
            <a href="javascript:void(0)" class="dash-card" onclick="togglePendingPayments()">
                <div>Transaction</div>
                <div class="dash-card-count">'.$transactionLabel.'</div>
            </a>
            <a href="javascript:void(0)" class="dash-card" onclick="toggleWalkinAppointments()">
                <div>Walkin Appointment</div>
                <div class="dash-card-count">'.$walkinLabel.'</div>
            </a>
            <a href="javascript:void(0)" class="dash-card" onclick="toggleOtherServices()">Other Services</a>
            <a href="javascript:void(0)" class="dash-card" onclick="toggleFeedback()"> Feedback</a>
        </div>
    </div>
</div>

<div id="otherServicesSection" class="other-services-overlay" style="display:none;">
    <div class="other-services-panel">
        <button class="overlay-close" onclick="toggleOtherServices()">×</button>
        <h3 class="overlay-title">Other Services</h3>
        <div class="sub-grid">
            <a href="javascript:void(0)" class="sub-dash-card" onclick="toggleWeddingAppointments()">
                <div>Wedding</div>
                <div class="service-card-count">'.$weddingCount.' total</div>
            </a>
            <a href="javascript:void(0)" class="sub-dash-card" onclick="toggleBaptismAppointments()">
                <div>Baptism</div>
                <div class="service-card-count">'.$baptismCount.' total</div>
            </a>
            <a href="javascript:void(0)" class="sub-dash-card" onclick="togglePrecanaAppointments()">
                <div>Precana</div>
                <div class="service-card-count">'.$precanaCount.' total</div>
            </a>
            <a href="javascript:void(0)" class="sub-dash-card" onclick="toggleCertificateAppointments()">
                <div>Certificate Requesting</div>
                <div class="service-card-count">'.$certificateCount.' total</div>
            </a>
            <a href="javascript:void(0)" class="sub-dash-card" onclick="toggleBlessingAppointments()">
                <div>Blessing</div>
                <div class="service-card-count">'.$blessingCount.' total</div>
            </a>
            <a href="javascript:void(0)" class="sub-dash-card" onclick="toggleFuneralAppointments()">
                <div>Funeral</div>
                <div class="service-card-count">'.$funeralCount.' total</div>
            </a>
        </div>
    </div>
</div>

<div id="reportsSection" class="scroll-target-section">
    <div class="reports-header-separator">
        <div class="header-line"></div>
        <div class="header-text-group">
            <h2 class="section-title-italic">Reports & Analytics</h2>
            <p class="section-subtitle-bold">BOOKING SUMMARY</p>
        </div>
        <div class="header-line"></div>
    </div>
    <div class="analytics-display-box">
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-title">Total Appointments</div>
                    <div class="summary-value">'.number_format($totalAppointments).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Approved / Booked</div>
                    <div class="summary-value">'.number_format($approvedAppointments).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Denied</div>
                    <div class="summary-value">'.number_format($deniedAppointments).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Pending Review</div>
                    <div class="summary-value">'.number_format($pendingAppointments).'</div>
                </div>
            </div>
        </div>
</div>

<div id="financialSection" class="scroll-target-section">
    <div class="reports-header-separator">
        <div class="header-line"></div>
        <div class="header-text-group">
            <h2 class="section-title-italic">Financial Summary</h2>
        </div>
        <div class="header-line"></div>
    </div>
    <div class="analytics-display-box short-box">
            <div class="summary-grid short-grid">
                <div class="summary-card">
                    <div class="summary-title">Revenue Collected</div>
                    <div class="summary-value">₱'.number_format($revenueCollected, 2).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Pending Payments</div>
                    <div class="summary-value">₱'.number_format($pendingAmount, 2).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Total Transactions</div>
                    <div class="summary-value">'.number_format($totalTransactions).'</div>
                </div>
            </div>
        </div>
</div>

<div id="attendanceSection" class="scroll-target-section">
    <div class="reports-header-separator">
        <div class="header-line"></div>
        <div class="header-text-group">
            <h2 class="section-title-italic">Attendance Summary</h2>
        </div>
        <div class="header-line"></div>
    </div>
    <div class="analytics-display-box">
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-title">Past Bookings</div>
                    <div class="summary-value">'.number_format($pastBookings).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Upcoming Bookings</div>
                    <div class="summary-value">'.number_format($upcomingBookings).'</div>
                </div>
                <div class="summary-card">
                    <div class="summary-title">Active Attendance</div>
                    <div class="summary-value">'.number_format($approvedAppointments).'</div>
                </div>
            </div>
        </div>
</div>

<div id="feedbackSection" class="scroll-target-section">
    <div class="reports-header-separator">
        <div class="header-line"></div>
        <div class="header-text-group">
            <h2 class="section-title-italic">Feedback Summary</h2>
            <p class="section-subtitle-bold">RATINGS & COMMENTS</p>
        </div>
        <div class="header-line"></div>
    </div>
    <div class="admin-feedback-card">
        <div class="admin-feedback-charts-container">
            <div class="admin-feedback-chartbox">
                <h3>Ratings</h3>
                <canvas id="adminRatingsChart" height="360" style="display:block; width:100%; height:360px; max-height:500px;"></canvas>
            </div>
            <div class="admin-feedback-chartbox">
                <h3>Helpful (Yes / No)</h3>
                <canvas id="adminHelpfulChart" height="360" style="display:block; width:100%; height:360px; max-height:500px;"></canvas>
            </div>
        </div>
        <div class="recent-feedback-section">
            <h3>Recent Feedback</h3>
            <div class="admin-feedback-list-box">
                <p style="text-align:center; color:#666; padding-top:50px;">Loading feedback…</p>
            </div>
        </div>
    </div>
</div>

<style>
    /* Force the first view to take up the full screen height */
    .main-dashboard-view {
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 100px;
        padding: 30px 12px;
    }

    .admin-grid-container {
        display: flex;
        flex-direction: column;
        gap: 40px;
        width: 100%;
        max-width: 1100px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .grid-row {
        display: flex;
        justify-content: center;
        gap: 60px;
        flex-wrap: wrap;
    }

    /* Subsequent sections appear below */
    .scroll-target-section {
        padding: 80px 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    .reports-header-separator {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 20px;
        width: 100%;
        margin-bottom: 50px;
    }

    .header-line {
        flex: 1;
        height: 1.5px;
        background-color: #000;
        max-width: 250px;
    }

    .section-title-italic {
        font-family: "Georgia", serif;
        font-style: italic;
        font-size: 32px;
        margin: 0;
    }

    .section-subtitle-bold {
        font-family: "Montserrat", sans-serif;
        font-weight: 800;
        font-size: 14px;
        letter-spacing: 3px;
        text-transform: uppercase;
    }

    .analytics-display-box {
        background-color: #dad0bb;
        width: 100%;
        max-width: 1100px;
        min-height: 320px;
        border-radius: 40px;
        box-shadow: 15px 15px 0px rgba(0, 0, 0, 0.1);
        padding: 30px;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
    }

    .short-box { min-height: 240px; }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 20px;
        width: 100%;
    }

    @media (max-width: 992px) {
        .grid-row {
            flex-direction: column;
            gap: 24px;
            align-items: center;
        }

        .dash-card {
            width: min(100%, 360px);
            height: auto;
            padding: 28px;
            font-size: 20px;
        }

        .admin-grid-container {
            gap: 24px;
        }

        .analytics-display-box {
            width: 100%;
            min-height: auto;
            padding: 24px;
        }

        .summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .section-title-italic {
            font-size: 28px;
        }

        .reports-header-separator {
            flex-direction: column;
            gap: 16px;
        }

        .header-line {
            max-width: 100%;
            width: 100%;
        }
    }

    @media (max-width: 640px) {
        .main-dashboard-view {
            min-height: auto;
            padding: 20px 10px;
        }

        .dash-card {
            width: 100%;
            border-radius: 24px;
        }

        .summary-grid {
            grid-template-columns: 1fr;
        }

        .summary-value {
            font-size: 28px;
        }
    }

    @media (max-width: 480px) {
        .analytics-display-box,
        .admin-feedback-card,
        .other-services-panel,
        .appointments-card {
            padding: 16px;
        }

        .summary-value {
            font-size: 24px;
        }

        .section-title-italic {
            font-size: 24px;
        }
    }

    .short-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .summary-card {
        background: #fff;
        border-radius: 24px;
        padding: 24px;
        min-height: 120px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: inset 0 0 0 1px rgba(0,0,0,0.05);
    }

    .summary-title {
        font-size: 14px;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: #555;
        font-weight: 700;
        margin-bottom: 12px;
    }

    .summary-value {
        font-size: 36px;
        font-weight: 900;
        color: #1a3a5a;
    }

    .dash-card {
        background-color: #dad0bb;
        width: 320px;
        height: 220px;
        border-radius: 25px;
        display: flex;
        align-items: flex-start;
        padding: 25px;
        text-decoration: none;
        color: #000;
        font-family: "Montserrat", sans-serif;
        font-weight: 700;
        font-size: 24px;
        text-transform: uppercase;
        box-shadow: 10px 10px 0px rgba(0, 0, 0, 0.2);
        transition: 0.2s;
        flex-direction: column;
        justify-content: center;
    }

    .dash-card-count {
        margin-top: 16px;
        font-size: 16px;
        font-weight: 800;
        color: #1a3a5a;
        text-transform: none;
        letter-spacing: 0.5px;
    }

    .dash-card:hover {
        transform: translate(-4px, -4px);
        box-shadow: 14px 14px 0px rgba(0, 0, 0, 0.25);
    }

    .admin-feedback-card {
        width: 90%;
        max-width: 1100px;
        background: #ffffff;
        border-radius: 40px;
        box-shadow: 15px 15px 0px rgba(0, 0, 0, 0.1);
        padding: 30px;
        display: flex;
        flex-direction: column;
        gap: 30px;
    }

    .admin-feedback-charts-container {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        width: 100%;
    }

    .admin-feedback-chartbox {
        background: #f7f3e8;
        border-radius: 30px;
        padding: 24px;
        min-height: 300px;
        max-height: 560px;
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .admin-feedback-chartbox canvas {
        width: 100% !important;
        height: 360px !important;
        max-height: 500px;
        display: block;
    }

    .admin-feedback-chartbox h3 {
        margin: 0;
        font-size: 18px;
        letter-spacing: 1px;
        color: #1a3a5a;
    }

    .admin-feedback-list-box,
    .recent-feedback-section {
        width: 100%;
    }

    .admin-feedback-list-box {
        min-height: 180px;
        border-radius: 24px;
        background: #f7f3e8;
        padding: 24px;
    }

    @media (max-width: 992px) {
        .admin-feedback-charts-container {
            grid-template-columns: 1fr;
        }

        .admin-feedback-card {
            padding: 24px;
        }

        .admin-feedback-chartbox canvas {
            height: 320px !important;
        }
    }

    @media (max-width: 640px) {
        .admin-feedback-card {
            width: 100%;
            padding: 20px;
            border-radius: 30px;
        }

        .admin-feedback-chartbox canvas {
            height: 260px !important;
        }
    }

    @media (max-width: 480px) {
        .admin-feedback-card {
            padding: 16px;
        }

        .admin-feedback-chartbox canvas {
            height: 220px !important;
        }
    }

    .other-services-section {
        margin-top: 50px;
        display: flex;
        justify-content: center;
    }

    .sub-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 40px;
        max-width: 1000px;
    }

    .other-services-overlay {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        background: rgba(0, 0, 0, 0.45);
        backdrop-filter: blur(10px);
        z-index: 1500;
        padding: 30px;
    }

    .other-services-panel {
        width: min(1100px, 100%);
        background: rgba(255, 255, 255, 0.98);
        border-radius: 30px;
        box-shadow: 0 24px 80px rgba(0, 0, 0, 0.18);
        padding: 40px;
        position: relative;
    }

    .overlay-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 40px;
        height: 40px;
        border: none;
        background: #000;
        color: #fff;
        border-radius: 50%;
        font-size: 24px;
        cursor: pointer;
        line-height: 1;
    }

    .overlay-title {
        margin: 0 0 30px;
        font-size: 28px;
        text-align: center;
        letter-spacing: 1px;
    }

    .sub-dash-card {
        background-color: #c8b998;
        width: 250px;
        min-height: 180px;
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        color: #000;
        font-family: "Montserrat", sans-serif;
        font-weight: 700;
        font-size: 18px;
        text-transform: uppercase;
        box-shadow: 8px 8px 0px rgba(0, 0, 0, 0.2);
        transition: 0.2s;
        padding: 20px;
        box-sizing: border-box;
        gap: 10px;
    }

    .sub-dash-card:hover {
        transform: translate(-3px, -3px);
        box-shadow: 11px 11px 0px rgba(0, 0, 0, 0.25);
    }

    .service-card-count {
        margin-top: 8px;
        font-size: 0.95rem;
        font-weight: 600;
        color: #1a3a5a;
        text-transform: none;
    }

    .add-user-form {
        margin-bottom: 20px;
        padding: 20px;
        background-color: #f9f9f9;
        border-radius: 10px;
    }

    .add-user-form h4 {
        margin-bottom: 10px;
    }

    .add-user-form form {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .add-user-form input, .add-user-form select {
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    .add-user-form button {
        padding: 10px;
        background-color: #c8b998;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .add-user-form button:hover {
        background-color: #b8a888;
    }
</style>
';

$content .= '<!-- Wedding Appointments Overlay -->
<div id="weddingAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleWeddingAppointments()">×</button>
        <div class="appt-title">Wedding Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$weddingAppts = [];
if (isset($conn)) {
    $weddingSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'Wedding'
        ORDER BY a.appointment_date ASC";
    $weddingResult = $conn->query($weddingSql);
    if ($weddingResult) {
        while ($row = $weddingResult->fetch_assoc()) {
            $weddingAppts[] = $row;
        }
        $weddingResult->free();
    }
}
foreach ($weddingAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Baptism Appointments Overlay -->
<div id="baptismAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleBaptismAppointments()">×</button>
        <div class="appt-title">Baptism Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$baptismAppts = [];
if (isset($conn)) {
    $baptismSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'Baptism'
        ORDER BY a.appointment_date ASC";
    $baptismResult = $conn->query($baptismSql);
    if ($baptismResult) {
        while ($row = $baptismResult->fetch_assoc()) {
            $baptismAppts[] = $row;
        }
        $baptismResult->free();
    }
}
foreach ($baptismAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Precana Appointments Overlay -->
<div id="precanaAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="togglePrecanaAppointments()">×</button>
        <div class="appt-title">Precana Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$precanaAppts = [];
if (isset($conn)) {
    $precanaSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'Pre-Cana Seminar'
        ORDER BY a.appointment_date ASC";
    $precanaResult = $conn->query($precanaSql);
    if ($precanaResult) {
        while ($row = $precanaResult->fetch_assoc()) {
            $precanaAppts[] = $row;
        }
        $precanaResult->free();
    }
}
foreach ($precanaAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Certificate Appointments Overlay -->
<div id="certificateAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleCertificateAppointments()">×</button>
        <div class="appt-title">Certificate Requesting Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$certificateAppts = [];
if (isset($conn)) {
    $certificateSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'Certificate Requesting'
        ORDER BY a.appointment_date ASC";
    $certificateResult = $conn->query($certificateSql);
    if ($certificateResult) {
        while ($row = $certificateResult->fetch_assoc()) {
            $certificateAppts[] = $row;
        }
        $certificateResult->free();
    }
}
foreach ($certificateAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Blessing Appointments Overlay -->
<div id="blessingAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleBlessingAppointments()">×</button>
        <div class="appt-title">Blessing Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$blessingAppts = [];
if (isset($conn)) {
    $blessingSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'blessing'
        ORDER BY a.appointment_date ASC";
    $blessingResult = $conn->query($blessingSql);
    if ($blessingResult) {
        while ($row = $blessingResult->fetch_assoc()) {
            $blessingAppts[] = $row;
        }
        $blessingResult->free();
    }
}
foreach ($blessingAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Funeral Appointments Overlay -->
<div id="funeralAppointmentsOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleFuneralAppointments()">×</button>
        <div class="appt-title">Funeral Appointments</div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>Customer</div>
                <div>Date</div>
                <div>Time</div>
                <div>Type</div>
                <div>Status</div>
                <div>Actions</div>
            </div>';

$funeralAppts = [];
if (isset($conn)) {
    $funeralSql = "SELECT a.*, COALESCE(u.fullname,u.email,'Unknown') AS customer_name
        FROM appointments a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.is_deleted = 0 AND a.type = 'funeral'
        ORDER BY a.appointment_date ASC";
    $funeralResult = $conn->query($funeralSql);
    if ($funeralResult) {
        while ($row = $funeralResult->fetch_assoc()) {
            $funeralAppts[] = $row;
        }
        $funeralResult->free();
    }
}
foreach ($funeralAppts as $appt) {
    $status = 'Pending';
    if ($appt['approved'] == 1) $status = 'Approved';
    elseif ($appt['approved'] == 0) $status = 'Rejected';
    elseif ($appt['approved'] == 2) $status = 'Cancelled';
    $content .= '<div class="appt-row">';
    $content .= '<div class="user-info">' . htmlspecialchars($appt['customer_name']) . '<span>ID: ' . $appt['id'] . '</span></div>';
    $content .= '<div>' . date('M d, Y', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . date('h:i A', strtotime($appt['appointment_date'])) . '</div>';
    $content .= '<div>' . htmlspecialchars($appt['type']) . '</div>';
    $content .= '<div>' . $status . '</div>';
    $content .= '<div><button onclick="viewAppointmentDetails(' . $appt['id'] . ')">View</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<!-- Manage Users Overlay -->
<div id="manageUsersOverlay" class="appointments-overlay">
    <div class="appointments-card">
        <button class="close-sched" onclick="toggleManageUsers()">×</button>
        <div class="appt-title">Manage Users</div>
        <div class="add-user-form">
            <h4>Add New User</h4>
            <form id="addUserForm">
                <input type="text" name="fullname" placeholder="Full Name" required>
                <input type="email" name="email" placeholder="Email" required>
                <select name="role" required>
                    <option value="">Select Role</option>
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit">Add User</button>
            </form>
        </div>
        <div class="appt-table-container">
            <div class="appt-header">
                <div>ID</div>
                <div>Full Name</div>
                <div>Email</div>
                <div>Role</div>
                <div>Actions</div>
            </div>';

$users = [];
if (isset($conn)) {
    $usersSql = "SELECT id, fullname, email, role FROM users ORDER BY id ASC";
    $usersResult = $conn->query($usersSql);
    if ($usersResult) {
        while ($row = $usersResult->fetch_assoc()) {
            $users[] = $row;
        }
        $usersResult->free();
    }
}
foreach ($users as $user) {
    $content .= '<div class="appt-row">';
    $content .= '<div>' . $user['id'] . '</div>';
    $content .= '<div>' . htmlspecialchars($user['fullname']) . '</div>';
    $content .= '<div>' . htmlspecialchars($user['email']) . '</div>';
    $content .= '<div>' . htmlspecialchars($user['role']) . '</div>';
    $content .= '<div><button onclick="resetUserPassword(' . $user['id'] . ')">Reset Password</button></div>';
    $content .= '</div>';
}

$content .= '</div>
    </div>
</div>

<script>
function toggleOtherServices() {
    const section = document.getElementById(\'otherServicesSection\');
    const isOpen = section.style.display === \'flex\';
    section.style.display = isOpen ? \'none\' : \'flex\';
    document.body.style.overflow = isOpen ? \'\' : \'hidden\';
}

function toggleWeddingAppointments() { toggleOverlay(\'weddingAppointmentsOverlay\'); }
function toggleBaptismAppointments() { toggleOverlay(\'baptismAppointmentsOverlay\'); }
function togglePrecanaAppointments() { toggleOverlay(\'precanaAppointmentsOverlay\'); }
function toggleCertificateAppointments() { toggleOverlay(\'certificateAppointmentsOverlay\'); }
function toggleBlessingAppointments() { toggleOverlay(\'blessingAppointmentsOverlay\'); }
function toggleFuneralAppointments() { toggleOverlay(\'funeralAppointmentsOverlay\'); }
function toggleManageUsers() { toggleOverlay(\'manageUsersOverlay\'); }

function toggleOverlay(overlayId) {
    const overlay = document.getElementById(overlayId);
    if (overlay) {
        overlay.style.display = overlay.style.display === \'flex\' ? \'none\' : \'flex\';
    }
}

function viewAppointmentDetails(apptId) {
    // Implement view details, perhaps open another overlay or redirect
    alert(\'View details for appointment \' + apptId);
}

document.getElementById(\'addUserForm\').addEventListener(\'submit\', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch(\'add_user_account.php\', {
        method: \'POST\',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(\'User added successfully. Temporary password: \' + data.temp_password);
            location.reload();
        } else {
            alert(\'Error: \' + data.message);
        }
    })
    .catch(error => {
        console.error(\'Error:\', error);
        alert(\'An error occurred\');
    });
});

function resetUserPassword(userId) {
    if (confirm(\'Are you sure you want to reset the password for this user? A temporary password will be generated.\')) {
        fetch(\'reset_password_logic.php\', {
            method: \'POST\',
            headers: {
                \'Content-Type\': \'application/x-www-form-urlencoded\',
            },
            body: \'user_id=\' + userId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(\'Password reset successfully. Temporary password: \' + data.temp_password);
            } else {
                alert(\'Error: \' + data.message);
            }
        })
        .catch(error => {
            console.error(\'Error:\', error);
            alert(\'An error occurred\');
        });
    }
}
</script>';

renderLayout($pageTitle, $content, $role);
?>
