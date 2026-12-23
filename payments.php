<?php
// WEBANK Online Payment Gateway & Bill Payments
declare(strict_types=1);

$activeNav = 'payments';
$pageTitle = 'Pay & Bills';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <div>
        <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Pay & Bills</h1>
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="switchPaymentTab('add-funds')">
            <i data-lucide="plus-circle" style="width: 15px; height: 15px;"></i>
            <span>Add Funds via Gateway</span>
        </button>
    </div>
</div>

<!-- Summary Strip -->
<div class="grid-cols-3" style="margin-bottom: 22px;">
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Total Gateway Orders</span>
            <div class="metric-icon-box"><i data-lucide="layers" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="gw-stat-orders">0</div>
    </div>
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Online Bills & Merchant Spend</span>
            <div class="metric-icon-box" style="background: var(--danger-50); color: var(--danger-700);"><i data-lucide="arrow-up-right" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="gw-stat-spent">₹ 0.00</div>
    </div>
    <div class="metric-card">
        <div class="metric-header">
            <span class="metric-label">Funds Added Online</span>
            <div class="metric-icon-box" style="background: var(--success-50); color: var(--success-700);"><i data-lucide="arrow-down-left" style="width: 18px; height: 18px;"></i></div>
        </div>
        <div class="metric-value" id="gw-stat-added">₹ 0.00</div>
    </div>
</div>

<!-- Tabs -->
<div class="module-tabs">
    <button type="button" class="module-tab-btn active" data-tab="pay-bills" onclick="switchPaymentTab('pay-bills')">Pay Bills & Merchants</button>
    <button type="button" class="module-tab-btn" data-tab="add-funds" onclick="switchPaymentTab('add-funds')">Add Funds (Gateway)</button>
    <button type="button" class="module-tab-btn" data-tab="history" onclick="switchPaymentTab('history')">Payment History</button>
</div>

