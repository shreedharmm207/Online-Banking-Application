<?php
// WEBANK Accounts API Controller (INR ₹ Standard)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireAuth(true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        $stmt = $db->prepare('
            SELECT id, account_number, nickname, account_type, currency, balance, daily_limit, is_locked, status, interest_rate, ifsc_code, upi_id, branch_name, created_at
            FROM accounts
            WHERE user_id = :uid
            ORDER BY id ASC
        ');
        $stmt->execute([':uid' => $user['id']]);
        $accounts = $stmt->fetchAll();

        $totalBalance = 0.00;
        $totalSavings = 0.00;
        $totalCurrent = 0.00;
        $formattedAccounts = [];

        foreach ($accounts as $acc) {
            $bal = (float)$acc['balance'];
            $totalBalance += $bal;

            if ($acc['account_type'] === 'savings') {
                $totalSavings += $bal;
            } elseif ($acc['account_type'] === 'current') {
                $totalCurrent += $bal;
            }

            $len = strlen($acc['account_number']);
            $masked = str_repeat('•', max(0, $len - 4)) . ' ' . substr($acc['account_number'], -4);
            $dailyLim = isset($acc['daily_limit']) ? (float)$acc['daily_limit'] : 200000.00;
            $isLocked = !empty($acc['is_locked']);

            $defaultName = ucfirst($acc['account_type']) . ' Account';
            $displayName = !empty($acc['nickname']) ? $acc['nickname'] : $defaultName;

            $formattedAccounts[] = [
                'id' => (int)$acc['id'],
                'account_number' => $acc['account_number'],
                'masked_account_number' => $masked,
                'nickname' => $acc['nickname'] ?? '',
                'display_name' => $displayName,
                'account_type' => $acc['account_type'],
                'currency' => 'INR',
                'balance' => $bal,
                'formatted_balance' => formatINR($bal),
                'daily_limit' => $dailyLim,
                'formatted_daily_limit' => formatINR($dailyLim),
                'is_locked' => $isLocked,
                'status' => $acc['status'],
                'interest_rate' => (float)$acc['interest_rate'],
                'ifsc_code' => $acc['ifsc_code'] ?: BANK_IFSC,
                'upi_id' => $acc['upi_id'] ?: '',
                'branch_name' => $acc['branch_name'] ?: BANK_BRANCH,
                'created_at' => $acc['created_at'],
                'formatted_date' => date('d M Y', strtotime($acc['created_at']))
            ];
        }

        jsonResponse(true, 'Accounts retrieved.', [
            'total_balance' => $totalBalance,
            'formatted_total_balance' => formatINR($totalBalance),
            'total_savings' => $totalSavings,
            'formatted_total_savings' => formatINR($totalSavings),
            'total_current' => $totalCurrent,
            'formatted_total_current' => formatINR($totalCurrent),
            'accounts' => $formattedAccounts
        ]);
        break;

    case 'details':
        $accountId = (int)($_GET['id'] ?? 0);
        if ($accountId <= 0) {
            jsonResponse(false, 'Valid account ID is required.', [], 400);
        }

        $stmt = $db->prepare('
            SELECT a.*, u.first_name, u.last_name, u.email, u.phone
            FROM accounts a
            JOIN users u ON a.user_id = u.id
            WHERE a.id = :id AND (a.user_id = :uid OR :is_staff = 1)
            LIMIT 1
        ');
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true) ? 1 : 0;
        $stmt->execute([':id' => $accountId, ':uid' => $user['id'], ':is_staff' => $isStaff]);
        $account = $stmt->fetch();

        if (!$account) {
            jsonResponse(false, 'Account not found or access denied.', [], 404);
        }

        $bal = (float)$account['balance'];
        $len = strlen($account['account_number']);
        $account['masked_account_number'] = str_repeat('•', max(0, $len - 4)) . ' ' . substr($account['account_number'], -4);
        $account['formatted_balance'] = formatINR($bal);
        $account['daily_limit'] = isset($account['daily_limit']) ? (float)$account['daily_limit'] : 200000.00;
        $account['formatted_daily_limit'] = formatINR($account['daily_limit']);
        $account['is_locked'] = !empty($account['is_locked']);
        $account['ifsc_code'] = $account['ifsc_code'] ?: BANK_IFSC;
        $account['branch_name'] = $account['branch_name'] ?: BANK_BRANCH;

        // Fetch recent 10 transactions for this specific account
        $txStmt = $db->prepare('
            SELECT reference_id, counterparty_name, transaction_type, direction, amount, balance_after, description, status, created_at
            FROM transactions
            WHERE account_id = :aid
            ORDER BY created_at DESC
            LIMIT 10
        ');
        $txStmt->execute([':aid' => $accountId]);
        $txns = $txStmt->fetchAll();

        $formattedTxns = [];
        foreach ($txns as $t) {
            $formattedTxns[] = [
                'reference_id' => $t['reference_id'],
                'counterparty_name' => $t['counterparty_name'] ?: 'Internal Transfer',
                'type' => ucfirst($t['transaction_type']),
                'direction' => $t['direction'],
                'amount' => (float)$t['amount'],
                'formatted_amount' => ($t['direction'] === 'credit' ? '+' : '-') . formatINR((float)$t['amount']),
                'formatted_balance_after' => formatINR((float)$t['balance_after']),
                'description' => $t['description'],
                'status' => $t['status'],
                'formatted_date' => date('d M Y, h:i A', strtotime($t['created_at']))
            ];
        }

        jsonResponse(true, 'Account details retrieved.', [
            'account' => $account,
            'recent_transactions' => $formattedTxns
        ]);
        break;

    case 'update_settings':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $nickname = sanitizeString($_POST['nickname'] ?? '');
        $dailyLimit = floatval($_POST['daily_limit'] ?? 0);
        $isLocked = isset($_POST['is_locked']) ? (int)$_POST['is_locked'] : null;

        if ($accountId <= 0) {
            jsonResponse(false, 'Valid account must be selected.', [], 400);
        }

        // Verify account ownership
        $check = $db->prepare('SELECT id, account_number FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1');
        $check->execute([':id' => $accountId, ':uid' => $user['id']]);
        $acc = $check->fetch();

        if (!$acc) {
            jsonResponse(false, 'Account not found or unauthorized.', [], 403);
        }

        $fields = [];
        $params = [':id' => $accountId];

        if ($nickname !== '') {
            $fields[] = 'nickname = :nick';
            $params[':nick'] = $nickname;
        }

        if ($dailyLimit > 0) {
            $fields[] = 'daily_limit = :lim';
            $params[':lim'] = min(1000000.00, max(5000.00, $dailyLimit));
        }

        if ($isLocked !== null) {
            $fields[] = 'is_locked = :lock';
            $params[':lock'] = ($isLocked === 1) ? 1 : 0;
        }

        if (!empty($fields)) {
            $sql = 'UPDATE accounts SET ' . implode(', ', $fields) . ' WHERE id = :id';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            AuditLogger::log('ACCOUNT_SETTINGS_UPDATED', (int)$user['id'], $user['role'], "Updated settings for account {$acc['account_number']}");
        }

        jsonResponse(true, 'Account preferences updated successfully.');
        break;

    case 'apply':
        CSRF::verifyOrDie();
        $accountType = trim($_POST['account_type'] ?? 'current');
        $initialDeposit = floatval($_POST['initial_deposit'] ?? 0.00);
        $reason = sanitizeString($_POST['reason'] ?? '');

        if (!in_array($accountType, ['savings', 'current', 'fixed_deposit'], true)) {
            jsonResponse(false, 'Invalid account type selected.', [], 400);
        }

        if ($initialDeposit < 0) {
            jsonResponse(false, 'Initial deposit cannot be negative.', [], 400);
        }

        // Check if there is already a pending application of the same type
        $pendingCheck = $db->prepare('
            SELECT id FROM account_applications
            WHERE user_id = :uid AND account_type = :type AND status = "pending"
            LIMIT 1
        ');
        $pendingCheck->execute([':uid' => $user['id'], ':type' => $accountType]);
        if ($pendingCheck->fetch()) {
            jsonResponse(false, "You already have a pending application for a {$accountType} account under bank review.", [], 409);
        }

        $stmt = $db->prepare('
            INSERT INTO account_applications (user_id, account_type, initial_deposit, reason, status)
            VALUES (:uid, :type, :dep, :reason, "pending")
        ');
        $stmt->execute([
            ':uid'    => $user['id'],
            ':type'   => $accountType,
            ':dep'    => $initialDeposit,
            ':reason' => $reason
        ]);

        $appId = (int)$db->lastInsertId();

        $notif = $db->prepare('
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (:uid, "Account Opening Application Received", "Your application for a new ' . ucfirst($accountType) . ' account has been queued for verification and manager approval.", "account")
        ');
        $notif->execute([':uid' => $user['id']]);

        AuditLogger::log('ACCOUNT_APPLICATION_SUBMITTED', (int)$user['id'], $user['role'], "Applied for {$accountType} account.");

        jsonResponse(true, "Application for {$accountType} account submitted successfully for branch underwriting.", [
            'application_id' => $appId
        ], 201);
        break;

    default:
        jsonResponse(false, 'Unsupported account action.', [], 400);
        break;
}
