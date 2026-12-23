<?php
// WEBANK Enterprise Customer Directory & Dossier Management
declare(strict_types=1);

$activeNav = 'customers';
$pageTitle = 'Customer Directory';
$adminPageAttr = 'customers';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Customers</h1>
    </div>
</div>

<!-- Customer Filters Toolbar -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-body" style="padding: 16px 20px;">
        <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
            <div style="flex: 1; min-width: 260px;">
                <div class="input-with-icon">
                    <i data-lucide="search" class="input-icon" style="width: 15px; height: 15px;"></i>
                    <input type="text" id="customers-search-input" class="form-control" placeholder="Search by name, email, phone, PAN...">
                </div>
            </div>

            <div style="min-width: 160px;">
                <select id="customers-status-filter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="suspended">Suspended Only</option>
                    <option value="inactive">Inactive Only</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Customer Directory Table -->
<div class="card">
    <div class="table-responsive">
        <table class="bank-table">
            <thead>
                <tr>
                    <th>Customer Name & Email</th>
                    <th>Phone & PAN</th>
                    <th>Jurisdiction</th>
                    <th>Accounts</th>
                    <th>Aggregate Balance</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody id="admin-customers-tbody">
                <tr>
                    <td colspan="7" class="empty-state">Loading registered customers...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-wrap" id="customers-pagination-wrap">
        <!-- Rendered by JS -->
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