<!-- TAB 1: Pay Bills & Online Merchants -->
<div id="tab-pay-bills" class="gw-tab-pane">
    <div class="grid-cols-3">
        <div class="card" style="grid-column: span 2; margin-bottom: 0;">
            <div class="card-header">
                <h3 class="card-title">Select Biller or Merchant</h3>
            </div>
            <div class="card-body">
                <div class="biller-grid" id="biller-grid">
                    <button type="button" class="biller-card selected" data-category="Bills" data-merchant="Tata Power Electricity" data-label="Consumer Number" data-placeholder="e.g. 9001248520" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="zap" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Electricity</div><div style="font-size:12px;color:var(--text-muted);">Tata Power / BESCOM</div></div>
                    </button>
                    <button type="button" class="biller-card" data-category="Bills" data-merchant="JioFiber Broadband" data-label="Service ID" data-placeholder="e.g. JF20261190" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="wifi" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Broadband</div><div style="font-size:12px;color:var(--text-muted);">JioFiber / Airtel</div></div>
                    </button>
                    <button type="button" class="biller-card" data-category="Utilities" data-merchant="Airtel Prepaid Recharge" data-label="Mobile Number" data-placeholder="10-digit mobile number" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="smartphone" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Mobile Recharge</div><div style="font-size:12px;color:var(--text-muted);">Airtel / Jio / Vi</div></div>
                    </button>
                    <button type="button" class="biller-card" data-category="Bills" data-merchant="Mahanagar Piped Gas" data-label="BP Number" data-placeholder="e.g. BP-5501928" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="flame" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Piped Gas</div><div style="font-size:12px;color:var(--text-muted);">MGL / IGL</div></div>
                    </button>
                    <button type="button" class="biller-card" data-category="Shopping" data-merchant="Amazon India Marketplace" data-label="Order Reference" data-placeholder="e.g. AMZ-408-9921" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="shopping-bag" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Online Shopping</div><div style="font-size:12px;color:var(--text-muted);">Merchant Checkout</div></div>
                    </button>
                    <button type="button" class="biller-card" data-category="Education" data-merchant="FASTag / Insurance Bill" data-label="Policy / Vehicle No." data-placeholder="e.g. MH01AB1234" onclick="selectBiller(this)">
                        <div class="biller-icon"><i data-lucide="shield" style="width:18px;height:18px;"></i></div>
                        <div><div style="font-weight:600;font-size:13.5px;">Insurance & FASTag</div><div style="font-size:12px;color:var(--text-muted);">LIC / NHAI Toll</div></div>
                    </button>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <h3 class="card-title">Payment Details</h3>
            </div>
            <div class="card-body">
                <form id="gw-bill-form">
                    <input type="hidden" name="order_type" value="bill_payment">
                    <input type="hidden" name="category" id="bill-category" value="Bills">
                    <div class="form-group">
                        <label class="form-label">Merchant / Biller <span class="required">*</span></label>
                        <input type="text" class="form-control" name="merchant_name" id="bill-merchant" value="Tata Power Electricity" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" id="bill-ref-label">Consumer Number <span class="required">*</span></label>
                        <input type="text" class="form-control" name="merchant_ref" id="bill-ref" placeholder="e.g. 9001248520" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Debit From Account <span class="required">*</span></label>
                        <select class="form-control" name="account_id" id="bill-account-select" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Amount (₹ INR) <span class="required">*</span></label>
                        <input type="number" step="0.01" min="1" class="form-control" name="amount" placeholder="e.g. 1500.00" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Remarks</label>
                        <input type="text" class="form-control" name="description" placeholder="Optional payment note">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Proceed to Secure Checkout
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- TAB 2: Add Funds via Online Payment Gateway -->
<div id="tab-add-funds" class="gw-tab-pane" style="display: none;">
    <div class="card" style="max-width: 560px;">
        <div class="card-header">
            <h3 class="card-title">Add Funds via Payment Gateway</h3>
        </div>
        <div class="card-body">
            <form id="gw-topup-form">
                <input type="hidden" name="order_type" value="wallet_topup">
                <input type="hidden" name="category" value="Deposit">
                <div class="form-group">
                    <label class="form-label">Credit To Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="topup-account-select" required></select>
                </div>
                <div class="form-group">
                    <label class="form-label">Source Bank / Gateway <span class="required">*</span></label>
                    <select class="form-control" name="merchant_name" required>
                        <option value="WEBANK Razorpay Gateway">External Bank via Payment Gateway</option>
                        <option value="HDFC Bank NetBanking">HDFC Bank NetBanking</option>
                        <option value="ICICI Bank NetBanking">ICICI Bank NetBanking</option>
                        <option value="SBI YONO / UPI">SBI YONO / UPI</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Amount (₹ INR) <span class="required">*</span></label>
                    <input type="number" step="0.01" min="10" class="form-control" name="amount" id="topup-amount" placeholder="e.g. 5000.00" required>
                    <div style="display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                        <button type="button" class="assist-chip" onclick="document.getElementById('topup-amount').value='1000'">+ ₹1,000</button>
                        <button type="button" class="assist-chip" onclick="document.getElementById('topup-amount').value='5000'">+ ₹5,000</button>
                        <button type="button" class="assist-chip" onclick="document.getElementById('topup-amount').value='10000'">+ ₹10,000</button>
                        <button type="button" class="assist-chip" onclick="document.getElementById('topup-amount').value='25000'">+ ₹25,000</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px;">
                    Open Payment Checkout
                </button>
            </form>
        </div>
    </div>
</div>

<!-- TAB 3: Gateway History -->
<div id="tab-history" class="gw-tab-pane" style="display: none;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Online Gateway Orders</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="loadGatewayOrders()">Refresh</button>
        </div>
        <div class="table-responsive">
            <table class="bank-table">
                <thead>
                    <tr>
                        <th>Order / Payment ID</th>
                        <th>Merchant / Biller</th>
                        <th>Method</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Amount (₹)</th>
                    </tr>
                </thead>
                <tbody id="gw-history-tbody">
                    <tr><td colspan="6" class="empty-state">Loading gateway transactions...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Payment Gateway Checkout Modal -->
