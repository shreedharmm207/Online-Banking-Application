<?php
// WEBANK Debit Card Management
declare(strict_types=1);

$activeNav = 'cards';
$pageTitle = 'Debit Cards';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Debit Cards</h1>
    <button type="button" class="btn btn-secondary btn-sm" onclick="UI.openModal('issue-card-modal')">
        <i data-lucide="plus" style="width: 15px; height: 15px;"></i>
        <span>Issue New Card</span>
    </button>
</div>

<div id="cards-container">
    <div class="card"><div class="card-body empty-state">Loading your debit cards...</div></div>
</div>

<!-- Reveal Card Details Modal (Password Verified) -->
<div id="reveal-card-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Verify Password to View Card</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('reveal-card-modal')">&times;</button>
        </div>
        <form id="reveal-card-form">
            <input type="hidden" name="card_id" id="reveal-card-id">
            <div class="modal-body">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Account Login Password <span class="required">*</span></label>
                    <input type="password" class="form-control" name="password" placeholder="Enter your WEBANK password" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('reveal-card-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Verify & Reveal</button>
            </div>
        </form>
    </div>
</div>

<!-- Set Card PIN Modal -->
<div id="pin-card-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Set / Reset Debit Card PIN</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('pin-card-modal')">&times;</button>
        </div>
        <form id="pin-card-form">
            <input type="hidden" name="card_id" id="pin-card-id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">New 4-Digit PIN <span class="required">*</span></label>
                    <input type="password" class="form-control" name="new_pin" maxlength="4" pattern="\d{4}" placeholder="••••" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Confirm 4-Digit PIN <span class="required">*</span></label>
                    <input type="password" class="form-control" name="confirm_pin" maxlength="4" pattern="\d{4}" placeholder="••••" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('pin-card-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update PIN</button>
            </div>
        </form>
    </div>
</div>

<!-- Issue New Card Modal -->
<div id="issue-card-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Issue Virtual Debit Card</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('issue-card-modal')">&times;</button>
        </div>
        <form id="issue-card-form">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Linked Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="issue-card-account" required></select>
                    <div class="form-hint">Available for accounts without an active/frozen card.</div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Card Network</label>
                    <select class="form-control" name="card_network">
                        <option value="RuPay">RuPay Platinum</option>
                        <option value="Visa">Visa Platinum</option>
                        <option value="Mastercard">Mastercard Platinum</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('issue-card-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Issue Card</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadCards();
    loadCardAccounts();
    document.getElementById('reveal-card-form').addEventListener('submit', revealCardDetails);
    document.getElementById('pin-card-form').addEventListener('submit', saveCardPin);
    document.getElementById('issue-card-form').addEventListener('submit', issueNewCard);
});

async function loadCardAccounts() {
    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        const accs = (res.data.accounts || []).filter(a => a.status === 'active' && a.account_type !== 'fixed_deposit');
        document.getElementById('issue-card-account').innerHTML = accs.map(a => `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number})</option>`).join('');
    } catch (e) {}
}

