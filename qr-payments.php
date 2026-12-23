<?php
// WEBANK QR Code & UPI Payments
declare(strict_types=1);

$activeNav = 'qr';
$pageTitle = 'QR Payments';
require_once __DIR__ . '/includes/header.php';
?>

<!-- QR Generation & Decoding Libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">QR Code Payments</h1>
</div>

<div class="grid-cols-2" style="margin-bottom: 24px;">
    <!-- Left: Scan / Pay via QR or UPI -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <h3 class="card-title"><i data-lucide="scan-line" style="width:17px;height:17px;"></i> Scan & Pay</h3>
        </div>
        <div class="card-body">
            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px;">
                <button type="button" class="btn btn-secondary btn-sm" id="btn-start-cam" onclick="startQrCamera()">
                    <i data-lucide="camera" style="width:14px;height:14px;"></i>
                    <span>Scan with Camera</span>
                </button>
                <label class="btn btn-secondary btn-sm" style="cursor: pointer; margin: 0;">
                    <i data-lucide="upload" style="width:14px;height:14px;"></i>
                    <span>Upload QR Image</span>
                    <input type="file" accept="image/*" id="qr-file-input" style="display:none;" onchange="decodeQrImage(event)">
                </label>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-stop-cam" style="display:none;" onclick="stopQrCamera()">Stop Camera</button>
            </div>

            <div id="camera-preview-wrap" style="display:none; margin-bottom: 16px; border-radius: var(--radius-md); overflow: hidden; border: 1px solid var(--border-subtle); background: #000; text-align: center;">
                <video id="qr-video" style="width: 100%; max-height: 240px; object-fit: cover;" playsinline></video>
                <canvas id="qr-hidden-canvas" style="display:none;"></canvas>
            </div>

            <form id="qr-pay-form">
                <div class="form-group">
                    <label class="form-label">Pay From Account <span class="required">*</span></label>
                    <select class="form-control" name="account_id" id="qr-from-account" required></select>
                </div>

                <div class="form-group">
                    <label class="form-label">Recipient UPI ID <span class="required">*</span></label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" class="form-control" name="upi_id" id="qr-upi-input" placeholder="e.g. michael.ross@webank" required>
                        <button type="button" class="btn btn-secondary" onclick="verifyUpiHandle()">Verify</button>
                    </div>
                    <div id="upi-verify-status" class="form-hint"></div>
                </div>

                <div class="form-group">
                    <label class="form-label">Recipient Name</label>
                    <input type="text" class="form-control" name="payee_name" id="qr-payee-name" placeholder="Auto-filled on verification">
                </div>

                <div class="grid-cols-2" style="gap: 12px;">
                    <div class="form-group">
                        <label class="form-label">Amount (₹ INR) <span class="required">*</span></label>
                        <input type="number" step="0.01" min="1" max="100000" class="form-control" name="amount" id="qr-pay-amount" placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Note</label>
                        <input type="text" class="form-control" name="note" id="qr-pay-note" placeholder="Optional memo">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Pay Instantly
                </button>
            </form>

            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-subtle); font-size: 12px; color: var(--text-muted);">
                Quick fill WEBANK contacts:
                <button type="button" class="assist-chip" style="padding:3px 9px;font-size:11.5px;" onclick="quickUpiFill('michael.ross@webank')">michael.ross@webank</button>
                <button type="button" class="assist-chip" style="padding:3px 9px;font-size:11.5px;" onclick="quickUpiFill('elena.rostova@webank')">elena.rostova@webank</button>
            </div>
        </div>
    </div>

    <!-- Right: Generate My Receive QR -->
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header">
            <h3 class="card-title"><i data-lucide="qr-code" style="width:17px;height:17px;"></i> My Receive QR</h3>
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">Print</button>
        </div>
        <div class="card-body" style="text-align: center;">
            <div class="grid-cols-2" style="gap: 12px; text-align: left; margin-bottom: 18px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Receive Account</label>
                    <select class="form-control" id="my-qr-account" onchange="renderMyQr()"></select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Fixed Amount (Optional ₹)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="my-qr-amount" placeholder="Any amount" oninput="renderMyQr()">
                </div>
            </div>

            <div class="qr-display-frame">
                <div style="font-size: 13px; font-weight: 700; color: var(--primary-900); margin-bottom: 4px;">WEBANK UPI</div>
                <div style="font-size: 14px; font-weight: 600; color: var(--text-primary); margin-bottom: 12px;" id="my-qr-name">-</div>
                <div class="qr-canvas-wrap" id="my-qr-canvas"></div>
                <div style="margin-top: 12px; font-family: monospace; font-size: 13px; color: var(--text-secondary);" id="my-qr-upi">-</div>
                <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 4px;" id="my-qr-amt-label">Scan with any UPI app to pay</div>
            </div>

            <div style="display: flex; justify-content: center; gap: 10px; margin-top: 18px; flex-wrap: wrap;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="copyMyUpi()">
                    <i data-lucide="copy" style="width:14px;height:14px;"></i>
                    <span>Copy UPI ID</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="downloadQrPng()">
                    <i data-lucide="download" style="width:14px;height:14px;"></i>
                    <span>Download QR PNG</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Recent QR Transactions -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Recent QR & UPI Transactions</h3>
    </div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Counterparty / UPI Handle</th>
                    <th>Reference</th>
                    <th>Mode</th>
                    <th>Date</th>
                    <th style="text-align: right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody id="qr-tx-tbody">
                <tr><td colspan="5" class="empty-state">Loading QR transactions...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
