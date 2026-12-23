/**
 * WEBANK Enterprise Staff & Administrator Portal Controller
 */

let adminState = {
    customersPage: 1,
    customersLimit: 10,
    customersSearch: '',
    customersStatus: '',

    txPage: 1,
    txLimit: 15,
    txSearch: '',
    txStatus: '',
    txFlaggedOnly: 0,

    auditPage: 1,
    auditLimit: 25,
    auditSearch: ''
};

document.addEventListener('DOMContentLoaded', () => {
    initAdminPortal();
});

function initAdminPortal() {
    const pageType = document.body.getAttribute('data-admin-page');

    if (pageType === 'dashboard') {
        loadAdminDashboard();
    } else if (pageType === 'customers') {
        loadCustomers();
        setupCustomerEvents();
    } else if (pageType === 'approvals') {
        loadPendingApprovals();
    } else if (pageType === 'transactions') {
        loadAdminTransactions();
        setupTransactionMonitoringEvents();
    } else if (pageType === 'audit-logs') {
        loadAuditLogs();
        setupAuditEvents();
    }
}

// 1. Dashboard Metrics
async function loadAdminDashboard() {
    try {
        const res = await API.get('/api/admin.php', { action: 'dashboard_metrics' });
        const { metrics, recent_activity } = res.data;

        // Metric values
        setText('metric-customers', metrics.total_customers);
        setText('metric-accounts', metrics.active_accounts);
        setText('metric-pending', metrics.pending_applications);
        setText('metric-completed', metrics.completed_transactions);
        setText('metric-failed', metrics.failed_transactions);
        setText('metric-volume', metrics.formatted_total_volume);
        setText('metric-alerts', metrics.risk_alerts_count);

        renderRecentAuditActivity(recent_activity);
    } catch (err) {
        console.error('Admin Dashboard Metrics Error:', err);
        UI.showToast('Failed to load administrative dashboard data: ' + err.message, 'error');
    }
}

