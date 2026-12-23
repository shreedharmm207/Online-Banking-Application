<?php
// WEBANK Enterprise System Audit Trail
declare(strict_types=1);

$activeNav = 'audit-logs';
$pageTitle = 'Security & Audit Logs';
$adminPageAttr = 'audit-logs';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Audit Logs</h1>
    </div>
</div>

<!-- Search Bar -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 16px 20px;">
        <div style="max-width: 420px;">
            <div class="input-with-icon">
                <i data-lucide="search" class="input-icon" style="width: 15px; height: 15px;"></i>
                <input type="text" id="audit-search-input" class="form-control" placeholder="Search by action, operator email, IP, or notes...">
            </div>
        </div>
    </div>
</div>

<!-- Audit Trail Table -->
<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Action</th>
                    <th>User / Operator</th>
                    <th>IP Address</th>
                    <th>Client Environment</th>
                    <th>Operational Details</th>
                </tr>
            </thead>
            <tbody id="admin-audit-tbody">
                <tr>
                    <td colspan="6" class="empty-state">Loading audit logs...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrap" id="admin-audit-pagination-wrap">
        <!-- Rendered by JS -->
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