<div id="gw-checkout-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header" style="background: var(--primary-900); color: #fff; border-radius: 8px 8px 0 0;">
            <div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.7px; color: #93c5fd;">WEBANK Secure Checkout</div>
                <div style="font-size: 16px; font-weight: 700; margin-top: 2px;" id="co-merchant">-</div>
            </div>
            <button type="button" class="modal-close-btn" style="color: #cbd5e1;" onclick="UI.closeModal('gw-checkout-modal')">&times;</button>
        </div>
        <form id="gw-capture-form">
            <input type="hidden" name="order_id" id="co-order-id">
            <input type="hidden" name="payment_method" id="co-method-input" value="netbanking">
            <div class="modal-body">
                <div style="background: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <div>
                        <div style="font-size: 11.5px; color: var(--text-muted);">Order ID: <span id="co-order-display" style="font-family: monospace;">-</span></div>
                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;" id="co-desc">-</div>
                    </div>
                    <div style="font-size: 20px; font-weight: 800; color: var(--primary-900);" id="co-amount">₹ 0.00</div>
                </div>

                <div style="font-size: 12.5px; font-weight: 600; color: var(--text-secondary); margin-bottom: 10px;">Choose Payment Method</div>

                <div class="gw-method-card active" data-method="netbanking" onclick="selectCheckoutMethod('netbanking')">
                    <i data-lucide="landmark" style="width: 18px; height: 18px; color: var(--accent-700);"></i>
                    <div><div style="font-weight:600;font-size:13.5px;">WEBANK NetBanking</div><div style="font-size:12px;color:var(--text-muted);">Instant account settlement</div></div>
                </div>
                <div class="gw-method-card" data-method="upi" onclick="selectCheckoutMethod('upi')">
                    <i data-lucide="smartphone" style="width: 18px; height: 18px; color: var(--accent-700);"></i>
                    <div><div style="font-weight:600;font-size:13.5px;">UPI / VPA</div><div style="font-size:12px;color:var(--text-muted);">Pay using your UPI handle</div></div>
                </div>
                <div class="gw-method-card" data-method="debit_card" onclick="selectCheckoutMethod('debit_card')">
                    <i data-lucide="credit-card" style="width: 18px; height: 18px; color: var(--accent-700);"></i>
                    <div><div style="font-weight:600;font-size:13.5px;">Debit Card</div><div style="font-size:12px;color:var(--text-muted);">Requires card PIN & online toggle</div></div>
                </div>

                <div id="co-upi-fields" style="display: none; margin-top: 12px;">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label class="form-label">UPI ID / VPA <span class="required">*</span></label>
                        <input type="text" class="form-control" name="upi_vpa" id="co-upi-vpa" placeholder="e.g. yourname@webank">
                    </div>
                </div>

                <div id="co-card-fields" style="display: none; margin-top: 12px;">
                    <div class="form-group">
                        <label class="form-label">Select Debit Card <span class="required">*</span></label>
                        <select class="form-control" name="card_id" id="co-card-select"></select>
                    </div>
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label class="form-label">4-Digit Card PIN <span class="required">*</span></label>
                        <input type="password" class="form-control" name="card_pin" id="co-card-pin" maxlength="4" pattern="\d{4}" placeholder="•••• (Default: 1234)">
                    </div>
                </div>

                <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border-subtle); display: flex; justify-content: space-between; align-items: center;">
                    <label style="font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="simulate_fail" value="1">
                        <span>Simulate gateway decline (test failure path)</span>
                    </label>
                    <span style="font-size: 11.5px; color: var(--success-700); font-weight: 600;">Zero Fee</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="UI.closeModal('gw-checkout-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary" id="co-pay-btn">Authorize & Pay</button>
            </div>
        </form>
    </div>
</div>

