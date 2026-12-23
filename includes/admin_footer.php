<?php
// WEBANK Enterprise Staff & Admin Portal Footer
declare(strict_types=1);
?>
        </main>
        <footer class="app-footer">
            <div class="app-footer-brand">&copy; <?= date('Y') ?> <?= BANK_FULL_NAME ?> All rights reserved.</div>
            <div class="app-footer-meta">
                <span>Operations Portal</span>
                <span>IFSC: <strong class="mono-code" style="color:var(--text-secondary);"><?= BANK_IFSC ?></strong></span>
            </div>
        </footer>
    </div>
</div>

<!-- Customer Dossier Modal -->
<div id="customer-dossier-modal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title">Customer Details</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('customer-dossier-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="grid-cols-2" style="margin-bottom: 20px;">
                <div>
                    <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Personal Information</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;" id="dossier-name">-</div>
                    <div style="font-size: 13px; color: var(--text-secondary); margin-top: 2px;" id="dossier-email">-</div>
                    <div style="font-size: 13px; color: var(--text-secondary);" id="dossier-phone">-</div>
                    <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 6px;">Permanent Account Number (PAN): <strong id="dossier-nid" style="font-family: monospace;">-</strong></div>
                    <div style="font-size: 12.5px; color: var(--text-muted);">DOB: <span id="dossier-dob">-</span></div>
                </div>
                <div>
                    <div style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Account Status</div>
                    <div style="margin-top: 6px;"><span class="badge badge-success" id="dossier-status">-</span></div>
                    <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 8px;">Registered: <span id="dossier-registered">-</span></div>
                    <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 4px;">Address: <div id="dossier-address" style="color: var(--text-primary); font-weight: 500;">-</div></div>
                </div>
            </div>

            <div style="border-top: 1px solid var(--border-subtle); padding-top: 16px;">
                <div style="font-size: 13.5px; font-weight: 600; margin-bottom: 12px;">Active Bank Accounts</div>
                <div id="dossier-accounts-list">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="UI.closeModal('customer-dossier-modal')">Close</button>
        </div>
    </div>
</div>

<!-- Transaction Inspection Modal -->
<div id="admin-tx-inspect-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Transaction Details</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('admin-tx-inspect-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="receipt-rows">
                <div class="receipt-row">
                    <span class="receipt-row-label">Reference ID:</span>
                    <strong class="receipt-row-val" id="admin-inspect-ref" style="font-family: monospace;">-</strong>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Timestamp:</span>
                    <span class="receipt-row-val" id="admin-inspect-date">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Account Holder:</span>
                    <span class="receipt-row-val" id="admin-inspect-holder">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Counterparty:</span>
                    <span class="receipt-row-val" id="admin-inspect-counterparty">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Type & Direction:</span>
                    <span class="receipt-row-val" id="admin-inspect-type">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Transaction Amount:</span>
                    <strong class="receipt-row-val" id="admin-inspect-amount" style="font-size: 16px;">-</strong>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Balance After:</span>
                    <span class="receipt-row-val" id="admin-inspect-balance">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Description:</span>
                    <span class="receipt-row-val" id="admin-inspect-desc">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Settlement Status:</span>
                    <span class="receipt-row-val" id="admin-inspect-status">-</span>
                </div>
                <div class="receipt-row">
                    <span class="receipt-row-label">Risk Flagged:</span>
                    <span class="receipt-row-val" id="admin-inspect-flag" style="color: var(--danger-600); font-weight: 600;">-</span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="UI.closeModal('admin-tx-inspect-modal')">Close</button>
        </div>
    </div>
</div>

<!-- Global Core JS Modules -->
<script src="/assets/js/api.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/ui.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/pwa.js?v=<?= APP_VERSION ?>"></script>
<script src="/assets/js/admin.js?v=<?= APP_VERSION ?>"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        UI.initTheme();
        if (window.lucide) {
            window.lucide.createIcons();
        }
        if (new URLSearchParams(window.location.search).get('welcome') === '1') {
            UI.showToast('Signed in securely to WEBANK Operations.', 'success', 'Welcome, <?= $currentUser['role'] === 'admin' ? 'Administrator' : ucfirst(htmlspecialchars($currentUser['role'])) ?>');
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });

    function toggleAdminSidebar() {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        if (sidebar) {
            const isOpen = sidebar.classList.toggle('mobile-open');
            if (backdrop) backdrop.classList.toggle('active', isOpen);
        }
    }

    function closeAdminSidebar() {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-sidebar-backdrop');
        if (sidebar) sidebar.classList.remove('mobile-open');
        if (backdrop) backdrop.classList.remove('active');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAdminSidebar();
    });

    function confirmAdminSignOut() {
        UI.confirmModal(
            'Staff Sign Out',
            'Are you sure you want to terminate your authorized staff session?',
            async () => {
                try {
                    await API.post('/api/auth.php?action=logout');
                    window.location.href = '/login.php?logout=1';
                } catch (e) {
                    window.location.href = '/login.php';
                }
            },
            'Terminate Session',
            'btn-danger'
        );
    }
</script>
</body>
</html>
