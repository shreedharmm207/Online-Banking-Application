/**
 * WEBANK Customer Dashboard Controller (INR ₹ Standard)
 */

document.addEventListener('DOMContentLoaded', () => {
    loadDashboardData();
    setupDashboardEvents();
});

let monthlyChartInstance = null;

async function loadDashboardData() {
    try {
        const accountsData = await API.get('/api/accounts.php', { action: 'list' });
        renderAccountCards(accountsData.data);

        const summaryData = await API.get('/api/transactions.php', { action: 'monthly_summary' });
        renderFinancialSummary(summaryData.data);
        renderMonthlyChart(summaryData.data.monthly_chart);

        const txData = await API.get('/api/transactions.php', { limit: 5 });
        renderRecentTransactions(txData.data.transactions);

        loadNotificationsBadge();
        loadProductsSnapshot();

    } catch (err) {
        console.error('Error loading dashboard:', err);
        UI.showToast('Failed to load dashboard components: ' + err.message, 'error');
    }
}

async function loadProductsSnapshot() {
    try {
        const [fdRes, loanRes, cardRes] = await Promise.all([
            API.get('/api/fixed-deposits.php', { action: 'list' }),
            API.get('/api/loans.php', { action: 'list' }),
            API.get('/api/cards.php', { action: 'list' })
        ]);
        const fdEl = document.getElementById('dash-fd-total');
        if (fdEl && fdRes.data.summary) fdEl.textContent = fdRes.data.summary.formatted_total_invested;
        const loanEl = document.getElementById('dash-loan-total');
        if (loanEl && loanRes.data.summary) {
            const s = loanRes.data.summary;
            loanEl.textContent = s.active_count > 0 ? s.formatted_outstanding : `${s.pending_count} Pending`;
        }
        const cardEl = document.getElementById('dash-cards-count');
        if (cardEl && cardRes.data.cards) {
            const active = cardRes.data.cards.filter(c => c.status === 'active').length;
            cardEl.textContent = `${active} Active`;
        }
    } catch (e) {}
}

function renderAccountCards(data) {
    const totalBalanceEl = document.getElementById('total-balance-display');
    if (totalBalanceEl) {
        totalBalanceEl.setAttribute('data-balance-value', data.total_balance);
        totalBalanceEl.textContent = UI.formatCurrency(data.total_balance);
    }

    const accountsContainer = document.getElementById('accounts-cards-container');
    if (!accountsContainer) return;

    if (!data.accounts || data.accounts.length === 0) {
        accountsContainer.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-title">No Active Accounts Found</div>
                <p class="empty-state-text">You do not have any registered bank accounts yet.</p>
                <button class="btn btn-primary" onclick="UI.openModal('apply-account-modal')">Open an Account</button>
            </div>
        `;
        return;
    }

    let html = '';
    data.accounts.forEach((acc, index) => {
        const isPrimary = index === 0;
        const cardClass = isPrimary ? 'account-card primary' : 'account-card';
        const typeTitle = acc.display_name || (acc.account_type.charAt(0).toUpperCase() + acc.account_type.slice(1) + ' Account');

        html += `
            <div class="${cardClass}">
                <div class="account-top">
                    <div>
                        <span class="account-label">${typeTitle}</span>
                        <div class="account-val" data-balance-value="${acc.balance}">
                            ${UI.formatCurrency(acc.balance)}
                        </div>
                    </div>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        ${acc.is_locked ? '<span class="badge badge-warning">Locked</span>' : ''}
                        <span class="badge ${acc.status === 'active' ? 'badge-success' : 'badge-warning'}">
                            ${acc.status}
                        </span>
                    </div>
                </div>

                <div class="account-num-row">
                    <span>A/C:</span>
                    <strong class="account-num" id="dash-acc-num-${acc.id}">
                        ${acc.masked_account_number}
                    </strong>
                    <button type="button" class="btn btn-secondary btn-sm" style="padding: 2px 6px; height: auto;" title="Copy Account Number" onclick="UI.copyToClipboard('${acc.account_number}', 'Account Number')">
                        <i data-lucide="copy" style="width: 12px; height: 12px;"></i>
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" style="padding: 2px 6px; height: auto;" title="Toggle Account Mask" onclick="toggleDashboardAccMask(${acc.id}, '${acc.account_number}', '${acc.masked_account_number}')">
                        <i data-lucide="eye" style="width: 12px; height: 12px;"></i>
                    </button>
                </div>

                <div class="account-footer-row" style="display: flex; justify-content: space-between; align-items: center;">
                    <span class="account-meta-item">IFSC: <strong style="font-family: monospace;">${escapeHtml(acc.ifsc_code)}</strong></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="/transfer.php?account_id=${acc.id}" class="btn btn-sm ${isPrimary ? 'btn-accent' : 'btn-primary'}" style="padding: 4px 10px; font-size: 12px;">
                            Transfer
                        </a>
                        <a href="/accounts.php" class="btn btn-secondary btn-sm" style="padding: 4px 10px; font-size: 12px;">
                            Manage
                        </a>
                    </div>
                </div>
            </div>
        `;
    });

    accountsContainer.innerHTML = html;
    UI.updateBalanceDisplays();
    if (window.lucide) window.lucide.createIcons();
}

function toggleDashboardAccMask(id, fullNumber, maskedNumber) {
    const el = document.getElementById(`dash-acc-num-${id}`);
    if (!el) return;
    if (el.textContent.trim() === maskedNumber) {
        el.textContent = fullNumber;
    } else {
        el.textContent = maskedNumber;
    }
}

function renderFinancialSummary(data) {
    if (!data || !data.current_month) return;
    const cur = data.current_month;

    const incomeEl = document.getElementById('monthly-income-val');
    if (incomeEl) incomeEl.textContent = UI.formatCurrency(cur.income);

    const expenseEl = document.getElementById('monthly-expense-val');
    if (expenseEl) expenseEl.textContent = UI.formatCurrency(cur.expense);

    const netEl = document.getElementById('monthly-net-val');
    if (netEl) {
        netEl.textContent = (cur.net >= 0 ? '+' : '-') + UI.formatCurrency(Math.abs(cur.net));
        netEl.style.color = cur.net >= 0 ? 'var(--success-700)' : 'var(--danger-700)';
    }
}

function renderMonthlyChart(chartData) {
    const ctx = document.getElementById('monthlyActivityChart');
    if (!ctx || !window.Chart) return;
    window.__lastMonthlyChartData = chartData;

    if (monthlyChartInstance) {
        monthlyChartInstance.destroy();
    }

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#cbd5e1' : '#475569';
    const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : '#f1f5f9';

    monthlyChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Credits (Inflow)',
                    data: chartData.income,
                    backgroundColor: isDark ? '#3b82f6' : '#1d4ed8',
                    borderRadius: 4,
                    barPercentage: 0.6
                },
                {
                    label: 'Debits (Outflow)',
                    data: chartData.expense,
                    backgroundColor: isDark ? '#334155' : '#cbd5e1',
                    borderRadius: 4,
                    barPercentage: 0.6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: textColor,
                        boxWidth: 12,
                        font: { family: 'Inter', size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: ${UI.formatCurrency(ctx.parsed.y)}`
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textColor, font: { family: 'Inter', size: 12 } }
                },
                y: {
                    grid: { color: gridColor },
                    ticks: {
                        color: textColor,
                        font: { family: 'Inter', size: 11 },
                        callback: (val) => '₹ ' + Number(val).toLocaleString('en-IN')
                    }
                }
            }
        }
    });
}

