<?php
// SDBANK Account Applications Approval Portal
declare(strict_types=1);

$activeNav = 'approvals';
$pageTitle = 'Account Applications Approval';
$adminPageAttr = 'approvals';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Account Approvals</h1>
    </div>
    <div>
        <button type="button" class="btn btn-secondary btn-sm" onclick="loadPendingApprovals()">
            <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
            <span>Refresh</span>
        </button>
    </div>
</div>

<div id="pending-applications-container">
    <div class="empty-state">Loading application queue...</div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
