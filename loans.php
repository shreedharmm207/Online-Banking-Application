<?php
// WEBANK Loans & EMI Management
declare(strict_types=1);

$activeNav = 'loans';
$pageTitle = 'Loans';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Loans & EMI</h1>
    <button type="button" class="btn btn-primary btn-sm" onclick="UI.openModal('apply-loan-modal')">
        <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
        <span>Apply for Loan</span>
    </button>
</div>

<!-- Metrics -->
<div class="grid-cols-3" style="margin-bottom: 22px;">
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Active Loans</span><div class="metric-icon-box"><i data-lucide="briefcase" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="loan-stat-active">0</div>
    </div>
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Pending Applications</span><div class="metric-icon-box" style="background:var(--warning-50);color:var(--warning-700);"><i data-lucide="clock" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="loan-stat-pending">0</div>
    </div>
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Total Outstanding Balance</span><div class="metric-icon-box" style="background:var(--danger-50);color:var(--danger-700);"><i data-lucide="indian-rupee" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="loan-stat-outstanding">₹ 0.00</div>
    </div>
</div>

<!-- EMI Calculator & Loan Products -->
<div class="grid-cols-3" style="margin-bottom: 24px;">
    <div class="card" style="grid-column: span 2; margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">EMI Calculator</h3></div>
        <div class="card-body">
            <div class="grid-cols-3" style="gap: 14px; margin-bottom: 16px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Loan Type</label>
                    <select class="form-control" id="emi-type" onchange="syncEmiRate()">
                        <option value="10.75">Personal (10.75%)</option>
                        <option value="8.50">Home (8.50%)</option>
                        <option value="9.20">Vehicle (9.20%)</option>
                        <option value="8.90">Education (8.90%)</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Loan Amount (₹)</label>
                    <input type="number" class="form-control" id="emi-amount" value="500000" min="10000" step="10000" oninput="computeEmi()">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Tenure (Months)</label>
                    <input type="number" class="form-control" id="emi-tenure" value="36" min="6" max="240" oninput="computeEmi()">
                </div>
            </div>
            <div class="grid-cols-3" style="gap: 12px;">
                <div style="background:var(--bg-subtle);padding:14px;border-radius:var(--radius-md);border:1px solid var(--border-subtle);">
                    <div style="font-size:11.5px;color:var(--text-muted);">Monthly EMI</div>
                    <div style="font-size:20px;font-weight:800;color:var(--primary-900);margin-top:2px;" id="emi-monthly">₹ 0.00</div>
                </div>
                <div style="background:var(--bg-subtle);padding:14px;border-radius:var(--radius-md);border:1px solid var(--border-subtle);">
                    <div style="font-size:11.5px;color:var(--text-muted);">Total Interest</div>
                    <div style="font-size:20px;font-weight:700;color:var(--warning-700);margin-top:2px;" id="emi-interest">₹ 0.00</div>
                </div>
                <div style="background:var(--bg-subtle);padding:14px;border-radius:var(--radius-md);border:1px solid var(--border-subtle);">
                    <div style="font-size:11.5px;color:var(--text-muted);">Total Payable</div>
                    <div style="font-size:20px;font-weight:700;color:var(--text-primary);margin-top:2px;" id="emi-total">₹ 0.00</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Principal vs Interest</h3></div>
        <div class="card-body" style="display:flex;align-items:center;justify-content:center;height:185px;">
            <canvas id="emiDoughnutChart"></canvas>
        </div>
    </div>
</div>

<!-- My Loans Table -->
<div class="card">
    <div class="card-header"><h3 class="card-title">My Loan Applications & Accounts</h3></div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Loan # & Type</th>
                    <th>Sanctioned</th>
                    <th>Monthly EMI</th>
                    <th>Outstanding</th>
                    <th>Next Due</th>
                    <th>Status</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody id="loans-list-tbody">
                <tr><td colspan="7" class="empty-state">Loading loans...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Repayments -->
