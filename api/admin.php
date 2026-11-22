<?php
// SDBANK Enterprise Staff & Administrator API Controller (INR ₹ Standard)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['employee', 'manager', 'admin'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'dashboard_metrics';

switch ($action) {
    case 'dashboard_metrics':
        $custStmt = $db->query('SELECT COUNT(*) FROM users WHERE role = "user"');
        $totalCustomers = (int)$custStmt->fetchColumn();

        $accStmt = $db->query('SELECT COUNT(*) FROM accounts WHERE status = "active"');
        $activeAccounts = (int)$accStmt->fetchColumn();

        $appStmt = $db->query('SELECT COUNT(*) FROM account_applications WHERE status = "pending"');
        $pendingApplications = (int)$appStmt->fetchColumn();

        $compStmt = $db->query('SELECT COUNT(*) FROM transactions WHERE status = "completed"');
        $completedTxns = (int)$compStmt->fetchColumn();

        $failStmt = $db->query('SELECT COUNT(*) FROM transactions WHERE status = "failed"');
        $failedTxns = (int)$failStmt->fetchColumn();

        $volStmt = $db->query('SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE status = "completed" AND direction = "credit"');
        $totalVolume = (float)$volStmt->fetchColumn();

        $riskStmt = $db->query('SELECT COUNT(*) FROM transactions WHERE is_flagged = 1 OR amount >= ' . SUSPICIOUS_TXN_THRESHOLD);
        $riskCount = (int)$riskStmt->fetchColumn();

        $auditStmt = $db->query('
            SELECT a.*, u.email, u.first_name, u.last_name
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            ORDER BY a.created_at DESC
            LIMIT 8
        ');
        $recentActivity = $auditStmt->fetchAll();

        $formattedActivity = [];
        foreach ($recentActivity as $act) {
            $formattedActivity[] = [
                'id' => (int)$act['id'],
                'action' => $act['action'],
                'role' => $act['role'] ?: 'System',
                'user' => $act['email'] ? ($act['first_name'] . ' ' . $act['last_name']) : 'Core Banking System',
                'ip_address' => $act['ip_address'],
                'details' => $act['details'],
                'time_formatted' => date('d M, H:i', strtotime($act['created_at']))
            ];
        }

        jsonResponse(true, 'Operations metrics loaded.', [
            'metrics' => [
                'total_customers' => $totalCustomers,
                'active_accounts' => $activeAccounts,
                'pending_applications' => $pendingApplications,
                'completed_transactions' => $completedTxns,
                'failed_transactions' => $failedTxns,
                'total_volume' => $totalVolume,
                'formatted_total_volume' => formatINR($totalVolume),
                'risk_alerts_count' => $riskCount
            ],
            'recent_activity' => $formattedActivity
        ]);
        break;

    case 'customers':
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        $where = ['u.role = "user"'];
        $params = [];

        if (!empty($search)) {
            $where[] = '(u.first_name LIKE :s OR u.last_name LIKE :s OR u.email LIKE :s OR u.phone LIKE :s OR u.national_id LIKE :s)';
            $params[':s'] = "%{$search}%";
        }
        if (!empty($status) && in_array($status, ['active', 'inactive', 'suspended', 'pending'], true)) {
            $where[] = 'u.status = :st';
            $params[':st'] = $status;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalCustomers = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT u.id, u.uuid, u.first_name, u.last_name, u.email, u.phone, u.status, u.national_id, u.city, u.country, u.created_at,
                   COUNT(a.id) as accounts_count,
                   COALESCE(SUM(a.balance), 0) as total_balance
            FROM users u
            LEFT JOIN accounts a ON u.id = a.user_id
            WHERE {$whereSql}
            GROUP BY u.id
            ORDER BY u.created_at DESC
            LIMIT :lim OFFSET :off
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $customers = $stmt->fetchAll();

        $formatted = [];
        foreach ($customers as $c) {
            $formatted[] = [
                'id' => (int)$c['id'],
                'uuid' => $c['uuid'],
                'name' => $c['first_name'] . ' ' . $c['last_name'],
                'email' => $c['email'],
                'phone' => $c['phone'],
                'national_id' => $c['national_id'] ?: 'PAN Pending',
                'location' => $c['city'] ? "{$c['city']}, India" : 'India',
                'status' => $c['status'],
                'accounts_count' => (int)$c['accounts_count'],
                'total_balance' => (float)$c['total_balance'],
                'formatted_balance' => formatINR((float)$c['total_balance']),
                'registered_date' => date('d M Y', strtotime($c['created_at']))
            ];
        }

        jsonResponse(true, 'Customers list retrieved.', [
            'customers' => $formatted,
            'pagination' => [
                'total' => $totalCustomers,
                'page' => $page,
                'pages' => ceil($totalCustomers / $limit)
            ]
        ]);
        break;

    case 'customer_details':
        $cid = (int)($_GET['id'] ?? 0);
        if ($cid <= 0) {
            jsonResponse(false, 'Valid customer ID is required.', [], 400);
        }

        $stmt = $db->prepare('SELECT * FROM users WHERE id = :id AND role = "user" LIMIT 1');
        $stmt->execute([':id' => $cid]);
        $cust = $stmt->fetch();

        if (!$cust) {
            jsonResponse(false, 'Customer record not found.', [], 404);
        }

        $accStmt = $db->prepare('SELECT * FROM accounts WHERE user_id = :uid ORDER BY id ASC');
        $accStmt->execute([':uid' => $cid]);
        $accounts = $accStmt->fetchAll();

        $formattedAccounts = [];
        foreach ($accounts as $a) {
            $formattedAccounts[] = [
                'id' => (int)$a['id'],
                'account_number' => $a['account_number'],
                'nickname' => $a['nickname'] ?? '',
                'account_type' => $a['account_type'],
                'balance' => (float)$a['balance'],
                'formatted_balance' => formatINR((float)$a['balance']),
                'ifsc_code' => $a['ifsc_code'] ?: BANK_IFSC,
                'branch_name' => $a['branch_name'] ?: BANK_BRANCH,
                'status' => $a['status']
            ];
        }

        $txStmt = $db->prepare('
            SELECT t.*, a.account_number
            FROM transactions t
            JOIN accounts a ON t.account_id = a.id
            WHERE a.user_id = :uid
            ORDER BY t.created_at DESC
            LIMIT 15
        ');
        $txStmt->execute([':uid' => $cid]);
        $txns = $txStmt->fetchAll();

        $audStmt = $db->prepare('SELECT * FROM audit_logs WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10');
        $audStmt->execute([':uid' => $cid]);
        $logs = $audStmt->fetchAll();

        jsonResponse(true, 'Customer details retrieved.', [
            'customer' => [
                'id' => $cust['id'],
                'uuid' => $cust['uuid'],
                'name' => $cust['first_name'] . ' ' . $cust['last_name'],
                'first_name' => $cust['first_name'],
                'last_name' => $cust['last_name'],
                'email' => $cust['email'],
                'phone' => $cust['phone'],
                'date_of_birth' => $cust['date_of_birth'],
                'national_id' => $cust['national_id'],
                'address' => $cust['address'],
                'city' => $cust['city'],
                'state' => $cust['state'],
                'postal_code' => $cust['postal_code'],
                'country' => $cust['country'],
                'status' => $cust['status'],
                'created_at' => date('d M Y, h:i A', strtotime($cust['created_at']))
            ],
            'accounts' => $formattedAccounts,
            'recent_transactions' => $txns,
            'audit_logs' => $logs
        ]);
        break;

    case 'toggle_customer_status':
        CSRF::verifyOrDie();
        if (!in_array($user['role'], ['manager', 'admin'], true)) {
            jsonResponse(false, 'Only Branch Managers and Admins can modify account status.', [], 403);
        }

        $cid = (int)($_POST['customer_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');

        if ($cid <= 0 || !in_array($newStatus, ['active', 'suspended', 'inactive'], true)) {
            jsonResponse(false, 'Valid customer ID and allowable status are required.', [], 400);
        }

        $upd = $db->prepare('UPDATE users SET status = :st WHERE id = :id AND role = "user"');
        $upd->execute([':st' => $newStatus, ':id' => $cid]);

        AuditLogger::log('CUSTOMER_STATUS_MODIFIED', (int)$user['id'], $user['role'], "Changed status of customer ID {$cid} to {$newStatus}");

        jsonResponse(true, "Customer account status updated to {$newStatus}.");
        break;

    case 'pending_applications':
        $stmt = $db->query('
            SELECT aa.*, u.first_name, u.last_name, u.email, u.phone, u.national_id
            FROM account_applications aa
            JOIN users u ON aa.user_id = u.id
            WHERE aa.status = "pending"
            ORDER BY aa.created_at ASC
        ');
        $applications = $stmt->fetchAll();

        $formatted = [];
        foreach ($applications as $app) {
            $formatted[] = [
                'id' => (int)$app['id'],
                'user_id' => (int)$app['user_id'],
                'applicant_name' => $app['first_name'] . ' ' . $app['last_name'],
                'applicant_email' => $app['email'],
                'applicant_phone' => $app['phone'],
                'national_id' => $app['national_id'],
                'account_type' => ucfirst($app['account_type']) . ' Account',
                'raw_type' => $app['account_type'],
                'initial_deposit' => (float)$app['initial_deposit'],
                'formatted_initial_deposit' => formatINR((float)$app['initial_deposit']),
                'reason' => $app['reason'],
                'applied_at' => date('d M Y, h:i A', strtotime($app['created_at']))
            ];
        }

        jsonResponse(true, 'Pending applications retrieved.', ['applications' => $formatted]);
        break;

    case 'review_application':
        CSRF::verifyOrDie();
        if (!in_array($user['role'], ['manager', 'admin'], true)) {
            jsonResponse(false, 'Only Branch Managers and Admins can authorize account opening.', [], 403);
        }

        $appId = (int)($_POST['application_id'] ?? 0);
        $decision = trim($_POST['decision'] ?? '');
        $reviewNotes = sanitizeString($_POST['review_notes'] ?? '');

        if ($appId <= 0 || !in_array($decision, ['approve', 'reject'], true)) {
            jsonResponse(false, 'Valid application ID and review decision required.', [], 400);
        }

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT * FROM account_applications WHERE id = :id AND status = "pending" FOR UPDATE');
            $stmt->execute([':id' => $appId]);
            $app = $stmt->fetch();

            if (!$app) {
                $db->rollBack();
                jsonResponse(false, 'Application not found or already processed.', [], 404);
            }

            if ($decision === 'approve') {
                $prefix = ($app['account_type'] === 'current') ? '1002' : '1001';
                $accNum = $prefix . mt_rand(10000000, 99999999);
                $dup = $db->prepare('SELECT id FROM accounts WHERE account_number = :num');
                $dup->execute([':num' => $accNum]);
                while ($dup->fetch()) {
                    $accNum = $prefix . mt_rand(10000000, 99999999);
                    $dup->execute([':num' => $accNum]);
                }

                $interestRate = ($app['account_type'] === 'current') ? 0.00 : 3.50;
                $initialDeposit = (float)$app['initial_deposit'];

                $insAcc = $db->prepare('
                    INSERT INTO accounts (user_id, account_number, account_type, currency, balance, status, interest_rate, ifsc_code, branch_name)
                    VALUES (:uid, :num, :type, "INR", :bal, "active", :rate, :ifsc, :branch)
                ');
                $insAcc->execute([
                    ':uid'    => $app['user_id'],
                    ':num'    => $accNum,
                    ':type'   => $app['account_type'],
                    ':bal'    => $initialDeposit,
                    ':rate'   => $interestRate,
                    ':ifsc'   => BANK_IFSC,
                    ':branch' => BANK_BRANCH
                ]);
                $newAccId = (int)$db->lastInsertId();

                if ($initialDeposit > 0) {
                    $refId = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);
                    $insTxn = $db->prepare('
                        INSERT INTO transactions (reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc, transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category)
                        VALUES (:ref, :acc_id, "Application Opening Deposit", "INTERNAL", "SDBK0001042", "deposit", "NEFT", "credit", :amt, 0.00, :bal_after, "Initial Account Opening Credit", "completed", "Deposit")
                    ');
                    $insTxn->execute([
                        ':ref'       => $refId,
                        ':acc_id'    => $newAccId,
                        ':amt'       => $initialDeposit,
                        ':bal_after' => $initialDeposit
                    ]);
                }

                $updApp = $db->prepare('
                    UPDATE account_applications
                    SET status = "approved", reviewed_by = :rev, review_notes = :notes, reviewed_at = NOW()
                    WHERE id = :id
                ');
                $updApp->execute([':rev' => $user['id'], ':notes' => $reviewNotes, ':id' => $appId]);

                $notif = $db->prepare('
                    INSERT INTO notifications (user_id, title, message, type)
                    VALUES (:uid, "Account Approved & Opened", :msg, "account")
                ');
                $notif->execute([
                    ':uid' => $app['user_id'],
                    ':msg' => "Congratulations! Your new " . ucfirst($app['account_type']) . " Account ({$accNum}) with IFSC " . BANK_IFSC . " is now active."
                ]);

                AuditLogger::log('ACCOUNT_APPLICATION_APPROVED', (int)$user['id'], $user['role'], "Approved app #{$appId}, issued account {$accNum}");

                $db->commit();
                jsonResponse(true, "Application approved. New account {$accNum} generated.");
            } else {
                $updApp = $db->prepare('
                    UPDATE account_applications
                    SET status = "rejected", reviewed_by = :rev, review_notes = :notes, reviewed_at = NOW()
                    WHERE id = :id
                ');
                $updApp->execute([':rev' => $user['id'], ':notes' => $reviewNotes, ':id' => $appId]);

                $notif = $db->prepare('
                    INSERT INTO notifications (user_id, title, message, type)
                    VALUES (:uid, "Account Application Update", :msg, "account")
                ');
                $notif->execute([
                    ':uid' => $app['user_id'],
                    ':msg' => "Your application for a " . ucfirst($app['account_type']) . " Account could not be approved. Reason: {$reviewNotes}"
                ]);

                AuditLogger::log('ACCOUNT_APPLICATION_REJECTED', (int)$user['id'], $user['role'], "Rejected app #{$appId}");

                $db->commit();
                jsonResponse(true, 'Application rejected.');
            }
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Application Review Error: ' . $e->getMessage());
            jsonResponse(false, 'Failed to process application review: ' . $e->getMessage(), [], 500);
        }
        break;

    case 'all_transactions':
        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $flaggedOnly = (int)($_GET['flagged'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 15)));
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if (!empty($search)) {
            $where[] = '(t.reference_id LIKE :s OR t.description LIKE :s OR t.counterparty_name LIKE :s OR a.account_number LIKE :s)';
            $params[':s'] = "%{$search}%";
        }
        if (!empty($status)) {
            $where[] = 't.status = :st';
            $params[':st'] = $status;
        }
        if (!empty($type)) {
            $where[] = 't.transaction_type = :tt';
            $params[':tt'] = $type;
        }
        if ($flaggedOnly === 1) {
            $where[] = '(t.is_flagged = 1 OR t.amount >= ' . SUSPICIOUS_TXN_THRESHOLD . ')';
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM transactions t JOIN accounts a ON t.account_id = a.id WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalTxns = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT t.*, a.account_number, u.first_name, u.last_name, u.email
            FROM transactions t
            JOIN accounts a ON t.account_id = a.id
            JOIN users u ON a.user_id = u.id
            WHERE {$whereSql}
            ORDER BY t.created_at DESC
            LIMIT :lim OFFSET :off
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $transactions = $stmt->fetchAll();

        $formatted = [];
        foreach ($transactions as $t) {
            $amt = (float)$t['amount'];
            $formatted[] = [
                'id' => (int)$t['id'],
                'reference_id' => $t['reference_id'],
                'customer_name' => $t['first_name'] . ' ' . $t['last_name'],
                'customer_email' => $t['email'],
                'account_number' => $t['account_number'],
                'counterparty' => $t['counterparty_name'] ?? 'Direct',
                'type' => ucfirst($t['transaction_type']),
                'channel' => $t['transfer_channel'] ?? 'IMPS',
                'direction' => $t['direction'],
                'amount' => $amt,
                'formatted_amount' => ($t['direction'] === 'credit' ? '+' : '-') . formatINR($amt),
                'balance_after' => formatINR((float)$t['balance_after']),
                'status' => $t['status'],
                'is_flagged' => (bool)$t['is_flagged'] || ($amt >= SUSPICIOUS_TXN_THRESHOLD),
                'flagged_reason' => $t['flagged_reason'] ?: ($amt >= SUSPICIOUS_TXN_THRESHOLD ? 'High-Value Surveillance Alert (≥ ₹2,00,000)' : null),
                'created_at' => date('d M Y, h:i A', strtotime($t['created_at']))
            ];
        }

        jsonResponse(true, 'Transactions ledger retrieved.', [
            'transactions' => $formatted,
            'pagination' => [
                'total' => $totalTxns,
                'page' => $page,
                'pages' => ceil($totalTxns / $limit)
            ]
        ]);
        break;

    case 'audit_logs':
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(10, (int)($_GET['limit'] ?? 25)));
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if (!empty($search)) {
            $where[] = '(a.action LIKE :s OR a.details LIKE :s OR a.ip_address LIKE :s OR u.email LIKE :s)';
            $params[':s'] = "%{$search}%";
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE {$whereSql}");
        $countStmt->execute($params);
        $totalLogs = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT a.*, u.first_name, u.last_name, u.email
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE {$whereSql}
            ORDER BY a.created_at DESC
            LIMIT :lim OFFSET :off
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll();

        $formatted = [];
        foreach ($logs as $l) {
            $formatted[] = [
                'id' => (int)$l['id'],
                'action' => $l['action'],
                'role' => $l['role'] ?: 'System',
                'user' => $l['email'] ? ($l['first_name'] . ' ' . $l['last_name'] . ' (' . $l['email'] . ')') : 'Core Banking System',
                'ip_address' => $l['ip_address'],
                'user_agent' => $l['user_agent'],
                'details' => $l['details'],
                'created_at' => date('d M Y, h:i:s A', strtotime($l['created_at']))
            ];
        }

        jsonResponse(true, 'Audit logs retrieved.', [
            'logs' => $formatted,
            'pagination' => [
                'total' => $totalLogs,
                'page' => $page,
                'pages' => ceil($totalLogs / $limit)
            ]
        ]);
        break;

    default:
        jsonResponse(false, 'Unsupported administrative action.', [], 400);
        break;
}
