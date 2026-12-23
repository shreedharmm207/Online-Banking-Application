<?php
// WEBANK Fixed Deposit Management
declare(strict_types=1);

$activeNav = 'fd';
$pageTitle = 'Fixed Deposits';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Fixed Deposits</h1>
    <button type="button" class="btn btn-primary btn-sm" onclick="UI.openModal('book-fd-modal')">
        <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
        <span>Open New FD</span>
    </button>
</div>

<!-- Summary Metrics -->
<div class="grid-cols-3" style="margin-bottom: 22px;">
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Active Deposits</span>
            <div class="metric-icon-box"><i data-lucide="piggy-bank" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="fd-stat-count">0</div>
    </div>
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Total Principal Invested</span>
            <div class="metric-icon-box"><i data-lucide="indian-rupee" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="fd-stat-principal" data-balance-value="0">₹ 0.00</div>
    </div>
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Expected Maturity Interest</span>
            <div class="metric-icon-box" style="background: var(--success-50); color: var(--success-700);"><i data-lucide="trending-up" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="fd-stat-interest" style="color: var(--success-700);">₹ 0.00</div>
    </div>
</div>

<!-- FD Calculator & Rate Card -->
<div class="grid-cols-2" style="margin-bottom: 24px;">
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">FD Maturity Calculator</h3></div>
        <div class="card-body">
            <div class="grid-cols-2" style="gap: 12px;">
                <div class="form-group">
                    <label class="form-label">Principal (₹)</label>
                    <input type="number" class="form-control" id="calc-fd-amt" value="100000" min="1000" oninput="calcFdPreview()">
                </div>
                <div class="form-group">
                    <label class="form-label">Tenure</label>
                    <select class="form-control" id="calc-fd-tenure" onchange="calcFdPreview()">
                        <option value="3">3 Months (4.50%)</option>
                        <option value="6">6 Months (5.50%)</option>
                        <option value="12" selected>1 Year (7.10%)</option>
                        <option value="24">2 Years (7.10%)</option>
                        <option value="36">3 Years (7.25%)</option>
                        <option value="60">5 Years (7.00%)</option>
                    </select>
                </div>
            </div>
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-secondary);margin-bottom:16px;cursor:pointer;">
                <input type="checkbox" id="calc-fd-senior" onchange="calcFdPreview()">
                <span>Senior Citizen (+0.50% p.a.)</span>
            </label>
            <div style="background: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <div><div style="font-size:11.5px;color:var(--text-muted);">Applicable Rate</div><strong id="calc-fd-rate">7.10% p.a.</strong></div>
                <div><div style="font-size:11.5px;color:var(--text-muted);">Interest Earned</div><strong id="calc-fd-int" style="color:var(--success-700);">₹ 0.00</strong></div>
                <div><div style="font-size:11.5px;color:var(--text-muted);">Maturity Value</div><strong id="calc-fd-mat" style="font-size:17px;color:var(--primary-900);">₹ 0.00</strong></div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Current FD Interest Rates</h3></div>
        <div class="table-responsive">
            <table class="bank-table">
                <thead><tr><th>Tenure</th><th>Regular Rate</th><th>Senior Citizen</th></tr></thead>
                <tbody>
                    <tr><td>3 Months – 5 Months</td><td>4.50% p.a.</td><td>5.00% p.a.</td></tr>
                    <tr><td>6 Months – 11 Months</td><td>5.50%–6.25% p.a.</td><td>6.00%–6.75% p.a.</td></tr>
                    <tr><td>1 Year – 2 Years</td><td><strong>7.10% p.a.</strong></td><td>7.60% p.a.</td></tr>
                    <tr><td>3 Years</td><td><strong>7.25% p.a.</strong></td><td>7.75% p.a.</td></tr>
                    <tr><td>5 Years (Tax Saver)</td><td>7.00% p.a.</td><td>7.50% p.a.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- My Fixed Deposits Table -->
<div class="card">
    <div class="card-header"><h3 class="card-title">My Fixed Deposits</h3></div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>FD Number</th>
                    <th>Principal & Rate</th>
                    <th>Maturity</th>
                    <th>Progress</th>
                    <th>Auto-Renew</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody id="fd-list-tbody">
                <tr><td colspan="7" class="empty-state">Loading fixed deposits...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Book FD Modal -->