function renderRecentAuditActivity(activity) {
    const tbody = document.getElementById('recent-audit-tbody');
    if (!tbody) return;

    if (!activity || activity.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="empty-state">No recent system activity recorded.</td></tr>`;
        return;
    }

    let html = '';
    activity.forEach(a => {
        html += `
            <tr>
                <td>${a.time_formatted}</td>
                <td><span class="audit-action-chip">${escapeHtml(a.action)}</span></td>
                <td>
                    <div style="font-weight: 500;">${escapeHtml(a.user)}</div>
                    <span class="role-tag ${a.role.toLowerCase()}">${escapeHtml(a.role)}</span>
                </td>
                <td style="font-family: monospace; font-size: 12px; color: var(--text-muted);">${escapeHtml(a.ip_address)}</td>
                <td style="font-size: 12.5px; color: var(--text-secondary);">${escapeHtml(a.details || '-')}</td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

// 2. Customer Management
async function loadCustomers() {
    const tbody = document.getElementById('admin-customers-tbody');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="7" class="empty-state">Loading customer records...</td></tr>`;

    try {
        const res = await API.get('/api/admin.php', {
            action: 'customers',
            page: adminState.customersPage,
            limit: adminState.customersLimit,
            search: adminState.customersSearch,
            status: adminState.customersStatus
        });

        const { customers, pagination } = res.data;
        renderCustomersTable(customers);
        renderCustomersPagination(pagination);
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-state" style="color:var(--danger-600)">Failed to load customers: ${escapeHtml(err.message)}</td></tr>`;
    }
}

function renderCustomersTable(customers) {
    const tbody = document.getElementById('admin-customers-tbody');
    if (!tbody) return;

    if (!customers || customers.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty-state">No matching registered customers found.</td></tr>`;
        return;
    }

    let html = '';
    customers.forEach(c => {
        const statusBadgeClass = c.status === 'active' ? 'badge-success' : (c.status === 'suspended' ? 'badge-danger' : 'badge-warning');
        html += `
            <tr>
                <td>
                    <div style="font-weight: 600; color: var(--text-primary);">${escapeHtml(c.name)}</div>
                    <div style="font-size: 11.5px; color: var(--text-muted);">${escapeHtml(c.email)}</div>
                </td>
                <td>
                    <div>${escapeHtml(c.phone)}</div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-family: monospace;">${escapeHtml(c.national_id || 'N/A')}</div>
                </td>
                <td>${escapeHtml(c.location)}</td>
                <td>
                    <span class="badge badge-neutral">${c.accounts_count} Account(s)</span>
                </td>
                <td style="font-weight: 600; font-family: monospace;">${c.formatted_balance}</td>
                <td><span class="badge ${statusBadgeClass}">${c.status}</span></td>
                <td style="text-align: right;">
                    <div style="display: flex; gap: 6px; justify-content: flex-end;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="inspectCustomerDossier(${c.id})">
                            View Dossier
                        </button>
                        <button type="button" class="btn btn-sm ${c.status === 'active' ? 'btn-danger' : 'btn-accent'}" onclick="toggleCustomerStatus(${c.id}, '${c.status}')">
                            ${c.status === 'active' ? 'Suspend' : 'Activate'}
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function renderCustomersPagination(p) {
    const wrap = document.getElementById('customers-pagination-wrap');
    if (!wrap) return;

    if (p.total === 0) {
        wrap.innerHTML = `<span style="font-size: 12px; color: var(--text-muted);">0 customers</span>`;
        return;
    }

    let html = `
        <span style="font-size: 13px; color: var(--text-muted);">Showing page ${p.page} of ${p.pages} (${p.total} customers)</span>
        <div class="pagination-controls">
            <button class="page-btn" ${p.page <= 1 ? 'disabled' : ''} onclick="changeCustomerPage(${p.page - 1})">Prev</button>
    `;

    for (let i = 1; i <= p.pages; i++) {
        if (i === 1 || i === p.pages || (i >= p.page - 1 && i <= p.page + 1)) {
            html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="changeCustomerPage(${i})">${i}</button>`;
        }
    }

    html += `
            <button class="page-btn" ${p.page >= p.pages ? 'disabled' : ''} onclick="changeCustomerPage(${p.page + 1})">Next</button>
        </div>
    `;

    wrap.innerHTML = html;
}

function changeCustomerPage(p) {
    adminState.customersPage = p;
    loadCustomers();
}

function setupCustomerEvents() {
    const search = document.getElementById('customers-search-input');
    if (search) {
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                adminState.customersSearch = search.value.trim();
                adminState.customersPage = 1;
                loadCustomers();
            }, 300);
        });
    }

    const statusFilter = document.getElementById('customers-status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', () => {
            adminState.customersStatus = statusFilter.value;
            adminState.customersPage = 1;
            loadCustomers();
        });
    }
}

async function inspectCustomerDossier(id) {
    try {
        const res = await API.get('/api/admin.php', { action: 'customer_details', id });
        const { customer, accounts, recent_transactions, audit_logs } = res.data;

        setText('dossier-name', customer.name);
        setText('dossier-email', customer.email);
        setText('dossier-phone', customer.phone);
        setText('dossier-nid', customer.national_id);
        setText('dossier-dob', customer.date_of_birth || 'Not Specified');
        setText('dossier-address', `${customer.address || ''}, ${customer.city || ''} ${customer.state || ''} ${customer.postal_code || ''}, ${customer.country}`);
        setText('dossier-status', customer.status);
        setText('dossier-registered', customer.created_at);

        // Accounts list
        const accListEl = document.getElementById('dossier-accounts-list');
        if (accListEl) {
            let html = '';
            accounts.forEach(a => {
                html += `
                    <div style="background: var(--bg-subtle); padding: 12px; border-radius: var(--radius-sm); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 600; text-transform: uppercase; font-size: 13px;">${a.account_type} Account</div>
                            <div style="font-family: monospace; font-size: 12px; color: var(--text-muted);">${a.account_number}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 15px; font-weight: 700;">${UI.formatCurrency(a.balance)}</div>
                            <span class="badge ${a.status === 'active' ? 'badge-success' : 'badge-warning'}">${a.status}</span>
                        </div>
                    </div>
                `;
            });
            accListEl.innerHTML = html || '<div class="empty-state">No accounts opened.</div>';
        }

        UI.openModal('customer-dossier-modal');
    } catch (err) {
        UI.showToast('Failed to load customer dossier: ' + err.message, 'error');
    }
}