<!-- Payment Receipt Modal -->
<div id="gw-receipt-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Payment Receipt</h3>
            <button type="button" class="modal-close-btn" onclick="UI.closeModal('gw-receipt-modal')">&times;</button>
        </div>
        <div class="modal-body" id="gw-receipt-content"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="window.print()">Print Receipt</button>
            <button type="button" class="btn btn-primary" onclick="UI.closeModal('gw-receipt-modal')">Done</button>
        </div>
    </div>
</div>

<script>
let gwAccounts = [];
let gwCards = [];
let currentOrderType = 'bill_payment';

document.addEventListener('DOMContentLoaded', () => {
    loadGatewayAccounts();
    loadGatewayCards();
    loadGatewayOrders();

    document.getElementById('gw-bill-form').addEventListener('submit', (e) => {
        e.preventDefault();
        initGatewayOrder(e.target, 'bill_payment');
    });

    document.getElementById('gw-topup-form').addEventListener('submit', (e) => {
        e.preventDefault();
        initGatewayOrder(e.target, 'wallet_topup');
    });

    document.getElementById('gw-capture-form').addEventListener('submit', captureGatewayOrder);
});

function switchPaymentTab(tab) {
    document.querySelectorAll('.module-tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
    document.querySelectorAll('.gw-tab-pane').forEach(p => p.style.display = 'none');
    document.getElementById('tab-' + tab).style.display = 'block';
    if (tab === 'history') loadGatewayOrders();
}

function selectBiller(btn) {
    document.querySelectorAll('.biller-card').forEach(c => c.classList.remove('selected'));
    btn.classList.add('selected');
    document.getElementById('bill-category').value = btn.dataset.category;
    document.getElementById('bill-merchant').value = btn.dataset.merchant;
    document.getElementById('bill-ref-label').innerHTML = `${btn.dataset.label} <span class="required">*</span>`;
    document.getElementById('bill-ref').placeholder = btn.dataset.placeholder;
}

async function loadGatewayAccounts() {
    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        gwAccounts = (res.data.accounts || []).filter(a => a.status === 'active' && a.account_type !== 'fixed_deposit');
        const opts = gwAccounts.map(a => `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number}) - ${a.formatted_balance}</option>`).join('');
        document.getElementById('bill-account-select').innerHTML = opts || '<option value="">No active accounts</option>';
        document.getElementById('topup-account-select').innerHTML = opts || '<option value="">No active accounts</option>';
    } catch (e) {}
}

async function loadGatewayCards() {
    try {
        const res = await API.get('/api/cards.php', { action: 'list' });
        gwCards = res.data.cards || [];
        const sel = document.getElementById('co-card-select');
        if (sel) {
            sel.innerHTML = gwCards.length
                ? gwCards.map(c => `<option value="${c.id}">${c.card_network} ${c.masked_number} (${c.status})</option>`).join('')
                : '<option value="">No debit cards available</option>';
        }
    } catch (e) {}
}

