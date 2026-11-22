<?php
// SDBANK Customer Banking Dashboard (INR ₹ Standard)
declare(strict_types=1);

$activeNav = 'dashboard';
$pageTitle = 'Overview';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Account Holder Profile & Overview Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin: 0;">
            <?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?>
        </h1>
        <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
            IFSC: <strong style="font-family: monospace;"><?= BANK_IFSC ?></strong>
        </div>
    </div>

    <!-- Total Net Balance Highlight Card -->
    <div style="background: #ffffff; border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 12px 20px; text-align: right;">
        <div style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; color: var(--text-muted);">
            Total Balance
        </div>
        <div id="total-balance-display" data-balance-value="0.00" style="font-size: 24px; font-weight: 800; color: var(--primary-900); margin-top: 2px;">
            ₹ 0.00
        </div>
    </div>
</div>

<!-- Quick Action Buttons Strip -->
<div class="quick-actions-bar">
    <a href="/transfer.php" class="quick-action-btn">
        <i data-lucide="arrow-left-right"></i>
        <span>Transfer</span>
    </a>
    <button type="button" class="quick-action-btn" onclick="UI.openModal('deposit-modal')">
        <i data-lucide="plus-circle"></i>
        <span>Deposit</span>
    </button>
    <button type="button" class="quick-action-btn" onclick="UI.openModal('withdraw-modal')">
        <i data-lucide="minus-circle"></i>
        <span>Withdraw</span>
    </button>
    <a href="/beneficiaries.php" class="quick-action-btn">
        <i data-lucide="users"></i>
        <span>Beneficiaries</span>
    </a>
    <a href="/transactions.php" class="quick-action-btn">
        <i data-lucide="receipt"></i>
        <span>Passbook</span>
    </a>
    <a href="/statement.php" class="quick-action-btn">
        <i data-lucide="file-text"></i>
        <span>Statements</span>
    </a>
</div>

<!-- Account Cards Container (Savings & Current Cards) -->
<div class="grid-cols-2" id="accounts-cards-container" style="margin-bottom: 24px;">
    <div class="card" style="padding: 24px;">
        <div class="empty-state">Loading accounts...</div>
    </div>
</div>

<!-- Monthly Activity & Financial Position Grid -->
<div class="grid-cols-3" style="margin-bottom: 24px;">
    <!-- Chart.js 6-Month Inflow/Outflow Activity -->
    <div class="card" style="grid-column: span 2; margin-bottom: 0;">
        <div class="card-header">
            <h3 class="card-title">Cashflow</h3>
            <a href="/statement.php" class="btn btn-secondary btn-sm">Statement</a>
        </div>
        <div class="card-body">
            <div style="height: 240px; position: relative;">
                <canvas id="monthlyActivityChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Current Month Summaries -->
    <div style="display: flex; flex-direction: column; gap: 14px;">
        <div class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Monthly Inflow</span>
                <div class="metric-icon-box" style="background: var(--success-50); color: var(--success-700);">
                    <i data-lucide="arrow-down-left" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-value" id="monthly-income-val" style="color: var(--success-700);">₹ 0.00</div>
        </div>

        <div class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Monthly Outflow</span>
                <div class="metric-icon-box" style="background: var(--danger-50); color: var(--danger-700);">
                    <i data-lucide="arrow-up-right" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-value" id="monthly-expense-val" style="color: var(--danger-700);">₹ 0.00</div>
        </div>

        <div class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Net Position</span>
                <div class="metric-icon-box">
                    <i data-lucide="wallet" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="metric-value" id="monthly-net-val">₹ 0.00</div>
        </div>
    </div>
</div>

<!-- Recent Transactions Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent Transactions</h3>
        <a href="/transactions.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Counterparty & Reference</th>
                    <th>Mode & Type</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th style="text-align: right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody id="recent-transactions-tbody">
                <tr>
                    <td colspan="5" class="empty-state">Loading transactions...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script src="/assets/js/dashboard.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
