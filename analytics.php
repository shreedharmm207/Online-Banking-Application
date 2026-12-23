<?php
// WEBANK Expense & Cashflow Analytics
declare(strict_types=1);

$activeNav = 'analytics';
$pageTitle = 'Expense Analytics';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
    <h1 style="font-size: 22px; font-weight: 700; color: var(--text-primary); margin: 0;">Expense Analytics</h1>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <select class="form-control" id="an-account-filter" style="width: auto; min-width: 190px; height: 38px;" onchange="loadAnalytics()">
            <option value="">All Accounts</option>
        </select>
        <select class="form-control" id="an-range-filter" style="width: auto; min-width: 150px; height: 38px;" onchange="loadAnalytics()">
            <option value="all">All Time</option>
            <option value="month">This Month</option>
            <option value="3m">Last 3 Months</option>
            <option value="6m">Last 6 Months</option>
        </select>
    </div>
</div>

<!-- KPI Strip -->
<div class="grid-cols-4" style="margin-bottom: 22px;">
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Total Inflow</span><div class="metric-icon-box" style="background:var(--success-50);color:var(--success-700);"><i data-lucide="arrow-down-left" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="an-income" style="color:var(--success-700);">₹ 0.00</div>
    </div>
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Total Spending</span><div class="metric-icon-box" style="background:var(--danger-50);color:var(--danger-700);"><i data-lucide="arrow-up-right" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="an-expense" style="color:var(--danger-700);">₹ 0.00</div>
    </div>
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Savings Rate</span><div class="metric-icon-box"><i data-lucide="percent" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="an-savings-rate">0%</div>
    </div>
    <div class="metric-card">
        <div class="metric-header"><span class="metric-label">Top Spend Category</span><div class="metric-icon-box"><i data-lucide="tag" style="width:18px;height:18px;"></i></div></div>
        <div class="metric-value" id="an-top-cat" style="font-size:20px;">-</div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid-cols-3" style="margin-bottom: 24px;">
    <div class="card" style="grid-column: span 2; margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Monthly Income vs Spending</h3></div>
        <div class="card-body"><div style="height:260px;"><canvas id="anTrendChart"></canvas></div></div>
    </div>
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Spending by Category</h3></div>
        <div class="card-body"><div style="height:260px;"><canvas id="anCategoryChart"></canvas></div></div>
    </div>
</div>

<!-- Category Breakdown & Summary Insights -->
<div class="grid-cols-2" style="margin-bottom: 24px;">
    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Category Breakdown</h3></div>
        <div class="card-body" id="an-cat-bars">
            <div class="empty-state">Loading breakdown...</div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 0;">
        <div class="card-header"><h3 class="card-title">Account Summary Notes</h3></div>
        <div class="card-body">
            <div id="an-insights-list" style="display:flex;flex-direction:column;gap:10px;">
                <div class="empty-state">Calculating insights...</div>
            </div>
            <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border-subtle);">
                <div style="font-size:12.5px;font-weight:600;color:var(--text-secondary);margin-bottom:8px;">Payment Channel Mix</div>
                <div id="an-channels-list" style="display:flex;flex-wrap:wrap;gap:8px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Inline Recategorize Table -->
<div class="card">
    <div class="card-header"><h3 class="card-title">Recent Debits & Categories</h3></div>
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Counterparty / Reference</th>
                    <th>Channel</th>
                    <th>Date</th>
                    <th>Category</th>
                    <th style="text-align:right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody id="an-tx-tbody">
                <tr><td colspan="5" class="empty-state">Loading debit transactions...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
const CATEGORIES = ['Bills', 'Shopping', 'Food & Dining', 'Travel', 'Utilities', 'Transfer', 'Cash', 'Investment', 'Loan EMI', 'Education', 'QR Payment', 'Health', 'General'];
const CHART_COLORS = ['#0a192f', '#1d4ed8', '#3b82f6', '#60a5fa', '#64748b', '#0f766e', '#d97706', '#dc2626', '#475569'];
let trendChart = null;
let catChart = null;

document.addEventListener('DOMContentLoaded', async () => {
    await loadAnalyticsAccounts();
    loadAnalytics();
});

async function loadAnalyticsAccounts() {
    try {
        const res = await API.get('/api/accounts.php', { action: 'list' });
        const sel = document.getElementById('an-account-filter');
        (res.data.accounts || []).forEach(a => {
            const opt = document.createElement('option');
            opt.value = a.id;
            opt.textContent = `${a.display_name} (${a.masked_account_number})`;
            sel.appendChild(opt);
        });
    } catch (e) {}
}

