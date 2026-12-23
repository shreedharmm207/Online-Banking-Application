<?php
// WEBANK Customer Registration & Onboarding Portal
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (AuthGuard::isAuthenticated()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$csrfToken = CSRF::getToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Open an Account – <?= APP_NAME ?> Online Banking</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="/assets/css/style.css?v=<?= APP_VERSION ?>">
    <style>
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--bg-page);
            padding: 36px 16px;
        }
        .register-card {
            width: 100%;
            max-width: 680px;
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            padding: 36px 28px;
        }
    </style>
    <script>
        (function () {
            try { if (localStorage.getItem('webank_theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark'); } catch (e) {}
        })();
    </script>
</head>
<body>
<div class="register-container">
    <div class="register-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <a href="/login.php" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 24px; font-weight: 800; color: var(--primary-900);">
                <i data-lucide="shield" style="width: 26px; height: 26px; color: #1d4ed8;"></i>
                <span><?= APP_NAME ?></span>
            </a>
            <h1 style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 8px;">
                Open an Account
            </h1>
        </div>

        <form id="register-form">
            <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); margin-bottom: 12px;">
                Personal Information
            </div>

            <div class="grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="reg-fname">First Name <span class="required">*</span></label>
                    <input type="text" id="reg-fname" name="first_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-lname">Last Name <span class="required">*</span></label>
                    <input type="text" id="reg-lname" name="last_name" class="form-control" required>
                </div>
            </div>

            <div class="grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="reg-email">Email Address <span class="required">*</span></label>
                    <input type="email" id="reg-email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="reg-phone" name="phone" class="form-control" placeholder="+91" required>
                </div>
            </div>

            <div class="grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="reg-dob">Date of Birth</label>
                    <input type="date" id="reg-dob" name="date_of_birth" class="form-control" value="1992-05-18">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-nid">Permanent Account Number (PAN) <span class="required">*</span></label>
                    <input type="text" id="reg-nid" name="national_id" class="form-control" placeholder="ABCDE1234F" style="text-transform: uppercase; font-family: monospace;" required>
                </div>
            </div>

            <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); margin: 16px 0 12px 0;">
                Address Details
            </div>

            <div class="form-group">
                <label class="form-label" for="reg-address">Street Address</label>
                <input type="text" id="reg-address" name="address" class="form-control">
            </div>

            <div class="grid-cols-3">
                <div class="form-group">
                    <label class="form-label" for="reg-city">City</label>
                    <input type="text" id="reg-city" name="city" class="form-control" placeholder="Mumbai">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-state">State</label>
                    <input type="text" id="reg-state" name="state" class="form-control" placeholder="Maharashtra">
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-postal">PIN / Postal Code</label>
                    <input type="text" id="reg-postal" name="postal_code" class="form-control" placeholder="400051">
                </div>
            </div>

            <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); margin: 16px 0 12px 0;">
                Account Setup
            </div>

            <div class="grid-cols-2">
                <div class="form-group">
                    <label class="form-label">Primary Account Type <span class="required">*</span></label>
                    <select class="form-control" name="account_type" required>
                        <option value="savings">Savings Account (3.50% p.a.)</option>
                        <option value="current">Current Account</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Initial Opening Deposit (₹ INR)</label>
                    <input type="number" step="100.00" min="500.00" name="initial_deposit" class="form-control" value="5000.00" required>
                </div>
            </div>

            <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); margin: 16px 0 12px 0;">
                Security Credentials
            </div>

            <div class="grid-cols-2">
                <div class="form-group">
                    <label class="form-label" for="reg-password">Password <span class="required">*</span></label>
                    <div class="password-toggle-wrap">
                        <input type="password" id="reg-password" name="password" class="form-control" placeholder="Minimum 8 characters" minlength="8" required>
                        <button type="button" class="password-toggle-btn">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="reg-confirm-password">Confirm Password <span class="required">*</span></label>
                    <div class="password-toggle-wrap">
                        <input type="password" id="reg-confirm-password" name="confirm_password" class="form-control" placeholder="Repeat password" minlength="8" required>
                        <button type="button" class="password-toggle-btn">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div style="margin: 20px 0;">
                <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12.5px; color: var(--text-secondary); cursor: pointer;">
                    <input type="checkbox" required style="margin-top: 3px;">
                    <span>I certify that all details submitted are accurate and agree to WEBANK electronic disclosure terms and privacy policy.</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                <span>Complete Application & Open Account</span>
                <i data-lucide="arrow-right" style="width: 16px; height: 16px;"></i>
            </button>
        </form>

        <div style="margin-top: 24px; text-align: center; font-size: 13px; color: var(--text-secondary);">
            Already possess an WEBANK customer account?
            <a href="/login.php" style="color: var(--accent-600); font-weight: 600; text-decoration: none;">Sign In</a>
        </div>
    </div>
</div>

<script src="/assets/js/api.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/ui.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/auth.js?v=<?= APP_VERSION ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) window.lucide.createIcons();
    });
</script>
</body>
</html>
