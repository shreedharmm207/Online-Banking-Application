<?php
// WEBANK Staff & Manager Loan Application Review Portal
declare(strict_types=1);

$activeNav = 'loans';
$pageTitle = 'Loan Applications';
$adminPageAttr = 'loans';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
    <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Loan Applications Queue</h1>
    <button type="button" class="btn btn-secondary btn-sm" onclick="loadAdminLoans()">
        <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
        <span>Refresh</span>
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Loan # & Customer</th>
                    <th>Type & Amount</th>
                    <th>EMI & Income</th>
                    <th>FOIR</th>
                    <th>Status</th>
                    <th>Applied</th>
                    <th style="text-align:right;">Decision</th>
                </tr>
            </thead>
            <tbody id="admin-loans-tbody">
                <tr><td colspan="7" class="empty-state">Loading loan queue...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Review Decision Modal -->
<div id="loan-review-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" id="lr-modal-title">Review Loan Application</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('loan-review-modal')">&times;</button>
        </div>
        <form id="loan-review-form">
            <input type="hidden" name="id" id="lr-loan-id">
            <input type="hidden" name="decision" id="lr-decision">
            <div class="modal-body">
                <p id="lr-summary" style="font-size:13.5px;color:var(--text-secondary);margin-bottom:14px;"></p>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Manager Review Notes</label>
                    <textarea class="form-control" name="review_notes" rows="3" placeholder="Credit assessment remarks or reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('loan-review-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="lr-submit-btn">Confirm Decision</button>
            </div>
        </form>
    </div>
</div>

<script>
const CAN_DECIDE_LOANS = <?= in_array($currentUser['role'], ['manager', 'admin'], true) ? 'true' : 'false' ?>;

document.addEventListener('DOMContentLoaded', () => {
    loadAdminLoans();
    document.getElementById('loan-review-form').addEventListener('submit', submitLoanDecision);
});

async function loadAdminLoans() {
    const tbody = document.getElementById('admin-loans-tbody');
    try {
        const res = await API.get('/api/loans.php', { action: 'admin_list' });
        const list = res.data.loans || [];
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-state">No loan applications in the queue.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(l => {
            const badge = l.status === 'approved' ? 'badge-success' : (l.status === 'pending' ? 'badge-warning' : (l.status === 'rejected' ? 'badge-danger' : 'badge-neutral'));
            const foirColor = l.foir_pct > 50 ? 'var(--danger-700)' : 'var(--success-700)';
            const actions = (l.status === 'pending' && CAN_DECIDE_LOANS)
                ? `<button type="button" class="btn btn-primary btn-sm" onclick="openLoanReview(${l.id}, 'approve', '${l.loan_number}', '${l.formatted_amount}')">Approve & Disburse</button>
                   <button type="button" class="btn btn-danger btn-sm" onclick="openLoanReview(${l.id}, 'reject', '${l.loan_number}', '${l.formatted_amount}')">Reject</button>`
                : (l.status === 'pending' ? '<span style="font-size:12px;color:var(--text-muted);">Manager Only</span>' : '-');
            return `
                <tr>
                    <td>
                        <div style="font-family:monospace;font-weight:600;">${l.loan_number}</div>
                        <div style="font-size:12.5px;">${escapeHtml(l.customer_name)}</div>
                        <div style="font-size:11px;color:var(--text-muted);font-family:monospace;">PAN: ${escapeHtml(l.pan)}</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">${l.loan_type} &middot; ${l.formatted_amount}</div>
                        <div style="font-size:11.5px;color:var(--text-muted);">${l.tenure_months}M @ ${l.interest_rate}%</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">EMI: ${l.formatted_emi}</div>
                        <div style="font-size:11.5px;color:var(--text-muted);">Income: ${l.formatted_income}/mo</div>
                    </td>
                    <td><strong style="color:${foirColor};">${l.foir_pct}%</strong></td>
                    <td><span class="badge ${badge}">${l.status}</span></td>
                    <td>${l.applied_date}</td>
                    <td style="text-align:right;white-space:nowrap;">${actions}</td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Failed to load loans.</td></tr>';
    }
}

function openLoanReview(id, decision, loanNum, amtText) {
    document.getElementById('lr-loan-id').value = id;
    document.getElementById('lr-decision').value = decision;
    const isApprove = decision === 'approve';
    document.getElementById('lr-modal-title').textContent = isApprove ? 'Approve & Disburse Loan' : 'Reject Loan Application';
    document.getElementById('lr-summary').textContent = isApprove
        ? `Approving ${loanNum} will immediately credit ${amtText} into the customer's linked WEBANK account.`
        : `Reject loan application ${loanNum} for ${amtText}.`;
    const btn = document.getElementById('lr-submit-btn');
    btn.className = isApprove ? 'btn btn-primary' : 'btn btn-danger';
    btn.textContent = isApprove ? 'Approve & Disburse' : 'Reject Application';
    UI.openModal('loan-review-modal');
}

async function submitLoanDecision(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('lr-submit-btn');
    UI.setBtnLoading(btn, true, 'Processing...');
    try {
        const res = await API.postForm('/api/loans.php?action=admin_review', form);
        UI.showToast(res.message, 'success');
        UI.closeModal('loan-review-modal');
        form.reset();
        loadAdminLoans();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[m]));
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