<div id="book-fd-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Open Fixed Deposit</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('book-fd-modal')">&times;</button>
        </div>
        <form id="book-fd-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Funding Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="fd-funding-account" required></select>
                </div>
                <div class="grid-cols-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Principal Amount (₹) <span class="required">*</span></label>
                        <input type="number" step="100" min="1000" class="form-control" name="principal_amount" id="book-fd-amt" value="25000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tenure <span class="required">*</span></label>
                        <select class="form-control" name="tenure_months" required>
                            <option value="3">3 Months (4.50%)</option>
                            <option value="6">6 Months (5.50%)</option>
                            <option value="12" selected>12 Months (7.10%)</option>
                            <option value="24">24 Months (7.10%)</option>
                            <option value="36">36 Months (7.25%)</option>
                            <option value="60">60 Months (7.00%)</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Interest Payout</label>
                    <select class="form-control" name="payout_type">
                        <option value="cumulative">Cumulative (Pay on Maturity)</option>
                        <option value="monthly">Monthly Interest Payout</option>
                    </select>
                </div>
                <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:13px;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" name="auto_renew" value="1" checked> Auto-renew on maturity
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" name="is_senior_citizen" value="1"> Senior citizen rate (+0.50%)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('book-fd-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Book Fixed Deposit</button>
            </div>
        </form>
    </div>
</div>

<!-- FD Certificate Modal -->
<div id="fd-cert-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Fixed Deposit Receipt</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('fd-cert-modal')">&times;</button>
        </div>
        <div class="modal-body" id="fd-cert-body"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="window.print()">Print Receipt</button>
            <button type="button" class="btn btn-primary" onclick="UI.closeModal('fd-cert-modal')">Close</button>
        </div>
    </div>
</div>

<script>
let fdListCache = [];

document.addEventListener('DOMContentLoaded', () => {
    calcFdPreview();
    loadFdAccounts();
    loadFds();
    document.getElementById('book-fd-form').addEventListener('submit', createFd);
});

function getFdRate(months, senior) {
    let base = 7.00;
    if (months < 3) base = 4.50;
    else if (months < 6) base = 5.50;
    else if (months < 12) base = 6.25;
    else if (months <= 24) base = 7.10;
    else if (months <= 36) base = 7.25;
    return senior ? +(base + 0.5).toFixed(2) : base;
}

function calcFdPreview() {
    const p = parseFloat(document.getElementById('calc-fd-amt').value || '0');
    const m = parseInt(document.getElementById('calc-fd-tenure').value || '12', 10);
    const sen = document.getElementById('calc-fd-senior').checked;
    const rate = getFdRate(m, sen);
    const years = m / 12;
    const mat = p * Math.pow(1 + (rate / 100) / 4, 4 * years);
    document.getElementById('calc-fd-rate').textContent = `${rate.toFixed(2)}% p.a.`;
    document.getElementById('calc-fd-int').textContent = UI.formatCurrency(Math.max(0, mat - p));
    document.getElementById('calc-fd-mat').textContent = UI.formatCurrency(mat);
}

async function loadFdAccounts() {
    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        const accs = (res.data.accounts || []).filter(a => a.status === 'active' && a.account_type !== 'fixed_deposit');
        document.getElementById('fd-funding-account').innerHTML = accs.map(a => `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number}) - ${a.formatted_balance}</option>`).join('');
    } catch (e) {}
}

