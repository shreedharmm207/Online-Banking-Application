/**
 * WEBANK Transaction History & Ledger Controller (INR ₹ Standard)
 */

let txState = {
    page: 1,
    limit: 10,
    accountId: '',
    type: '',
    status: '',
    startDate: '',
    endDate: '',
    search: '',
    totalPages: 1
};

document.addEventListener('DOMContentLoaded', () => {
    initTransactionsPage();
});

async function initTransactionsPage() {
    try {
        const accRes = await API.get('/api/accounts.php', { action: 'list' });
        populateAccountFilter(accRes.data.accounts || []);

        setupTransactionFilters();
        loadTransactions();

    } catch (err) {
        console.error('Transactions Page Init Error:', err);
    }
}

function populateAccountFilter(accounts) {
    const filter = document.getElementById('tx-account-filter');
    if (!filter) return;

    let html = '<option value="">All Accounts</option>';
    accounts.forEach(a => {
        html += `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number})</option>`;
    });
    filter.innerHTML = html;
}

function setupTransactionFilters() {
    const accFilter = document.getElementById('tx-account-filter');
    if (accFilter) {
        accFilter.addEventListener('change', (e) => {
            txState.accountId = e.target.value;
            txState.page = 1;
            loadTransactions();
        });
    }

    const typeFilter = document.getElementById('tx-type-filter');
    if (typeFilter) {
        typeFilter.addEventListener('change', (e) => {
            txState.type = e.target.value;
            txState.page = 1;
            loadTransactions();
        });
    }

    const statusFilter = document.getElementById('tx-status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', (e) => {
            txState.status = e.target.value;
            txState.page = 1;
            loadTransactions();
        });
    }

    const searchInput = document.getElementById('tx-search-input');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                txState.search = e.target.value.trim();
                txState.page = 1;
                loadTransactions();
            }, 300);
        });
    }

    const startDateInput = document.getElementById('tx-start-date');
    const endDateInput = document.getElementById('tx-end-date');
    if (startDateInput && endDateInput) {
        const dateHandler = () => {
            txState.startDate = startDateInput.value;
            txState.endDate = endDateInput.value;
            txState.page = 1;
            loadTransactions();
        };
        startDateInput.addEventListener('change', dateHandler);
        endDateInput.addEventListener('change', dateHandler);
    }
}

async function loadTransactions() {
    const tbody = document.getElementById('transactions-table-body');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="7" class="empty-state">Loading ledger records...</td></tr>`;

    try {
        const params = {
            page: txState.page,
            limit: txState.limit,
            account_id: txState.accountId,
            type: txState.type,
            status: txState.status,
            start_date: txState.startDate,
            end_date: txState.endDate,
            search: txState.search
        };

        const res = await API.get('/api/transactions.php', params);
        const { transactions, pagination } = res.data;

        txState.totalPages = pagination.pages;
        renderTransactionsTable(transactions);
        renderPagination(pagination);

    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-state" style="color:var(--danger-600)">Failed to load transactions: ${escapeHtml(err.message)}</td></tr>`;
    }
}

function renderTransactionsTable(transactions) {
    const tbody = document.getElementById('transactions-table-body');
    if (!tbody) return;

    if (!transactions || transactions.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-state">No matching transactions found in your ledger.</td></tr>`;
        return;
    }

    let html = '';
    transactions.forEach(t => {
        const isCredit = t.direction === 'credit';
        const colorClass = isCredit ? 'var(--success-700)' : 'var(--danger-700)';

        html += `
            <tr>
                <td>
                    <div style="font-weight: 600; color: var(--text-primary);">${t.formatted_date}</div>
                    <div style="font-size: 11px; color: var(--text-muted); font-family: monospace;">Ref: ${escapeHtml(t.reference_id)}</div>
                </td>
                <td>
                    <span style="font-family: monospace; font-size: 12.5px; font-weight: 600;">${escapeHtml(t.account_number)}</span>
                </td>
                <td>
                    <div style="font-weight: 500;">${escapeHtml(t.counterparty_name)}</div>
                    <div style="font-size: 11.5px; color: var(--text-muted);">${escapeHtml(t.description)}</div>
                </td>
                <td>
                    <span class="badge badge-neutral">${escapeHtml(t.transfer_channel || 'IMPS')}</span>
                </td>
                <td style="text-align: right; font-weight: 700; font-family: monospace;">
                    <span style="color: ${colorClass}">
                        ${t.formatted_amount}
                    </span>
                </td>
                <td style="text-align: right; font-family: monospace; color: var(--text-secondary); font-weight: 500;">
                    ${t.formatted_balance_after}
                </td>
                <td style="text-align: center;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="viewTransactionReceipt('${t.reference_id}')">
                        Receipt
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function renderPagination(pagination) {
    const wrap = document.getElementById('tx-pagination-wrap');
    if (!wrap) return;

    if (pagination.total === 0) {
        wrap.innerHTML = `<span style="font-size: 12px; color: var(--text-muted);">0 transactions</span>`;
        return;
    }

    let html = `
        <span style="font-size: 13px; color: var(--text-muted);">
            Showing page ${pagination.page} of ${pagination.pages} (${pagination.total} entries)
        </span>
        <div class="pagination-controls">
            <button class="page-btn" ${pagination.page <= 1 ? 'disabled' : ''} onclick="changeTxPage(${pagination.page - 1})">
                Prev
            </button>
    `;

    for (let p = 1; p <= pagination.pages; p++) {
        if (p === 1 || p === pagination.pages || (p >= pagination.page - 1 && p <= pagination.page + 1)) {
            html += `<button class="page-btn ${p === pagination.page ? 'active' : ''}" onclick="changeTxPage(${p})">${p}</button>`;
        } else if (p === pagination.page - 2 || p === pagination.page + 2) {
            html += `<span style="padding: 0 4px; color: var(--text-muted);">...</span>`;
        }
    }

    html += `
            <button class="page-btn" ${pagination.page >= pagination.pages ? 'disabled' : ''} onclick="changeTxPage(${pagination.page + 1})">
                Next
            </button>
        </div>
    `;

    wrap.innerHTML = html;
}

function changeTxPage(newPage) {
    if (newPage < 1 || newPage > txState.totalPages) return;
    txState.page = newPage;
    loadTransactions();
}

async function viewTransactionReceipt(referenceId) {
    try {
        const res = await API.get('/api/transactions.php', { action: 'details', reference: referenceId });
        const t = res.data.transaction;

        setText('modal-receipt-ref', t.reference_id);
        setText('modal-receipt-date', t.date_formatted);
        setText('modal-receipt-amount', t.amount_formatted);
        setText('modal-receipt-sender', `${t.first_name} ${t.last_name} (A/C: ${t.account_number} • IFSC: ${t.sender_ifsc})`);
        setText('modal-receipt-counterparty', `${t.counterparty_name} (${t.counterparty_account_number || 'N/A'} • IFSC: ${t.counterparty_ifsc || 'WEBK0001042'})`);
        setText('modal-receipt-type', `${t.transfer_channel || 'IMPS'} / ${t.transaction_type.toUpperCase()}`);
        setText('modal-receipt-desc', t.description);
        setText('modal-receipt-balance', t.balance_after_formatted);

        UI.openModal('receipt-detail-modal');
    } catch (err) {
        UI.showToast('Unable to fetch transaction details: ' + err.message, 'error');
    }
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
