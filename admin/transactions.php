<?php
// SDBANK Enterprise Ledger & Risk Monitoring
declare(strict_types=1);

$activeNav = 'transactions';
$pageTitle = 'Ledger & Risk Monitoring';
$adminPageAttr = 'transactions';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Ledger & Surveillance</h1>
    </div>
</div>

<!-- Surveillance Filter Bar -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 16px 20px;">
        <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
            <div style="flex: 1; min-width: 260px;">
                <div class="input-with-icon">
                    <i data-lucide="search" class="input-icon" style="width: 15px; height: 15px;"></i>
                    <input type="text" id="admin-tx-search" class="form-control" placeholder="Search reference, customer, or account...">
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; cursor: pointer; color: var(--danger-700); background: var(--danger-50); padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid #fecaca;">
                    <input type="checkbox" id="filter-flagged-checkbox">
                    <span>Show High Risk & Flagged Only (≥ ₹2,00,000)</span>
                </label>
            </div>
        </div>
    </div>
</div>

<!-- Central Ledger Table Card -->
<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Timestamp & Reference</th>
                    <th>Account Holder</th>
                    <th>Payee / Classification</th>
                    <th style="text-align: right;">Amount</th>
                    <th style="text-align: right;">Balance After</th>
                    <th>Status</th>
                    <th>Surveillance Flag</th>
                    <th style="text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody id="admin-transactions-tbody">
                <tr>
                    <td colspan="8" class="empty-state">Loading transactions surveillance ledger...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrap" id="admin-tx-pagination-wrap">
        <!-- Rendered by JS -->
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
