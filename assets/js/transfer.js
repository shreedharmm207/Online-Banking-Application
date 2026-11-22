/**
 * SDBANK Multi-Step Money Transfer Wizard Controller (INR ₹ Edition)
 * IMPS / NEFT / RTGS / Internal 24x7 settlements
 */

document.addEventListener('DOMContentLoaded', () => {
    initTransferWizard();
});

let wizardState = {
    currentStep: 1,
    accounts: [],
    beneficiaries: [],
    selectedSenderAccount: null,
    recipientType: 'beneficiary', // 'beneficiary' or 'manual'
    recipientAccountNumber: '',
    recipientIfsc: 'SDBK0001042',
    recipientName: '',
    channel: 'IMPS',
    isInternal: false,
    amount: 0.00,
    description: '',
    idempotencyKey: '',
    lastReceipt: null
};

async function initTransferWizard() {
    try {
        const accRes = await API.get('/api/accounts.php', { action: 'list' });
        wizardState.accounts = accRes.data.accounts || [];

        const benRes = await API.get('/api/beneficiaries.php', { action: 'list' });
        wizardState.beneficiaries = benRes.data.beneficiaries || [];

        renderSenderAccountsSelect();
        renderBeneficiariesList();
        setupTransferEvents();
        updateWizardUI();

        // Check if pre-selected account passed in URL query e.g. /transfer.php?account_id=...
        const urlParams = new URLSearchParams(window.location.search);
        const preAccId = parseInt(urlParams.get('account_id') || '0');
        if (preAccId > 0) {
            const select = document.getElementById('sender-account-select');
            if (select) {
                select.value = preAccId;
                select.dispatchEvent(new Event('change'));
            }
        }

        // Check if pre-selected recipient passed e.g. /transfer.php?recipient=...
        const preRecip = urlParams.get('recipient');
        if (preRecip) {
            const benSelect = document.getElementById('beneficiary-select');
            if (benSelect) {
                benSelect.value = preRecip;
                benSelect.dispatchEvent(new Event('change'));
            }
        }

    } catch (err) {
        console.error('Transfer Wizard Init Error:', err);
        UI.showToast('Failed to initialize transfer wizard: ' + err.message, 'error');
    }
}

function renderSenderAccountsSelect() {
    const select = document.getElementById('sender-account-select');
    if (!select) return;

    if (wizardState.accounts.length === 0) {
        select.innerHTML = '<option value="">No active accounts available</option>';
        return;
    }

    let html = '<option value="">-- Choose Debit Account --</option>';
    wizardState.accounts.forEach(acc => {
        const lockNotice = acc.is_locked ? ' [🔒 LOCKED FOR DEBITS]' : '';
        html += `<option value="${acc.id}" data-balance="${acc.balance}" data-num="${acc.account_number}" ${acc.is_locked ? 'disabled' : ''}>
            ${escapeHtml(acc.display_name)} (${acc.masked_account_number}) - Available: ${UI.formatCurrency(acc.balance)}${lockNotice}
        </option>`;
    });

    select.innerHTML = html;
}

function renderBeneficiariesList() {
    const benSelect = document.getElementById('beneficiary-select');
    if (!benSelect) return;

    if (wizardState.beneficiaries.length === 0) {
        benSelect.innerHTML = '<option value="">No saved payees found</option>';
        return;
    }

    let html = '<option value="">-- Select Saved Payee --</option>';
    wizardState.beneficiaries.forEach(b => {
        html += `<option value="${b.account_number}" data-name="${b.beneficiary_name}" data-ifsc="${b.ifsc_code || 'SDBK0001042'}" data-bank="${b.bank_name}">
            ${b.nickname} (${b.masked_account_number} • ${b.bank_name})
        </option>`;
    });

    benSelect.innerHTML = html;
}

