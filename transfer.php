<?php
// SDBANK Funds Transfer Portal (INR ₹ Standard)
declare(strict_types=1);

$activeNav = 'transfer';
$pageTitle = 'Fund Transfer';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 820px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Transfer Money</h2>
        </div>

        <div class="card-body">
            <!-- 7-Step Progress Indicators -->
            <div class="wizard-steps">
                <div class="wizard-step-item active" id="step-indicator-1">
                    <div class="step-circle">1</div>
                    <div class="step-label">Debit A/C</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-2">
                    <div class="step-circle">2</div>
                    <div class="step-label">Beneficiary</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-3">
                    <div class="step-circle">3</div>
                    <div class="step-label">Amount & Mode</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-4">
                    <div class="step-circle">4</div>
                    <div class="step-label">Remarks</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-5">
                    <div class="step-circle">5</div>
                    <div class="step-label">Review</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-6">
                    <div class="step-circle">6</div>
                    <div class="step-label">Confirm</div>
                </div>
                <div class="wizard-step-item" id="step-indicator-7">
                    <div class="step-circle">7</div>
                    <div class="step-label">Receipt</div>
                </div>
            </div>

            <!-- Multi-Step Panes -->
            <div id="wizard-panes-container">
                <!-- Step 1: Select Debit Account -->
                <div id="wizard-step-pane-1">
                    <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Step 1: Choose Source Debit Account</div>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                        Select which of your active SDBANK accounts will fund this transfer.
                    </p>

                    <div class="form-group">
                        <label class="form-label" for="sender-account-select">Select Debit Account <span class="required">*</span></label>
                        <select id="sender-account-select" class="form-control" style="height: 48px;">
                            <option value="">Loading accounts...</option>
                        </select>
                        <div id="selected-sender-balance" style="display: none; font-size: 13px; font-weight: 600; color: var(--accent-700); margin-top: 8px;"></div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; margin-top: 24px;">
                        <button type="button" class="btn btn-primary" data-wizard-next>
                            <span>Next: Choose Payee</span>
                            <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Select Recipient -->
                <div id="wizard-step-pane-2" style="display: none;">
                    <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Step 2: Beneficiary Details</div>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                        Select a saved contact from your directory or transfer directly using Account Number & IFSC.
                    </p>

                    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; cursor: pointer;">
                            <input type="radio" name="recipient_mode" value="beneficiary" checked>
                            <span>Saved Beneficiary</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 13.5px; cursor: pointer;">
                            <input type="radio" name="recipient_mode" value="manual">
                            <span>One-Time Direct Transfer</span>
                        </label>
                    </div>

                    <!-- Saved Beneficiary Selection -->
                    <div id="saved-beneficiary-group" class="form-group">
                        <label class="form-label" for="beneficiary-select">Select Payee <span class="required">*</span></label>
                        <select id="beneficiary-select" class="form-control" style="height: 48px;">
                            <option value="">Loading saved payees...</option>
                        </select>
                        <div class="form-hint">
                            Want to save a new contact? <a href="/beneficiaries.php" style="color: var(--accent-600); font-weight: 500;">Go to Beneficiaries Directory</a>
                        </div>
                    </div>

                    <!-- Direct Account Number Input -->
                    <div id="manual-account-group" style="display: none;">
                        <div class="grid-cols-2">
                            <div class="form-group">
                                <label class="form-label" for="manual-recipient-account">Beneficiary Account Number <span class="required">*</span></label>
                                <div style="display: flex; gap: 8px;">
                                    <input type="text" id="manual-recipient-account" class="form-control" placeholder="e.g. 100100774302" style="flex: 1;">
                                    <button type="button" class="btn btn-secondary btn-sm" id="lookup-recipient-btn">Verify</button>
                                </div>
                                <div id="recipient-verification-status" style="margin-top: 8px; display: none;"></div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="manual-recipient-ifsc">Bank IFSC Code <span class="required">*</span></label>
                                <input type="text" id="manual-recipient-ifsc" class="form-control" placeholder="e.g. SDBK0001042 or HDFC0000060" value="<?= BANK_IFSC ?>" style="text-transform: uppercase;">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="manual-recipient-name">Beneficiary Name (Optional)</label>
                            <input type="text" id="manual-recipient-name" class="form-control" placeholder="e.g. Rajesh Kumar">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 24px;">
                        <button type="button" class="btn btn-secondary" data-wizard-prev>Back</button>
                        <button type="button" class="btn btn-primary" data-wizard-next>
                            <span>Next: Enter Amount</span>
                            <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Enter Amount & Mode -->
                <div id="wizard-step-pane-3" style="display: none;">
                    <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Step 3: Transfer Sum & Payment Mode</div>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                        Enter amount in Indian Rupees (₹) and choose settlement speed.
                    </p>

                    <div class="grid-cols-2">
                        <div class="form-group">
                            <label class="form-label" for="transfer-amount-input">Amount (₹ INR) <span class="required">*</span></label>
                            <div class="input-with-icon">
                                <span class="input-icon" style="font-weight: 700; color: var(--text-primary);">₹</span>
                                <input type="number" step="1" min="10" max="500000" id="transfer-amount-input" class="form-control" placeholder="0.00" style="font-size: 18px; font-weight: 700;">
                            </div>
                            <div class="form-hint">
                                Min: ₹ 10.00 • Max per transfer: ₹ 5,00,000.00
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="transfer-channel-select">Payment Method</label>
                            <select id="transfer-channel-select" class="form-control">
                                <option value="IMPS">IMPS (Immediate Payment Service - 24x7 Instant)</option>
                                <option value="NEFT">NEFT (National Electronic Funds Transfer)</option>
                                <option value="RTGS">RTGS (Real-Time Gross Settlement - For ₹2L+)</option>
                                <option value="UPI">UPI Direct VPA Link</option>
                            </select>
                            <div class="form-hint">Internal SDBANK transfers settle instantly with zero charge.</div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 24px;">
                        <button type="button" class="btn btn-secondary" data-wizard-prev>Back</button>
                        <button type="button" class="btn btn-primary" data-wizard-next>
                            <span>Next: Add Remarks</span>
                            <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 4: Description / Memo -->
                <div id="wizard-step-pane-4" style="display: none;">
                    <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Step 4: Transaction Remarks</div>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                        Add a reference note for your passbook and the payee's bank statement.
                    </p>

                    <div class="form-group">
                        <label class="form-label" for="transfer-description-input">Remarks / Purpose</label>
                        <input type="text" id="transfer-description-input" class="form-control" placeholder="e.g. Rent Payment, Vendor Advance, Family Support" maxlength="120" value="Fund Transfer">
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 24px;">
                        <button type="button" class="btn btn-secondary" data-wizard-prev>Back</button>
                        <button type="button" class="btn btn-primary" data-wizard-next>
                            <span>Review Summary</span>
                            <i data-lucide="chevron-right" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 5: Summary Review -->
                <div id="wizard-step-pane-5" style="display: none;">
                    <div style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Step 5: Verify Transaction Summary</div>
                    <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                        Please verify the debit account and beneficiary details prior to final authorization.
                    </p>

                    <div style="background-color: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 20px; margin-bottom: 24px;">
                        <div class="receipt-rows" style="margin-bottom: 0;">
                            <div class="receipt-row">
                                <span class="receipt-row-label">Debit Source Account:</span>
                                <strong class="receipt-row-val" id="summary-sender-acc">-</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Beneficiary:</span>
                                <strong class="receipt-row-val" id="summary-recipient-acc">-</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Payment Mode:</span>
                                <span class="receipt-row-val" id="summary-channel">IMPS</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Transfer Amount:</span>
                                <strong class="receipt-row-val" id="summary-amount" style="font-size: 18px; color: var(--primary-900);">₹ 0.00</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Processing Fee:</span>
                                <span class="receipt-row-val" id="summary-fee" style="color: var(--success-700);">₹ 0.00 (Zero Fee)</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Total Outflow Debited:</span>
                                <strong class="receipt-row-val" id="summary-total-debited" style="font-size: 18px; color: var(--primary-900);">₹ 0.00</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Remarks:</span>
                                <span class="receipt-row-val" id="summary-description">-</span>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 24px;">
                        <button type="button" class="btn btn-secondary" data-wizard-prev>Modify Details</button>
                        <button type="button" class="btn btn-primary" data-wizard-next>
                            <span>Proceed to Authorization</span>
                            <i data-lucide="shield-check" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 6: Authorization & Execution -->
                <div id="wizard-step-pane-6" style="display: none; text-align: center; padding: 20px 0;">
                    <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--accent-50); color: var(--accent-700); display: flex; align-items: center; justify-content: center; margin: 0 auto 16px auto;">
                        <i data-lucide="lock" style="width: 26px; height: 26px;"></i>
                    </div>

                    <h3 style="font-size: 18px; font-weight: 700; color: var(--text-primary);">Authorize & Dispatch Transfer</h3>
                    <p style="font-size: 13.5px; color: var(--text-secondary); max-width: 460px; margin: 8px auto 24px auto;">
                        Funds will be debited from your account and dispatched immediately through the central banking payment gateway.
                    </p>

                    <div style="display: flex; justify-content: center; gap: 14px;">
                        <button type="button" class="btn btn-secondary" data-wizard-prev>Back to Review</button>
                        <button type="button" class="btn btn-accent btn-lg" id="execute-transfer-btn">
                            <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                            <span>Confirm & Transfer Funds</span>
                        </button>
                    </div>
                </div>

                <!-- Step 7: Result & Printable Official Receipt -->
                <div id="wizard-step-pane-7" style="display: none;">
                    <div style="text-align: center; margin-bottom: 24px;">
                        <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--success-50); color: var(--success-700); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto;">
                            <i data-lucide="check" style="width: 28px; height: 28px;"></i>
                        </div>
                        <h2 style="font-size: 20px; font-weight: 700; color: var(--text-primary);">Transfer Committed Successfully</h2>
                        <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">UTR Reference generated and SMS/Email confirmation dispatched.</div>
                    </div>

                    <!-- Printable Indian Banking Receipt -->
                    <div class="receipt-box" id="official-receipt-box">
                        <div class="receipt-header">
                            <div class="receipt-logo"><?= BANK_FULL_NAME ?></div>
                            <div class="receipt-meta">Electronic Payment Advice / Transaction Receipt</div>
                            <div class="receipt-meta" id="receipt-date-time">-</div>
                        </div>

                        <div class="receipt-amount-display">
                            <div class="receipt-amount-label">Amount Transferred</div>
                            <div class="receipt-amount-val" id="receipt-amount-display">₹ 0.00</div>
                        </div>

                        <div class="receipt-rows">
                            <div class="receipt-row">
                                <span class="receipt-row-label">Transaction Reference (UTR):</span>
                                <strong class="receipt-row-val" id="receipt-ref-id" style="font-family: monospace;">-</strong>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Payment Channel:</span>
                                <span class="badge badge-neutral" id="receipt-channel">IMPS</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Remitter Account:</span>
                                <span class="receipt-row-val" id="receipt-sender">-</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Beneficiary:</span>
                                <span class="receipt-row-val" id="receipt-recipient">-</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Status:</span>
                                <span class="badge badge-success" id="receipt-status">Completed</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Remarks:</span>
                                <span class="receipt-row-val" id="receipt-desc">-</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Bank Charges:</span>
                                <span class="receipt-row-val" id="receipt-fee">₹ 0.00</span>
                            </div>
                            <div class="receipt-row">
                                <span class="receipt-row-label">Remaining Balance:</span>
                                <span class="receipt-row-val" id="receipt-balance-after" style="font-weight: 700;">-</span>
                            </div>
                        </div>

                        <div class="receipt-footer">
                            Issued by SDBANK Ltd. IFSC: <?= BANK_IFSC ?> • Registered with Reserve Bank of India.
                        </div>
                    </div>

                    <div style="display: flex; justify-content: center; gap: 14px; margin-top: 24px;" class="no-print">
                        <button type="button" class="btn btn-secondary" id="print-receipt-btn">
                            <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                            <span>Print Advice</span>
                        </button>
                        <a href="/dashboard.php" class="btn btn-primary">
                            <span>Return to Dashboard</span>
                        </a>
                        <button type="button" class="btn btn-secondary" onclick="resetWizard()">
                            <span>Another Transfer</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/transfer.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
