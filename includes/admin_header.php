<?php
// WEBANK Enterprise Staff & Admin Portal Header
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$currentUser = AuthGuard::requireRole(['employee', 'manager', 'admin']);
$activeNav = $activeNav ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Staff Portal';
$adminPageAttr = $adminPageAttr ?? 'dashboard';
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
    <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?> Enterprise Operations</title>
    
    <!-- Typography & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom Banking Stylesheets -->
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= APP_VERSION ?>">
    <link rel="stylesheet" href="/assets/css/admin.css?v=<?= APP_VERSION ?>">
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
<body data-admin-page="<?= htmlspecialchars($adminPageAttr) ?>">
<div class="app-layout">
    <div class="sidebar-backdrop" id="admin-sidebar-backdrop" onclick="closeAdminSidebar()"></div>
    <!-- Staff Sidebar Navigation -->
    <aside class="sidebar" id="admin-sidebar" style="background-color: #0c1a2e;">
        <div class="sidebar-header" style="border-bottom-color: rgba(255, 255, 255, 0.08);">
            <a href="/admin/index.php" class="brand-logo">
                <i data-lucide="landmark" style="width: 22px; height: 22px; color: #60a5fa;"></i>
                <span><?= APP_NAME ?></span>
            </a>
            <button type="button" class="sidebar-close-btn" onclick="closeAdminSidebar()" aria-label="Close Menu">&times;</button>
        </div>

        <nav class="sidebar-nav">
            <a href="/admin/index.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <i data-lucide="layout-grid"></i>
                <span>Overview</span>
            </a>
            <a href="/admin/customers.php" class="nav-link <?= $activeNav === 'customers' ? 'active' : '' ?>">
                <i data-lucide="users"></i>
                <span>Customers</span>
            </a>
            <a href="/admin/approvals.php" class="nav-link <?= $activeNav === 'approvals' ? 'active' : '' ?>">
                <i data-lucide="check-square"></i>
                <span>Account Approvals</span>
            </a>
            <a href="/admin/loans.php" class="nav-link <?= $activeNav === 'loans' ? 'active' : '' ?>">
                <i data-lucide="briefcase"></i>
                <span>Loan Applications</span>
            </a>
            <a href="/admin/transactions.php" class="nav-link <?= $activeNav === 'transactions' ? 'active' : '' ?>">
                <i data-lucide="activity"></i>
                <span>Ledger & Risk</span>
            </a>
            <a href="/admin/support.php" class="nav-link <?= $activeNav === 'support' ? 'active' : '' ?>">
                <i data-lucide="life-buoy"></i>
                <span>Support Tickets</span>
            </a>
            <a href="/admin/audit-logs.php" class="nav-link <?= $activeNav === 'audit-logs' ? 'active' : '' ?>">
                <i data-lucide="shield-alert"></i>
                <span>Audit Logs</span>
            </a>
        </nav>

        <div class="sidebar-footer" style="border-top-color: rgba(255, 255, 255, 0.08);">
            <div class="user-card-mini">
                <div class="user-avatar" style="background-color: #1e3a8a;">
                    <?= strtoupper(substr($currentUser['first_name'], 0, 1) . substr($currentUser['last_name'], 0, 1)) ?>
                </div>
                <div class="user-info-text">
                    <div class="user-name-text"><?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?></div>
                    <div class="user-role-text" style="color: #93c5fd; font-weight: 500; font-size: 11.5px;">
                        <?= ucfirst(htmlspecialchars($currentUser['role'])) ?>
                    </div>
                </div>
            </div>
            <div style="margin-top: 12px;">
                <button type="button" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: flex-start; color: #cbd5e1; border-color: rgba(255,255,255,0.12);" onclick="confirmAdminSignOut()">
                    <i data-lucide="log-out" style="width: 14px; height: 14px;"></i>
                    <span>Sign Out</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar()" aria-label="Toggle Staff Navigation">
                    <i data-lucide="menu"></i>
                </button>
                <div class="page-breadcrumb">
                    <span>Operations</span>
                    <span>/</span>
                    <span class="page-title-top"><?= htmlspecialchars($pageTitle) ?></span>
                </div>
            </div>

            <div class="topbar-right">
                <button type="button" class="theme-toggle-btn" onclick="UI.toggleTheme()" title="Switch to Dark Mode" aria-label="Switch to Dark Mode">
                    <i data-lucide="moon" class="theme-toggle-icon" style="width: 17px; height: 17px;"></i>
                </button>
                <span class="role-tag <?= htmlspecialchars($currentUser['role']) ?>">
                    <?= ucfirst(htmlspecialchars($currentUser['role'])) ?>
                </span>

                <div style="font-size: 13px; color: var(--text-muted); font-family: monospace;">
                    <?= date('Y-m-d H:i') ?> UTC
                </div>
            </div>
        </header>

        <main class="content-body">
