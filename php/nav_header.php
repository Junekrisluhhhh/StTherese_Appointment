<?php
// nav_header.php - shared header/nav for index and user dashboard
// Usage: set $navType = 'index' or 'user' before including this file.
$navType = $navType ?? 'index';
$rootUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
if (basename($rootUrl) === 'php') {
    $rootUrl = dirname($rootUrl);
}
$rootUrl = $rootUrl === '' ? '' : $rootUrl;
$imageUrl = $rootUrl . '/image';
?>
<style>
    header {
        width: 100%;
        max-width: 100%;
        min-height: 70px;
        background-image: url('<?php echo $imageUrl; ?>/headers.jfif');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        position: sticky;
        top: 0;
        left: 0;
        z-index: 1000;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 3%;
        flex-wrap: wrap;
        gap: 10px;
    }

    .logo-container {
        display: flex;
        align-items: center;
        flex-shrink: 1;
        position: relative;
    }

    .logo-container img {
        height: clamp(40px, 7vw, 90px);
        width: auto;
        object-fit: contain;
        transition: all 0.3s ease;
    }

    .nav-toggle {
        display: none;
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(0, 0, 0, 0.08);
        color: #333;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.25s ease, background 0.25s ease;
    }

    .nav-toggle:hover {
        transform: scale(1.05);
        background: rgba(255, 255, 255, 1);
    }

    nav {
        display: flex;
        flex: 1 1 auto;
        justify-content: center;
        width: auto;
        transition: max-height 0.3s ease, opacity 0.3s ease;
    }

    nav.open {
        max-height: 1000px;
        opacity: 1;
    }

    nav ul {
        list-style: none;
        display: flex;
        gap: clamp(10px, 2vw, 20px);
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
        margin: 0;
        padding: 0;
    }

    nav ul li a {
        text-decoration: none;
        color: #333;
        font-weight: bold;
        font-size: clamp(11px, 2vw, 14px);
        text-transform: uppercase;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: color 0.3s, background-color 0.3s ease;
        background: #fff;
        border-radius: 8px;
        min-width: 90px;
        min-height: 38px;
        max-height: 38px;
        box-shadow: none;
        padding: 0 10px;
        margin: 0;
    }

    nav ul li a:hover {
        color: #c5a059;
        background-color: #f7f3e7;
        box-shadow: 6px 6px 0px rgba(197, 160, 89, 0.15);
    }

    .home-icon,
    .nav-icon,
    .user-avatar-icon {
        width: 22px;
        height: 22px;
        font-size: 22px;
        line-height: 1;
    }

    @media (max-width: 900px) {
        header {
            min-height: 60px;
            padding: 8px 2%;
        }

        .logo-container img {
            height: clamp(35px, 6vw, 70px);
        }

        .nav-toggle {
            display: inline-flex;
        }

        nav {
            width: 100%;
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            order: 3;
            margin-top: 10px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        nav.open {
            max-height: 1000px;
            opacity: 1;
        }

        nav ul {
            flex-direction: column;
            gap: 8px;
            width: 100%;
            padding: 12px;
        }

        nav ul li {
            width: 100%;
        }

        nav ul li a {
            width: 100%;
            min-width: 70px;
            min-height: 34px;
            max-height: 34px;
            justify-content: center;
            padding: 0 6px;
        }
    }

    @media (max-width: 480px) {
        header {
            min-height: 50px;
            padding: 5px 2%;
        }

        .logo-container img {
            height: clamp(30px, 5vw, 50px);
        }

        .nav-toggle {
            width: 40px;
            height: 40px;
        }

        nav ul {
            gap: 6px;
        }

        nav ul li a {
            font-size: 10px;
            padding: 8px 10px;
        }
    }

    @media (max-width: 320px) {
        header {
            min-height: 45px;
            padding: 3px 1%;
        }

        .logo-container img {
            height: clamp(25px, 4vw, 40px);
        }

        .nav-toggle {
            width: 36px;
            height: 36px;
        }

        nav ul {
            gap: 4px;
            padding: 8px;
        }

        nav ul li a {
            font-size: 9px;
            padding: 6px 8px;
        }
    }

</style>

<header>
    <div class="logo-container">
        <img src="<?php echo $imageUrl; ?>/logo.png" alt="Church Logo" onerror="this.style.display='none'" />
        <?php if ($navType === 'index'): ?>
            <img src="<?php echo $imageUrl; ?>/text.png" alt="Church Name" style="height: 100px; width: auto; margin-left: 25px;" onerror="this.style.display='none'" />
        <?php endif; ?>
    </div>

    <nav>
        <ul>
            <?php if ($navType === 'index'): ?>
                <li><a href="javascript:void(0)" onclick="showSection('about-overlay')">ABOUT US</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('scheduleOverlay')">SCHEDULE</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('services-overlay')">SERVICES</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('announcements-overlay')">ANNOUNCEMENTS</a></li>
                <li><a href="javascript:void(0)" onclick="showSection('tutorial-overlay')">TUTORIAL</a></li>
            <?php elseif ($navType === 'user'): ?>
                <li><a href="#top"><i class="fa-solid fa-house nav-icon" aria-hidden="true"></i><span style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0;">Home</span></a></li>
                <li style="position:relative;">
                    <a href="javascript:void(0)" onclick="handleNav('notifications')" style="position:relative; display:inline-flex; align-items:center;">
                        <i class="fa-solid fa-bell nav-icon" aria-hidden="true"></i>
                        <span id="notificationBadge" class="notif-count" style="display: <?php echo isset($unreadNotifCount) && intval($unreadNotifCount) > 0 ? 'flex' : 'none'; ?>;">
                            <?php echo isset($unreadNotifCount) ? intval($unreadNotifCount) : 0; ?>
                        </span>
                        <span style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0;">Notifications</span>
                    </a>
                </li>
                <li><a href="javascript:void(0)" onclick="handleNav('about')">ABOUT US</a></li>
                <li><a href="javascript:void(0)" onclick="handleNav('schedule')">SCHEDULE</a></li>
                <li><a href="javascript:void(0)" onclick="handleNav('services')">SERVICES</a></li>
                <li><a href="javascript:void(0)" onclick="handleNav('announcement')">ANNOUNCEMENT</a></li>
                <li><a href="javascript:void(0)" onclick="handleNav('appointments')">APPOINTMENTS</a></li>
                <li><a href="javascript:void(0)" onclick="handleNav('profile')"><i class="fa-solid fa-user nav-icon" aria-hidden="true"></i><span style="position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0;">Profile</span></a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <button class="nav-toggle" aria-expanded="false" aria-label="Toggle navigation">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>
</header>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var toggle = document.querySelector('.nav-toggle');
        var menu = document.querySelector('header nav');
        if (!toggle || !menu) return;

        toggle.addEventListener('click', function(e) {
            e.stopPropagation();
            var expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', (!expanded).toString());
            menu.classList.toggle('open');
        });

        document.addEventListener('click', function(event) {
            if (!menu.contains(event.target) && !toggle.contains(event.target) && menu.classList.contains('open')) {
                menu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    });
</script>
