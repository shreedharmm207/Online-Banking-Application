<?php
// WEBANK Customer Portal Common Footer
declare(strict_types=1);
?>
        </main>
        <footer class="app-footer">
            <div class="app-footer-brand">&copy; <?= date('Y') ?> <?= BANK_FULL_NAME ?> All rights reserved.</div>
            <div class="app-footer-meta">
                <span>IFSC: <strong class="mono-code" style="color:var(--text-secondary);"><?= BANK_IFSC ?></strong></span>
                <span>24x7 Helpline: <strong style="color:var(--text-secondary);">1800 200 1042</strong></span>
            </div>
        </footer>
    </div>
</div>

<!-- Mobile App Bottom Navigation Bar -->
<nav class="mobile-bottom-nav" aria-label="Quick Mobile Navigation">
    <a href="/dashboard.php" class="<?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">
        <i data-lucide="layout-dashboard" style="width: 19px; height: 19px;"></i>
        <span>Home</span>
    </a>
    <a href="/accounts.php" class="<?= ($activeNav ?? '') === 'accounts' ? 'active' : '' ?>">
        <i data-lucide="landmark" style="width: 19px; height: 19px;"></i>
        <span>Accounts</span>
    </a>
    <a href="/transfer.php" class="<?= ($activeNav ?? '') === 'transfer' ? 'active' : '' ?>">
        <i data-lucide="arrow-left-right" style="width: 19px; height: 19px;"></i>
        <span>Transfer</span>
    </a>
    <a href="/qr-payments.php" class="<?= ($activeNav ?? '') === 'qr' ? 'active' : '' ?>">
        <i data-lucide="qr-code" style="width: 19px; height: 19px;"></i>
        <span>QR Pay</span>
    </a>
    <button type="button" onclick="toggleMobileSidebar()">
        <i data-lucide="menu" style="width: 19px; height: 19px;"></i>
        <span>More</span>
    </button>
</nav>

<!-- Notifications Drawer / Popover -->
<div id="notifications-overlay" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title" style="display: flex; align-items: center; gap: 8px;">
                <i data-lucide="bell" style="width: 18px; height: 18px;"></i>
                <span>Notifications Center</span>
            </h3>
            <div style="display: flex; gap: 8px; align-items: center;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="markAllNotificationsRead()" style="padding: 4px 8px; font-size: 11px;">
                    Mark All Read
                </button>
                <button type="button" class="modal-close-btn" onclick="UI.closeModal('notifications-overlay')">&times;</button>
            </div>
        </div>
        <div class="modal-body" id="notifications-list-container" style="max-height: 420px; overflow-y: auto;">
            <div class="empty-state">Loading notifications...</div>
        </div>
    </div>
</div>

