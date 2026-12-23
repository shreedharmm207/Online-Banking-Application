/**
 * WEBANK Customer Accounts Management Controller (INR ₹ Standard)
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
            <div class="card">
                <div class="card-body empty-state">
                    <div class="empty-state-title">No Accounts Found in this Category</div>
                    <p class="empty-state-text">You can open a new savings, current, or fixed deposit account online.</p>
                    <button type="button" class="btn btn-primary" onclick="UI.openModal('apply-account-modal')">Open New Account</button>
                </div>
            </div>
        `;
        return;
    }

    let html = '';
    filtered.forEach(acc => {
        const isLocked = acc.is_locked;
        const accentColor = acc.account_type === 'savings' ? 'var(--accent-700)' : (acc.account_type === 'current' ? 'var(--primary-900)' : '#b45309');
        const statusBadge = isLocked
            ? '<span class="badge badge-warning">Debit Locked</span>'
            : (acc.status === 'active' ? '<span class="badge badge-success">Active</span>' : `<span class="badge badge-neutral">${escapeHtml(acc.status)}</span>`);

        const typeLabel = acc.account_type === 'savings'
            ? 'Savings Account &middot; 3.50% p.a.'
            : (acc.account_type === 'current' ? 'Current Account' : 'Fixed Deposit');
        const typeBadge = `<span class="badge ${acc.account_type === 'savings' ? 'badge-accent' : 'badge-neutral'}">${typeLabel}</span>`;
        const securityIcon = isLocked ? 'lock' : 'shield-check';
        const securityColor = isLocked ? 'var(--warning-700)' : 'var(--success-700)';
        const securityText = isLocked ? 'Locked by Customer' : 'Unlocked & Active';
        const upiBlock = acc.upi_id
            ? `
                <div class="acct-meta-cell">
                    <span class="acct-meta-label">UPI ID</span>
                    <div class="acct-meta-val">
                        <span class="mono-code" style="word-break: break-all;">${escapeHtml(acc.upi_id)}</span>
                        <button type="button" class="acct-icon-btn" title="Copy UPI ID" aria-label="Copy UPI ID" onclick="UI.copyToClipboard('${escapeHtml(acc.upi_id)}', 'UPI ID')">
                            <i data-lucide="copy" style="width: 14px; height: 14px;"></i>
                        </button>
                    </div>
                </div>
            `
            : '';

        html += `
            <article class="acct-portfolio-card" style="--acct-accent: ${accentColor};">
                <div class="acct-card-top">
                    <div class="acct-identity">
                        <div class="acct-title-row">
                            <h3 class="acct-title">${escapeHtml(acc.display_name)}</h3>
                            ${statusBadge}
                            ${typeBadge}
                        </div>
                        <div class="acct-branch">${escapeHtml(acc.branch_name)} &middot; WEBANK Retail Banking</div>
                    </div>

                    <div class="acct-balance-block">
                        <div class="acct-balance-label">Available Balance</div>
                        <div class="acct-balance-value tabular-nums" data-balance-value="${acc.balance}">
                            ${UI.formatCurrency(acc.balance)}
                        </div>
                        <div class="acct-limit-note">Daily Transfer Limit: <strong class="tabular-nums">${UI.formatCurrency(acc.daily_limit)}</strong></div>
                    </div>
                </div>

                <div class="acct-meta-grid">
                    <div class="acct-meta-cell">
                        <span class="acct-meta-label">Account Number</span>
                        <div class="acct-meta-val">
                            <strong class="mono-code" id="disp-acc-${acc.id}">${acc.masked_account_number}</strong>
                            <button type="button" class="acct-icon-btn" title="Copy Account Number" aria-label="Copy Account Number" onclick="UI.copyToClipboard('${acc.account_number}', 'Account Number')">
                                <i data-lucide="copy" style="width: 14px; height: 14px;"></i>
                            </button>
                            <button type="button" class="acct-icon-btn" title="Show or Hide Account Number" aria-label="Toggle Account Mask" onclick="toggleAccMask(${acc.id}, '${acc.account_number}', '${acc.masked_account_number}')">
                                <i data-lucide="eye" style="width: 14px; height: 14px;"></i>
                            </button>
                        </div>
                    </div>

                    <div class="acct-meta-cell">
                        <span class="acct-meta-label">IFSC Code</span>
                        <div class="acct-meta-val">
                            <strong class="mono-code">${escapeHtml(acc.ifsc_code)}</strong>
                            <button type="button" class="acct-icon-btn" title="Copy IFSC Code" aria-label="Copy IFSC Code" onclick="UI.copyToClipboard('${acc.ifsc_code}', 'IFSC Code')">
                                <i data-lucide="copy" style="width: 14px; height: 14px;"></i>
                            </button>
                        </div>
                    </div>

                    ${upiBlock}

                    <div class="acct-meta-cell">
                        <span class="acct-meta-label">Opened On</span>
                        <div class="acct-meta-val"><strong>${acc.formatted_date}</strong></div>
                    </div>

                    <div class="acct-meta-cell">
                        <span class="acct-meta-label">Debit Security</span>
                        <div class="acct-meta-val" style="color: ${securityColor}; font-weight: 600;">
                            <i data-lucide="${securityIcon}" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
                            <span>${securityText}</span>
                        </div>
                    </div>
                </div>

                <div class="acct-actions-bar">
                    <div class="acct-primary-actions">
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

                    <button type="button" class="btn btn-secondary btn-sm acct-settings-btn" onclick="openAccountSettings(${acc.id})">
                        <i data-lucide="sliders" style="width: 14px; height: 14px;"></i>
                        <span>Services & Limits</span>
                    </button>
                </div>
            </article>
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
