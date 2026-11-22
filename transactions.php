<?php
// SDBANK Transaction History & Passbook (INR ₹ Standard)
declare(strict_types=1);

$activeNav = 'transactions';
$pageTitle = 'Transaction History';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Passbook</h1>
    </div>
    <div>
        <a href="/statement.php" class="btn btn-secondary">
            <i data-lucide="file-text" style="width: 15px; height: 15px;"></i>
            <span>Statement</span>
        </a>
    </div>
</div>

<!-- Filters Toolbar -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 16px 20px;">
        <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
            <div style="flex: 1; min-width: 220px;">
                <div class="input-with-icon">
                    <i data-lucide="search" class="input-icon" style="width: 15px; height: 15px;"></i>
                    <input type="text" id="tx-search-input" class="form-control" placeholder="Search reference, payee, or description...">
                </div>
            </div>

            <div style="min-width: 180px;">
                <select id="tx-account-filter" class="form-control">
                    <option value="">All Accounts</option>
                </select>
            </div>

            <div style="min-width: 140px;">
                <select id="tx-type-filter" class="form-control">
                    <option value="">All Types</option>
                    <option value="transfer">Transfer</option>
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option>
                </select>
            </div>

            <div style="min-width: 140px;">
                <select id="tx-status-filter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                    <option value="failed">Failed</option>
                </select>
            </div>

            <div style="display: flex; align-items: center; gap: 6px;">
                <input type="date" id="tx-start-date" class="form-control" style="width: 140px;" title="From Date">
                <span style="color: var(--text-muted); font-size: 12px;">to</span>
                <input type="date" id="tx-end-date" class="form-control" style="width: 140px;" title="To Date">
            </div>
        </div>
    </div>
</div>

<!-- Transactions Table Card -->
<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Account</th>
                    <th>Particulars / Payee</th>
                    <th>Mode</th>
                    <th style="text-align: right;">Amount (₹)</th>
                    <th style="text-align: right;">Balance After</th>
                    <th style="text-align: center;">Action</th>
                </tr>
            </thead>
            <tbody id="transactions-table-body">
                <tr>
                    <td colspan="7" class="empty-state">Loading transactions...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination Footer -->
    <div class="pagination-wrap" id="tx-pagination-wrap"></div>
</div>

<!-- Receipt Detail Modal -->
<div id="receipt-detail-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Payment Confirmation Advice</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('receipt-detail-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="receipt-box" style="border: none; padding: 0;">
                <div class="receipt-header">
                    <div class="receipt-logo"><?= BANK_FULL_NAME ?></div>
                    <div class="receipt-meta">Electronic Payment Advice</div>
                    <div class="receipt-meta" id="modal-receipt-date">-</div>
                </div>

                <div class="receipt-amount-display">
                    <div class="receipt-amount-val" id="modal-receipt-amount">₹ 0.00</div>
                    <div class="receipt-amount-label">Settled Amount</div>
                </div>

                <div class="receipt-rows">
                    <div class="receipt-row">
                        <span class="receipt-row-label">Transaction Reference (UTR):</span>
                        <strong class="receipt-row-val" id="modal-receipt-ref" style="font-family: monospace;">-</strong>
                    </div>
                    <div class="receipt-row">
                        <span class="receipt-row-label">Remitter:</span>
                        <span class="receipt-row-val" id="modal-receipt-sender">-</span>
                    </div>
                    <div class="receipt-row">
                        <span class="receipt-row-label">Beneficiary:</span>
                        <span class="receipt-row-val" id="modal-receipt-counterparty">-</span>
                    </div>
                    <div class="receipt-row">
                        <span class="receipt-row-label">Channel & Type:</span>
                        <span class="receipt-row-val" id="modal-receipt-type">-</span>
                    </div>
                    <div class="receipt-row">
                        <span class="receipt-row-label">Remarks:</span>
                        <span class="receipt-row-val" id="modal-receipt-desc">-</span>
                    </div>
                    <div class="receipt-row">
                        <span class="receipt-row-label">Balance After Transaction:</span>
                        <span class="receipt-row-val" id="modal-receipt-balance" style="font-weight: 700;">-</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="window.print()">
                <i data-lucide="printer" style="width: 14px; height: 14px;"></i>
                <span>Print Advice</span>
            </button>
            <button type="button" class="btn btn-primary" onclick="UI.closeModal('receipt-detail-modal')">Close</button>
        </div>
    </div>
</div>

<script src="/assets/js/transactions.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
