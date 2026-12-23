<?php
// WEBANK Professional Multi-Role Portal Authentication
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth_guard.php';

// If already logged in, redirect
if (AuthGuard::isAuthenticated()) {
    $user = AuthGuard::getCurrentUser();
    if ($user) {
        if ($user['role'] === 'user') {
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        } else {
            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        }
    }
}

$csrfToken = CSRF::getToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#0c1a2e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="WEBANK">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <title>Sign In – <?= APP_NAME ?> Secure Banking</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="/assets/css/style.css?v=<?= APP_VERSION ?>">
    <style>
        .auth-container {
            min-height: calc(100vh - 52px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            z-index: 10;
        }

        /* Modern Bank Background Crossfade Slides */
        .bg-slider-container {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            background-color: #0a192f;
        }
        .bg-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            opacity: 0;
            transform: scale(1.05);
            transition: opacity 1.4s cubic-bezier(0.4, 0, 0.2, 1), transform 9s cubic-bezier(0.25, 1, 0.5, 1);
            will-change: opacity, transform;
        }
        .bg-slide.active {
            opacity: 1;
            transform: scale(1);
        }
        .bg-dark-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(10, 25, 47, 0.72) 0%, rgba(15, 39, 68, 0.85) 100%);
            pointer-events: none;
        }

        /* Modern Bank Scene Selector */
        .bg-nav-pills {
            position: fixed;
            bottom: 62px;
            left: 32px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 100;
            background: rgba(10, 25, 47, 0.45);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            padding: 6px 14px;
        }
        .bg-nav-btn {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            border: none;
            cursor: pointer;
            transition: all 0.25s ease;
            padding: 0;
        }
        .bg-nav-btn:hover {
            background: rgba(255, 255, 255, 0.85);
            transform: scale(1.2);
        }
        .bg-nav-btn.active {
            background: #60a5fa;
            width: 22px;
            border-radius: 8px;
        }
        .auth-card {
            width: 100%;
            max-width: 440px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.18);
            padding: 36px 32px;
        }
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 22px;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: 0.5px;
            text-decoration: none;
        }
        .auth-portal-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background-color: var(--bg-subtle);
            padding: 4px;
            border-radius: var(--radius-md);
            margin-bottom: 24px;
        }
        .portal-tab-btn {
            border: none;
            background: none;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
        }
        .portal-tab-btn.active {
            background-color: var(--bg-surface);
            color: var(--text-primary);
            font-weight: 600;
            box-shadow: var(--shadow-xs);
        }
        .credentials-box {
            margin-top: 24px;
            background-color: #fafbfd;
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 14px;
            font-size: 12px;
        }
        .cred-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px dashed var(--border-subtle);
        }
        .cred-item:last-child {
            border-bottom: none;
        }
    </style>
    <script>
        (function () {
            try {
                if (localStorage.getItem('webank_theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body>

<!-- Modern Bank Architecture Background Carousel -->
<div class="bg-slider-container" id="bg-slider" aria-hidden="true">
    <div class="bg-slide active" style="background-image: url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=2160&q=85');"></div>
    <div class="bg-slide" style="background-image: url('https://images.unsplash.com/photo-1486325212027-8081e485255e?auto=format&fit=crop&w=2160&q=85');"></div>
    <div class="bg-slide" style="background-image: url('https://images.unsplash.com/photo-1507679799987-c73779587ccf?auto=format&fit=crop&w=2160&q=85');"></div>
    <div class="bg-slide" style="background-image: url('https://images.unsplash.com/photo-1554469384-e58fac16e23a?auto=format&fit=crop&w=2160&q=85');"></div>
    <div class="bg-slide" style="background-image: url('https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=2160&q=85');"></div>
    <div class="bg-dark-overlay"></div>
</div>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <a href="/login.php" class="auth-brand">
                <i data-lucide="shield" style="width: 24px; height: 24px; color: #3b82f6;"></i>
                <span><?= APP_NAME ?></span>
            </a>
            <button type="button" class="theme-toggle-btn" onclick="UI.toggleTheme()" title="Toggle Dark Mode" aria-label="Toggle Dark Mode">
                <i data-lucide="moon" class="theme-toggle-icon" style="width: 16px; height: 16px;"></i>
            </button>
        </div>

        <!-- Portal Role Selector Tabs -->
        <div class="auth-portal-tabs">
            <button type="button" class="portal-tab-btn active" id="tab-customer-login">Customer</button>
            <button type="button" class="portal-tab-btn" id="tab-staff-login">Staff</button>
        </div>

        <?php if (isset($_GET['registered'])): ?>
            <div style="background-color: var(--success-50); border: 1px solid #bbf7d0; color: var(--success-700); padding: 10px 14px; border-radius: var(--radius-md); font-size: 13px; margin-bottom: 18px;">
                Your new account has been created. You may now sign in.
            </div>
        <?php elseif (isset($_GET['reset'])): ?>
            <div style="background-color: var(--success-50); border: 1px solid #bbf7d0; color: var(--success-700); padding: 10px 14px; border-radius: var(--radius-md); font-size: 13px; margin-bottom: 18px;">
                Password successfully updated. Sign in with your new credentials.
            </div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'expired'): ?>
            <div style="background-color: var(--warning-50); border: 1px solid #fed7aa; color: var(--warning-700); padding: 10px 14px; border-radius: var(--radius-md); font-size: 13px; margin-bottom: 18px;">
                Your session has expired due to inactivity. Please log in again.
            </div>
        <?php elseif (isset($_GET['logout'])): ?>
            <div style="background-color: var(--bg-subtle); border: 1px solid var(--border-subtle); color: var(--text-secondary); padding: 10px 14px; border-radius: var(--radius-md); font-size: 13px; margin-bottom: 18px;">
                You have been safely signed out.
            </div>
        <?php endif; ?>

        <!-- Authentication Form -->
        <form id="login-form">
            <input type="hidden" name="portal_type" id="portal-type-input" value="customer">

            <div class="form-group">
                <label class="form-label" for="login-email">Registered Email Address <span class="required">*</span></label>
                <div class="input-with-icon">
                    <i data-lucide="mail" class="input-icon" style="width: 16px; height: 16px;"></i>
                    <input type="email" id="login-email" name="email" class="form-control" placeholder="name@domain.com" required autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label class="form-label" for="login-password" style="margin-bottom: 0;">Password <span class="required">*</span></label>
                    <a href="/forgot-password.php" style="font-size: 12px; color: var(--accent-600); text-decoration: none; font-weight: 500;">
                        Forgot Password?
                    </a>
                </div>
                <div class="password-toggle-wrap">
                    <input type="password" id="login-password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                    <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility">
                        <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
            </div>

            <div style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                    <span>Sign In</span>
                </button>
            </div>
        </form>

        <div style="margin-top: 22px; text-align: center; font-size: 13px; color: var(--text-secondary);">
            Don't have a WEBANK account?
            <a href="/register.php" style="color: var(--accent-600); font-weight: 600; text-decoration: none;">Open Account</a>
        </div>
    </div>
</div>
<footer class="auth-copyright-footer">
    &copy; <?= date('Y') ?> <?= BANK_FULL_NAME ?> All rights reserved.
</footer>

<!-- Modern Bank Scene Switcher -->
<div class="bg-nav-pills" id="bg-dots" aria-label="Modern bank scenes">
    <button type="button" class="bg-nav-btn active" onclick="switchBgSlide(0)" title="Headquarters Tower"></button>
    <button type="button" class="bg-nav-btn" onclick="switchBgSlide(1)" title="Corporate Banking Tower"></button>
    <button type="button" class="bg-nav-btn" onclick="switchBgSlide(2)" title="Financial District"></button>
    <button type="button" class="bg-nav-btn" onclick="switchBgSlide(3)" title="Modern Banking Plaza"></button>
    <button type="button" class="bg-nav-btn" onclick="switchBgSlide(4)" title="Metropolitan Banking Center"></button>
</div>

<!-- Floating Demo Accounts Button -->
<button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('demo-modal').style.display='flex'" style="position: fixed; bottom: 62px; right: 20px; border-radius: 20px; padding: 6px 14px; font-size: 12px; z-index: 100; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">
    <i data-lucide="key" style="width: 13px; height: 13px; color: #1d4ed8;"></i>
    <span>Demo Logins</span>
</button>

<div id="demo-modal" class="modal-overlay" style="display: none; align-items: center; justify-content: center; z-index: 200;" onclick="if(event.target===this) this.style.display='none'">
    <div style="background: var(--bg-surface); color: var(--text-primary); border: 1px solid var(--border-subtle); width: 100%; max-width: 380px; border-radius: var(--radius-md); padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 style="font-size: 16px; font-weight: 700;">Test Profiles</h3>
            <button type="button" onclick="document.getElementById('demo-modal').style.display='none'" style="border:none; background:none; cursor:pointer; font-size: 18px;">&times;</button>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); margin-bottom: 8px;">
            <div>
                <div style="font-weight: 600; font-size: 13px;">Sarah Jenkins</div>
                <div style="font-size: 11px; color: var(--text-muted);">Customer</div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="quickFillAndClose('customer', 'sarah.jenkins@example.com', 'Password@123')">Select</button>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); margin-bottom: 8px;">
            <div>
                <div style="font-weight: 600; font-size: 13px;">David Chen</div>
                <div style="font-size: 11px; color: var(--text-muted);">Employee</div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="quickFillAndClose('staff', 'employee@webank.com', 'Password@123')">Select</button>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); margin-bottom: 8px;">
            <div>
                <div style="font-weight: 600; font-size: 13px;">Eleanor Hughes</div>
                <div style="font-size: 11px; color: var(--text-muted);">Branch Manager</div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="quickFillAndClose('staff', 'manager@webank.com', 'Password@123')">Select</button>
        </div>
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm);">
            <div>
                <div style="font-weight: 600; font-size: 13px;">Alexander Vance</div>
                <div style="font-size: 11px; color: var(--text-muted);">Administrator</div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="quickFillAndClose('staff', 'admin@webank.com', 'Password@123')">Select</button>
        </div>
    </div>
