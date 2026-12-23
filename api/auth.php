<?php
// WEBANK Authentication API Controller
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$db = Database::getConnection();

switch ($action) {
    case 'login':
        CSRF::verifyOrDie();
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $portalType = trim($_POST['portal_type'] ?? 'customer'); // 'customer' or 'staff'

        if (empty($email) || empty($password)) {
            jsonResponse(false, 'Email address and password are required.', [], 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Please provide a valid email format.', [], 400);
        }

        // Query user by email
        $stmt = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Check lockout
        if ($user && !empty($user['lockout_until'])) {
            $lockoutTime = strtotime($user['lockout_until']);
            if ($lockoutTime > time()) {
                $waitMins = ceil(($lockoutTime - time()) / 60);
                jsonResponse(false, "Account temporarily locked due to multiple failed login attempts. Please retry in {$waitMins} minute(s).", [], 429);
            }
        }

        // Validate password
        if (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = (int)$user['failed_login_attempts'] + 1;
                $lockoutUntil = null;
                if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                    $lockoutUntil = date('Y-m-d H:i:s', time() + (LOCKOUT_DURATION_MINUTES * 60));
                }
                $update = $db->prepare('UPDATE users SET failed_login_attempts = :att, lockout_until = :lock WHERE id = :id');
                $update->execute([':att' => $attempts, ':lock' => $lockoutUntil, ':id' => $user['id']]);
                AuditLogger::log('LOGIN_FAILED', (int)$user['id'], $user['role'], "Failed password attempt. Count: {$attempts}");
            } else {
                AuditLogger::log('LOGIN_FAILED_UNKNOWN', null, null, "Attempted email: {$email}");
            }
            jsonResponse(false, 'Invalid email or password credentials.', [], 401);
        }

        // Check portal authorization:
        // 'customer' portal only allows 'user'
        // 'staff' portal allows 'employee', 'manager', 'admin'
        if ($portalType === 'customer' && $user['role'] !== 'user') {
            jsonResponse(false, 'Banking Staff must sign in through the Staff Portal.', [], 403);
        }
        if ($portalType === 'staff' && $user['role'] === 'user') {
            jsonResponse(false, 'Customers must sign in through the Customer Banking Portal.', [], 403);
        }

        // Check account status
        if ($user['status'] !== 'active') {
            AuditLogger::log('LOGIN_BLOCKED_STATUS', (int)$user['id'], $user['role'], "Status: {$user['status']}");
            jsonResponse(false, "Account status is currently {$user['status']}. Please contact bank support.", [], 403);
        }

        // Reset failed login attempts on successful login
        $resetStmt = $db->prepare('UPDATE users SET failed_login_attempts = 0, lockout_until = NULL WHERE id = :id');
        $resetStmt->execute([':id' => $user['id']]);

        // Secure Session Regeneration
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_uuid'] = $user['uuid'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['logged_in_time'] = time();

        AuditLogger::log('LOGIN_SUCCESS', (int)$user['id'], $user['role'], 'Session established.');

        $redirectUrl = ($user['role'] === 'user') ? BASE_URL . '/dashboard.php?welcome=1' : BASE_URL . '/admin/index.php?welcome=1';
        $roleLabel = match ($user['role']) {
            'manager' => 'Manager',
            'employee' => 'Employee',
            'admin' => 'Administrator',
            default => 'Customer'
        };

        jsonResponse(true, "Welcome, {$roleLabel}! Redirecting...", [
            'redirect' => $redirectUrl,
            'welcome_message' => "Welcome, {$roleLabel}",
            'user' => [
                'id' => $user['id'],
                'role' => $user['role'],
                'role_label' => $roleLabel,
                'name' => $_SESSION['user_name'],
                'email' => $user['email']
            ],
            'csrf_token' => CSRF::getToken()
        ]);
        break;

    case 'register':
        CSRF::verifyOrDie();
        $firstName = sanitizeString($_POST['first_name'] ?? '');
        $lastName = sanitizeString($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = sanitizeString($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $dob = $_POST['date_of_birth'] ?? '';
        $nationalId = sanitizeString($_POST['national_id'] ?? '');
        $address = sanitizeString($_POST['address'] ?? '');
        $city = sanitizeString($_POST['city'] ?? '');
        $state = sanitizeString($_POST['state'] ?? '');
        $postalCode = sanitizeString($_POST['postal_code'] ?? '');
        $accountType = in_array($_POST['account_type'] ?? '', ['savings', 'current']) ? $_POST['account_type'] : 'savings';
        $initialDeposit = floatval($_POST['initial_deposit'] ?? 0.00);

        if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || empty($password)) {
            jsonResponse(false, 'All required identity and contact fields must be provided.', [], 400);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Invalid email address provided.', [], 400);
        }

        if (strlen($password) < 8) {
            jsonResponse(false, 'Password must be at least 8 characters long.', [], 400);
        }

        if ($password !== $confirmPassword) {
            jsonResponse(false, 'Password and confirmation password do not match.', [], 400);
        }

        if ($initialDeposit < 0) {
            jsonResponse(false, 'Initial deposit cannot be negative.', [], 400);
        }

        // Check if email already registered
        $checkStmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute([':email' => $email]);
        if ($checkStmt->fetch()) {
            jsonResponse(false, 'An account with this email address already exists in WEBANK.', [], 409);
        }

        try {
            $db->beginTransaction();

            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );

            // Insert User
            $insertUser = $db->prepare('
                INSERT INTO users (uuid, role, first_name, last_name, email, phone, password_hash, date_of_birth, national_id, address, city, state, postal_code, status)
                VALUES (:uuid, "user", :fn, :ln, :em, :ph, :pw, :dob, :nid, :addr, :city, :st, :pc, "active")
            ');
            $insertUser->execute([
                ':uuid' => $uuid,
                ':fn'   => $firstName,
                ':ln'   => $lastName,
                ':em'   => $email,
                ':ph'   => $phone,
                ':pw'   => $passwordHash,
                ':dob'  => !empty($dob) ? $dob : null,
                ':nid'  => !empty($nationalId) ? $nationalId : 'NID-' . mt_rand(100000, 999999),
                ':addr' => $address,
                ':city' => $city,
                ':st'   => $state,
                ':pc'   => $postalCode
            ]);
            $newUserId = (int)$db->lastInsertId();

            // Generate Unique Bank Account Number (12 digits, prefixed 100 for Savings, 1002 for Current)
            $prefix = ($accountType === 'current') ? '1002' : '1001';
            $accNum = $prefix . mt_rand(10000000, 99999999);
            // Verify uniqueness
            $dupCheck = $db->prepare('SELECT id FROM accounts WHERE account_number = :num');
            $dupCheck->execute([':num' => $accNum]);
            while ($dupCheck->fetch()) {
                $accNum = $prefix . mt_rand(10000000, 99999999);
                $dupCheck->execute([':num' => $accNum]);
            }

            $rate = ($accountType === 'current') ? 0.50 : 2.80;

            // Insert Primary Account
            $insertAcc = $db->prepare('
                INSERT INTO accounts (user_id, account_number, account_type, currency, balance, status, interest_rate, ifsc_code, branch_name)
                VALUES (:uid, :acc, :type, "INR", :bal, "active", :rate, :ifsc, :branch)
            ');
            $insertAcc->execute([
                ':uid'    => $newUserId,
                ':acc'    => $accNum,
                ':type'   => $accountType,
                ':bal'    => $initialDeposit,
                ':rate'   => $rate,
                ':ifsc'   => BANK_IFSC,
                ':branch' => BANK_BRANCH
            ]);
            $newAccountId = (int)$db->lastInsertId();

            // If initial deposit > 0, record deposit ledger transaction
            if ($initialDeposit > 0) {
                $refId = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);
                $insertTxn = $db->prepare('
                    INSERT INTO transactions (reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc, transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category)
                    VALUES (:ref, :acc_id, "Branch Opening Cash Deposit", "CASH/COUNTER", :ifsc, "deposit", "BRANCH", "credit", :amt, 0.00, :bal_after, "New Account Initial Opening Capital Deposit", "completed", "Deposit")
                ');
                $insertTxn->execute([
                    ':ref'       => $refId,
                    ':acc_id'    => $newAccountId,
                    ':ifsc'      => BANK_IFSC,
                    ':amt'       => $initialDeposit,
                    ':bal_after' => $initialDeposit
                ]);
            }

            // Welcome Notification
            $notif = $db->prepare('
                INSERT INTO notifications (user_id, title, message, type)
                VALUES (:uid, "Welcome to WEBANK", "Your new digital banking account has been successfully created and verified. Welcome aboard!", "system")
            ');
            $notif->execute([':uid' => $newUserId]);

            $db->commit();

            AuditLogger::log('CUSTOMER_REGISTRATION', $newUserId, 'user', "Registered new customer account: {$accNum}");

            jsonResponse(true, 'Registration successful! You may now sign in to your WEBANK account.', [
                'email' => $email,
                'account_number' => $accNum
            ], 201);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Registration Error: ' . $e->getMessage());
            jsonResponse(false, 'Registration processing failed. Please try again.', [], 500);
        }
        break;

    case 'forgot-password':
        CSRF::verifyOrDie();
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Please provide a valid registered email address.', [], 400);
        }

        $stmt = $db->prepare('SELECT id, first_name, email FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            $resetToken = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + (PASSWORD_RESET_EXPIRY_MINUTES * 60));

            $upd = $db->prepare('UPDATE users SET reset_token = :tok, reset_token_expires_at = :exp WHERE id = :id');
            $upd->execute([':tok' => $resetToken, ':exp' => $expiresAt, ':id' => $user['id']]);

            AuditLogger::log('PASSWORD_RESET_REQUESTED', (int)$user['id'], null, 'Reset token generated.');

            // Return simulated direct link in response for easy demonstration/testing without SMTP server
            $resetUrl = BASE_URL . "/forgot-password.php?token={$resetToken}&email=" . urlencode($email);

            jsonResponse(true, 'A secure password reset link has been generated. Use the link below to set your new password.', [
                'reset_token' => $resetToken,
                'reset_url' => $resetUrl,
                'expires_in_minutes' => PASSWORD_RESET_EXPIRY_MINUTES
            ]);
        } else {
            // Even if user not found, return generic success to prevent email enumeration
            jsonResponse(true, 'If this email is registered with WEBANK, reset instructions have been dispatched.');
        }
        break;

    case 'reset-password':
        CSRF::verifyOrDie();
        $token = trim($_POST['token'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_new_password'] ?? '';

        if (empty($token)) {
            jsonResponse(false, 'Valid reset security token is required.', [], 400);
        }

        if (strlen($newPassword) < 8) {
            jsonResponse(false, 'New password must be at least 8 characters long.', [], 400);
        }

        if ($newPassword !== $confirmPassword) {
            jsonResponse(false, 'Passwords do not match.', [], 400);
        }

        $stmt = $db->prepare('SELECT id, email, reset_token_expires_at FROM users WHERE reset_token = :tok LIMIT 1');
        $stmt->execute([':tok' => $token]);
        $user = $stmt->fetch();

        if (!$user) {
            jsonResponse(false, 'Invalid or expired password reset token.', [], 400);
        }

        if (strtotime($user['reset_token_expires_at']) < time()) {
            jsonResponse(false, 'This reset token has expired. Please request a new password reset.', [], 400);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upd = $db->prepare('UPDATE users SET password_hash = :hash, reset_token = NULL, reset_token_expires_at = NULL, failed_login_attempts = 0, lockout_until = NULL WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $user['id']]);

        AuditLogger::log('PASSWORD_RESET_COMPLETED', (int)$user['id'], null, 'Password successfully updated.');

        jsonResponse(true, 'Your password has been successfully reset. You may now log in with your new credentials.');
        break;

    case 'logout':
        $user = AuthGuard::getCurrentUser();
        if ($user) {
            AuditLogger::log('LOGOUT', (int)$user['id'], $user['role'], 'User logged out.');
        }
        AuthGuard::logout();
        jsonResponse(true, 'Logged out successfully.', ['redirect' => BASE_URL . '/login.php']);
        break;

    case 'check-session':
        if (!AuthGuard::isAuthenticated()) {
            jsonResponse(false, 'Unauthenticated', ['authenticated' => false, 'csrf_token' => CSRF::getToken()]);
        }
        $user = AuthGuard::getCurrentUser();
        if (!$user) {
            jsonResponse(false, 'User session invalid', ['authenticated' => false, 'csrf_token' => CSRF::getToken()]);
        }
        jsonResponse(true, 'Session active', [
            'authenticated' => true,
            'user' => $user,
            'csrf_token' => CSRF::getToken()
        ]);
        break;

    case 'update-profile':
        CSRF::verifyOrDie();
        $user = AuthGuard::requireAuth(true);

        $phone = sanitizeString($_POST['phone'] ?? $user['phone']);
        $address = sanitizeString($_POST['address'] ?? '');
        $city = sanitizeString($_POST['city'] ?? '');
        $state = sanitizeString($_POST['state'] ?? '');
        $postalCode = sanitizeString($_POST['postal_code'] ?? '');

        $stmt = $db->prepare('
            UPDATE users SET phone = :phone, address = :addr, city = :city, state = :st, postal_code = :pc
            WHERE id = :id
        ');
        $stmt->execute([
            ':phone' => $phone,
            ':addr'  => $address,
            ':city'  => $city,
            ':st'    => $state,
            ':pc'    => $postalCode,
            ':id'    => $user['id']
        ]);

        AuditLogger::log('PROFILE_UPDATED', (int)$user['id'], $user['role'], 'Contact details updated.');
        jsonResponse(true, 'Customer profile details updated successfully.');
        break;

    case 'change-password':
        CSRF::verifyOrDie();
        $user = AuthGuard::requireAuth(true);

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_new_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword)) {
            jsonResponse(false, 'Current password and new password are required.', [], 400);
        }

        if (strlen($newPassword) < 8) {
            jsonResponse(false, 'New password must be at least 8 characters long.', [], 400);
        }

        if ($newPassword !== $confirmPassword) {
            jsonResponse(false, 'New passwords do not match.', [], 400);
        }

        // Verify current password
        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            jsonResponse(false, 'Current password provided is incorrect.', [], 400);
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $upd = $db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $user['id']]);

        AuditLogger::log('PASSWORD_CHANGED', (int)$user['id'], $user['role'], 'User changed password.');
        jsonResponse(true, 'Password updated successfully.');
        break;

    default:
        jsonResponse(false, 'Invalid authentication action requested.', [], 400);
        break;
}