function setupTransferEvents() {
    // Step 1: Sender account change
    const senderSelect = document.getElementById('sender-account-select');
    if (senderSelect) {
        senderSelect.addEventListener('change', (e) => {
            const accId = parseInt(e.target.value);
            wizardState.selectedSenderAccount = wizardState.accounts.find(a => a.id === accId) || null;
            const balanceEl = document.getElementById('selected-sender-balance');
            if (balanceEl && wizardState.selectedSenderAccount) {
                balanceEl.textContent = `Available Balance: ${UI.formatCurrency(wizardState.selectedSenderAccount.balance)} • Daily Transfer Limit: ${UI.formatCurrency(wizardState.selectedSenderAccount.daily_limit)}`;
                balanceEl.style.display = 'block';
            } else if (balanceEl) {
                balanceEl.style.display = 'none';
            }
        });
    }

    // Recipient selection radio switch
    const recipRadios = document.querySelectorAll('input[name="recipient_mode"]');
    recipRadios.forEach(r => {
        r.addEventListener('change', (e) => {
            wizardState.recipientType = e.target.value;
            const benGroup = document.getElementById('saved-beneficiary-group');
            const manualGroup = document.getElementById('manual-account-group');
            if (e.target.value === 'beneficiary') {
                if (benGroup) benGroup.style.display = 'block';
                if (manualGroup) manualGroup.style.display = 'none';
            } else {
                if (benGroup) benGroup.style.display = 'none';
                if (manualGroup) manualGroup.style.display = 'block';
            }
        });
    });

    // Saved beneficiary select change
    const benSelect = document.getElementById('beneficiary-select');
    if (benSelect) {
        benSelect.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            if (opt && opt.value) {
                wizardState.recipientAccountNumber = opt.value;
                wizardState.recipientName = opt.getAttribute('data-name');
                wizardState.recipientIfsc = opt.getAttribute('data-ifsc') || 'SDBK0001042';
                wizardState.isInternal = (opt.getAttribute('data-bank') === 'SDBANK' || wizardState.recipientIfsc === 'SDBK0001042');
            } else {
                wizardState.recipientAccountNumber = '';
                wizardState.recipientName = '';
            }
        });
    }

    // Manual account number verification lookup button
    const lookupBtn = document.getElementById('lookup-recipient-btn');
    if (lookupBtn) {
        lookupBtn.addEventListener('click', async () => {
            const input = document.getElementById('manual-recipient-account');
            const accNum = input ? input.value.trim() : '';
            if (!accNum) {
                UI.showToast('Please enter an account number to verify.', 'warning');
                return;
            }

            UI.setBtnLoading(lookupBtn, true, 'Verifying...');
            const statusEl = document.getElementById('recipient-verification-status');

            try {
                const res = await API.get('/api/beneficiaries.php', { action: 'lookup', account_number: accNum });
                wizardState.recipientAccountNumber = accNum;
                wizardState.recipientName = res.data.holder_name || '';
                wizardState.isInternal = res.data.is_internal;
                wizardState.recipientIfsc = res.data.ifsc_code || 'SDBK0001042';

                const ifscInput = document.getElementById('manual-recipient-ifsc');
                if (ifscInput) ifscInput.value = wizardState.recipientIfsc;

                const nameInput = document.getElementById('manual-recipient-name');
                if (nameInput && res.data.holder_name) nameInput.value = res.data.holder_name;

                if (statusEl) {
                    statusEl.style.display = 'block';
                    if (res.data.is_internal) {
                        statusEl.className = 'badge badge-success';
                        statusEl.innerHTML = `✓ Verified SDBANK Account: <strong>${escapeHtml(res.data.holder_name)}</strong>`;
                    } else {
                        statusEl.className = 'badge badge-neutral';
                        statusEl.innerHTML = `✓ Other Bank Beneficiary Account`;
                    }
                }
            } catch (err) {
                if (statusEl) {
                    statusEl.style.display = 'block';
                    statusEl.className = 'badge badge-danger';
                    statusEl.textContent = 'Account verification failed.';
                }
            } finally {
                UI.setBtnLoading(lookupBtn, false);
            }
        });
    }

    // Wizard navigation buttons
    document.querySelectorAll('[data-wizard-next]').forEach(btn => {
        btn.addEventListener('click', () => {
            handleWizardNext();
        });
    });

    document.querySelectorAll('[data-wizard-prev]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (wizardState.currentStep > 1) {
                wizardState.currentStep--;
                updateWizardUI();
            }
        });
    });

    // Step 6: Final Confirm & Execute Button
    const executeBtn = document.getElementById('execute-transfer-btn');
    if (executeBtn) {
        executeBtn.addEventListener('click', async () => {
            await executeTransfer(executeBtn);
        });
    }

    // Print Receipt Button
    const printBtn = document.getElementById('print-receipt-btn');
    if (printBtn) {
        printBtn.addEventListener('click', () => {
            window.print();
        });
    }
}

