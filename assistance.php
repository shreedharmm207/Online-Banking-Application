<?php
// WEBANK Banking Assistance & Support Center
declare(strict_types=1);

$activeNav = 'assistance';
$pageTitle = 'Banking Assistance';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Banking Assistance</h1>
    <button type="button" class="btn btn-primary btn-sm" onclick="UI.openModal('new-ticket-modal')">
        <i data-lucide="plus" style="width:15px;height:15px;"></i>
        <span>Raise Support Ticket</span>
    </button>
</div>

<div class="grid-cols-2" style="margin-bottom: 24px;">
    <!-- Instant Account Helpdesk -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <h3 class="card-title"><i data-lucide="message-square" style="width:17px;height:17px;"></i> Instant Banking Assistant</h3>
        </div>
        <div class="card-body">
            <div class="assistant-chat-box" id="assistant-chat">
                <div class="chat-msg bot">
                    Hello <?= htmlspecialchars($currentUser['first_name']) ?>. Ask me about your balances, recent transactions, IFSC/UPI details, Fixed Deposits, Loans, or Debit Cards.
                </div>
            </div>

            <div class="chip-row">
                <button type="button" class="assist-chip" onclick="askAssistant('What is my account balance?')">Check balance</button>
                <button type="button" class="assist-chip" onclick="askAssistant('Show my recent transactions')">Recent transactions</button>
                <button type="button" class="assist-chip" onclick="askAssistant('What is my IFSC and UPI ID?')">IFSC & UPI ID</button>
                <button type="button" class="assist-chip" onclick="askAssistant('Check my FD details')">Fixed Deposits</button>
                <button type="button" class="assist-chip" onclick="askAssistant('Check my loan status')">Loans & EMIs</button>
                <button type="button" class="assist-chip" onclick="askAssistant('How do I freeze my debit card?')">Card Help</button>
                <button type="button" class="assist-chip" onclick="askAssistant('What are the transfer limits?')">Transfer limits</button>
            </div>

            <form id="assistant-form" style="display:flex;gap:8px;">
                <input type="text" class="form-control" id="assistant-input" placeholder="Type your banking question..." required>
                <button type="submit" class="btn btn-primary">Send</button>
            </form>
        </div>
    </div>

    <!-- Branch Contact & FAQs -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <h3 class="card-title"><i data-lucide="phone-call" style="width:17px;height:17px;"></i> Helpline & Frequently Asked</h3>
        </div>
        <div class="card-body">
            <div style="background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:var(--radius-md);padding:14px 16px;margin-bottom:16px;display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;">
                <div><div style="color:var(--text-muted);font-size:11.5px;">24x7 Customer Care</div><strong style="font-family:monospace;">1800 200 1042</strong></div>
                <div><div style="color:var(--text-muted);font-size:11.5px;">Support Email</div><strong>support@webank.com</strong></div>
                <div><div style="color:var(--text-muted);font-size:11.5px;">Home Branch IFSC</div><strong style="font-family:monospace;"><?= BANK_IFSC ?></strong></div>
                <div><div style="color:var(--text-muted);font-size:11.5px;">Branch Hours</div><strong>Mon–Sat, 9:30 AM – 4:30 PM</strong></div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                    <span>How do I temporarily freeze a misplaced Debit Card?</span><span>+</span>
                </button>
                <div class="faq-a">Open <strong>Debit Cards</strong> from the sidebar and click <strong>Freeze Card</strong>. This immediately pauses online, gateway, and POS transactions until you unfreeze it.</div>
            </div>
            <div class="faq-item">
                <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                    <span>What are the limits for IMPS, NEFT, RTGS, and QR payments?</span><span>+</span>
                </button>
                <div class="faq-a">IMPS supports instant 24x7 transfers up to ₹ 5,00,000 per transaction. NEFT has zero fees with batch settlement. RTGS is for ₹ 2,00,000 and above. QR/UPI supports up to ₹ 1,00,000 per payment.</div>
            </div>
            <div class="faq-item">
                <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                    <span>How is premature Fixed Deposit closure calculated?</span><span>+</span>
                </button>
                <div class="faq-a">Deposits closed before 7 days earn nil interest. Deposits closed after 7 days are settled with applicable interest minus a 1.00% premature rate adjustment, credited directly to your linked account.</div>
            </div>
            <div class="faq-item">
                <button type="button" class="faq-q" onclick="this.parentElement.classList.toggle('open')">
                    <span>How long does Loan approval take?</span><span>+</span>
                </button>
                <div class="faq-a">Submitted loan applications enter the Branch Manager's review queue immediately. Once approved, the full sanctioned amount is disbursed directly into your linked WEBANK account.</div>
            </div>
        </div>
    </div>
</div>

<!-- My Support Tickets -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">My Support Tickets</h3>
    </div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Ticket #</th>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody id="my-tickets-tbody">
                <tr><td colspan="7" class="empty-state">Loading support tickets...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Ticket Modal -->
