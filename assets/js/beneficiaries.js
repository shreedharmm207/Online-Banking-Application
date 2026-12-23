/**
 * WEBANK Beneficiary Management Controller
 */

let beneficiariesData = [];

document.addEventListener('DOMContentLoaded', () => {
    initBeneficiariesPage();
});

async function initBeneficiariesPage() {
    loadBeneficiaries();
    setupBeneficiaryEvents();
}

async function loadBeneficiaries() {
    const container = document.getElementById('beneficiaries-list-container');
    if (!container) return;

    try {
        const searchInput = document.getElementById('beneficiary-search-input');
        const query = searchInput ? searchInput.value.trim() : '';

        const res = await API.get('/api/beneficiaries.php', { action: 'list', search: query });
        beneficiariesData = res.data.beneficiaries || [];
        renderBeneficiaries(beneficiariesData);
    } catch (err) {
        container.innerHTML = `<div class="empty-state" style="color:var(--danger-600)">Failed to load beneficiaries: ${escapeHtml(err.message)}</div>`;
    }
}

function renderBeneficiaries(beneficiaries) {
    const container = document.getElementById('beneficiaries-list-container');
    if (!container) return;

    if (beneficiaries.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-title">No Beneficiaries Saved</div>
                <p class="empty-state-text">Add trusted recipients to quickly send money and manage repeat transfers.</p>
                <button type="button" class="btn btn-primary" onclick="UI.openModal('add-beneficiary-modal')">Add New Beneficiary</button>
            </div>
        `;
        return;
    }

    let html = '<div class="grid-cols-3">';
    beneficiaries.forEach(b => {
        html += `
            <div class="card" style="margin-bottom: 0;">
                <div class="card-body">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--accent-50); color: var(--accent-700); display: flex; align-items: center; justify-content: center; font-weight: 700;">
                            ${escapeHtml(b.beneficiary_name.charAt(0))}
                        </div>
                        <span class="badge badge-success">${escapeHtml(b.status)}</span>
                    </div>
                    <div style="font-size: 15px; font-weight: 600; color: var(--text-primary);">${escapeHtml(b.beneficiary_name)}</div>
                    <div style="font-size: 12px; color: var(--text-muted);">${escapeHtml(b.nickname)}</div>
                    
                    <div style="margin: 14px 0; padding: 10px; background-color: var(--bg-subtle); border-radius: var(--radius-sm); font-size: 12.5px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Account #:</span>
                            <span style="font-family: monospace; font-weight: 600;">${escapeHtml(b.masked_account_number)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 4px;">
                            <span style="color: var(--text-muted);">IFSC Code:</span>
                            <span style="font-family: monospace; font-weight: 600;">${escapeHtml(b.ifsc_code || 'WEBK0001042')}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 4px;">
                            <span style="color: var(--text-muted);">Bank:</span>
                            <span>${escapeHtml(b.bank_name)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-top: 4px;">
                            <span style="color: var(--text-muted);">Daily Limit:</span>
                            <span style="font-weight: 500;">${escapeHtml(b.formatted_daily_limit)}</span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px; justify-content: flex-end;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="removeBeneficiary(${b.id}, '${escapeHtml(b.beneficiary_name)}')">
                            Delete
                        </button>
                        <a href="/transfer.php?recipient=${encodeURIComponent(b.account_number)}" class="btn btn-accent btn-sm">
                            Send Money
                        </a>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';

    container.innerHTML = html;
}

function setupBeneficiaryEvents() {
    const searchInput = document.getElementById('beneficiary-search-input');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                loadBeneficiaries();
            }, 300);
        });
    }

    const addForm = document.getElementById('add-beneficiary-form');
    if (addForm) {
        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = addForm.querySelector('button[type="submit"]');
            UI.setBtnLoading(submitBtn, true, 'Verifying & Saving...');

            try {
                const res = await API.postForm('/api/beneficiaries.php?action=add', addForm);
                UI.showToast(res.message, 'success');
                UI.closeModal('add-beneficiary-modal');
                addForm.reset();
                loadBeneficiaries();
            } catch (err) {
                UI.showToast(err.message, 'error');
            } finally {
                UI.setBtnLoading(submitBtn, false);
            }
        });
    }
}

function removeBeneficiary(id, name) {
    UI.confirmModal(
        'Remove Beneficiary',
        `Are you sure you want to remove ${name} from your saved beneficiaries directory?`,
        async () => {
            try {
                const res = await API.post('/api/beneficiaries.php?action=delete', { id });
                UI.showToast(res.message, 'success');
                loadBeneficiaries();
            } catch (err) {
                UI.showToast(err.message, 'error');
            }
        },
        'Delete Beneficiary',
        'btn-danger'
    );
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[m]);
}