async function initGatewayOrder(form, orderType) {
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Creating Order...');
    currentOrderType = orderType;

    try {
        const res = await API.postForm('/api/payments.php?action=create_order', form);
        const d = res.data;
        document.getElementById('co-order-id').value = d.order_id;
        document.getElementById('co-order-display').textContent = d.order_id;
        document.getElementById('co-merchant').textContent = d.merchant_name;
        document.getElementById('co-desc').textContent = d.description;
        document.getElementById('co-amount').textContent = d.formatted_amount;
        selectCheckoutMethod('netbanking');
        UI.openModal('gw-checkout-modal');
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function selectCheckoutMethod(method) {
    document.getElementById('co-method-input').value = method;
    document.querySelectorAll('.gw-method-card').forEach(c => c.classList.toggle('active', c.dataset.method === method));
    document.getElementById('co-upi-fields').style.display = method === 'upi' ? 'block' : 'none';
    document.getElementById('co-card-fields').style.display = (method === 'debit_card' && currentOrderType !== 'wallet_topup') ? 'block' : 'none';
    document.getElementById('co-upi-vpa').required = method === 'upi';
}

async function captureGatewayOrder(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('co-pay-btn');
    UI.setBtnLoading(btn, true, 'Authorizing...');

    try {
        const res = await API.postForm('/api/payments.php?action=capture_order', form);
        const d = res.data;
        UI.closeModal('gw-checkout-modal');
        form.reset();
        document.getElementById('gw-bill-form').reset();
        document.getElementById('gw-topup-form').reset();

        document.getElementById('gw-receipt-content').innerHTML = `
            <div style="text-align: center; padding-bottom: 16px; border-bottom: 1px solid var(--border-subtle); margin-bottom: 16px;">
                <span class="badge badge-success" style="font-size: 12px; padding: 5px 12px;">Payment Captured</span>
                <div style="font-size: 26px; font-weight: 800; color: var(--primary-900); margin-top: 10px;">${d.formatted_amount}</div>
                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">${escapeHtml(d.merchant_name)}</div>
            </div>
            <div class="receipt-rows">
                <div class="receipt-row"><span class="receipt-row-label">Order ID</span><strong class="receipt-row-val" style="font-family:monospace;">${d.order_id}</strong></div>
                <div class="receipt-row"><span class="receipt-row-label">Payment ID</span><strong class="receipt-row-val" style="font-family:monospace;">${d.payment_id}</strong></div>
                <div class="receipt-row"><span class="receipt-row-label">Bank Ref / UTR</span><span class="receipt-row-val" style="font-family:monospace;">${d.reference_id}</span></div>
                <div class="receipt-row"><span class="receipt-row-label">Method</span><span class="receipt-row-val">${d.payment_method}</span></div>
                <div class="receipt-row"><span class="receipt-row-label">Updated Balance</span><strong class="receipt-row-val">${d.formatted_new_balance}</strong></div>
                <div class="receipt-row"><span class="receipt-row-label">Timestamp</span><span class="receipt-row-val">${d.timestamp}</span></div>
            </div>
        `;
        UI.openModal('gw-receipt-modal');
        loadGatewayAccounts();
        loadGatewayOrders();
    } catch (err) {
        UI.showToast(err.message, 'error');
        loadGatewayOrders();
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

async function loadGatewayOrders() {
    const tbody = document.getElementById('gw-history-tbody');
    try {
        const res = await API.get('/api/payments.php', { action: 'list', limit: 30 });
        const s = res.data.summary;
        document.getElementById('gw-stat-orders').textContent = s.total_orders;
        document.getElementById('gw-stat-spent').textContent = s.formatted_total_spent;
        document.getElementById('gw-stat-added').textContent = s.formatted_total_added;

        const orders = res.data.orders || [];
        if (!orders.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="empty-state">No online payment orders yet.</td></tr>';
            return;
        }
        tbody.innerHTML = orders.map(o => {
            const isTopup = o.order_type === 'wallet_topup';
            const badge = o.status === 'captured' ? 'badge-success' : (o.status === 'failed' ? 'badge-danger' : 'badge-warning');
            return `
                <tr>
                    <td>
                        <div style="font-family:monospace;font-size:12.5px;font-weight:600;">${escapeHtml(o.order_id)}</div>
                        <div style="font-family:monospace;font-size:11px;color:var(--text-muted);">${escapeHtml(o.payment_id || 'Pending')}</div>
                    </td>
                    <td>
                        <div style="font-weight:600;">${escapeHtml(o.merchant_name)}</div>
                        <div style="font-size:12px;color:var(--text-muted);">${escapeHtml(o.category)} ${o.merchant_ref ? '&middot; ' + escapeHtml(o.merchant_ref) : ''}</div>
                    </td>
                    <td><span class="badge badge-neutral">${escapeHtml(o.payment_method)}</span></td>
                    <td>${o.formatted_date}</td>
                    <td><span class="badge ${badge}">${o.status}</span></td>
                    <td style="text-align:right;font-family:monospace;font-weight:600;color:${isTopup ? 'var(--success-700)' : 'var(--danger-700)'};">
                        ${isTopup ? '+' : '-'}${o.formatted_amount}
                    </td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Failed to load orders.</td></tr>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
