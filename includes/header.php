<?php
// WEBANK Customer Portal Common Header
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$currentUser = AuthGuard::requireRole(['user']);
$activeNav = $activeNav ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="<?= htmlspecialchars(CSRF::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#0c1a2e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="WEBANK">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>
    
    <!-- Design System Typography & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons & Chart.js -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom Banking Stylesheets -->
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= APP_VERSION ?>">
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
<div class="app-layout">
    <div class="sidebar-backdrop" id="sidebar-backdrop" onclick="closeMobileSidebar()"></div>
    <!-- Sidebar Navigation -->
    <aside class="sidebar" id="app-sidebar">
        <div class="sidebar-header">
            <a href="/dashboard.php" class="brand-logo">
                <i data-lucide="shield-check" style="width: 22px; height: 22px; color: #60a5fa;"></i>
                <span><?= APP_NAME ?></span>
            </a>
            <button type="button" class="sidebar-close-btn" onclick="closeMobileSidebar()" aria-label="Close Menu">&times;</button>
        </div>

        <nav class="sidebar-nav">
            <a href="/dashboard.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <i data-lucide="layout-dashboard"></i>
                <span>Overview</span>
            </a>
            <a href="/accounts.php" class="nav-link <?= $activeNav === 'accounts' ? 'active' : '' ?>">
                <i data-lucide="landmark"></i>
                <span>Accounts</span>
            </a>

            <div class="nav-group-label">Payments</div>
            <a href="/transfer.php" class="nav-link <?= $activeNav === 'transfer' ? 'active' : '' ?>">
                <i data-lucide="arrow-left-right"></i>
                <span>Fund Transfer</span>
            </a>
            <a href="/payments.php" class="nav-link <?= $activeNav === 'payments' ? 'active' : '' ?>">
                <i data-lucide="wallet"></i>
                <span>Pay & Bills</span>
            </a>
            <a href="/qr-payments.php" class="nav-link <?= $activeNav === 'qr' ? 'active' : '' ?>">
                <i data-lucide="qr-code"></i>
                <span>QR Payments</span>
            </a>
            <a href="/beneficiaries.php" class="nav-link <?= $activeNav === 'beneficiaries' ? 'active' : '' ?>">
                <i data-lucide="users"></i>
                <span>Beneficiaries</span>
            </a>

            <div class="nav-group-label">Banking</div>
            <a href="/cards.php" class="nav-link <?= $activeNav === 'cards' ? 'active' : '' ?>">
                <i data-lucide="credit-card"></i>
                <span>Debit Cards</span>
            </a>
            <a href="/fixed-deposits.php" class="nav-link <?= $activeNav === 'fd' ? 'active' : '' ?>">
                <i data-lucide="piggy-bank"></i>
                <span>Fixed Deposits</span>
            </a>
            <a href="/loans.php" class="nav-link <?= $activeNav === 'loans' ? 'active' : '' ?>">
                <i data-lucide="briefcase"></i>
                <span>Loans</span>
            </a>

            <div class="nav-group-label">Insights & Support</div>
            <a href="/transactions.php" class="nav-link <?= $activeNav === 'transactions' ? 'active' : '' ?>">
                <i data-lucide="receipt"></i>
                <span>Passbook</span>
            </a>
            <a href="/analytics.php" class="nav-link <?= $activeNav === 'analytics' ? 'active' : '' ?>">
                <i data-lucide="pie-chart"></i>
                <span>Expense Analytics</span>
            </a>
            <a href="/statement.php" class="nav-link <?= $activeNav === 'statement' ? 'active' : '' ?>">
                <i data-lucide="file-text"></i>
                <span>Statements</span>
            </a>
            <a href="/assistance.php" class="nav-link <?= $activeNav === 'assistance' ? 'active' : '' ?>">
                <i data-lucide="headphones"></i>
                <span>Banking Assistance</span>
            </a>
            <a href="/profile.php" class="nav-link <?= $activeNav === 'profile' ? 'active' : '' ?>">
                <i data-lucide="user-check"></i>
                <span>Profile & Security</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-card-mini">
                <div class="user-avatar">
                    <?= strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)) ?>
                </div>
                <div class="user-info-text">
                    <div class="user-name-text"><?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></div>
                    <div class="user-role-text"><?= htmlspecialchars($currentUser['email']) ?></div>
                </div>
            </div>
            <div style="margin-top: 12px; display: flex; flex-direction: column; gap: 6px;">
                <button type="button" class="btn btn-secondary btn-sm" data-pwa-install style="display: none; width: 100%; justify-content: flex-start; color: #93c5fd; border-color: rgba(147,197,253,0.3); background: transparent;" onclick="WEBANK_PWA.install()">
                    <i data-lucide="download" style="width: 14px; height: 14px;"></i>
                    <span>Install Mobile App</span>
                </button>
                <button type="button" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start; color: #cbd5e1; border-color: rgba(255,255,255,0.12); background: transparent;" onclick="confirmSignOut()">
                    <i data-lucide="log-out" style="width: 14px; height: 14px;"></i>
                    <span>Sign Out</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleMobileSidebar()" aria-label="Toggle Navigation">
                    <i data-lucide="menu"></i>
                </button>
                <div class="page-breadcrumb">
                    <span class="page-title-top"><?= htmlspecialchars($pageTitle) ?></span>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Dark Mode Toggle -->
                <button type="button" class="theme-toggle-btn" onclick="UI.toggleTheme()" title="Switch to Dark Mode" aria-label="Switch to Dark Mode">
                    <i data-lucide="moon" class="theme-toggle-icon" style="width: 17px; height: 17px;"></i>
                </button>

                <!-- Balance Visibility Toggle -->
                <button type="button" class="btn btn-secondary btn-sm" id="balance-visibility-toggle" title="Show/Hide Balances">
                    <i data-lucide="eye" id="balance-toggle-icon" style="width: 15px; height: 15px;"></i>
                    <span>Hide Balance</span>
                </button>

                <!-- Notifications Button -->
                <button type="button" class="notif-button" id="notif-dropdown-btn" onclick="toggleNotificationsPanel()" title="Notifications">
                    <i data-lucide="bell" style="width: 18px; height: 18px;"></i>
                    <span class="notif-badge" id="notif-unread-badge" style="display: none;">0</span>
                </button>

                <!-- User Profile Pill -->
                <a href="/profile.php" style="display: flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-primary); font-size: 13.5px; font-weight: 500;">
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--primary-900); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600;">
                        <?= strtoupper(substr($currentUser['first_name'], 0, 1)) ?>
                    </div>
                    <span style="display: none; @media(min-width: 768px){display:inline;}"><?= htmlspecialchars($currentUser['first_name']) ?></span>
                </a>
            </div>
        </header>

        <!-- Dynamic Content Body -->
        <main class="content-body">
