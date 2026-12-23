/**
 * WEBANK Bank Statement Generator Controller (INR ₹ Standard)
 */

document.addEventListener('DOMContentLoaded', () => {
    initStatementPage();
});

async function initStatementPage() {
    try {
        const accRes = await API.get('/api/accounts.php', { action: 'list' });
        const select = document.getElementById('statement-account-select');
        if (select) {
            let html = '';
            (accRes.data.accounts || []).forEach(a => {
                html += `<option value="${a.id}">${escapeHtml(a.display_name)} (${a.masked_account_number}) - Balance: ${a.formatted_balance}</option>`;
            });
            select.innerHTML = html;
        }

        // Set default date range: Current Month
        const now = new Date();
        const firstDay = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().split('T')[0];
        const today = now.toISOString().split('T')[0];

        const startInput = document.getElementById('statement-start-date');
        const endInput = document.getElementById('statement-end-date');
        if (startInput) startInput.value = firstDay;
        if (endInput) endInput.value = today;

        // Check if account_id query param passed e.g. /statement.php?account_id=...
        const urlParams = new URLSearchParams(window.location.search);
        const preAcc = urlParams.get('account_id');
        if (preAcc && select) {
            select.value = preAcc;
        }

        setupStatementEvents();
        generateStatement();

    } catch (err) {
        console.error('Statement Init Error:', err);
    }
}

function setupStatementEvents() {
    const form = document.getElementById('statement-filter-form');
    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            generateStatement();
        });
    }

    const printBtn = document.getElementById('print-statement-btn');
    if (printBtn) {
        printBtn.addEventListener('click', () => {
            window.print();
        });
    }
}

async function generateStatement() {
    const accountSelect = document.getElementById('statement-account-select');
    const startInput = document.getElementById('statement-start-date');
    const endInput = document.getElementById('statement-end-date');

    const accountId = accountSelect ? accountSelect.value : '';
    const startDate = startInput ? startInput.value : '';
    const endDate = endInput ? endInput.value : '';

    if (!accountId) {
        UI.showToast('Please select a bank account.', 'warning');
        return;
    }

    const submitBtn = document.getElementById('generate-statement-btn');
    UI.setBtnLoading(submitBtn, true, 'Generating Statement...');

    try {
        const res = await API.get('/api/transactions.php', {
            action: 'statement',
            account_id: accountId,
            start_date: startDate,
            end_date: endDate
        });

        renderStatementDocument(res.data);
    } catch (err) {
        UI.showToast('Failed to generate statement: ' + err.message, 'error');
    } finally {
        UI.setBtnLoading(submitBtn, false);
    }
}

