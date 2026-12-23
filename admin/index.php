<?php
// WEBANK Enterprise Staff & Admin Dashboard
declare(strict_types=1);

$activeNav = 'dashboard';
$pageTitle = 'Enterprise Operations Dashboard';
$adminPageAttr = 'dashboard';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<?php
$roleHeading = match ($currentUser['role']) {
    'manager' => 'Manager',
    'employee' => 'Employee',
    'admin' => 'Administrator',
    default => 'Staff'
};
?>
<div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin: 0;">
            Welcome, <?= htmlspecialchars($roleHeading) ?>
        </h1>
        <div style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">
            <?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?> &middot; Operations Overview
        </div>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="/admin/loans.php" class="btn btn-secondary btn-sm">Loan Queue</a>
        <a href="/admin/support.php" class="btn btn-secondary btn-sm">Support Tickets</a>
    </div>
</div>

<!-- 7 Key Financial Metrics Grid -->
<div class="grid-cols-4" style="margin-bottom: 24px;">
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Total Customers</span>
            <div class="metric-icon-box" style="background: #eff6ff; color: #1d4ed8;">
                <i data-lucide="users" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-customers">0</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Active Accounts</span>
            <div class="metric-icon-box" style="background: #f0fdf4; color: #16a34a;">
                <i data-lucide="credit-card" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-accounts">0</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Pending Approvals</span>
            <div class="metric-icon-box" style="background: #fffbeb; color: #d97706;">
                <i data-lucide="clock" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-pending" style="color: #d97706;">0</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Completed Transfers</span>
            <div class="metric-icon-box" style="background: #f5f3ff; color: #7c3aed;">
                <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-completed">0</div>
    </div>
</div>

<div class="grid-cols-3" style="margin-bottom: 24px;">
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Total Volume</span>
            <div class="metric-icon-box" style="background: #eff6ff; color: #1d4ed8;">
                <i data-lucide="indian-rupee" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-volume">₹0.00</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Failed Transactions</span>
            <div class="metric-icon-box" style="background: #fef2f2; color: #dc2626;">
                <i data-lucide="alert-octagon" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-failed" style="color: #dc2626;">0</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Risk Alerts</span>
            <div class="metric-icon-box" style="background: #fef2f2; color: #dc2626;">
                <i data-lucide="shield-alert" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value" id="metric-alerts" style="color: #b91c1c;">0</div>
    </div>
</div>

<!-- Quick Actions & Audit Stream -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent System Activity</h3>
        <a href="/admin/audit-logs.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>Operator / User</th>
                    <th>IP Address</th>
                    <th>Operational Notes</th>
                </tr>
            </thead>
            <tbody id="recent-audit-tbody">
                <tr>
                    <td colspan="5" class="empty-state">Loading audit logs...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
