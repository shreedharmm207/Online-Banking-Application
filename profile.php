<?php
// SDBANK Customer Profile & Security Settings
declare(strict_types=1);

$activeNav = 'profile';
$pageTitle = 'Profile & Security';
require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 820px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin: 0;">Profile & Security</h1>
    </div>

    <!-- Verified KYC Overview -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">Personal Details</h3>
            <span class="badge badge-success">Active</span>
        </div>
        <div class="card-body">
            <div class="grid-cols-2">
                <div>
                    <div style="font-size: 12px; color: var(--text-muted);">Legal Full Name</div>
                    <div style="font-size: 15px; font-weight: 600; color: var(--text-primary); margin-top: 2px;">
                        <?= htmlspecialchars($currentUser['first_name'] . ' ' . $currentUser['last_name']) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted);">Permanent Account Number (PAN)</div>
                    <div style="font-size: 15px; font-weight: 600; font-family: monospace; color: var(--text-primary); margin-top: 2px;">
                        <?= htmlspecialchars($currentUser['national_id'] ?: 'Verified PAN-ABCDE1234F') ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted);">Primary Email Address</div>
                    <div style="font-size: 14px; font-weight: 500; color: var(--text-primary); margin-top: 2px;">
                        <?= htmlspecialchars($currentUser['email']) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 12px; color: var(--text-muted);">Account Status</div>
                    <div style="margin-top: 4px;">
                        <span class="badge badge-success">Active & In Good Standing</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact & Address Update Form -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">
                <i data-lucide="map-pin" style="width: 18px; height: 18px; color: var(--accent-600);"></i>
                <span>Contact & Residential Address</span>
            </h3>
        </div>
        <div class="card-body">
            <form id="profile-update-form">
                <div class="form-group">
                    <label class="form-label" for="prof-phone">Phone Number</label>
                    <input type="tel" id="prof-phone" name="phone" class="form-control" value="<?= htmlspecialchars($currentUser['phone']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="prof-address">Street Address</label>
                    <input type="text" id="prof-address" name="address" class="form-control" value="<?= htmlspecialchars($currentUser['address'] ?? '') ?>">
                </div>

                <div class="grid-cols-3">
                    <div class="form-group">
                        <label class="form-label" for="prof-city">City</label>
                        <input type="text" id="prof-city" name="city" class="form-control" value="<?= htmlspecialchars($currentUser['city'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="prof-state">State / Province</label>
                        <input type="text" id="prof-state" name="state" class="form-control" value="<?= htmlspecialchars($currentUser['state'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="prof-postal">Postal Code</label>
                        <input type="text" id="prof-postal" name="postal_code" class="form-control" value="<?= htmlspecialchars($currentUser['postal_code'] ?? '') ?>">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">Save Profile Updates</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password & Security Update Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i data-lucide="lock" style="width: 18px; height: 18px; color: var(--accent-600);"></i>
                <span>Change Password</span>
            </h3>
        </div>
        <div class="card-body">
            <form id="security-password-form">
                <div class="form-group">
                    <label class="form-label" for="cur-password">Current Password <span class="required">*</span></label>
                    <div class="password-toggle-wrap">
                        <input type="password" id="cur-password" name="current_password" class="form-control" required>
                        <button type="button" class="password-toggle-btn">
                            <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="grid-cols-2">
                    <div class="form-group">
                        <label class="form-label" for="new-pass">New Password <span class="required">*</span></label>
                        <div class="password-toggle-wrap">
                            <input type="password" id="new-pass" name="new_password" class="form-control" minlength="8" required>
                            <button type="button" class="password-toggle-btn">
                                <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm-pass">Confirm New Password <span class="required">*</span></label>
                        <div class="password-toggle-wrap">
                            <input type="password" id="confirm-pass" name="confirm_new_password" class="form-control" minlength="8" required>
                            <button type="button" class="password-toggle-btn">
                                <i data-lucide="eye" style="width: 16px; height: 16px;"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-accent">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="/assets/js/profile.js?v=<?= APP_VERSION ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