function toggleCustomerStatus(id, currentStatus) {
    const targetStatus = currentStatus === 'active' ? 'suspended' : 'active';
    const actionLabel = targetStatus === 'active' ? 'Activate Account' : 'Suspend Account';

    UI.confirmModal(
        `${actionLabel}`,
        `Are you certain you want to change this customer's status to ${targetStatus.toUpperCase()}? This will immediately affect banking operations.`,
        async () => {
            try {
                const res = await API.post('/api/admin.php?action=toggle_customer_status', {
                    customer_id: id,
                    status: targetStatus
                });
                UI.showToast(res.message, 'success');
                loadCustomers();
            } catch (err) {
                UI.showToast(err.message, 'error');
            }
        },
        actionLabel,
        targetStatus === 'active' ? 'btn-accent' : 'btn-danger'
    );
}

// 3. Pending Account Applications Approval
async function loadPendingApprovals() {
    const container = document.getElementById('pending-applications-container');
    if (!container) return;

    container.innerHTML = `<div class="empty-state">Loading pending account requests...</div>`;

    try {
        const res = await API.get('/api/admin.php', { action: 'pending_applications' });
        const apps = res.data.applications || [];

        if (apps.length === 0) {
            container.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-title">No Pending Applications</div>
                    <p class="empty-state-text">All submitted customer account applications have been reviewed.</p>
                </div>
            `;
            return;
        }

        let html = '<div class="grid-cols-2">';
        apps.forEach(app => {
            html += `
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-header">
                        <div style="font-weight: 600; font-size: 15px;">${escapeHtml(app.applicant_name)}</div>
                        <span class="badge badge-warning">Pending Review</span>
                    </div>
                    <div class="card-body">
                        <div style="margin-bottom: 14px; font-size: 13px;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span style="color:var(--text-muted);">Email:</span>
                                <span>${escapeHtml(app.applicant_email)}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span style="color:var(--text-muted);">Requested Account Type:</span>
                                <strong style="color:var(--accent-700);">${escapeHtml(app.account_type)}</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span style="color:var(--text-muted);">Initial Inflow Deposit:</span>
                                <strong style="font-family:monospace;">${escapeHtml(app.formatted_initial_deposit)}</strong>
                            </div>
                            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                <span style="color:var(--text-muted);">National ID:</span>
                                <span style="font-family:monospace;">${escapeHtml(app.national_id || 'Verified')}</span>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--text-muted);">Submitted Date:</span>
                                <span>${app.applied_at}</span>
                            </div>
                        </div>

                        ${app.reason ? `<div style="background:var(--bg-subtle); padding:10px; border-radius:var(--radius-sm); font-size:12px; color:var(--text-secondary); margin-bottom:16px;"><strong>Applicant Note:</strong> ${escapeHtml(app.reason)}</div>` : ''}

                        <div style="display:flex; gap:10px; justify-content:flex-end;">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="promptApplicationDecision(${app.id}, 'reject', '${escapeHtml(app.applicant_name)}')">
                                Reject
                            </button>
                            <button type="button" class="btn btn-primary btn-sm" onclick="promptApplicationDecision(${app.id}, 'approve', '${escapeHtml(app.applicant_name)}')">
                                Approve & Issue Account
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
    } catch (err) {
        container.innerHTML = `<div class="empty-state" style="color:var(--danger-600)">Failed to load applications: ${escapeHtml(err.message)}</div>`;
    }
}

function promptApplicationDecision(appId, decision, applicantName) {
    const isApprove = decision === 'approve';
    const notes = prompt(`Enter review notes or justification for ${isApprove ? 'approving' : 'rejecting'} ${applicantName}'s application:`, isApprove ? 'Verified KYC documents and authorized account issuance.' : 'Incomplete documentation or eligibility criteria not met.');
    
    if (notes === null) return; // User canceled prompt

    processApplicationDecision(appId, decision, notes);
}

async function processApplicationDecision(appId, decision, reviewNotes) {
    try {
        const res = await API.post('/api/admin.php?action=review_application', {
            application_id: appId,
            decision: decision,
            review_notes: reviewNotes
        });

        UI.showToast(res.message, 'success');
        loadPendingApprovals();
    } catch (err) {
        UI.showToast(err.message, 'error');
    }
}

