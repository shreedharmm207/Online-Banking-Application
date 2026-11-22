<?php
// SDBANK Password Recovery & Reset Portal
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/csrf.php';

$token = trim($_GET['token'] ?? '');
$email = trim($_GET['email'] ?? '');
$csrfToken = CSRF::getToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title><?= empty($token) ? 'Forgot Password' : 'Set New Password' ?> – <?= APP_NAME ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="/assets/css/style.css?v=<?= APP_VERSION ?>">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f8fafc;
            padding: 24px 16px;
        }
        .auth-card {
            width: 100%;
            max-width: 440px;
            background-color: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
            padding: 36px 32px;
        }
    </style>
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <a href="/login.php" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: 24px; font-weight: 800; color: var(--primary-900);">
                <i data-lucide="shield-check" style="width: 28px; height: 28px; color: #1d4ed8;"></i>
                <span><?= APP_NAME ?></span>
            </a>
            <div style="font-size: 16px; font-weight: 700; color: var(--text-primary); margin-top: 12px;">
                <?= empty($token) ? 'Password Recovery' : 'Set New Password' ?>
            </div>
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                <?= empty($token) ? 'Enter your registered email address to receive password reset authorization.' : 'Define your new secure banking password.' ?>
            </div>
        </div>

        <?php if (empty($token)): ?>
            <!-- Step 1: Request Password Reset Form -->
            <form id="forgot-password-form">
                <div class="form-group">
                    <label class="form-label" for="forgot-email">Registered Email Address <span class="required">*</span></label>
                    <div class="input-with-icon">
                        <i data-lucide="mail" class="input-icon" style="width: 16px; height: 16px;"></i>
                        <input type="email" id="forgot-email" name="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        <span>Send Password Reset Instructions</span>
                    </button>
                </div>
            </form>

            <!-- Success Box with Direct Reset Link for testing -->
            <div id="forgot-password-success-box" style="display: none; margin-top: 20px; background-color: var(--accent-50); border: 1px solid #bfdbfe; border-radius: var(--radius-md); padding: 14px; font-size: 12.5px;">
                <div style="font-weight: 600; color: var(--accent-700); margin-bottom: 6px;">
                    Simulation Mode: Reset Token Ready
                </div>
                <p style="color: var(--text-secondary); margin-bottom: 8px;">
                    Click the link below to set your new password:
                </p>
                <a id="reset-link-anchor" href="#" style="color: var(--accent-700); font-weight: 600; word-break: break-all; text-decoration: underline;">
                    <span id="reset-link-text"></span>
                </a>
            </div>

        <?php else: ?>
            <!-- Step 2: Set New Password Form -->
            <form id="set-password-form">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <label class="form-label" for="new-password">New Password <span class="required">*</span></label>
                    <div class="password-toggle-wrap">
                        <input type="password" id="new-password" name="new_password" class="form-control" placeholder="Minimum 8 characters" minlength="8" required>
                        <button type="button" class="password-toggle-btn">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm-new-password">Confirm New Password <span class="required">*</span></label>
                    <div class="password-toggle-wrap">
                        <input type="password" id="confirm-new-password" name="confirm_new_password" class="form-control" placeholder="Repeat new password" minlength="8" required>
                        <button type="button" class="password-toggle-btn">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        <span>Save New Password & Sign In</span>
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <div style="margin-top: 24px; text-align: center; font-size: 13px;">
            <a href="/login.php" style="color: var(--text-secondary); text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">
                <i data-lucide="arrow-left" style="width: 14px; height: 14px;"></i>
                <span>Return to Sign In</span>
            </a>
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