let qrAccounts = [];
let qrStream = null;
let qrScanTimer = null;

document.addEventListener('DOMContentLoaded', () => {
    loadQrPortal();
    document.getElementById('qr-pay-form').addEventListener('submit', submitQrPayment);
});

async function loadQrPortal() {
    try {
        const res = await API.get('/api/qr.php', { action: 'my_qr' });
        qrAccounts = res.data.accounts || [];

        const opts = qrAccounts.map((a, idx) => `<option value="${a.id}" data-idx="${idx}">${escapeHtml(a.display_name)} (${a.masked_account}) - ${a.formatted_balance}</option>`).join('');
        document.getElementById('qr-from-account').innerHTML = opts || '<option value="">No active accounts</option>';
        document.getElementById('my-qr-account').innerHTML = qrAccounts.map((a, idx) => `<option value="${idx}">${escapeHtml(a.display_name)} (${a.upi_id})</option>`).join('');

        renderMyQr();
        renderRecentQrTx(res.data.recent_qr_transactions || []);
    } catch (err) {
        UI.showToast(err.message, 'error');
    }
}

function renderMyQr() {
    const idx = parseInt(document.getElementById('my-qr-account').value || '0', 10);
    const acc = qrAccounts[idx];
    if (!acc) return;

    const amt = parseFloat(document.getElementById('my-qr-amount').value || '0');
    let uri = `upi://pay?pa=${encodeURIComponent(acc.upi_id)}&pn=${encodeURIComponent(acc.payee_name)}&cu=INR`;
    if (amt > 0) {
        uri += `&am=${amt.toFixed(2)}`;
        document.getElementById('my-qr-amt-label').textContent = `Fixed request: ${UI.formatCurrency(amt)}`;
    } else {
        document.getElementById('my-qr-amt-label').textContent = 'Scan with any UPI app to pay';
    }

    document.getElementById('my-qr-name').textContent = acc.payee_name;
    document.getElementById('my-qr-upi').textContent = acc.upi_id;

    const target = document.getElementById('my-qr-canvas');
    target.innerHTML = '';
    if (window.QRCode) {
        new QRCode(target, {
            text: uri,
            width: 196,
            height: 196,
            colorDark: '#0a192f',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    } else {
        target.innerHTML = `<div style="font-size:11px;word-break:break-all;color:var(--text-muted);">${escapeHtml(uri)}</div>`;
    }
}

function copyMyUpi() {
    const upi = document.getElementById('my-qr-upi').textContent;
    UI.copyToClipboard(upi, 'UPI ID');
}

function downloadQrPng() {
    const canvas = document.querySelector('#my-qr-canvas canvas');
    const img = document.querySelector('#my-qr-canvas img');
    const dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : null);
    if (!dataUrl) {
        UI.showToast('QR image not ready yet.', 'warning');
        return;
    }
    const a = document.createElement('a');
    a.href = dataUrl;
    a.download = 'WEBANK-UPI-QR.png';
    a.click();
}

function parseUpiUri(raw) {
    if (!raw) return false;
    if (raw.toLowerCase().startsWith('upi://pay')) {
        try {
            const url = new URL(raw);
            const pa = url.searchParams.get('pa') || '';
            const pn = url.searchParams.get('pn') || '';
            const am = url.searchParams.get('am') || '';
            const tn = url.searchParams.get('tn') || '';
            if (pa) document.getElementById('qr-upi-input').value = pa;
            if (pn) document.getElementById('qr-payee-name').value = pn;
            if (am) document.getElementById('qr-pay-amount').value = am;
            if (tn) document.getElementById('qr-pay-note').value = tn;
            verifyUpiHandle();
            UI.showToast('QR code decoded successfully.', 'success');
            return true;
        } catch (e) {}
    } else if (raw.includes('@')) {
        document.getElementById('qr-upi-input').value = raw.trim();
        verifyUpiHandle();
        return true;
    }
    return false;
}

function decodeQrImage(event) {
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        const img = new Image();
        img.onload = () => {
            const canvas = document.getElementById('qr-hidden-canvas');
            canvas.width = img.width;
            canvas.height = img.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0);
            const imgData = ctx.getImageData(0, 0, img.width, img.height);
            if (!window.jsQR) {
                UI.showToast('QR decoder library unavailable offline.', 'error');
                return;
            }
            const code = jsQR(imgData.data, imgData.width, imgData.height);
            if (code && parseUpiUri(code.data)) {
                return;
            }
            UI.showToast('No valid UPI QR code found in that image.', 'warning');
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

async function startQrCamera() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        UI.showToast('Camera scanning is not available in this browser. Upload a QR image or enter a UPI ID.', 'warning');
        return;
    }
    try {
        qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        const video = document.getElementById('qr-video');
        video.srcObject = qrStream;
        await video.play();
        document.getElementById('camera-preview-wrap').style.display = 'block';
        document.getElementById('btn-start-cam').style.display = 'none';
        document.getElementById('btn-stop-cam').style.display = 'inline-flex';

        const canvas = document.getElementById('qr-hidden-canvas');
        const ctx = canvas.getContext('2d');
        qrScanTimer = setInterval(() => {
            if (video.readyState === video.HAVE_ENOUGH_DATA && window.jsQR) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imageData.data, imageData.width, imageData.height);
                if (code && parseUpiUri(code.data)) {
                    stopQrCamera();
                }
            }
        }, 350);
    } catch (err) {
        UI.showToast('Unable to access camera. You can upload a QR image instead.', 'error');
    }
}

