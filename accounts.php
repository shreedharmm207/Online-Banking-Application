<?php
// WEBANK Customer Accounts Management (INR ₹ Standard)
declare(strict_types=1);

$activeNav = 'accounts';
$pageTitle = 'Account Portfolio';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Account Portfolio Header -->
<div class="portfolio-page-header">
    <div>
        <h1 class="portfolio-page-title">Account Portfolio</h1>
        <div class="portfolio-page-meta">
            Home Branch IFSC: <strong class="mono-code"><?= BANK_IFSC ?></strong> &middot; Currency: <strong>INR (₹)</strong>
        </div>
    </div>
    <div>
        <button type="button" class="btn btn-primary" onclick="UI.openModal('apply-account-modal')">
            <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
            <span>Open New Account</span>
        </button>
    </div>
</div>

<!-- Consolidated Summary Strip -->
<div class="portfolio-summary-grid">
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Total Balance</span>
            <div class="metric-icon-box" style="background: var(--accent-50); color: var(--accent-700);">
                <i data-lucide="wallet" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value tabular-nums" id="accounts-overview-total" data-balance-value="0.00">₹ 0.00</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Savings Balance</span>
            <div class="metric-icon-box" style="background: #f0fdf4; color: #15803d;">
                <i data-lucide="piggy-bank" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value tabular-nums" id="accounts-savings-total" style="color: #15803d;">₹ 0.00</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Current Balance</span>
            <div class="metric-icon-box" style="background: #eff6ff; color: #1d4ed8;">
                <i data-lucide="briefcase" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value tabular-nums" id="accounts-current-total">₹ 0.00</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Savings Interest</span>
            <div class="metric-icon-box" style="background: #fffbeb; color: #b45309;">
                <i data-lucide="percent" style="width: 18px; height: 18px;"></i>
            </div>
        </div>
        <div class="metric-value tabular-nums" style="color: #b45309;">3.50% <span style="font-size:13px;font-weight:500;color:var(--text-secondary);">p.a.</span></div>
    </div>
</div>

<!-- Account Category Tabs -->
<div class="module-tabs" role="tablist" aria-label="Account Categories">
    <button type="button" class="module-tab-btn active" data-account-tab="all">All Accounts</button>
    <button type="button" class="module-tab-btn" data-account-tab="savings">Savings</button>
    <button type="button" class="module-tab-btn" data-account-tab="current">Current</button>
    <button type="button" class="module-tab-btn" data-account-tab="fixed_deposit">Fixed Deposits</button>
</div>

<!-- Accounts List Container -->
<div id="accounts-list-view">
    <div class="card">
        <div class="card-body">
            <div class="empty-state">Loading your accounts...</div>
        </div>
    </div>
</div>