function renderStatementDocument(data) {
    const container = document.getElementById('statement-view-container');
    if (!container) return;

    const { bank_info, customer, account, period, summary, transactions } = data;

    let txRows = '';
    if (transactions.length === 0) {
        txRows = `<tr><td colspan="6" class="empty-state">No transaction entries found for the selected period.</td></tr>`;
    } else {
        transactions.forEach(t => {
            const isCredit = t.direction === 'credit';
            txRows += `
                <tr>
                    <td>${t.date}</td>
                    <td style="font-family: monospace; font-size: 11.5px;">${escapeHtml(t.reference_id)}</td>
                    <td>
                        <div style="font-weight: 500;">${escapeHtml(t.description)}</div>
                        <div style="font-size: 11px; color: var(--text-muted);">${escapeHtml(t.counterparty)}</div>
                    </td>
                    <td><span class="badge badge-neutral">${escapeHtml(t.channel || 'IMPS')}</span></td>
                    <td style="text-align: right; font-weight: 600; font-family: monospace;">
                        <span style="color: ${isCredit ? 'var(--success-700)' : 'var(--danger-700)'}">
                            ${t.formatted_amount}
                        </span>
                    </td>
                    <td style="text-align: right; font-family: monospace;">${t.formatted_balance_after}</td>
                </tr>
            `;
        });
    }

    container.innerHTML = `
        <div class="card" style="padding: 32px; background: var(--bg-surface);">
            <!-- Official Bank Letterhead -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 24px; border-bottom: 2px solid var(--primary-900); margin-bottom: 28px;">
                <div>
                    <div style="font-size: 26px; font-weight: 800; color: var(--primary-900); letter-spacing: 0.5px;">${escapeHtml(bank_info.name)}</div>
                    <div style="font-size: 12.5px; color: var(--text-secondary); margin-top: 4px;">${escapeHtml(bank_info.headquarters)}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">
                        IFSC Code: <strong style="font-family: monospace; color: var(--text-primary);">${escapeHtml(bank_info.ifsc)}</strong> | MICR: ${escapeHtml(bank_info.micr)} | Branch: ${escapeHtml(bank_info.branch)}
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 16px; font-weight: 700; color: var(--text-primary); text-transform: uppercase;">Official Account Statement</div>
                    <div style="font-size: 12px; color: var(--text-secondary); margin-top: 4px;">Statement Period:</div>
                    <div style="font-size: 13.5px; font-weight: 600; color: var(--accent-700);">${period.start_date} – ${period.end_date}</div>
                </div>
            </div>

            <!-- Customer & Account Summary Grid -->
            <div class="grid-cols-2" style="margin-bottom: 28px;">
                <div style="background-color: var(--bg-subtle); padding: 18px; border-radius: var(--radius-md);">
                    <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px;">Account Holder</div>
                    <div style="font-size: 15px; font-weight: 700; color: var(--text-primary);">${escapeHtml(customer.name)}</div>
                    <div style="font-size: 12.5px; color: var(--text-secondary); margin-top: 2px;">${escapeHtml(customer.email)} • ${escapeHtml(customer.phone)}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">PAN: <strong style="font-family: monospace;">${escapeHtml(customer.pan)}</strong></div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Address: ${escapeHtml(customer.address)}</div>
                </div>

                <div style="background-color: var(--bg-subtle); padding: 18px; border-radius: var(--radius-md);">
                    <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px;">Account Portfolio</div>
                    <div style="font-size: 15px; font-weight: 700; color: var(--text-primary); font-family: monospace;">A/C Number: ${escapeHtml(account.account_number)}</div>
                    <div style="font-size: 12.5px; color: var(--text-secondary); margin-top: 2px;">${escapeHtml(account.type)} • Currency: ${escapeHtml(account.currency)}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">IFSC: <strong>${escapeHtml(bank_info.ifsc)}</strong></div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Activity: ${summary.transaction_count} transaction entries recorded</div>
                </div>
            </div>

            <!-- Financial Position Metrics Banner -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; margin-bottom: 28px; background: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 16px;">
                <div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 500;">Opening Balance</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 4px;">${summary.formatted_opening_balance}</div>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 500;">Total Credits (Deposits)</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--success-700); margin-top: 4px;">+${summary.formatted_total_credits}</div>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 500;">Total Debits (Outflow)</div>
                    <div style="font-size: 18px; font-weight: 700; color: var(--danger-700); margin-top: 4px;">-${summary.formatted_total_debits}</div>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-weight: 500;">Closing Balance</div>
                    <div style="font-size: 18px; font-weight: 800; color: var(--primary-900); margin-top: 4px;">${summary.formatted_closing_balance}</div>
                </div>
            </div>

            <!-- Detailed Transactions Ledger -->
            <div style="margin-bottom: 28px;">
                <div style="font-size: 14px; font-weight: 600; margin-bottom: 12px; color: var(--text-primary);">Itemized Passbook Entries</div>
                <div class="table-responsive">
                    <table class="bank-table">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Reference / UTR</th>
                                <th>Particulars / Counterparty</th>
                                <th>Channel</th>
                                <th style="text-align: right;">Amount (₹)</th>
                                <th style="text-align: right;">Balance (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${txRows}
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Legal Disclaimer -->
            <div style="border-top: 1px solid var(--border-subtle); padding-top: 16px; font-size: 11.5px; color: var(--text-muted); line-height: 1.6;">
                This electronic account statement is computer-generated and verified by the WEBANK Central Processing Unit. Deposit accounts with WEBANK are insured by DICGC (Deposit Insurance and Credit Guarantee Corporation) up to ₹5,00,000 per depositor. For queries, visit your home branch or call 1800-WEBANK-HELP.
            </div>
        </div>
    `;
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