// 4. Transaction Monitoring & Risk Alerts
async function loadAdminTransactions() {
    const tbody = document.getElementById('admin-transactions-tbody');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="8" class="empty-state">Loading transactions ledger...</td></tr>`;

    try {
        const res = await API.get('/api/admin.php', {
            action: 'all_transactions',
            page: adminState.txPage,
            limit: adminState.txLimit,
            search: adminState.txSearch,
            status: adminState.txStatus,
            flagged: adminState.txFlaggedOnly
        });

        const { transactions, pagination } = res.data;
        renderAdminTransactionsTable(transactions);
        renderAdminTxPagination(pagination);
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="8" class="empty-state" style="color:var(--danger-600)">Failed to load ledger: ${escapeHtml(err.message)}</td></tr>`;
    }
}

function renderAdminTransactionsTable(txns) {
    const tbody = document.getElementById('admin-transactions-tbody');
    if (!tbody) return;

    if (!txns || txns.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="empty-state">No matching transaction records.</td></tr>`;
        return;
    }

    let html = '';
    txns.forEach(t => {
        const isCredit = t.direction === 'credit';
        const riskHtml = t.is_flagged ? `<span class="risk-indicator high" title="${escapeHtml(t.flagged_reason)}">FLAGGED</span>` : `<span class="badge badge-neutral">Normal</span>`;

        html += `
            <tr>
                <td>
                    <div style="font-weight: 600;">${t.created_at}</div>
                    <div style="font-family: monospace; font-size: 11px; color: var(--text-muted);">${escapeHtml(t.reference_id)}</div>
                </td>
                <td>
                    <div style="font-weight: 500;">${escapeHtml(t.customer_name)}</div>
                    <div style="font-family: monospace; font-size: 11.5px; color: var(--text-muted);">${escapeHtml(t.account_number)}</div>
                </td>
                <td>
                    <div>${escapeHtml(t.counterparty)}</div>
                    <span class="badge badge-neutral">${escapeHtml(t.type)}</span>
                </td>
                <td style="text-align: right; font-weight: 600; font-family: monospace;">
                    <span style="color: ${isCredit ? 'var(--success-600)' : 'var(--danger-600)'}">
                        ${t.formatted_amount}
                    </span>
                </td>
                <td style="text-align: right; font-family: monospace;">${t.balance_after}</td>
                <td>
                    <span class="badge ${t.status === 'completed' ? 'badge-success' : 'badge-danger'}">${t.status}</span>
                </td>
                <td>${riskHtml}</td>
                <td style="text-align: center;">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="inspectTxDetail('${t.reference_id}')">
                        Inspect
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function renderAdminTxPagination(p) {
    const wrap = document.getElementById('admin-tx-pagination-wrap');
    if (!wrap) return;

    if (p.total === 0) {
        wrap.innerHTML = `<span style="font-size: 12px; color: var(--text-muted);">0 transactions</span>`;
        return;
    }

    let html = `
        <span style="font-size: 13px; color: var(--text-muted);">Showing page ${p.page} of ${p.pages} (${p.total} total)</span>
        <div class="pagination-controls">
            <button class="page-btn" ${p.page <= 1 ? 'disabled' : ''} onclick="changeAdminTxPage(${p.page - 1})">Prev</button>
    `;

    for (let i = 1; i <= p.pages; i++) {
        if (i === 1 || i === p.pages || (i >= p.page - 1 && i <= p.page + 1)) {
            html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="changeAdminTxPage(${i})">${i}</button>`;
        }
    }

    html += `
            <button class="page-btn" ${p.page >= p.pages ? 'disabled' : ''} onclick="changeAdminTxPage(${p.page + 1})">Next</button>
        </div>
    `;

    wrap.innerHTML = html;
}

function changeAdminTxPage(p) {
    adminState.txPage = p;
    loadAdminTransactions();
}

function setupTransactionMonitoringEvents() {
    const search = document.getElementById('admin-tx-search');
    if (search) {
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                adminState.txSearch = search.value.trim();
                adminState.txPage = 1;
                loadAdminTransactions();
            }, 300);
        });
    }

    const flaggedCheckbox = document.getElementById('filter-flagged-checkbox');
    if (flaggedCheckbox) {
        flaggedCheckbox.addEventListener('change', () => {
            adminState.txFlaggedOnly = flaggedCheckbox.checked ? 1 : 0;
            adminState.txPage = 1;
            loadAdminTransactions();
        });
    }
}

async function inspectTxDetail(ref) {
    try {
        const res = await API.get('/api/transactions.php', { action: 'details', reference: ref });
        const t = res.data.transaction;

        setText('admin-inspect-ref', t.reference_id);
        setText('admin-inspect-date', t.date_formatted);
        setText('admin-inspect-holder', `${t.first_name} ${t.last_name} (${t.account_number})`);
        setText('admin-inspect-counterparty', `${t.counterparty_name} (${t.counterparty_account_number || 'N/A'})`);
        setText('admin-inspect-type', `${t.transaction_type.toUpperCase()} / ${t.direction.toUpperCase()}`);
        setText('admin-inspect-amount', t.amount_formatted);
        setText('admin-inspect-balance', t.balance_after_formatted);
        setText('admin-inspect-desc', t.description);
        setText('admin-inspect-status', t.status);
        setText('admin-inspect-flag', t.is_flagged ? `YES (${t.flagged_reason})` : 'NO');

        UI.openModal('admin-tx-inspect-modal');
    } catch (err) {
        UI.showToast('Unable to inspect transaction: ' + err.message, 'error');
    }
}

// 5. System Audit Logs
async function loadAuditLogs() {
    const tbody = document.getElementById('admin-audit-tbody');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="6" class="empty-state">Loading system audit records...</td></tr>`;

    try {
        const res = await API.get('/api/admin.php', {
            action: 'audit_logs',
            page: adminState.auditPage,
            limit: adminState.auditLimit,
            search: adminState.auditSearch
        });

        const { logs, pagination } = res.data;
        renderAuditLogsTable(logs);
        renderAuditPagination(pagination);
    } catch (err) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-state" style="color:var(--danger-600)">Failed to load audit logs: ${escapeHtml(err.message)}</td></tr>`;
    }
}

function renderAuditLogsTable(logs) {
    const tbody = document.getElementById('admin-audit-tbody');
    if (!tbody) return;

    if (!logs || logs.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty-state">No audit logs matching query.</td></tr>`;
        return;
    }

    let html = '';
    logs.forEach(l => {
        html += `
            <tr>
                <td>${l.created_at}</td>
                <td><span class="audit-action-chip">${escapeHtml(l.action)}</span></td>
                <td>
                    <div style="font-weight: 500;">${escapeHtml(l.user)}</div>
                    <span class="role-tag ${l.role.toLowerCase()}">${escapeHtml(l.role)}</span>
                </td>
                <td style="font-family: monospace; font-size: 12px; color: var(--text-muted);">${escapeHtml(l.ip_address)}</td>
                <td style="font-size: 11px; color: var(--text-muted); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${escapeHtml(l.user_agent || '-')}</td>
                <td style="font-size: 12.5px; color: var(--text-secondary);">${escapeHtml(l.details || '-')}</td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function renderAuditPagination(p) {
    const wrap = document.getElementById('admin-audit-pagination-wrap');
    if (!wrap) return;

    if (p.total === 0) {
        wrap.innerHTML = `<span style="font-size: 12px; color: var(--text-muted);">0 logs</span>`;
        return;
    }

    let html = `
        <span style="font-size: 13px; color: var(--text-muted);">Showing page ${p.page} of ${p.pages} (${p.total} total logs)</span>
        <div class="pagination-controls">
            <button class="page-btn" ${p.page <= 1 ? 'disabled' : ''} onclick="changeAuditPage(${p.page - 1})">Prev</button>
    `;

    for (let i = 1; i <= p.pages; i++) {
        if (i === 1 || i === p.pages || (i >= p.page - 1 && i <= p.page + 1)) {
            html += `<button class="page-btn ${i === p.page ? 'active' : ''}" onclick="changeAuditPage(${i})">${i}</button>`;
        }
    }

    html += `
            <button class="page-btn" ${p.page >= p.pages ? 'disabled' : ''} onclick="changeAuditPage(${p.page + 1})">Next</button>
        </div>
    `;

    wrap.innerHTML = html;
}

function changeAuditPage(p) {
    adminState.auditPage = p;
    loadAuditLogs();
}

function setupAuditEvents() {
    const search = document.getElementById('audit-search-input');
    if (search) {
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                adminState.auditSearch = search.value.trim();
                adminState.auditPage = 1;
                loadAuditLogs();
            }, 300);
        });
    }
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val !== null && val !== undefined ? val : '-';
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