<!-- Account Services & Limit Settings Modal -->
<div id="account-settings-modal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title" style="display: flex; align-items: center; gap: 8px;">
                <i data-lucide="sliders" style="width: 18px; height: 18px; color: var(--accent-600);"></i>
                <span>Account Services & Custom Limits</span>
            </h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('account-settings-modal')">&times;</button>
        </div>
        <form id="account-settings-form">
            <input type="hidden" id="settings-account-id" name="account_id">
            <div class="modal-body">
                <div style="background: var(--bg-subtle); padding: 12px 16px; border-radius: var(--radius-md); margin-bottom: 20px;">
                    <div style="font-size: 11.5px; color: var(--text-muted); text-transform: uppercase; font-weight: 600;">Configuring Account</div>
                    <div style="font-size: 15px; font-weight: 700; color: var(--text-primary); font-family: monospace; margin-top: 2px;" id="settings-account-num-display">
                        -
                    </div>
                </div>

                <div class="grid-cols-2">
                    <!-- Nickname -->
                    <div class="form-group">
                        <label class="form-label" for="settings-nickname-input">Account Nickname / Label</label>
                        <input type="text" id="settings-nickname-input" name="nickname" class="form-control" placeholder="e.g. Primary Salary, Emergency Reserve" maxlength="40">
                        <div class="form-hint">Give this account a personalized name for easy identification.</div>
                    </div>

                    <!-- Daily Limit -->
                    <div class="form-group">
                        <label class="form-label" for="settings-daily-limit-input">Daily Transfer Limit (₹ INR)</label>
                        <input type="number" step="1000" min="5000" max="1000000" id="settings-daily-limit-input" name="daily_limit" class="form-control" placeholder="200000">
                        <div class="form-hint">Adjust your security threshold (Min ₹5,000, Max ₹10,00,000).</div>
                    </div>
                </div>

                <!-- Customer Safety Debit Lock -->
                <div class="form-group">
                    <label class="form-label" for="settings-lock-select">Debit Transaction Security Lock</label>
                    <select id="settings-lock-select" name="is_locked" class="form-control">
                        <option value="0">Unlocked – Normal Banking & Transfers Permitted</option>
                        <option value="1">Locked – Block All Outgoing Transfers & Withdrawals</option>
                    </select>
                    <div class="form-hint">You can lock and unlock this account anytime without contacting customer service.</div>
                </div>

                <!-- Account Recent Ledger History -->
                <div style="margin-top: 24px; border-top: 1px solid var(--border-subtle); padding-top: 16px;">
                    <div style="font-size: 13.5px; font-weight: 600; color: var(--text-primary); margin-bottom: 10px;">Recent Activity on this Account</div>
                    <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                        <table class="bank-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Payee / Source</th>
                                    <th>Type</th>
                                    <th style="text-align: right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody id="settings-recent-tx-tbody">
                                <tr>
                                    <td colspan="4" class="empty-state">Loading transactions...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('account-settings-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Preferences</button>
            </div>
        </form>
    </div>
</div>

<!-- Open New Account Modal -->
<div id="apply-account-modal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title">Open a New Bank Account</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('apply-account-modal')">&times;</button>
        </div>
        <form id="apply-new-account-form">
            <div class="modal-body">
                <div style="margin-bottom: 18px; font-size: 13px; color: var(--text-secondary);">
                    Select the account product suited to your banking requirements:
                </div>

                <!-- Comparison Cards -->
                <div class="grid-cols-3" style="margin-bottom: 20px;">
                    <label style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 16px; cursor: pointer; display: block; background: var(--bg-subtle);">
                        <input type="radio" name="account_type" value="savings" checked style="margin-bottom: 8px;">
                        <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">Savings Account</div>
                        <div style="font-size: 12px; color: var(--success-700); font-weight: 600; margin: 4px 0;">3.50% Interest p.a.</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">Free RuPay/Visa Platinum Debit Card, zero maintenance for active salary accounts.</div>
                    </label>

                    <label style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 16px; cursor: pointer; display: block; background: var(--bg-subtle);">
                        <input type="radio" name="account_type" value="current" style="margin-bottom: 8px;">
                        <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">Current Account</div>
                        <div style="font-size: 12px; color: var(--accent-700); font-weight: 600; margin: 4px 0;">High Volume Commercial</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">Higher daily IMPS/RTGS limits, free personalized cheque books, multi-user reconciliation.</div>
                    </label>

                    <label style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 16px; cursor: pointer; display: block; background: var(--bg-subtle);">
                        <input type="radio" name="account_type" value="fixed_deposit" style="margin-bottom: 8px;">
                        <div style="font-weight: 700; font-size: 14px; color: var(--text-primary);">Fixed Term Deposit</div>
                        <div style="font-size: 12px; color: #b45309; font-weight: 600; margin: 4px 0;">6.80% Fixed Return</div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">Guaranteed periodic returns, auto-renewal option, premature liquidation available.</div>
                    </label>
                </div>

                <div class="grid-cols-2">
                    <div class="form-group">
                        <label class="form-label" for="apply-deposit">Initial Opening Deposit (₹ INR) <span class="required">*</span></label>
                        <input type="number" step="100" min="500" id="apply-deposit" name="initial_deposit" class="form-control" value="5000" required>
                        <div class="form-hint">Minimum initial deposit: ₹500.00</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="apply-reason">Purpose of Account</label>
                        <input type="text" id="apply-reason" name="reason" class="form-control" placeholder="e.g. Freelance consulting inflow, family savings" value="Personal Banking">
                    </div>
                </div>

                <div style="background: var(--bg-subtle); padding: 10px 14px; border-radius: var(--radius-sm); font-size: 12px; color: var(--text-muted);">
                    <i data-lucide="shield-check" style="width: 14px; height: 14px; vertical-align: middle; color: var(--accent-600);"></i>
                    New accounts are created instantly under your existing verified KYC profile (IFSC: <strong><?= BANK_IFSC ?></strong>).
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('apply-account-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Open Account Now</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/accounts.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
