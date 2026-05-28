<?php
// Shared footer for site pages
$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
$rootUrl = $rootUrl === '' ? '' : $rootUrl;
$imageUrl = $rootUrl . '/image';
?>
<style>
footer {
    width: 100%;
    min-height: 300px;
    margin-top: 0;
    background-image: url('<?php echo $imageUrl; ?>/footer.jfif');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    color: #0a0a0a;
    text-shadow: none;
    padding: 18px 10px 40px;
    position: relative;
    flex-shrink: 0;
}

.footer-content {
    display: flex;
    justify-content: flex-end;
    gap: 24px;
    max-width: 1100px;
    width: 100%;
    margin: 0 20px 0 auto;
    align-items: flex-start;
    text-align: left;
    flex-wrap: wrap;
    padding: 24px 20px 32px;
    transition: all 0.2s ease;
    position: relative;
}

.footer-column {
    flex: 1 1 260px;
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
    font-size: clamp(12px, 1.1vw, 14px);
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
    .footer-content { margin-left: 0; }
}

@media (max-width: 992px) {
    .footer-content { margin-left: 0; }
}

@media (max-width: 900px) {
    .footer-content {
        flex-direction: row;
        align-items: flex-start;
        justify-content: flex-end;
        gap: 10px;
        padding-right: 10px;
        margin-left: 0;
        flex-wrap: wrap;
    }
    .footer-column { flex: 1; min-width: 120px; max-width: 200px; }
    .footer-column h3 { font-size: 16px; margin-bottom: 8px; }
    .footer-column p,
    .footer-column li,
    .footer-column a { font-size: 12px; }
}

@media (max-width: 768px) {
    .footer-content { flex-direction: column; margin-left: 0; justify-content: center; align-items: center; gap: 12px; padding-right: 10px; }
    .footer-column { width: 100%; max-width: 100%; min-width: auto; }
}

@media (max-width: 600px) {
    .footer-content { gap: 5px; padding-right: 5px; }
    .footer-column { min-width: 100px; max-width: 150px; }
    .footer-column h3 { font-size: 14px; }
    .footer-column p,
    .footer-column li,
    .footer-column a { font-size: 11px; }
}

.footer-left-overlay {
    position: absolute;
    left: 20px;
    bottom: 20px;
    top: auto;
    transform: none;
    z-index: 10;
}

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
    .footer-left-overlay { display: none !important; }
}


.footer-logo-overlay {
    position: absolute;
    left: 28px;
    top: 10px;
    bottom: auto;
    transform: none;
    z-index: 20;
    max-width: 280px;
    width: 100%;
}

.footer-logo-overlay img {
    width: 100%;
    height: auto;
    max-height: clamp(150px, 20vw, 220px);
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

.footer-text {
    margin-top: 40px;
    padding-top: 0;
}

.footer-links a:hover, .back-link:hover {
    color: #c5a059;
    text-decoration: underline;
}
</style>
<footer>
    <div class="footer-left-overlay">
        <img src="<?php echo $imageUrl; ?>/therese.png" alt="Therese" onerror="this.style.display='none'">
    </div>

    <div class="footer-logo-overlay">
        <img src="<?php echo $imageUrl; ?>/footss.png" alt="Church Logo" onerror="this.style.display='none'">
    </div>

    <div class="footer-content">
        <div class="footer-column">
            <h3>Get in Touch</h3>
            <div class="footer-social">
                <a href="https://www.facebook.com" title="Facebook" target="_blank">
                    <i class="fa-brands fa-facebook-f" style="font-size:24px; color:#1877F2;" aria-hidden="true"></i>
                    <span style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0;">Facebook</span>
                </a>
                <a href="https://www.instagram.com" title="Instagram" target="_blank">
                    <i class="fa-brands fa-instagram" style="font-size:24px; color:#E4405F;" aria-hidden="true"></i>
                    <span style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0;">Instagram</span>
                </a>
            </div>
            <div class="footer-search">
                <input type="search" id="site-search" name="q" placeholder="Search" aria-label="Search">
                <button type="button" id="search-btn">Go</button>
            </div>
        </div>

        <div class="footer-column">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="javascript:void(0)" onclick="showSection('tutorial-overlay')">Tutorial</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('schedule-overlay')">Schedules</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('about-overlay')">Book Appointment</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3>Contact Us</h3>
            <p><strong>Address:</strong><br>Edison cor. Pastuer sts., Lahug,<br>Cebu City, Philippines, 6000</p>
            <p><strong>Phone:</strong> 0915 120 1783</p>
            <p><strong>Email:</strong> teresitasanta689@yahoo.com</p>
        </div>
    </div>

    <div class="footer-text" style="text-align:center; margin-top:180px; width:100%; padding-top:40px;">
        <p style="font-size: 18px; letter-spacing: 1px; margin:0;">© 2026 Church Appointment System</p>
        <p style="font-style: italic; margin: 5px 0 0;">Faith • Community • Service</p>
    </div>
</footer>