<div class="card">
    <div class="card-header"><h3 class="card-title">EMI Repayment History</h3></div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Loan #</th>
                    <th>Installment</th>
                    <th>Reference</th>
                    <th>Principal / Interest</th>
                    <th>Date</th>
                    <th style="text-align:right;">Amount Paid</th>
                </tr>
            </thead>
            <tbody id="loan-repay-tbody">
                <tr><td colspan="6" class="empty-state">No EMI repayments recorded yet.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Apply Loan Modal -->
<div id="apply-loan-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Apply for a Loan</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('apply-loan-modal')">&times;</button>
        </div>
        <form id="apply-loan-form">
            <div class="modal-body">
                <div class="grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Loan Type <span class="required">*</span></label>
                        <select class="form-control" name="loan_type" required>
                            <option value="personal">Personal Loan (10.75% p.a.)</option>
                            <option value="home">Home Loan (8.50% p.a.)</option>
                            <option value="vehicle">Vehicle Loan (9.20% p.a.)</option>
                            <option value="education">Education Loan (8.90% p.a.)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Disbursement Account <span class="required">*</span></label>
                        <select class="form-control" name="account_id" id="loan-account-select" required></select>
                    </div>
                </div>
                <div class="grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Requested Amount (₹) <span class="required">*</span></label>
                        <input type="number" step="1000" min="10000" class="form-control" name="amount" placeholder="e.g. 250000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tenure (Months) <span class="required">*</span></label>
                        <input type="number" min="6" max="240" class="form-control" name="tenure_months" value="24" required>
                    </div>
                </div>
                <div class="grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Monthly Income (₹) <span class="required">*</span></label>
                        <input type="number" step="500" min="5000" class="form-control" name="monthly_income" placeholder="e.g. 75000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Employment Type</label>
                        <select class="form-control" name="employment_type">
                            <option value="Salaried">Salaried</option>
                            <option value="Self-Employed">Self-Employed</option>
                            <option value="Business Owner">Business Owner</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Purpose of Loan</label>
                    <textarea class="form-control" name="purpose" rows="2" placeholder="Briefly describe loan purpose..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('apply-loan-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Application</button>
            </div>
        </form>
    </div>
</div>

<script>
let emiChart = null;
let loanAccounts = [];

document.addEventListener('DOMContentLoaded', () => {
    computeEmi();
    loadLoanAccounts();
    loadLoans();
    document.getElementById('apply-loan-form').addEventListener('submit', applyLoan);
});

function syncEmiRate() { computeEmi(); }

function computeEmi() {
    const p = Math.max(0, parseFloat(document.getElementById('emi-amount').value || '0'));
    const rate = parseFloat(document.getElementById('emi-type').value || '10.75');
    const n = Math.max(1, parseInt(document.getElementById('emi-tenure').value || '12', 10));
    const r = rate / 12 / 100;
    const emi = r > 0 ? p * r * Math.pow(1 + r, n) / (Math.pow(1 + r, n) - 1) : p / n;
    const total = emi * n;
    const interest = Math.max(0, total - p);

    document.getElementById('emi-monthly').textContent = UI.formatCurrency(emi);
    document.getElementById('emi-interest').textContent = UI.formatCurrency(interest);
    document.getElementById('emi-total').textContent = UI.formatCurrency(total);

    const ctx = document.getElementById('emiDoughnutChart');
    if (ctx && window.Chart) {
        if (emiChart) emiChart.destroy();
        emiChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Principal', 'Interest'],
                datasets: [{
                    data: [Math.round(p), Math.round(interest)],
                    backgroundColor: ['#0a192f', '#3b82f6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { family: 'Inter', size: 11 } } } }
            }
        });
    }
}

async function loadLoanAccounts() {
    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        loanAccounts = (res.data.accounts || []).filter(a => a.status === 'active' && a.account_type !== 'fixed_deposit');
        document.getElementById('loan-account-select').innerHTML = loanAccounts.map(a => `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number}) - ${a.formatted_balance}</option>`).join('');
    } catch (e) {}
}

