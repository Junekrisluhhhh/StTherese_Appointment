<?php
$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
if ($rootUrl === '' || $rootUrl === '/') {
    $rootUrl = '';
}
$imageUrl = $rootUrl . '/image';
?>
<!-- Services Overlay Modal -->
<div class="overlay-container" id="services-overlay">
    <div class="form-content" id="services-content-wrapper">
        <span class="btn-close" onclick="hideOverlays()">&times;</span>
        <div id="services-main-view">
            <h1>OUR SERVICES</h1>
            <div class="divider"></div>
            <div class="services-body">
                <div class="services-grid">
                    <button class="service-btn" onclick="selectService('Wedding')">Wedding</button>
                    <button class="service-btn" onclick="selectService('Baptism')">Baptism</button>
                    <button class="service-btn" onclick="selectService('Funeral')">Funeral</button>
                    <button class="service-btn" onclick="selectService('Pre-Cana Seminar')">Pre-Cana Seminar</button>
                    <button class="service-btn" onclick="selectService('Blessing')">Blessing</button>
                    <button class="service-btn" onclick="selectService('Certificate Requesting')">Certificate Requesting</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    #services-overlay {
        display: none;
        position: fixed;
        inset: 0;
        min-height: 100%;
        min-width: 100%;
        background-color: rgba(0,0,0,0.55);
        z-index: 2100;
        align-items: center;
        justify-content: center;
        padding: clamp(20px, 4vw, 30px);
        overflow-x: hidden;
        overflow-y: auto;
    }

    #services-overlay.show,
    #services-overlay.active {
        display: flex;
    }

    #services-overlay .form-content {
        width: min(680px, 95vw);
        max-width: 680px;
        min-width: 340px;
        height: auto;
        max-height: 85vh;
        min-height: 340px;
        overflow: auto;
        padding: 24px;
        border-radius: 20px;
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
        border: 2px solid #c5a059;
        position: relative;
    }

    .btn-close {
        position: absolute;
        top: 16px;
        right: 16px;
        font-size: 30px;
        color: #d9534f;
        cursor: pointer;
        border: none;
        background: #fff;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    .btn-close:hover {
        transform: scale(1.1) rotate(90deg);
        color: #c9423f;
        background: #f8f8f8;
    }

    .services-body {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 20px;
        margin-top: 20px;
    }

    .services-side-img {
        width: clamp(200px, 20vw, 300px);
        height: auto;
        border-radius: 20px;
        box-shadow: 0 10px 20px rgba(0,0,0,0.25);
        object-fit: cover;
    }

    .services-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(180px, 1fr));
        gap: 18px;
        margin-top: 0;
        margin-bottom: 20px;
        width: min(100%, 760px);
    }

    @media (max-width: 991px) {
        .services-body {
            flex-direction: column;
        }
        .services-grid {
            grid-template-columns: repeat(2, minmax(140px, 1fr));
            width: min(100%, 560px);
        }
    }

    @media (max-width: 767px) {
        .services-grid {
            grid-template-columns: repeat(1, minmax(140px, 1fr));
            width: min(100%, 360px);
        }
    }

    @media (min-width: 992px) {
        .services-body {
            flex-direction: row;
            align-items: flex-start;
            justify-content: center;
        }
        .services-side-img {
            margin-right: 30px;
        }
    }

    .service-btn {
        background-image: url('<?php echo $imageUrl; ?>/btn.png');
        background-size: 100% 100%;
        background-position: center;
        background-repeat: no-repeat;
        background-color: transparent;
        color: #ffffff;
        border: none;
        padding: 12px 24px;
        border-radius: 30px;
        font-size: clamp(13px, 2vw, 15px);
        font-weight: 600;
        text-transform: capitalize;
        cursor: pointer;
        transition: transform 0.2s ease, filter 0.2s ease, box-shadow 0.2s ease;
        text-align: center;
        min-height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }

    .service-btn:hover {
        background-image: url('<?php echo $imageUrl; ?>/btn.png');
        background-size: 100% 100%;
        background-position: center;
        background-repeat: no-repeat;
        background-color: transparent;
        filter: brightness(1.1);
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
    }

    .service-btn:active {
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(197, 160, 89, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.2);
    }

    @media (max-width: 480px) {
        .services-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .service-btn {
            padding: 14px 20px;
            font-size: 12px;
            min-height: 45px;
        }
    }

    @media (min-width: 769px) {
        .services-grid {
            grid-template-columns: repeat(3, minmax(160px, 1fr));
            gap: 18px;
            width: min(100%, 720px);
            margin-left: auto;
            margin-right: auto;
        }

        .service-btn {
            padding: 16px 24px;
            font-size: 14px;
            min-height: 52px;
            border-radius: 25px;
            transition: transform 0.2s ease, filter 0.2s ease, box-shadow 0.2s ease;
        }

        .service-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.12);
        }
    }

    /* Booking overlay styles */
    #booking-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 2400;
        background: rgba(0, 0, 0, 0.75);
        backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
        padding: clamp(18px, 2vw, 30px);
        overflow: hidden;
    }

    #booking-overlay.active {
        display: flex;
    }

    .booking-content {
        position: relative;
        width: min(1100px, 100%);
        max-height: calc(100vh - 80px);
        border-radius: 24px;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 30px 80px rgba(0, 0, 0, 0.35);
        border: 1px solid rgba(255, 255, 255, 0.35);
    }

    .booking-backdrop {
        position: absolute;
        inset: 0;
        background-image: url('<?php echo $imageUrl; ?>/case.jfif');
        background-size: cover;
        background-position: center;
        opacity: 0.14;
        pointer-events: none;
    }

    .booking-close {
        position: absolute;
        top: 14px;
        right: 18px;
        z-index: 20;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        border: none;
        background: rgba(0, 0, 0, 0.65);
        color: #fff;
        font-size: 26px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, background 0.2s ease;
    }

    .booking-close:hover {
        transform: scale(1.05);
        background: rgba(0, 0, 0, 0.85);
    }

    #bookingIframe {
        position: relative;
        width: 100%;
        height: calc(100vh - 180px);
        min-height: 520px;
        border: none;
        background: #fff;
        z-index: 10;
    }

    @media (max-width: 900px) {
        #bookingIframe {
            height: calc(100vh - 140px);
            min-height: 420px;
        }
    }

    @media (max-width: 640px) {
        .booking-content {
            border-radius: 18px;
        }

        .booking-close {
            top: 10px;
            right: 12px;
        }

        #bookingIframe {
            height: calc(100vh - 120px);
            min-height: 360px;
        }
    }

    /* User Dashboard Service Styles */
    .services-footer {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-start;
        gap: 20px;
        border-radius: 16px;
        padding: 16px;
        width: 100%;
        margin-top: 16px;
        backdrop-filter: blur(2px);
    }

    .services-footer-left {
        flex: 0 0 auto;
        position: relative;
        width: 100%;
        height: auto;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        gap: 20px;
    }

    .services-footer-right {
        flex: 1 1 0;
        color: #333;
        font-size: 16px;
        line-height: 1.4;
    }

    .st-therese-img {
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        width: clamp(100px, 12vw, 140px);
        height: auto;
        z-index: 2;
    }

    .therese-img {
        width: clamp(250px, 25vw, 380px);
        height: auto;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }
</style>

<script>
    const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

    function selectService(serviceName) {
        if (!isLoggedIn) {
            hideOverlays();
            alert("Please log in first to book a " + serviceName + " service.");
            showSection('login-view');
            return;
        }

        const normalized = serviceName.toLowerCase().trim();
        const typeMap = {
            'pre-cana seminar': 'precana',
            'certificate requesting': 'certification'
        };
        const queryType = typeMap[normalized] || normalized.replace(/\s+/g, '-');

        if (typeof openBookingForm === 'function') {
            openBookingForm(serviceName);
            return;
        }

        openBookingOverlay(queryType);
    }

    function openBookingOverlay(serviceType) {
        const bookingOverlay = document.getElementById('booking-overlay');
        const bookingIframe = document.getElementById('bookingIframe');
        if (!bookingOverlay || !bookingIframe) {
            window.location.href = 'AppointmentFormLayout.php?type=' + encodeURIComponent(serviceType);
            return;
        }

        bookingIframe.src = 'AppointmentFormLayout.php?type=' + encodeURIComponent(serviceType);
        bookingOverlay.classList.add('active');
        document.body.classList.add('overlay-active');
    }

    function closeBookingOverlay() {
        const bookingOverlay = document.getElementById('booking-overlay');
        const bookingIframe = document.getElementById('bookingIframe');
        if (!bookingOverlay || !bookingIframe) return;

        bookingOverlay.classList.remove('active');
        document.body.classList.remove('overlay-active');
        bookingIframe.src = 'about:blank';
    }
</script>