async function handleWizardNext() {
    if (wizardState.currentStep === 1) {
        if (!wizardState.selectedSenderAccount) {
            UI.showToast('Please select an active debit account.', 'warning');
            return;
        }
        if (wizardState.selectedSenderAccount.is_locked) {
            UI.showToast('Selected account is currently locked for debits. Please unlock it in Account Settings.', 'error');
            return;
        }
        wizardState.currentStep = 2;
    } else if (wizardState.currentStep === 2) {
        if (wizardState.recipientType === 'beneficiary') {
            if (!wizardState.recipientAccountNumber) {
                UI.showToast('Please select a saved beneficiary.', 'warning');
                return;
            }
        } else {
            const input = document.getElementById('manual-recipient-account');
            const accNum = input ? input.value.trim() : '';
            if (!accNum) {
                UI.showToast('Please specify the recipient account number.', 'warning');
                return;
            }
            wizardState.recipientAccountNumber = accNum;

            const ifscInput = document.getElementById('manual-recipient-ifsc');
            wizardState.recipientIfsc = ifscInput && ifscInput.value.trim() ? ifscInput.value.trim().toUpperCase() : 'SDBK0001042';

            const nameInput = document.getElementById('manual-recipient-name');
            wizardState.recipientName = nameInput && nameInput.value.trim() ? nameInput.value.trim() : 'External Payee';
        }

        if (wizardState.selectedSenderAccount.account_number === wizardState.recipientAccountNumber) {
            UI.showToast('Debit account and beneficiary account cannot be identical.', 'error');
            return;
        }

        wizardState.currentStep = 3;
    } else if (wizardState.currentStep === 3) {
        const amtInput = document.getElementById('transfer-amount-input');
        const amt = parseFloat(amtInput ? amtInput.value : 0);

        if (isNaN(amt) || amt < 10.00) {
            UI.showToast('Minimum transfer amount is ₹ 10.00', 'warning');
            return;
        }
        if (amt > 500000.00) {
            UI.showToast('Maximum transfer limit per single transaction is ₹ 5,00,000.00', 'warning');
            return;
        }
        if (amt > wizardState.selectedSenderAccount.balance) {
            UI.showToast(`Insufficient funds. Your available balance is ${UI.formatCurrency(wizardState.selectedSenderAccount.balance)}`, 'error');
            return;
        }

        const channelSelect = document.getElementById('transfer-channel-select');
        if (channelSelect) wizardState.channel = channelSelect.value;

        wizardState.amount = amt;
        wizardState.currentStep = 4;
    } else if (wizardState.currentStep === 4) {
        const descInput = document.getElementById('transfer-description-input');
        wizardState.description = descInput && descInput.value.trim() ? descInput.value.trim() : 'IMPS Fund Transfer';
        
        populateConfirmationSummary();
        wizardState.currentStep = 5;
    } else if (wizardState.currentStep === 5) {
        wizardState.idempotencyKey = 'IDEM-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
        wizardState.currentStep = 6;
    }

    updateWizardUI();
}

function populateConfirmationSummary() {
    const sender = wizardState.selectedSenderAccount;
    setText('summary-sender-acc', `${sender.display_name} (${sender.masked_account_number})`);
    setText('summary-recipient-acc', `${wizardState.recipientName || 'Payee'} (${wizardState.recipientAccountNumber}) • IFSC: ${wizardState.recipientIfsc}`);
    setText('summary-channel', wizardState.channel || 'IMPS (24x7 Instant)');
    setText('summary-amount', UI.formatCurrency(wizardState.amount));
    setText('summary-fee', '₹ 0.00 (Zero Fee)');
    setText('summary-total-debited', UI.formatCurrency(wizardState.amount));
    setText('summary-description', wizardState.description);
}

async function executeTransfer(btn) {
    UI.setBtnLoading(btn, true, 'Processing Transfer...');

    try {
        const payload = {
            sender_account_id: wizardState.selectedSenderAccount.id,
            recipient_account_number: wizardState.recipientAccountNumber,
            recipient_ifsc: wizardState.recipientIfsc,
            channel: wizardState.channel,
            amount: wizardState.amount,
            description: wizardState.description,
            idempotency_key: wizardState.idempotencyKey
        };

        const res = await API.post('/api/transactions.php?action=transfer', payload);

        wizardState.lastReceipt = res.data.receipt;
        renderReceiptView(res.data.receipt);

        UI.showToast('Transfer completed successfully!', 'success', 'Transaction Successful');

        wizardState.currentStep = 7;
        updateWizardUI();

    } catch (err) {
        console.error('Transfer Execution Failed:', err);
        UI.showToast(err.message || 'Transfer failed. Your account was not debited.', 'error', 'Transaction Failed');
        UI.setBtnLoading(btn, false);
    }
}

function renderReceiptView(receipt) {
    setText('receipt-ref-id', receipt.reference_id);
    setText('receipt-date-time', receipt.timestamp);
    setText('receipt-amount-display', receipt.formatted_amount);
    setText('receipt-channel', receipt.channel || 'IMPS');
    setText('receipt-sender', `${receipt.sender_account} (${receipt.sender_ifsc})`);
    setText('receipt-recipient', `${receipt.recipient_name} (${receipt.recipient_account}) • IFSC: ${receipt.recipient_ifsc}`);
    setText('receipt-desc', receipt.description);
    setText('receipt-status', receipt.status);
    setText('receipt-fee', receipt.fee);
    setText('receipt-balance-after', receipt.balance_after);
}

function updateWizardUI() {
    for (let i = 1; i <= 7; i++) {
        const stepPane = document.getElementById(`wizard-step-pane-${i}`);
        if (stepPane) {
            stepPane.style.display = (i === wizardState.currentStep) ? 'block' : 'none';
        }

        const stepIndicator = document.getElementById(`step-indicator-${i}`);
        if (stepIndicator) {
            stepIndicator.classList.remove('active', 'completed');
            if (i === wizardState.currentStep) {
                stepIndicator.classList.add('active');
            } else if (i < wizardState.currentStep) {
                stepIndicator.classList.add('completed');
            }
        }
    }

    if (window.lucide) window.lucide.createIcons();
}

function resetWizard() {
    wizardState.currentStep = 1;
    wizardState.amount = 0;
    wizardState.description = '';
    wizardState.idempotencyKey = '';
    wizardState.lastReceipt = null;
    const form = document.getElementById('transfer-form');
    if (form) form.reset();
    updateWizardUI();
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
