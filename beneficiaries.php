<?php
// SDBANK Beneficiary Management Page
declare(strict_types=1);

$activeNav = 'beneficiaries';
$pageTitle = 'Beneficiary Directory';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Beneficiaries</h1>
    </div>
    <div>
        <button type="button" class="btn btn-primary" onclick="UI.openModal('add-beneficiary-modal')">
            <i data-lucide="plus" style="width: 16px; height: 16px;"></i>
            <span>Add Beneficiary</span>
        </button>
    </div>
</div>

<!-- Search Toolbar -->
<div class="toolbar-bar">
    <div style="width: 100%; max-width: 380px;">
        <div class="input-with-icon">
            <i data-lucide="search" class="input-icon" style="width: 16px; height: 16px;"></i>
            <input type="text" id="beneficiary-search-input" class="form-control" placeholder="Search by name, nickname, or account number...">
        </div>
    </div>
</div>

<!-- Beneficiaries List Container -->
<div id="beneficiaries-list-container">
    <div class="empty-state">Loading saved beneficiaries...</div>
</div>

<!-- Add Beneficiary Modal -->
<div id="add-beneficiary-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Register New Beneficiary</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('add-beneficiary-modal')">&times;</button>
        </div>
        <form id="add-beneficiary-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="ben-name">Beneficiary Full Name <span class="required">*</span></label>
                    <input type="text" id="ben-name" name="beneficiary_name" class="form-control" placeholder="e.g. Michael Ross" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ben-nickname">Contact Nickname</label>
                    <input type="text" id="ben-nickname" name="nickname" class="form-control" placeholder="e.g. Mike Business Partner">
                </div>
                <div class="form-group">
                    <label class="form-label" for="ben-acc">Account Number <span class="required">*</span></label>
                    <input type="text" id="ben-acc" name="account_number" class="form-control" placeholder="e.g. 100100774302" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ben-ifsc">Beneficiary IFSC Code <span class="required">*</span></label>
                    <input type="text" id="ben-ifsc" name="ifsc_code" class="form-control" value="SDBK0001042" placeholder="e.g. SDBK0001042" required style="font-family: monospace; text-transform: uppercase;">
                    <div class="form-hint">Use SDBK0001042 for internal SDBANK transfers or valid branch IFSC for other commercial banks.</div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ben-bank">Financial Institution / Bank</label>
                    <input type="text" id="ben-bank" name="bank_name" class="form-control" value="SDBANK">
                </div>
                <div class="grid-cols-2">
                    <div class="form-group">
                        <label class="form-label" for="ben-email">Email (Optional)</label>
                        <input type="email" id="ben-email" name="email" class="form-control" placeholder="payee@example.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="ben-limit">Daily Transfer Limit (₹ INR) <span class="required">*</span></label>
                        <input type="number" step="1000" min="1000" max="1000000" id="ben-limit" name="daily_limit" class="form-control" value="200000.00" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('add-beneficiary-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Beneficiary</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/beneficiaries.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