async function loadFds() {
    const tbody = document.getElementById('fd-list-tbody');
    try {
        const res = await API.get('/api/fixed-deposits.php', { action: 'list' });
        const s = res.data.summary;
        document.getElementById('fd-stat-count').textContent = s.active_count;
        const pEl = document.getElementById('fd-stat-principal');
        pEl.setAttribute('data-balance-value', s.total_invested);
        pEl.textContent = s.formatted_total_invested;
        document.getElementById('fd-stat-interest').textContent = s.formatted_total_interest;

        fdListCache = res.data.fixed_deposits || [];
        if (!fdListCache.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-state">No fixed deposits yet. Click Open New FD to start earning up to 7.25% p.a.</td></tr>';
            return;
        }
        tbody.innerHTML = fdListCache.map((f, idx) => {
            const active = f.status === 'active';
            const badge = active ? 'badge-success' : (f.status === 'matured' ? 'badge-accent' : 'badge-neutral');
            return `
                <tr>
                    <td>
                        <div style="font-family:monospace;font-weight:600;">${f.fd_number}</div>
                        <div style="font-size:11.5px;color:var(--text-muted);">A/C ${f.funding_account_masked}</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">${f.formatted_principal}</div>
                        <div style="font-size:12px;color:var(--text-muted);">${f.interest_rate.toFixed(2)}% p.a. &middot; ${f.tenure_months}M</div>
                    </td>
                    <td>
                        <div style="font-weight:600;color:var(--success-700);">${f.status === 'closed' && f.formatted_payout ? f.formatted_payout : f.formatted_maturity}</div>
                        <div style="font-size:11.5px;color:var(--text-muted);">${f.maturity_date}</div>
                    </td>
                    <td style="min-width:110px;">
                        <div class="progress-track"><div class="progress-fill" style="width:${f.progress_pct}%;"></div></div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:3px;">${f.progress_pct}% elapsed</div>
                    </td>
                    <td>
                        <label class="switch">
                            <input type="checkbox" ${f.auto_renew ? 'checked' : ''} ${active ? '' : 'disabled'} onchange="toggleFdRenew(${f.id}, this.checked)">
                            <span class="switch-slider"></span>
                        </label>
                    </td>
                    <td><span class="badge ${badge}">${f.status}</span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="viewFdCert(${idx})">Receipt</button>
                        ${active ? `<button type="button" class="btn btn-danger btn-sm" onclick="confirmCloseFd(${f.id}, '${f.fd_number}')">Close</button>` : ''}
                    </td>
                </tr>
            `;
        }).join('');
        UI.updateBalanceDisplays();
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Failed to load deposits.</td></tr>';
    }
}

async function createFd(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Booking FD...');
    try {
        const res = await API.postForm('/api/fixed-deposits.php?action=create', form);
        UI.showToast(`FD ${res.data.fd_number} booked successfully. Maturity: ${res.data.maturity_amount}`, 'success');
        UI.closeModal('book-fd-modal');
        loadFdAccounts();
        loadFds();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

async function toggleFdRenew(id, enabled) {
    try {
        await API.post('/api/fixed-deposits.php?action=toggle_autorenew', { id, auto_renew: enabled ? 1 : 0 });
        UI.showToast('Auto-renewal preference updated.', 'success');
    } catch (err) {
        UI.showToast(err.message, 'error');
        loadFds();
    }
}

function confirmCloseFd(id, fdNum) {
    UI.confirmModal(
        'Close Fixed Deposit',
        `Close ${fdNum} and credit principal plus applicable net interest to your linked account? (Premature closures after 7 days carry a 1% rate adjustment.)`,
        async () => {
            try {
                const res = await API.post('/api/fixed-deposits.php?action=close', { id });
                UI.showToast(`${res.data.fd_number} closed. ${res.data.payout_amount} credited.`, 'success');
                loadFdAccounts();
                loadFds();
            } catch (err) {
                UI.showToast(err.message, 'error');
            }
        },
        'Close FD & Credit',
        'btn-danger'
    );
}

function viewFdCert(idx) {
    const f = fdListCache[idx];
    if (!f) return;
    document.getElementById('fd-cert-body').innerHTML = `
        <div style="text-align:center;border-bottom:1px solid var(--border-subtle);padding-bottom:14px;margin-bottom:14px;">
            <div style="font-size:12px;font-weight:700;letter-spacing:0.6px;color:var(--primary-900);">WEBANK TERM DEPOSIT ADVICE</div>
            <div style="font-family:monospace;font-size:15px;font-weight:700;margin-top:4px;">${f.fd_number}</div>
        </div>
        <div class="receipt-rows">
            <div class="receipt-row"><span class="receipt-row-label">Principal Amount</span><strong class="receipt-row-val">${f.formatted_principal}</strong></div>
            <div class="receipt-row"><span class="receipt-row-label">Interest Rate</span><span class="receipt-row-val">${f.interest_rate.toFixed(2)}% p.a.</span></div>
            <div class="receipt-row"><span class="receipt-row-label">Tenure</span><span class="receipt-row-val">${f.tenure_months} Months (${f.payout_type})</span></div>
            <div class="receipt-row"><span class="receipt-row-label">Start Date</span><span class="receipt-row-val">${f.start_date}</span></div>
            <div class="receipt-row"><span class="receipt-row-label">Maturity Date</span><span class="receipt-row-val">${f.maturity_date}</span></div>
            <div class="receipt-row"><span class="receipt-row-label">Projected Maturity</span><strong class="receipt-row-val" style="color:var(--success-700);">${f.formatted_maturity}</strong></div>
            <div class="receipt-row"><span class="receipt-row-label">Status</span><span class="receipt-row-val">${f.status.toUpperCase()}</span></div>
        </div>
    `;
    UI.openModal('fd-cert-modal');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