window.addEventListener('webank:themechange', () => {
    if (window.__lastMonthlyChartData) renderMonthlyChart(window.__lastMonthlyChartData);
});

function renderRecentTransactions(transactions) {
    const container = document.getElementById('recent-transactions-tbody');
    if (!container) return;

    if (!transactions || transactions.length === 0) {
        container.innerHTML = `<tr><td colspan="5" class="empty-state">No transaction records found.</td></tr>`;
        return;
    }

    let html = '';
    transactions.forEach(t => {
        const isCredit = t.direction === 'credit';
        const sign = isCredit ? '+' : '-';
        const channelBadge = `<span class="badge badge-neutral" style="font-size:10.5px;">${t.transfer_channel || 'IMPS'}</span>`;

        html += `
            <tr>
                <td>
                    <div style="font-weight: 600; color: var(--text-primary);">${escapeHtml(t.counterparty_name)}</div>
                    <div style="font-size: 11.5px; color: var(--text-muted); font-family: monospace;">Ref: ${escapeHtml(t.reference_id)}</div>
                </td>
                <td>
                    ${channelBadge}
                    <span style="font-size:12px; color:var(--text-secondary); margin-left:4px;">${escapeHtml(t.transaction_type)}</span>
                </td>
                <td>${t.formatted_date}</td>
                <td>
                    <span class="badge ${t.status === 'completed' ? 'badge-success' : (t.status === 'pending' ? 'badge-warning' : 'badge-danger')}">
                        ${t.status}
                    </span>
                </td>
                <td style="text-align: right; font-weight: 600; font-family: monospace;">
                    <span style="color: ${isCredit ? 'var(--success-700)' : 'var(--danger-700)'}">
                        ${sign}${UI.formatCurrency(t.amount)}
                    </span>
                </td>
            </tr>
        `;
    });

    container.innerHTML = html;
}

async function loadNotificationsBadge() {
    try {
        const notifData = await API.get('/api/notifications.php', { action: 'list' });
        const badge = document.getElementById('notif-unread-badge');
        if (badge) {
            const count = notifData.data.unread_count || 0;
            if (count > 0) {
                badge.textContent = count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        }
    } catch (e) {}
}

function setupDashboardEvents() {
    const balanceToggleBtn = document.getElementById('balance-visibility-toggle');
    if (balanceToggleBtn) {
        balanceToggleBtn.addEventListener('click', () => {
            UI.toggleBalanceVisibility();
        });
    }

    // Quick Deposit Form
    const depositForm = document.getElementById('quick-deposit-form');
    if (depositForm) {
        depositForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = depositForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Crediting Funds...');

            try {
                const res = await API.postForm('/api/transactions.php?action=deposit', depositForm);
                UI.showToast(`₹ ${res.data.amount.toLocaleString('en-IN')} deposited successfully. Ref: ${res.data.reference_id}`, 'success');
                UI.closeModal('deposit-modal');
                depositForm.reset();
                loadDashboardData();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }

    // Quick Withdraw Form
    const withdrawForm = document.getElementById('quick-withdraw-form');
    if (withdrawForm) {
        withdrawForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = withdrawForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Debiting Funds...');

            try {
                const res = await API.postForm('/api/transactions.php?action=withdraw', withdrawForm);
                UI.showToast(`₹ ${res.data.amount.toLocaleString('en-IN')} withdrawn successfully. Ref: ${res.data.reference_id}`, 'success');
                UI.closeModal('withdraw-modal');
                withdrawForm.reset();
                loadDashboardData();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