async function loadAnalytics() {
    const account_id = document.getElementById('an-account-filter').value;
    const range = document.getElementById('an-range-filter').value;

    try {
        const res = await API.get('/api/analytics.php', { action: 'summary', account_id, range });
        const { kpis, categories, channels, monthly, insights, transactions } = res.data;

        document.getElementById('an-income').textContent = kpis.formatted_income || '₹ 0.00';
        document.getElementById('an-expense').textContent = kpis.formatted_expense || '₹ 0.00';
        document.getElementById('an-savings-rate').textContent = `${kpis.savings_rate}%`;
        document.getElementById('an-top-cat').textContent = kpis.top_category || '-';

        renderTrendChart(monthly);
        renderCategoryChart(categories);
        renderCategoryBars(categories);
        renderInsights(insights, channels);
        renderDebitTable(transactions);
    } catch (err) {
        UI.showToast('Failed to load analytics: ' + err.message, 'error');
    }
}

function renderTrendChart(monthly) {
    const ctx = document.getElementById('anTrendChart');
    if (!ctx || !window.Chart) return;
    if (trendChart) trendChart.destroy();
    trendChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: monthly.labels,
            datasets: [
                { label: 'Income', data: monthly.income, backgroundColor: '#1d4ed8', borderRadius: 4, barPercentage: 0.65 },
                { label: 'Spending', data: monthly.expense, backgroundColor: '#cbd5e1', borderRadius: 4, barPercentage: 0.65 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { boxWidth: 12, font: { family: 'Inter', size: 12 } } } },
            scales: {
                x: { grid: { display: false } },
                y: { grid: { color: '#f1f5f9' }, ticks: { callback: v => '₹ ' + Number(v).toLocaleString('en-IN') } }
            }
        }
    });
}

function renderCategoryChart(categories) {
    const ctx = document.getElementById('anCategoryChart');
    if (!ctx || !window.Chart) return;
    if (catChart) catChart.destroy();
    if (!categories.length) {
        catChart = null;
        return;
    }
    catChart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: categories.map(c => c.category),
            datasets: [{
                data: categories.map(c => c.total),
                backgroundColor: CHART_COLORS.slice(0, categories.length),
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { family: 'Inter', size: 11 } } },
                tooltip: { callbacks: { label: c => ` ${c.label}: ${UI.formatCurrency(c.parsed)}` } }
            }
        }
    });
}

function renderCategoryBars(categories) {
    const el = document.getElementById('an-cat-bars');
    if (!categories.length) {
        el.innerHTML = '<div class="empty-state">No debit spending found in this period.</div>';
        return;
    }
    el.innerHTML = categories.map((c, i) => `
        <div style="margin-bottom: 14px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;">
                <span style="font-weight:600;">${escapeHtml(c.category)} <span style="color:var(--text-muted);font-weight:400;">(${c.count})</span></span>
                <span style="font-family:monospace;">${c.formatted_total} (${c.percentage}%)</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width:${c.percentage}%;background:${CHART_COLORS[i % CHART_COLORS.length]};"></div>
            </div>
        </div>
    `).join('');
}

function renderInsights(insights, channels) {
    const el = document.getElementById('an-insights-list');
    el.innerHTML = insights.length
        ? insights.map(text => `<div style="padding:10px 14px;background:var(--bg-subtle);border-left:3px solid var(--accent-700);border-radius:4px;font-size:13px;color:var(--text-secondary);">${escapeHtml(text)}</div>`).join('')
        : '<div class="empty-state">Make a few transactions to generate account notes.</div>';

    const chEl = document.getElementById('an-channels-list');
    chEl.innerHTML = channels.map(ch => `<span class="badge badge-neutral" style="padding:5px 10px;">${escapeHtml(ch.channel)}: ${ch.formatted_total}</span>`).join('');
}

function renderDebitTable(list) {
    const tbody = document.getElementById('an-tx-tbody');
    if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty-state">No debit transactions in selected range.</td></tr>';
        return;
    }
    tbody.innerHTML = list.map(t => {
        const opts = CATEGORIES.map(cat => `<option value="${cat}" ${cat === t.category ? 'selected' : ''}>${cat}</option>`).join('');
        return `
            <tr>
                <td>
                    <div style="font-weight:600;">${escapeHtml(t.counterparty_name)}</div>
                    <div style="font-size:11.5px;color:var(--text-muted);font-family:monospace;">${escapeHtml(t.reference_id)}</div>
                </td>
                <td><span class="badge badge-neutral">${escapeHtml(t.channel)}</span></td>
                <td>${t.formatted_date}</td>
                <td>
                    <select class="form-control" style="height:32px;font-size:12.5px;width:auto;min-width:130px;" onchange="recategorizeTx(${t.id}, this.value)">
                        ${opts}
                    </select>
                </td>
                <td style="text-align:right;font-family:monospace;font-weight:600;color:var(--danger-700);">-${t.formatted_amount}</td>
            </tr>
        `;
    }).join('');
}

async function recategorizeTx(txId, category) {
    try {
        const res = await API.post('/api/analytics.php?action=recategorize', { transaction_id: txId, category });
        UI.showToast(res.message, 'success');
        loadAnalytics();
    } catch (err) {
        UI.showToast(err.message, 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