<!-- Quick Deposit Modal -->
<div id="deposit-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Deposit Money</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('deposit-modal')">&times;</button>
        </div>
        <form id="quick-deposit-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Destination Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="deposit-account-select" required>
                        <!-- Populated by JS -->
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Deposit Amount (₹ INR) <span class="required">*</span></label>
                    <input type="number" step="0.01" min="1.00" class="form-control" name="amount" placeholder="e.g. 5000.00" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Deposit Source / Method</label>
                    <select class="form-control" name="source">
                        <option value="UPI / IMPS Inward Clearing">Instant Inward Clearing (UPI / IMPS)</option>
                        <option value="NEFT / RTGS Inward Settlement">Inter-Bank Settlement (NEFT / RTGS)</option>
                        <option value="Branch Cash Deposit Counter">Branch Cash Deposit Counter</option>
                        <option value="Cheque Clearing / Demand Draft">Cheque Inward Clearing</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('deposit-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Process Deposit</button>
            </div>
        </form>
    </div>
</div>

<!-- Quick Withdrawal Modal -->
<div id="withdraw-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Withdraw Money</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('withdraw-modal')">&times;</button>
        </div>
        <form id="quick-withdraw-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Source Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="withdraw-account-select" required>
                        <!-- Populated by JS -->
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Withdrawal Amount (₹ INR) <span class="required">*</span></label>
                    <input type="number" step="0.01" min="1.00" class="form-control" name="amount" placeholder="e.g. 2000.00" required>
                    <div class="form-hint">Withdrawal amount must not exceed your available account balance.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Purpose / Method</label>
                    <select class="form-control" name="purpose">
                        <option value="ATM Cash Withdrawal">ATM Cash Withdrawal (WEBANK Network)</option>
                        <option value="Teller Cash Payout">Branch Counter Teller Cash Payout</option>
                        <option value="Direct Debit Settlement">Scheduled Electronic Direct Debit</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('withdraw-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Confirm Withdrawal</button>
            </div>
        </form>
    </div>
</div>

<!-- Apply For New Account Modal -->
<div id="apply-account-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Apply for a New Account</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('apply-account-modal')">&times;</button>
        </div>
        <form id="apply-account-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Desired Account Type <span class="required">*</span></label>
                    <select class="form-control" name="account_type" required>
                        <option value="savings">High-Yield Savings Account (3.50% p.a.)</option>
                        <option value="current">Current / Commercial Account (Business Clearing)</option>
                        <option value="fixed_deposit">Fixed Term Deposit Account (7.10% p.a.)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Proposed Initial Inflow Deposit (₹ INR)</label>
                    <input type="number" step="100.00" min="500.00" class="form-control" name="initial_deposit" value="5000.00">
                </div>
                <div class="form-group">
                    <label class="form-label">Purpose / Notes</label>
                    <textarea class="form-control" name="reason" rows="2" placeholder="State reason for opening this account..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('apply-account-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit Application</button>
            </div>
        </form>
    </div>
</div>

<!-- Global Core JS Modules -->
<script src="/assets/js/api.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/ui.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/pwa.js?v=<?= APP_VERSION ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        UI.initTheme();
        if (window.lucide) {
            window.lucide.createIcons();
        }
        UI.updateBalanceDisplays();
        populateGlobalModals();
        if (new URLSearchParams(window.location.search).get('welcome') === '1') {
            UI.showToast('Signed in securely to your WEBANK account.', 'success', 'Welcome, Customer');
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });

    function toggleMobileSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar) {
            const isOpen = sidebar.classList.toggle('mobile-open');
            if (backdrop) backdrop.classList.toggle('active', isOpen);
        }
    }

    function closeMobileSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (sidebar) sidebar.classList.remove('mobile-open');
        if (backdrop) backdrop.classList.remove('active');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeMobileSidebar();
    });

    async function toggleNotificationsPanel() {
        UI.openModal('notifications-overlay');
        const container = document.getElementById('notifications-list-container');
        if (!container) return;

        try {
            const res = await API.get('/api/notifications.php', { action: 'list' });
            const notifs = res.data.notifications || [];

            if (notifs.length === 0) {
                container.innerHTML = `<div class="empty-state">No notifications recorded.</div>`;
                return;
            }

            let html = '';
            notifs.forEach(n => {
                html += `
                    <div style="padding: 12px; border-bottom: 1px solid var(--border-subtle); background: ${n.is_read ? 'transparent' : '#f0f7ff'}; border-radius: var(--radius-sm); margin-bottom: 6px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <strong style="font-size: 13.5px; color: var(--text-primary);">${escapeHtml(n.title)}</strong>
                            <span style="font-size: 11px; color: var(--text-muted);">${n.time_ago}</span>
                        </div>
                        <p style="font-size: 12.5px; color: var(--text-secondary); margin-top: 4px;">${escapeHtml(n.message)}</p>
                    </div>
                `;
            });
            container.innerHTML = html;

            // Reset badge
            const badge = document.getElementById('notif-unread-badge');
            if (badge) badge.style.display = 'none';

        } catch (err) {
            container.innerHTML = `<div class="empty-state" style="color:var(--danger-600)">Failed to load notifications.</div>`;
        }
    }

    async function markAllNotificationsRead() {
        try {
            await API.post('/api/notifications.php?action=mark_read', {});
            UI.showToast('All notifications marked as read.', 'success');
            toggleNotificationsPanel();
        } catch (err) {
            UI.showToast('Failed to update notifications.', 'error');
        }
    }

    async function populateGlobalModals() {
        try {
            const accRes = await API.get('/api/accounts.php', { action: 'list' });
            const accounts = accRes.data.accounts || [];

            const depSelect = document.getElementById('deposit-account-select');
            const withSelect = document.getElementById('withdraw-account-select');

            let optHtml = '';
            accounts.forEach(a => {
                optHtml += `<option value="${a.id}">${a.account_type.toUpperCase()} (${a.masked_account_number}) - ${a.formatted_balance}</option>`;
            });

            if (depSelect && optHtml) depSelect.innerHTML = optHtml;
            if (withSelect && optHtml) withSelect.innerHTML = optHtml;
        } catch (e) {}
    }

    function confirmSignOut() {
        UI.confirmModal(
            'Sign Out Confirmation',
            'Are you sure you want to conclude your secure banking session with WEBANK?',
            async () => {
                try {
                    await API.post('/api/auth.php?action=logout');
                    window.location.href = '/login.php?logout=1';
                } catch (e) {
                    window.location.href = '/login.php';
                }
            },
            'Sign Out',
            'btn-danger'
        );
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[m]);
    }
</script>
</body>
</html>
