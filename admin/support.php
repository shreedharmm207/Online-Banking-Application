<?php
// WEBANK Staff Support Tickets Queue
declare(strict_types=1);

$activeNav = 'support';
$pageTitle = 'Support Tickets';
$adminPageAttr = 'support';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 24px;">
    <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Customer Support Tickets</h1>
    <button type="button" class="btn btn-secondary btn-sm" onclick="loadSupportQueue()">
        <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
        <span>Refresh</span>
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Customer</th>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody id="admin-support-tbody">
                <tr><td colspan="8" class="empty-state">Loading support tickets...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Staff Reply Modal -->
<div id="staff-ticket-modal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title" id="st-modal-title">Ticket Details</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('staff-ticket-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="st-messages" style="display:flex;flex-direction:column;gap:10px;max-height:300px;overflow-y:auto;margin-bottom:16px;padding:10px;background:var(--bg-page);border:1px solid var(--border-subtle);border-radius:var(--radius-md);"></div>
            <form id="staff-reply-form">
                <input type="hidden" name="ticket_id" id="st-ticket-id">
                <div class="form-group">
                    <label class="form-label">Update Ticket Status</label>
                    <select class="form-control" name="status" id="st-status-select" style="max-width:220px;">
                        <option value="open">Open</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="form-label">Staff Response <span class="required">*</span></label>
                    <textarea class="form-control" name="message" rows="3" placeholder="Write your response to the customer..." required></textarea>
                </div>
                <div style="text-align:right;">
                    <button type="submit" class="btn btn-primary btn-sm">Send Response</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadSupportQueue();
    document.getElementById('staff-reply-form').addEventListener('submit', sendStaffReply);
});

async function loadSupportQueue() {
    const tbody = document.getElementById('admin-support-tbody');
    try {
        const res = await API.get('/api/assistance.php', { action: 'tickets' });
        const list = res.data.tickets || [];
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="empty-state">No support tickets found.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(t => {
            const stBadge = t.status === 'resolved' || t.status === 'closed' ? 'badge-success' : (t.status === 'in_progress' ? 'badge-accent' : 'badge-warning');
            const prBadge = t.priority === 'high' ? 'badge-danger' : 'badge-neutral';
            return `
                <tr>
                    <td style="font-family:monospace;font-weight:600;">${t.ticket_number}</td>
                    <td><div>${escapeHtml(t.customer_name)}</div><div style="font-size:11.5px;color:var(--text-muted);">${escapeHtml(t.customer_email)}</div></td>
                    <td>${escapeHtml(t.subject)} (${t.message_count})</td>
                    <td style="text-transform:capitalize;">${t.category.replace('_', ' ')}</td>
                    <td><span class="badge ${prBadge}">${t.priority}</span></td>
                    <td><span class="badge ${stBadge}">${t.status.replace('_', ' ')}</span></td>
                    <td>${t.updated_at}</td>
                    <td style="text-align:right;"><button type="button" class="btn btn-secondary btn-sm" onclick="openStaffTicket(${t.id}, '${t.ticket_number}', '${t.status}')">Respond</button></td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty-state">Failed to load support queue.</td></tr>';
    }
}

async function openStaffTicket(id, num, status) {
    document.getElementById('st-ticket-id').value = id;
    document.getElementById('st-status-select').value = status;
    document.getElementById('st-modal-title').textContent = `Ticket ${num}`;
    UI.openModal('staff-ticket-modal');
    await loadStaffMessages(id);
}

async function loadStaffMessages(id) {
    const el = document.getElementById('st-messages');
    try {
        const res = await API.get('/api/assistance.php', { action: 'ticket_messages', id });
        el.innerHTML = (res.data.messages || []).map(m => {
            const isStaff = m.sender_role !== 'user';
            return `
                <div style="padding:10px 12px;border-radius:6px;background:${isStaff ? '#eff6ff' : '#ffffff'};border:1px solid ${isStaff ? '#bfdbfe' : 'var(--border-subtle)'};">
                    <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--text-muted);margin-bottom:4px;">
                        <strong style="color:var(--text-primary);">${escapeHtml(m.sender_name)} (${escapeHtml(m.sender_role)})</strong>
                        <span>${m.created_at}</span>
                    </div>
                    <div style="font-size:13.5px;">${escapeHtml(m.message)}</div>
                </div>
            `;
        }).join('');
        el.scrollTop = el.scrollHeight;
    } catch (e) {
        el.innerHTML = '<div class="empty-state">Failed to load thread.</div>';
    }
}

async function sendStaffReply(e) {
    e.preventDefault();
    const form = e.target;
    const tid = document.getElementById('st-ticket-id').value;
    try {
        await API.postForm('/api/assistance.php?action=reply_ticket', form);
        UI.showToast('Response sent to customer.', 'success');
        form.querySelector('textarea').value = '';
        await loadStaffMessages(tid);
        loadSupportQueue();
    } catch (err) {
        UI.showToast(err.message, 'error');
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[m]));
}
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
