/**
 * SDBANK Customer Accounts Management Controller (INR ₹ Standard)
 */

let allAccountsData = [];
let currentCategoryFilter = 'all';

document.addEventListener('DOMContentLoaded', () => {
    loadCustomerAccounts();
    setupAccountsEvents();
});

async function loadCustomerAccounts() {
    const container = document.getElementById('accounts-list-view');
    if (!container) return;

    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        const { accounts, total_balance, total_savings, total_current } = res.data;
        allAccountsData = accounts || [];

        // Update Top Summaries
        setText('accounts-overview-total', UI.formatCurrency(total_balance));
        setText('accounts-savings-total', UI.formatCurrency(total_savings));
        setText('accounts-current-total', UI.formatCurrency(total_current));

        renderAccountsList();
    } catch (err) {
        container.innerHTML = `<div class="empty-state" style="color:var(--danger-600)">Failed to load accounts: ${escapeHtml(err.message)}</div>`;
    }
}

function renderAccountsList() {
    const container = document.getElementById('accounts-list-view');
    if (!container) return;

    const filtered = allAccountsData.filter(a => {
        if (currentCategoryFilter === 'all') return true;
        if (currentCategoryFilter === 'savings') return a.account_type === 'savings';
        if (currentCategoryFilter === 'current') return a.account_type === 'current';
        if (currentCategoryFilter === 'fixed_deposit') return a.account_type === 'fixed_deposit';
        return true;
    });

    if (filtered.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-title">No Accounts Found in this Category</div>
                <p class="empty-state-text">You can open a new account anytime with instant online verification.</p>
                <button type="button" class="btn btn-primary" onclick="UI.openModal('apply-account-modal')">Open an Account</button>
            </div>
        `;
        return;
    }

    let html = '';
    filtered.forEach(acc => {
        const isLocked = acc.is_locked;
        const statusBadge = isLocked 
            ? '<span class="badge badge-warning" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">Locked for Debits</span>'
            : (acc.status === 'active' ? '<span class="badge badge-success">Active</span>' : `<span class="badge badge-neutral">${acc.status}</span>`);

        const typeBadge = acc.account_type === 'savings'
            ? '<span class="badge badge-accent" style="font-size:11px;">Savings (3.5% p.a.)</span>'
            : (acc.account_type === 'current' ? '<span class="badge badge-neutral" style="font-size:11px;">Current Account</span>' : '<span class="badge badge-neutral">Fixed Deposit</span>');

        html += `
            <div class="card" style="margin-bottom: 20px; border-left: 4px solid ${acc.account_type === 'savings' ? 'var(--accent-600)' : 'var(--primary-900)'};">
                <div class="card-body">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 16px;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <h3 style="font-size: 17px; font-weight: 700; color: var(--text-primary); margin: 0;">
                                    ${escapeHtml(acc.display_name)}
                                </h3>
                                ${statusBadge}
                                ${typeBadge}
                            </div>
                            <div style="font-size: 12.5px; color: var(--text-muted);">
                                ${escapeHtml(acc.branch_name)} • SDBANK Retail Banking
                            </div>
                        </div>

                        <!-- Balances -->
                        <div style="text-align: right;">
                            <div style="font-size: 11.5px; text-transform: uppercase; color: var(--text-muted); font-weight: 600; letter-spacing: 0.5px;">Available Balance</div>
                            <div class="account-val" data-balance-value="${acc.balance}" style="font-size: 26px; font-weight: 800; color: var(--primary-900); letter-spacing: -0.5px; margin: 2px 0;">
                                ${UI.formatCurrency(acc.balance)}
                            </div>
                            <div style="font-size: 12px; color: var(--text-secondary);">
                                Daily Limit: <strong style="font-family: monospace;">${UI.formatCurrency(acc.daily_limit)}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Account Info Bar with Copy Utilities -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; background: var(--bg-subtle); padding: 12px 16px; border-radius: var(--radius-md); margin-bottom: 16px; font-size: 13px;">
                        <div>
                            <span style="color: var(--text-muted); display: block; font-size: 11.5px;">Account Number</span>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                <strong style="font-family: monospace; font-size: 14px;" id="disp-acc-${acc.id}">${acc.masked_account_number}</strong>
                                <button type="button" class="btn btn-secondary btn-sm" style="padding: 2px 6px; height: auto;" title="Copy Account Number" onclick="UI.copyToClipboard('${acc.account_number}', 'Account Number')">
                                    <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" style="padding: 2px 6px; height: auto;" title="Toggle Mask" onclick="toggleAccMask(${acc.id}, '${acc.account_number}', '${acc.masked_account_number}')">
                                    <i data-lucide="eye" style="width: 12px; height: 12px;"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <span style="color: var(--text-muted); display: block; font-size: 11.5px;">IFSC Code</span>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                <strong style="font-family: monospace; font-size: 14px;">${escapeHtml(acc.ifsc_code)}</strong>
                                <button type="button" class="btn btn-secondary btn-sm" style="padding: 2px 6px; height: auto;" title="Copy IFSC" onclick="UI.copyToClipboard('${acc.ifsc_code}', 'IFSC Code')">
                                    <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <span style="color: var(--text-muted); display: block; font-size: 11.5px;">Account Open Date</span>
                            <div style="font-weight: 500; margin-top: 2px;">${acc.formatted_date}</div>
                        </div>

                        <div>
                            <span style="color: var(--text-muted); display: block; font-size: 11.5px;">Debit Security Status</span>
                            <div style="font-weight: 600; margin-top: 2px; color: ${isLocked ? 'var(--warning-700)' : 'var(--success-700)'};">
                                ${isLocked ? '🔒 Locked by Customer' : '✓ Unlocked & Active'}
                            </div>
                        </div>
                    </div>

                    <!-- Direct Account Action Pills -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; border-top: 1px solid var(--border-subtle); padding-top: 14px;">
                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                            <a href="/transfer.php?account_id=${acc.id}" class="btn btn-primary btn-sm">
                                <i data-lucide="send" style="width: 14px; height: 14px;"></i>
                                <span>Transfer</span>
                            </a>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openDepositForAccount(${acc.id})">
                                <i data-lucide="plus-circle" style="width: 14px; height: 14px;"></i>
                                <span>Add Money</span>
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openWithdrawForAccount(${acc.id})">
                                <i data-lucide="minus-circle" style="width: 14px; height: 14px;"></i>
                                <span>Withdraw</span>
                            </button>
                            <a href="/statement.php?account_id=${acc.id}" class="btn btn-secondary btn-sm">
                                <i data-lucide="file-text" style="width: 14px; height: 14px;"></i>
                                <span>Statement</span>
                            </a>
                        </div>

                        <div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="openAccountSettings(${acc.id})">
                                <i data-lucide="sliders" style="width: 14px; height: 14px;"></i>
                                <span>Services & Limits</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    UI.updateBalanceDisplays();
    if (window.lucide) window.lucide.createIcons();
}

function toggleAccMask(id, full, masked) {
    const el = document.getElementById(`disp-acc-${id}`);
    if (!el) return;
    if (el.textContent === masked) {
        el.textContent = full;
    } else {
        el.textContent = masked;
    }
}

function setupAccountsEvents() {
    // Category Tabs Filter
    document.querySelectorAll('[data-account-tab]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('[data-account-tab]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentCategoryFilter = btn.getAttribute('data-account-tab');
            renderAccountsList();
        });
    });

    // Account Settings Modal Form Submission
    const settingsForm = document.getElementById('account-settings-form');
    if (settingsForm) {
        settingsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = settingsForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Updating Settings...');

            try {
                const res = await API.postForm('/api/accounts.php?action=update_settings', settingsForm);
                UI.showToast(res.message, 'success');
                UI.closeModal('account-settings-modal');
                loadCustomerAccounts();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Apply for New Account Form
    const applyForm = document.getElementById('apply-new-account-form');
    if (applyForm) {
        applyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = applyForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Submitting Application...');

            try {
                const res = await API.postForm('/api/accounts.php?action=apply', applyForm);
                UI.showToast(res.message, 'success');
                UI.closeModal('apply-account-modal');
                applyForm.reset();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }
}

function openDepositForAccount(accId) {
    const select = document.getElementById('deposit-account-select');
    if (select) select.value = accId;
    UI.openModal('deposit-modal');
}

function openWithdrawForAccount(accId) {
    const select = document.getElementById('withdraw-account-select');
    if (select) select.value = accId;
    UI.openModal('withdraw-modal');
}

async function openAccountSettings(accId) {
    try {
        const res = await API.get('/api/accounts.php', { action: 'details', id: accId });
        const { account, recent_transactions } = res.data;

        document.getElementById('settings-account-id').value = account.id;
        document.getElementById('settings-account-num-display').textContent = `${account.account_number} (${account.ifsc_code})`;
        document.getElementById('settings-nickname-input').value = account.nickname || '';
        document.getElementById('settings-daily-limit-input').value = account.daily_limit || 200000;
        document.getElementById('settings-lock-select').value = account.is_locked ? '1' : '0';

        // Render in-modal recent transactions list
        const txTbody = document.getElementById('settings-recent-tx-tbody');
        if (txTbody) {
            if (recent_transactions.length === 0) {
                txTbody.innerHTML = `<tr><td colspan="4" class="empty-state" style="padding:16px;">No recent transactions for this account.</td></tr>`;
            } else {
                let html = '';
                recent_transactions.forEach(t => {
                    html += `
                        <tr>
                            <td style="font-size:12px;">${t.formatted_date}</td>
                            <td style="font-size:12.5px; font-weight:500;">${escapeHtml(t.counterparty_name)}</td>
                            <td style="font-size:12px;"><span class="badge badge-neutral">${t.type}</span></td>
                            <td style="text-align:right; font-family:monospace; font-size:12.5px; font-weight:600; color:${t.direction === 'credit' ? 'var(--success-600)' : 'var(--danger-600)'}">
                                ${t.formatted_amount}
                            </td>
                        </tr>
                    `;
                });
                txTbody.innerHTML = html;
            }
        }

        UI.openModal('account-settings-modal');
    } catch (err) {
        UI.showToast('Unable to open account settings: ' + err.message, 'error');
    }
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