</div>

<script src="/assets/js/api.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/ui.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/pwa.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/auth.js?v=<?= APP_VERSION ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.UI && UI.initTheme) UI.initTheme();
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });

    function quickFill(portal, email, password) {
        if (portal === 'customer') {
            document.getElementById('tab-customer-login').click();
        } else {
            document.getElementById('tab-staff-login').click();
        }
        document.getElementById('login-email').value = email;
        document.getElementById('login-password').value = password;
    }

    function quickFillAndClose(portal, email, password) {
        quickFill(portal, email, password);
        const modal = document.getElementById('demo-modal');
        if (modal) modal.style.display = 'none';
    }

    // Modern Bank Background Slideshow Controller
    let currentSlideIdx = 0;
    let slideTimer = null;
    const slides = document.querySelectorAll('.bg-slide');
    const dots = document.querySelectorAll('.bg-nav-btn');

    function switchBgSlide(idx) {
        if (!slides.length) return;
        slides[currentSlideIdx].classList.remove('active');
        if (dots[currentSlideIdx]) dots[currentSlideIdx].classList.remove('active');
        currentSlideIdx = (idx + slides.length) % slides.length;
        slides[currentSlideIdx].classList.add('active');
        if (dots[currentSlideIdx]) dots[currentSlideIdx].classList.add('active');
        restartSlideTimer();
    }

    function nextSlide() {
        if (!slides.length) return;
        const nextIdx = (currentSlideIdx + 1) % slides.length;
        slides[currentSlideIdx].classList.remove('active');
        if (dots[currentSlideIdx]) dots[currentSlideIdx].classList.remove('active');
        currentSlideIdx = nextIdx;
        slides[currentSlideIdx].classList.add('active');
        if (dots[currentSlideIdx]) dots[currentSlideIdx].classList.add('active');
    }

    function restartSlideTimer() {
        if (slideTimer) clearInterval(slideTimer);
        slideTimer = setInterval(nextSlide, 7000);
    }

    restartSlideTimer();
</script>
</body>
</html>