function stopQrCamera() {
    if (qrScanTimer) clearInterval(qrScanTimer);
    if (qrStream) qrStream.getTracks().forEach(t => t.stop());
    qrStream = null;
    document.getElementById('camera-preview-wrap').style.display = 'none';
    document.getElementById('btn-start-cam').style.display = 'inline-flex';
    document.getElementById('btn-stop-cam').style.display = 'none';
}

function quickUpiFill(handle) {
    document.getElementById('qr-upi-input').value = handle;
    verifyUpiHandle();
}

async function verifyUpiHandle() {
    const handle = document.getElementById('qr-upi-input').value.trim();
    const statusEl = document.getElementById('upi-verify-status');
    if (!handle) return;
    statusEl.textContent = 'Verifying UPI ID...';
    statusEl.style.color = 'var(--text-muted)';
    try {
        const res = await API.get('/api/qr.php', { action: 'lookup_upi', upi_id: handle });
        document.getElementById('qr-payee-name').value = res.data.payee_name;
        statusEl.textContent = `Verified: ${res.data.payee_name} (${res.data.bank_name})`;
        statusEl.style.color = res.data.is_internal ? 'var(--success-700)' : 'var(--accent-700)';
    } catch (err) {
        statusEl.textContent = err.message;
        statusEl.style.color = 'var(--danger-700)';
    }
}

async function submitQrPayment(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    UI.setBtnLoading(btn, true, 'Processing...');
    try {
        const res = await API.postForm('/api/qr.php?action=pay', form);
        const d = res.data;
        UI.showToast(`${d.formatted_amount} sent to ${d.payee_name}. Ref: ${d.reference_id}`, 'success');
        form.reset();
        document.getElementById('upi-verify-status').textContent = '';
        loadQrPortal();
    } catch (err) {
        UI.showToast(err.message, 'error');
    } finally {
        UI.setBtnLoading(btn, false);
    }
}

function renderRecentQrTx(list) {
    const tbody = document.getElementById('qr-tx-tbody');
    if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty-state">No QR or UPI payments recorded yet.</td></tr>';
        return;
    }
    tbody.innerHTML = list.map(t => `
        <tr>
            <td>
                <div style="font-weight:600;">${escapeHtml(t.counterparty_name)}</div>
                <div style="font-size:12px;color:var(--text-muted);font-family:monospace;">${escapeHtml(t.handle)}</div>
            </td>
            <td style="font-family:monospace;font-size:12.5px;">${escapeHtml(t.reference_id)}</td>
            <td><span class="badge badge-neutral">${escapeHtml(t.channel)}</span></td>
            <td>${t.formatted_date}</td>
            <td style="text-align:right;font-family:monospace;font-weight:600;color:${t.direction === 'credit' ? 'var(--success-700)' : 'var(--danger-700)'};">${t.formatted_amount}</td>
        </tr>
    `).join('');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