async function loadCards() {
    const container = document.getElementById('cards-container');
    try {
        const res = await API.get('/api/cards.php', { action: 'list' });
        const cards = res.data.cards || [];
        if (!cards.length) {
            container.innerHTML = '<div class="card"><div class="card-body empty-state">No debit cards issued yet. Click Issue New Card above.</div></div>';
            return;
        }

        container.innerHTML = cards.map(c => {
            const isBlocked = c.status === 'blocked';
            const isFrozen = c.status === 'frozen';
            const badgeCls = c.status === 'active' ? 'badge-success' : (isFrozen ? 'badge-warning' : 'badge-danger');
            return `
                <div class="card" style="margin-bottom: 24px;">
                    <div class="card-body">
                        <div class="grid-cols-2" style="align-items: start;">
                            <!-- Physical Card Preview -->
                            <div>
                                <div class="debit-card-visual ${c.status}">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-weight:700;letter-spacing:0.6px;font-size:15px;">WEBANK</span>
                                        <span style="font-size:12px;font-weight:600;color:#93c5fd;">${c.card_network.toUpperCase()} ${c.card_tier.toUpperCase()}</span>
                                    </div>
                                    <div class="debit-card-chip"></div>
                                    <div class="debit-card-number" id="card-num-disp-${c.id}">${c.masked_number}</div>
                                    <div class="debit-card-bottom">
                                        <div><span>Card Holder</span><strong>${escapeHtml(c.card_holder_name)}</strong></div>
                                        <div><span>Expires</span><strong>${c.expiry}</strong></div>
                                        <div><span>CVV</span><strong id="card-cvv-disp-${c.id}">•••</strong></div>
                                    </div>
                                </div>

                                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;align-items:center;">
                                    <span class="badge ${badgeCls}" style="text-transform:uppercase;">${c.status}</span>
                                    <span style="font-size:12.5px;color:var(--text-muted);">${c.account_type} A/C ${c.account_number_masked}</span>
                                </div>

                                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
                                    ${!isBlocked ? `
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="openRevealModal(${c.id})">Reveal Number & CVV</button>
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="openPinModal(${c.id})">Reset PIN</button>
                                        <button type="button" class="btn ${isFrozen ? 'btn-primary' : 'btn-secondary'} btn-sm" onclick="updateCardControl(${c.id}, 'status', '${isFrozen ? 'active' : 'frozen'}')">
                                            ${isFrozen ? 'Unfreeze Card' : 'Freeze Card'}
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmBlockCard(${c.id})">Block Permanently</button>
                                    ` : '<span style="font-size:12.5px;color:var(--danger-700);">This card is permanently deactivated. You may issue a replacement.</span>'}
                                </div>
                            </div>

                            <!-- Security & Limit Controls -->
                            <div>
                                <div style="font-size:14px;font-weight:600;color:var(--text-primary);margin-bottom:8px;">Card Security Controls</div>
                                <div class="toggle-row">
                                    <div>
                                        <div style="font-weight:500;font-size:13.5px;">Online & E-Commerce Payments</div>
                                        <div style="font-size:12px;color:var(--text-muted);">Enforced during payment gateway checkout</div>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" ${c.is_online_enabled ? 'checked' : ''} ${isBlocked ? 'disabled' : ''} onchange="updateCardControl(${c.id}, 'is_online_enabled', this.checked ? 1 : 0)">
                                        <span class="switch-slider"></span>
                                    </label>
                                </div>
                                <div class="toggle-row">
                                    <div>
                                        <div style="font-weight:500;font-size:13.5px;">International Usage</div>
                                        <div style="font-size:12px;color:var(--text-muted);">Overseas POS & foreign currency transactions</div>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" ${c.is_international_enabled ? 'checked' : ''} ${isBlocked ? 'disabled' : ''} onchange="updateCardControl(${c.id}, 'is_international_enabled', this.checked ? 1 : 0)">
                                        <span class="switch-slider"></span>
                                    </label>
                                </div>
                                <div class="toggle-row">
                                    <div>
                                        <div style="font-weight:500;font-size:13.5px;">Contactless / Tap & Pay (NFC)</div>
                                        <div style="font-size:12px;color:var(--text-muted);">Instant tap payments up to ₹ 5,000</div>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" ${c.is_contactless_enabled ? 'checked' : ''} ${isBlocked ? 'disabled' : ''} onchange="updateCardControl(${c.id}, 'is_contactless_enabled', this.checked ? 1 : 0)">
                                        <span class="switch-slider"></span>
                                    </label>
                                </div>

                                <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--border-subtle);">
                                    <label class="form-label">Daily Spending Limit (₹)</label>
                                    <div style="display:flex;gap:10px;">
                                        <input type="number" class="form-control" id="card-limit-input-${c.id}" value="${c.daily_limit}" min="1000" max="500000" step="1000" ${isBlocked ? 'disabled' : ''}>
                                        <button type="button" class="btn btn-primary" ${isBlocked ? 'disabled' : ''} onclick="saveCardLimit(${c.id})">Save</button>
                                    </div>
                                    <div class="form-hint">Allowed range: ₹ 1,000 – ₹ 5,00,000 per day</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    } catch (e) {
        container.innerHTML = '<div class="card"><div class="card-body empty-state">Failed to load debit cards.</div></div>';
    }
}

async function updateCardControl(cardId, field, value) {
    try {
        const res = await API.post('/api/cards.php?action=update_controls', { card_id: cardId, field, value });
        UI.showToast(res.message, 'success');
        if (field === 'status') loadCards();
    } catch (err) {
        UI.showToast(err.message, 'error');
        loadCards();
    }
}

function saveCardLimit(cardId) {
    const val = document.getElementById(`card-limit-input-${cardId}`).value;
    updateCardControl(cardId, 'daily_limit', val);
}

function openRevealModal(cardId) {
    document.getElementById('reveal-card-id').value = cardId;
    UI.openModal('reveal-card-modal');
}

async function revealCardDetails(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Verifying...');
    try {
        const res = await API.postForm('/api/cards.php?action=reveal', form);
        const cid = document.getElementById('reveal-card-id').value;
        document.getElementById(`card-num-disp-${cid}`).textContent = res.data.card_number;
        document.getElementById(`card-cvv-disp-${cid}`).textContent = res.data.cvv;
        UI.closeModal('reveal-card-modal');
        form.reset();
        UI.showToast('Full card number and CVV revealed temporarily.', 'info');
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function openPinModal(cardId) {
    document.getElementById('pin-card-id').value = cardId;
    UI.openModal('pin-card-modal');
}

async function saveCardPin(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Saving...');
    try {
        const res = await API.postForm('/api/cards.php?action=set_pin', form);
        UI.showToast(res.message, 'success');
        UI.closeModal('pin-card-modal');
        form.reset();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function confirmBlockCard(cardId) {
    UI.confirmModal(
        'Permanently Block Debit Card',
        'Are you sure? Blocking this card is irreversible. You will need to issue a new replacement card afterwards.',
        () => updateCardControl(cardId, 'status', 'blocked'),
        'Block Card',
        'btn-danger'
    );
}

async function issueNewCard(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Issuing...');
    try {
        const res = await API.postForm('/api/cards.php?action=issue_new', form);
        UI.showToast(res.message, 'success');
        UI.closeModal('issue-card-modal');
        loadCards();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
