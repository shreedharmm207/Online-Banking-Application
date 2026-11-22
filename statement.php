<?php
// SDBANK Bank Statement Generator
declare(strict_types=1);

$activeNav = 'statement';
$pageTitle = 'Bank Statements';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;" class="no-print">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Account Statement</h1>
    </div>
    <div>
        <button type="button" class="btn btn-secondary" id="print-statement-btn">
            <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
            <span>Print / PDF</span>
        </button>
    </div>
</div>

<!-- Statement Filter Card -->
<div class="card no-print" style="margin-bottom: 24px;">
    <div class="card-body">
        <form id="statement-filter-form">
            <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-end;">
                <div class="form-group" style="flex: 2; min-width: 240px; margin-bottom: 0;">
                    <label class="form-label" for="statement-account-select">Select Bank Account <span class="required">*</span></label>
                    <select id="statement-account-select" class="form-control" required>
                        <option value="">Loading accounts...</option>
                    </select>
                </div>

                <div class="form-group" style="flex: 1; min-width: 160px; margin-bottom: 0;">
                    <label class="form-label" for="statement-start-date">Start Date</label>
                    <input type="date" id="statement-start-date" class="form-control" required>
                </div>

                <div class="form-group" style="flex: 1; min-width: 160px; margin-bottom: 0;">
                    <label class="form-label" for="statement-end-date">End Date</label>
                    <input type="date" id="statement-end-date" class="form-control" required>
                </div>

                <div style="margin-bottom: 0;">
                    <button type="submit" class="btn btn-primary" id="generate-statement-btn">
                        <i data-lucide="refresh-cw" style="width: 14px; height: 14px;"></i>
                        <span>Generate Statement</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Generated Statement Document View -->
<div id="statement-view-container">
    <div class="card">
        <div class="card-body">
            <div class="empty-state">Select account and period to generate official bank statement.</div>
        </div>
    </div>
</div>

<script src="/assets/js/statement.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
