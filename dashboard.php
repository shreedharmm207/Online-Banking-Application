<?php
// WEBANK Customer Banking Dashboard (INR ₹ Standard)
declare(strict_types=1);

$activeNav = 'dashboard';
$pageTitle = 'Overview';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Account Holder Profile & Overview Bar -->
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 24px;">
    <div>
        <h1 style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin: 0;">
            Welcome, Customer
        </h1>
        <div style="font-size: 13.5px; color: var(--text-secondary); margin-top: 4px;">
            <?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?> &middot; IFSC: <strong style="font-family: monospace;"><?= BANK_IFSC ?></strong>
        </div>
    </div>

    <!-- Total Net Balance Highlight Card -->
    <div style="background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 12px 20px; text-align: right;">
        <div style="font-size: 11.5px; font-weight: 600; text-transform: uppercase; color: var(--text-muted);">
            Total Balance
        </div>
        <div id="total-balance-display" class="tabular-nums" data-balance-value="0.00" style="font-size: 24px; font-weight: 800; color: var(--text-primary); margin-top: 2px;">
            ₹ 0.00
        </div>
    </div>
</div>

<!-- Quick Action Buttons Strip -->
<div class="quick-actions-bar">
    <a href="/transfer.php" class="quick-action-btn">
        <i data-lucide="arrow-left-right" style="width:16px;height:16px;"></i>
        <span>Transfer</span>
    </a>
    <a href="/payments.php" class="quick-action-btn">
        <i data-lucide="wallet" style="width:16px;height:16px;"></i>
        <span>Pay & Bills</span>
    </a>
    <a href="/qr-payments.php" class="quick-action-btn">
        <i data-lucide="qr-code" style="width:16px;height:16px;"></i>
        <span>QR Pay</span>
    </a>
    <button type="button" class="quick-action-btn" onclick="UI.openModal('deposit-modal')">
        <i data-lucide="plus-circle" style="width:16px;height:16px;"></i>
        <span>Deposit</span>
    </button>
    <button type="button" class="quick-action-btn" onclick="UI.openModal('withdraw-modal')">
        <i data-lucide="minus-circle" style="width:16px;height:16px;"></i>
        <span>Withdraw</span>
    </button>
    <a href="/cards.php" class="quick-action-btn">
        <i data-lucide="credit-card" style="width:16px;height:16px;"></i>
        <span>Debit Cards</span>
    </a>
    <a href="/fixed-deposits.php" class="quick-action-btn">
        <i data-lucide="piggy-bank" style="width:16px;height:16px;"></i>
        <span>Fixed Deposits</span>
    </a>
    <a href="/loans.php" class="quick-action-btn">
        <i data-lucide="briefcase" style="width:16px;height:16px;"></i>
        <span>Loans</span>
    </a>
    <a href="/analytics.php" class="quick-action-btn">
        <i data-lucide="pie-chart" style="width:16px;height:16px;"></i>
        <span>Analytics</span>
    </a>
    <a href="/assistance.php" class="quick-action-btn">
        <i data-lucide="headphones" style="width:16px;height:16px;"></i>
        <span>Assistance</span>
    </a>
</div>

<!-- Account Cards Container (Savings & Current Cards) -->
<div class="grid-cols-2" id="accounts-cards-container" style="margin-bottom: 24px;">
    <div class="card" style="padding: 24px;">
        <div class="empty-state">Loading accounts...</div>
    </div>
</div>

<!-- Banking Products Snapshot -->
<div class="grid-cols-3" style="margin-bottom: 24px;">
    <a href="/fixed-deposits.php" class="metric-card" style="text-decoration:none;color:inherit;display:block;">
        <div class="metric-header">
            <span class="metric-label">Fixed Deposits</span>
            <div class="metric-icon-box"><i data-lucide="piggy-bank" style="width:18px;height:18px;"></i></div>
        </div>
        <div class="metric-value" id="dash-fd-total" style="font-size:20px;">₹ 0.00</div>
    </a>
    <a href="/loans.php" class="metric-card" style="text-decoration:none;color:inherit;display:block;">
        <div class="metric-header">
            <span class="metric-label">Active Loans</span>
            <div class="metric-icon-box" style="background:var(--warning-50);color:var(--warning-700);"><i data-lucide="briefcase" style="width:18px;height:18px;"></i></div>
        </div>
        <div class="metric-value" id="dash-loan-total" style="font-size:20px;">0 Active</div>
    </a>
    <a href="/cards.php" class="metric-card" style="text-decoration:none;color:inherit;display:block;">
        <div class="metric-header">
            <span class="metric-label">Debit Cards</span>
            <div class="metric-icon-box" style="background:var(--success-50);color:var(--success-700);"><i data-lucide="credit-card" style="width:18px;height:18px;"></i></div>
        </div>
        <div class="metric-value" id="dash-cards-count" style="font-size:20px;">0 Active</div>
    </a>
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