async function loadLoans() {
    const tbody = document.getElementById('loans-list-tbody');
    const rtbody = document.getElementById('loan-repay-tbody');
    try {
        const res = await API.get('/api/loans.php', { action: 'list' });
        const s = res.data.summary;
        document.getElementById('loan-stat-active').textContent = s.active_count;
        document.getElementById('loan-stat-pending').textContent = s.pending_count;
        document.getElementById('loan-stat-outstanding').textContent = s.formatted_outstanding;

        const loans = res.data.loans || [];
        if (!loans.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-state">No loan applications found.</td></tr>';
        } else {
            tbody.innerHTML = loans.map(l => {
                const badge = l.status === 'approved' ? 'badge-success' : (l.status === 'pending' ? 'badge-warning' : (l.status === 'rejected' ? 'badge-danger' : 'badge-neutral'));
                return `
                    <tr>
                        <td>
                            <div style="font-family:monospace;font-weight:600;">${l.loan_number}</div>
                            <div style="font-size:12px;color:var(--text-muted);text-transform:capitalize;">${l.loan_type} Loan &middot; ${l.interest_rate}%</div>
                        </td>
                        <td>
                            <div style="font-weight:600;">${l.formatted_amount}</div>
                            <div style="font-size:11.5px;color:var(--text-muted);">${l.tenure_months} Months</div>
                        </td>
                        <td style="font-weight:600;">${l.formatted_emi}</td>
                        <td>${l.status === 'approved' ? l.formatted_outstanding : (l.status === 'closed' ? '₹ 0.00' : '-')}</td>
                        <td>${l.status === 'approved' ? l.next_due_date : '-'}</td>
                        <td>
                            <span class="badge ${badge}">${l.status}</span>
                            ${l.review_notes ? `<div style="font-size:11px;color:var(--text-muted);margin-top:3px;">${escapeHtml(l.review_notes)}</div>` : ''}
                        </td>
                        <td style="text-align:right;">
                            ${l.status === 'approved' ? `<button type="button" class="btn btn-primary btn-sm" onclick="confirmPayEmi(${l.id}, ${l.account_id}, '${l.loan_number}', '${l.formatted_emi}')">Pay EMI</button>` : '-'}
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const reps = res.data.repayments || [];
        if (!reps.length) {
            rtbody.innerHTML = '<tr><td colspan="6" class="empty-state">No EMI repayments recorded yet.</td></tr>';
        } else {
            rtbody.innerHTML = reps.map(r => `
                <tr>
                    <td style="font-family:monospace;font-weight:600;">${r.loan_number}</td>
                    <td>#${r.installment_number}</td>
                    <td style="font-family:monospace;font-size:12px;">${r.reference_id}</td>
                    <td style="font-size:12px;color:var(--text-secondary);">P: ${r.formatted_principal} / I: ${r.formatted_interest}</td>
                    <td>${r.paid_date}</td>
                    <td style="text-align:right;font-weight:600;font-family:monospace;">${r.formatted_amount}</td>
                </tr>
            `).join('');
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Failed to load loans.</td></tr>';
    }
}

async function applyLoan(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Submitting...');
    try {
        const res = await API.postForm('/api/loans.php?action=apply', form);
        UI.showToast(`Loan ${res.data.loan_number} submitted. Estimated EMI: ${res.data.formatted_emi}`, 'success');
        UI.closeModal('apply-loan-modal');
        form.reset();
        loadLoans();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function confirmPayEmi(loanId, accountId, loanNum, emiText) {
    UI.confirmModal(
        'Confirm EMI Payment',
        `Pay monthly installment of ${emiText} for loan ${loanNum} from your linked account?`,
        async () => {
            try {
                const res = await API.post('/api/loans.php?action=pay_emi', { loan_id: loanId, account_id: accountId });
                UI.showToast(`${res.message} Ref: ${res.data.reference_id}`, 'success');
                loadLoanAccounts();
                loadLoans();
            } catch (err) {
                UI.showToast(err.message, 'error');
            }
        },
        'Pay EMI',
        'btn-primary'
    );
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