<div id="new-ticket-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Raise a Support Ticket</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('new-ticket-modal')">&times;</button>
        </div>
        <form id="new-ticket-form">
            <div class="modal-body">
                <div class="grid-cols-2" style="gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <select class="form-control" name="category">
                            <option value="account">Account</option>
                            <option value="transaction">Transaction Dispute</option>
                            <option value="cards">Debit Cards</option>
                            <option value="loans">Loans</option>
                            <option value="fd">Fixed Deposits</option>
                            <option value="qr_upi">QR / UPI</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Priority</label>
                        <select class="form-control" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject <span class="required">*</span></label>
                    <input type="text" class="form-control" name="subject" placeholder="Brief summary of your request" required>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Message <span class="required">*</span></label>
                    <textarea class="form-control" name="message" rows="4" placeholder="Describe the issue or reference number..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('new-ticket-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Ticket</button>
            </div>
        </form>
    </div>
</div>

<!-- View Ticket Thread Modal -->
<div id="ticket-thread-modal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title" id="thread-title">Ticket Conversation</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('ticket-thread-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="thread-messages" style="display:flex;flex-direction:column;gap:10px;max-height:320px;overflow-y:auto;margin-bottom:16px;padding:8px;background:var(--bg-page);border-radius:var(--radius-md);border:1px solid var(--border-subtle);"></div>
            <form id="reply-ticket-form">
                <input type="hidden" name="ticket_id" id="reply-ticket-id">
                <div class="form-group" style="margin-bottom:10px;">
                    <textarea class="form-control" name="message" rows="2" placeholder="Write a reply..." required></textarea>
                </div>
                <div style="text-align:right;">
                    <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadMyTickets();
    document.getElementById('assistant-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const inp = document.getElementById('assistant-input');
        const q = inp.value.trim();
        if (!q) return;
        inp.value = '';
        askAssistant(q);
    });
    document.getElementById('new-ticket-form').addEventListener('submit', createSupportTicket);
    document.getElementById('reply-ticket-form').addEventListener('submit', sendTicketReply);
});

async function askAssistant(question) {
    const box = document.getElementById('assistant-chat');
    box.insertAdjacentHTML('beforeend', `<div class="chat-msg user">${escapeHtml(question)}</div>`);
    box.scrollTop = box.scrollHeight;

    try {
        const res = await API.post('/api/assistance.php?action=ask', { question });
        const linkHtml = res.data.link ? `<div style="margin-top:8px;"><a href="${res.data.link}" style="color:var(--accent-700);font-weight:600;text-decoration:none;">${escapeHtml(res.data.link_label)} &rarr;</a></div>` : '';
        const formatted = escapeHtml(res.data.reply).replace(/\n/g, '<br>');
        box.insertAdjacentHTML('beforeend', `<div class="chat-msg bot">${formatted}${linkHtml}</div>`);
    } catch (err) {
        box.insertAdjacentHTML('beforeend', `<div class="chat-msg bot" style="color:var(--danger-700);">Unable to retrieve answer right now. Please try again.</div>`);
    }
    box.scrollTop = box.scrollHeight;
}

async function loadMyTickets() {
    const tbody = document.getElementById('my-tickets-tbody');
    try {
        const res = await API.get('/api/assistance.php', { action: 'tickets' });
        const list = res.data.tickets || [];
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-state">No support tickets raised yet.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(t => {
            const stBadge = t.status === 'resolved' || t.status === 'closed' ? 'badge-success' : (t.status === 'in_progress' ? 'badge-accent' : 'badge-warning');
            return `
                <tr>
                    <td style="font-family:monospace;font-weight:600;">${t.ticket_number}</td>
                    <td>${escapeHtml(t.subject)} <span style="font-size:11.5px;color:var(--text-muted);">(${t.message_count})</span></td>
                    <td style="text-transform:capitalize;">${t.category.replace('_', ' ')}</td>
                    <td style="text-transform:capitalize;">${t.priority}</td>
                    <td><span class="badge ${stBadge}">${t.status.replace('_', ' ')}</span></td>
                    <td>${t.updated_at}</td>
                    <td style="text-align:right;"><button type="button" class="btn btn-secondary btn-sm" onclick="openTicketThread(${t.id}, '${t.ticket_number}')">View</button></td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Failed to load tickets.</td></tr>';
    }
}

async function createSupportTicket(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Submitting...');
    try {
        const res = await API.postForm('/api/assistance.php?action=create_ticket', form);
        UI.showToast(res.message, 'success');
        UI.closeModal('new-ticket-modal');
        form.reset();
        loadMyTickets();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

async function openTicketThread(id, ticketNum) {
    document.getElementById('reply-ticket-id').value = id;
    document.getElementById('thread-title').textContent = `Ticket ${ticketNum}`;
    UI.openModal('ticket-thread-modal');
    await loadThreadMessages(id);
}

async function loadThreadMessages(id) {
    const el = document.getElementById('thread-messages');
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
        el.innerHTML = '<div class="empty-state">Failed to load messages.</div>';
    }
}

async function sendTicketReply(e) {
    e.preventDefault();
    const form = e.target;
    const tid = document.getElementById('reply-ticket-id').value;
    try {
        await API.postForm('/api/assistance.php?action=reply_ticket', form);
        form.reset();
        document.getElementById('reply-ticket-id').value = tid;
        await loadThreadMessages(tid);
        loadMyTickets();
        UI.showToast('Reply sent.', 'success');
    } catch (err) {
        UI.showToast(err.message, 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
