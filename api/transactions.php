<?php
// WEBANK Transactions API Controller (INR ₹ Standard)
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
        $accountId = isset($_GET['account_id']) && $_GET['account_id'] !== '' ? (int)$_GET['account_id'] : null;
        $type = isset($_GET['type']) && in_array($_GET['type'], ['transfer', 'deposit', 'withdrawal', 'interest', 'fee'], true) ? $_GET['type'] : null;
        $direction = isset($_GET['direction']) && in_array($_GET['direction'], ['credit', 'debit'], true) ? $_GET['direction'] : null;
        $status = isset($_GET['status']) && in_array($_GET['status'], ['completed', 'pending', 'failed', 'flagged'], true) ? $_GET['status'] : null;
        $startDate = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : null;
        $endDate = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : null;
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 10)));
        $offset = ($page - 1) * $limit;

        // Fetch user's account IDs to enforce strict ownership verification
        $accStmt = $db->prepare('SELECT id FROM accounts WHERE user_id = :uid');
        $accStmt->execute([':uid' => $user['id']]);
        $userAccountIds = $accStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($userAccountIds)) {
            jsonResponse(true, 'No accounts found.', ['transactions' => [], 'pagination' => ['total' => 0, 'page' => 1, 'pages' => 0]]);
        }

        // If specific account requested, ensure user owns it
        if ($accountId !== null && !in_array($accountId, $userAccountIds, true)) {
            jsonResponse(false, 'Unauthorized access to requested account.', [], 403);
        }

        $targetAccountIds = ($accountId !== null) ? [$accountId] : $userAccountIds;
        $placeholders = implode(',', array_fill(0, count($targetAccountIds), '?'));

        $where = ["t.account_id IN ($placeholders)"];
        $params = $targetAccountIds;

        if ($type !== null) {
            $where[] = "t.transaction_type = ?";
            $params[] = $type;
        }
        if ($direction !== null) {
            $where[] = "t.direction = ?";
            $params[] = $direction;
        }
        if ($status !== null) {
            $where[] = "t.status = ?";
            $params[] = $status;
        }
        if ($startDate !== null) {
            $where[] = "t.created_at >= ?";
            $params[] = $startDate;
        }
        if ($endDate !== null) {
            $where[] = "t.created_at <= ?";
            $params[] = $endDate;
        }
        if (!empty($search)) {
            $where[] = "(t.reference_id LIKE ? OR t.description LIKE ? OR t.counterparty_name LIKE ? OR t.counterparty_account_number LIKE ?)";
            $wildcard = "%{$search}%";
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
            $params[] = $wildcard;
        }

        $whereClause = implode(' AND ', $where);

        // Count total matching
        $countSql = "SELECT COUNT(*) FROM transactions t WHERE {$whereClause}";
        $countStmt = $db->prepare($countSql);
        $countStmt->execute($params);
        $totalRecords = (int)$countStmt->fetchColumn();

        // Query transactions
        $sql = "
            SELECT t.*, a.account_number, a.account_type, a.nickname
            FROM transactions t
            JOIN accounts a ON t.account_id = a.id
            WHERE {$whereClause}
            ORDER BY t.created_at DESC, t.id DESC
            LIMIT ? OFFSET ?
        ";
        $dataStmt = $db->prepare($sql);
        $mergedParams = array_merge($params, [$limit, $offset]);
        $dataStmt->execute($mergedParams);
        $records = $dataStmt->fetchAll();

        $formatted = [];
        foreach ($records as $r) {
            $amt = (float)$r['amount'];
            $balAfter = (float)$r['balance_after'];
            $channel = $r['transfer_channel'] ?? 'IMPS';

            $formatted[] = [
                'id' => (int)$r['id'],
                'reference_id' => $r['reference_id'],
                'account_id' => (int)$r['account_id'],
                'account_number' => $r['account_number'],
                'account_type' => $r['account_type'],
                'account_name' => !empty($r['nickname']) ? $r['nickname'] : ucfirst($r['account_type']) . ' Account',
                'counterparty_name' => $r['counterparty_name'] ?? 'Direct Transfer',
                'counterparty_account_number' => $r['counterparty_account_number'] ?? 'N/A',
                'counterparty_ifsc' => $r['counterparty_ifsc'] ?? BANK_IFSC,
                'transaction_type' => $r['transaction_type'],
                'transfer_channel' => $channel,
                'direction' => $r['direction'],
                'amount' => $amt,
                'formatted_amount' => ($r['direction'] === 'credit' ? '+' : '-') . formatINR($amt),
                'fee' => (float)$r['fee'],
                'balance_after' => $balAfter,
                'formatted_balance_after' => formatINR($balAfter),
                'description' => $r['description'],
                'status' => $r['status'],
                'category' => $r['category'] ?? 'General',
                'created_at' => $r['created_at'],
                'formatted_date' => date('d M Y, h:i A', strtotime($r['created_at']))
            ];
        }

        jsonResponse(true, 'Transactions retrieved successfully.', [
            'transactions' => $formatted,
            'pagination' => [
                'total' => $totalRecords,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($totalRecords / $limit)
            ]
        ]);
        break;

    case 'details':
        $ref = trim($_GET['reference'] ?? '');
        if (empty($ref)) {
            jsonResponse(false, 'Transaction reference ID is required.', [], 400);
        }

        $stmt = $db->prepare('
            SELECT t.*, a.account_number, a.account_type, a.ifsc_code, u.first_name, u.last_name
            FROM transactions t
            JOIN accounts a ON t.account_id = a.id
            JOIN users u ON a.user_id = u.id
            WHERE t.reference_id = :ref AND (a.user_id = :uid OR :is_staff = 1)
            LIMIT 1
        ');
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true) ? 1 : 0;
        $stmt->execute([':ref' => $ref, ':uid' => $user['id'], ':is_staff' => $isStaff]);
        $txn = $stmt->fetch();

        if (!$txn) {
            jsonResponse(false, 'Transaction record not found.', [], 404);
        }

        $amt = (float)$txn['amount'];
        $txn['amount_formatted'] = ($txn['direction'] === 'credit' ? '+' : '-') . formatINR($amt);
        $txn['balance_after_formatted'] = formatINR((float)$txn['balance_after']);
        $txn['date_formatted'] = date('d F Y - h:i:s A', strtotime($txn['created_at']));
        $txn['sender_ifsc'] = $txn['ifsc_code'] ?: BANK_IFSC;

        jsonResponse(true, 'Transaction details retrieved.', ['transaction' => $txn]);
        break;

    case 'monthly_summary':
        $accStmt = $db->prepare('SELECT id FROM accounts WHERE user_id = :uid');
        $accStmt->execute([':uid' => $user['id']]);
        $accIds = $accStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($accIds)) {
            jsonResponse(true, 'No accounts found.', [
                'monthly_chart' => ['labels' => [], 'income' => [], 'expense' => []],
                'current_month' => ['income' => 0, 'expense' => 0, 'net' => 0]
            ]);
        }

        $placeholders = implode(',', array_fill(0, count($accIds), '?'));

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $mKey = date('Y-m', strtotime("-{$i} months"));
            $mLabel = date('M Y', strtotime("-{$i} months"));
            $months[$mKey] = [
                'label' => $mLabel,
                'income' => 0.00,
                'expense' => 0.00
            ];
        }

        $firstMonth = date('Y-m-01 00:00:00', strtotime("-5 months"));
        $sql = "
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month_key,
                direction,
                SUM(amount) as total_amount
            FROM transactions
            WHERE account_id IN ($placeholders)
              AND status = 'completed'
              AND created_at >= ?
            GROUP BY month_key, direction
            ORDER BY month_key ASC
        ";
        $params = array_merge($accIds, [$firstMonth]);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $m = $row['month_key'];
            if (isset($months[$m])) {
                if ($row['direction'] === 'credit') {
                    $months[$m]['income'] = (float)$row['total_amount'];
                } else {
                    $months[$m]['expense'] = (float)$row['total_amount'];
                }
            }
        }

        $chartLabels = [];
        $chartIncome = [];
        $chartExpense = [];

        foreach ($months as $m) {
            $chartLabels[] = $m['label'];
            $chartIncome[] = $m['income'];
            $chartExpense[] = $m['expense'];
        }

        $currentMonthKey = date('Y-m');
        $curIncome = $months[$currentMonthKey]['income'] ?? 0.00;
        $curExpense = $months[$currentMonthKey]['expense'] ?? 0.00;

        jsonResponse(true, 'Monthly financial summary calculated.', [
            'monthly_chart' => [
                'labels' => $chartLabels,
                'income' => $chartIncome,
                'expense' => $chartExpense
            ],
            'current_month' => [
                'income' => $curIncome,
                'formatted_income' => formatINR($curIncome),
                'expense' => $curExpense,
                'formatted_expense' => formatINR($curExpense),
                'net' => $curIncome - $curExpense,
                'formatted_net' => ($curIncome >= $curExpense ? '+' : '-') . formatINR(abs($curIncome - $curExpense))
            ]
        ]);
        break;

    case 'transfer':
        CSRF::verifyOrDie();
        $senderAccountId = (int)($_POST['sender_account_id'] ?? 0);
        $recipientAccountNumber = trim($_POST['recipient_account_number'] ?? '');
        $recipientIfsc = trim($_POST['recipient_ifsc'] ?? BANK_IFSC);
        $channel = in_array($_POST['channel'] ?? '', ['IMPS', 'NEFT', 'RTGS', 'UPI'], true) ? $_POST['channel'] : 'IMPS';
        $amount = floatval($_POST['amount'] ?? 0);
        $description = sanitizeString($_POST['description'] ?? 'Fund Transfer');
        $idempotencyKey = trim($_POST['idempotency_key'] ?? '');

        // 1. Idempotency Check
        if (!empty($idempotencyKey)) {
            $idemCheck = $db->prepare('SELECT response_body FROM idempotency_keys WHERE idempotency_key = :key AND user_id = :uid LIMIT 1');
            $idemCheck->execute([':key' => $idempotencyKey, ':uid' => $user['id']]);
            $cached = $idemCheck->fetch();
            if ($cached && !empty($cached['response_body'])) {
                header('Content-Type: application/json; charset=utf-8');
                echo $cached['response_body'];
                exit;
            }
        }

        // 2. Input Validation
        if ($senderAccountId <= 0) {
            jsonResponse(false, 'Please select a valid source debit account.', [], 400);
        }
        if (empty($recipientAccountNumber)) {
            jsonResponse(false, 'Recipient account number is required.', [], 400);
        }
        if ($amount < SINGLE_TRANSFER_MIN) {
            jsonResponse(false, 'Minimum transfer amount is ' . formatINR(SINGLE_TRANSFER_MIN) . '.', [], 400);
        }
        if ($amount > SINGLE_TRANSFER_MAX) {
            jsonResponse(false, 'Maximum limit per transaction is ' . formatINR(SINGLE_TRANSFER_MAX) . '.', [], 400);
        }

        try {
            $db->beginTransaction();

            // 3. Sender Account Validation & Lock
            $senderStmt = $db->prepare('
                SELECT id, account_number, account_type, balance, daily_limit, is_locked, status, ifsc_code
                FROM accounts
                WHERE id = :id AND user_id = :uid
                FOR UPDATE
            ');
            $senderStmt->execute([':id' => $senderAccountId, ':uid' => $user['id']]);
            $senderAccount = $senderStmt->fetch();

            if (!$senderAccount) {
                $db->rollBack();
                jsonResponse(false, 'Selected debit account is invalid or unauthorized.', [], 403);
            }

            // Customer Self-Lock Check
            if (!empty($senderAccount['is_locked'])) {
                $db->rollBack();
                jsonResponse(false, 'This account is currently locked by you for security. Please unlock it in Account Settings before initiating transfers.', [], 403);
            }

            if ($senderAccount['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, "Account is currently {$senderAccount['status']}. Debit transactions not permitted.", [], 403);
            }

            if ($senderAccount['account_number'] === $recipientAccountNumber) {
                $db->rollBack();
                jsonResponse(false, 'Source debit account and beneficiary account cannot be identical.', [], 400);
            }

            // Balance check
            $currentBalance = (float)$senderAccount['balance'];
            if ($currentBalance < $amount) {
                $db->rollBack();
                jsonResponse(false, 'Insufficient available funds. Available: ' . formatINR($currentBalance) . ', Required: ' . formatINR($amount), [], 400);
            }

            // 4. Account Daily Limit Check
            $accountDailyLimit = isset($senderAccount['daily_limit']) ? (float)$senderAccount['daily_limit'] : DAILY_TRANSFER_LIMIT;
            $todayStart = date('Y-m-d 00:00:00');
            $dailyStmt = $db->prepare('
                SELECT COALESCE(SUM(amount), 0)
                FROM transactions
                WHERE account_id = :acc_id
                  AND direction = "debit"
                  AND transaction_type = "transfer"
                  AND status = "completed"
                  AND created_at >= :today
            ');
            $dailyStmt->execute([':acc_id' => $senderAccountId, ':today' => $todayStart]);
            $todayTransferred = (float)$dailyStmt->fetchColumn();

            if (($todayTransferred + $amount) > $accountDailyLimit) {
                $db->rollBack();
                $remainingDaily = max(0, $accountDailyLimit - $todayTransferred);
                jsonResponse(false, 'Daily transfer threshold reached for this account. Remaining limit: ' . formatINR($remainingDaily), [], 400);
            }

            // 5. Recipient Lookup (Internal vs External Bank)
            $recipStmt = $db->prepare('
                SELECT a.id, a.account_number, a.balance, a.status, a.user_id, a.ifsc_code, u.first_name, u.last_name
                FROM accounts a
                JOIN users u ON a.user_id = u.id
                WHERE a.account_number = :acc
                FOR UPDATE
            ');
            $recipStmt->execute([':acc' => $recipientAccountNumber]);
            $recipientAccount = $recipStmt->fetch();

            $isInternal = ($recipientAccount !== false);
            $recipientName = $isInternal ? ($recipientAccount['first_name'] . ' ' . $recipientAccount['last_name']) : 'External Beneficiary';
            $actualChannel = $isInternal ? 'INTERNAL' : $channel;

            // Flag suspicious transactions above threshold (₹2,00,000)
            $isFlagged = ($amount >= SUSPICIOUS_TXN_THRESHOLD) ? 1 : 0;
            $flaggedReason = $isFlagged ? 'High-value transaction exceeding surveillance threshold of ' . formatINR(SUSPICIOUS_TXN_THRESHOLD) : null;

            // 6. Debit Sender Account
            $newSenderBalance = $currentBalance - $amount;
            $updSender = $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :id');
            $updSender->execute([':bal' => $newSenderBalance, ':id' => $senderAccountId]);

            $referenceIdSender = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);

            $insDebit = $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_account_id, counterparty_name,
                    counterparty_account_number, counterparty_ifsc, transaction_type, transfer_channel,
                    direction, amount, fee, balance_after, description, status, category, is_flagged, flagged_reason, created_at
                ) VALUES (
                    :ref, :acc_id, :cp_acc_id, :cp_name, :cp_acc_num, :cp_ifsc, "transfer", :channel,
                    "debit", :amt, 0.00, :bal_after, :desc, "completed", "Transfer", :flag, :reason, NOW()
                )
            ');
            $insDebit->execute([
                ':ref'        => $referenceIdSender,
                ':acc_id'     => $senderAccountId,
                ':cp_acc_id'  => $isInternal ? $recipientAccount['id'] : null,
                ':cp_name'    => $recipientName,
                ':cp_acc_num' => $recipientAccountNumber,
                ':cp_ifsc'    => $isInternal ? BANK_IFSC : $recipientIfsc,
                ':channel'    => $actualChannel,
                ':amt'        => $amount,
                ':bal_after'  => $newSenderBalance,
                ':desc'       => $description,
                ':flag'       => $isFlagged,
                ':reason'     => $flaggedReason
            ]);

            // 7. Credit Internal Recipient
            $referenceIdRecipient = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);
            if ($isInternal) {
                $newRecipBalance = (float)$recipientAccount['balance'] + $amount;
                $updRecip = $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :id');
                $updRecip->execute([':bal' => $newRecipBalance, ':id' => $recipientAccount['id']]);

                $senderFullName = $user['first_name'] . ' ' . $user['last_name'];
                $insCredit = $db->prepare('
                    INSERT INTO transactions (
                        reference_id, account_id, counterparty_account_id, counterparty_name,
                        counterparty_account_number, counterparty_ifsc, transaction_type, transfer_channel,
                        direction, amount, fee, balance_after, description, status, category, is_flagged, flagged_reason, created_at
                    ) VALUES (
                        :ref, :acc_id, :cp_acc_id, :cp_name, :cp_acc_num, :cp_ifsc, "transfer", :channel,
                        "credit", :amt, 0.00, :bal_after, :desc, "completed", "Transfer", :flag, :reason, NOW()
                    )
                ');
                $insCredit->execute([
                    ':ref'        => $referenceIdRecipient,
                    ':acc_id'     => $recipientAccount['id'],
                    ':cp_acc_id'  => $senderAccountId,
                    ':cp_name'    => $senderFullName,
                    ':cp_acc_num' => $senderAccount['account_number'],
                    ':cp_ifsc'    => BANK_IFSC,
                    ':channel'    => $actualChannel,
                    ':amt'        => $amount,
                    ':bal_after'  => $newRecipBalance,
                    ':desc'       => $description,
                    ':flag'       => $isFlagged,
                    ':reason'     => $flaggedReason
                ]);

                // Recipient Notification
                $notifRecip = $db->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (:uid, "Funds Received", :msg, "transaction")');
                $notifRecip->execute([
                    ':uid' => $recipientAccount['user_id'],
                    ':msg' => sprintf('Your account has been credited with %s from %s (Ref: %s).', formatINR($amount), $senderFullName, $referenceIdRecipient)
                ]);
            }

            // Sender Notification
            $notifSender = $db->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (:uid, "Transfer Executed", :msg, "transaction")');
            $notifSender->execute([
                ':uid' => $user['id'],
                ':msg' => sprintf('Transfer of %s to %s processed successfully (Ref: %s).', formatINR($amount), $recipientName, $referenceIdSender)
            ]);

            AuditLogger::log('TRANSFER_EXECUTED', (int)$user['id'], $user['role'], "Transfer of " . formatINR($amount) . " to {$recipientAccountNumber} (Ref: {$referenceIdSender})");

            $db->commit();

            $receiptData = [
                'reference_id' => $referenceIdSender,
                'status' => 'Completed',
                'channel' => $actualChannel,
                'amount' => $amount,
                'formatted_amount' => formatINR($amount),
                'sender_account' => $senderAccount['account_number'],
                'sender_ifsc' => BANK_IFSC,
                'recipient_name' => $recipientName,
                'recipient_account' => $recipientAccountNumber,
                'recipient_ifsc' => $isInternal ? BANK_IFSC : $recipientIfsc,
                'description' => $description,
                'timestamp' => date('d M Y, h:i:s A'),
                'fee' => formatINR(0.00),
                'balance_after' => formatINR($newSenderBalance)
            ];

            $response = [
                'success' => true,
                'message' => 'Funds transferred successfully.',
                'data' => [
                    'receipt' => $receiptData,
                    'new_balance' => $newSenderBalance
                ],
                'timestamp' => date('c')
            ];

            if (!empty($idempotencyKey)) {
                $insIdem = $db->prepare('INSERT INTO idempotency_keys (user_id, idempotency_key, response_body) VALUES (:uid, :key, :body)');
                $insIdem->execute([':uid' => $user['id'], ':key' => $idempotencyKey, ':body' => json_encode($response)]);
            }

            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            error_log('Transfer Error: ' . $e->getMessage());
            jsonResponse(false, 'Transaction failed: ' . $e->getMessage(), [], 500);
        }
        break;

    case 'deposit':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $source = sanitizeString($_POST['source'] ?? 'Direct Electronic Deposit');

        if ($accountId <= 0 || $amount <= 0) {
            jsonResponse(false, 'Valid account selection and positive deposit amount are required.', [], 400);
        }

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT id, balance, status, account_number, is_locked FROM accounts WHERE id = :id AND user_id = :uid FOR UPDATE');
            $stmt->execute([':id' => $accountId, ':uid' => $user['id']]);
            $acc = $stmt->fetch();

            if (!$acc) {
                $db->rollBack();
                jsonResponse(false, 'Account not found or access denied.', [], 403);
            }
            if ($acc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, "Account is currently {$acc['status']}. Deposits blocked.", [], 403);
            }

            $newBalance = (float)$acc['balance'] + $amount;
            $upd = $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :id');
            $upd->execute([':bal' => $newBalance, ':id' => $accountId]);

            $refId = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);
            $ins = $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                ) VALUES (
                    :ref, :acc_id, :cp_name, "DIRECT", "WEBK0001042", "deposit", "NEFT", "credit", :amt, 0.00, :bal_after, :desc, "completed", "Deposit", NOW()
                )
            ');
            $ins->execute([
                ':ref'       => $refId,
                ':acc_id'    => $accountId,
                ':cp_name'   => $source,
                ':amt'       => $amount,
                ':bal_after' => $newBalance,
                ':desc'      => "Deposit via {$source}"
            ]);

            // Notification
            $notif = $db->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (:uid, "Deposit Successful", :msg, "transaction")');
            $notif->execute([
                ':uid' => $user['id'],
                ':msg' => sprintf('Account %s has been credited with %s.', $acc['account_number'], formatINR($amount))
            ]);

            AuditLogger::log('DEPOSIT_EXECUTED', (int)$user['id'], $user['role'], "Deposit of " . formatINR($amount) . " into account {$acc['account_number']} (Ref: {$refId})");

            $db->commit();

            jsonResponse(true, 'Deposit processed successfully.', [
                'reference_id' => $refId,
                'account_number' => $acc['account_number'],
                'amount' => $amount,
                'formatted_amount' => formatINR($amount),
                'new_balance' => $newBalance,
                'formatted_new_balance' => formatINR($newBalance),
                'timestamp' => date('d M Y, h:i A')
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Deposit Error: ' . $e->getMessage());
            jsonResponse(false, 'Deposit could not be processed.', [], 500);
        }
        break;

    case 'withdraw':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $purpose = sanitizeString($_POST['purpose'] ?? 'ATM Cash Withdrawal');

        if ($accountId <= 0 || $amount <= 0) {
            jsonResponse(false, 'Valid account selection and positive withdrawal amount are required.', [], 400);
        }

        try {
            $db->beginTransaction();

            $stmt = $db->prepare('SELECT id, balance, status, account_number, is_locked FROM accounts WHERE id = :id AND user_id = :uid FOR UPDATE');
            $stmt->execute([':id' => $accountId, ':uid' => $user['id']]);
            $acc = $stmt->fetch();

            if (!$acc) {
                $db->rollBack();
                jsonResponse(false, 'Account not found or access denied.', [], 403);
            }

            if (!empty($acc['is_locked'])) {
                $db->rollBack();
                jsonResponse(false, 'This account is currently locked by you for security. Please unlock it in Account Settings before making withdrawals.', [], 403);
            }

            if ($acc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, "Account is currently {$acc['status']}. Withdrawals blocked.", [], 403);
            }

            $currentBalance = (float)$acc['balance'];
            if ($currentBalance < $amount) {
                $db->rollBack();
                jsonResponse(false, 'Insufficient available funds. Current balance: ' . formatINR($currentBalance), [], 400);
            }

            $newBalance = $currentBalance - $amount;
            $upd = $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :id');
            $upd->execute([':bal' => $newBalance, ':id' => $accountId]);

            $refId = 'TXN-' . date('Ymd') . '-' . mt_rand(100000, 999999);
            $ins = $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                ) VALUES (
                    :ref, :acc_id, :cp_name, "CASH/ATM", "WEBK0001042", "withdrawal", "INTERNAL", "debit", :amt, 0.00, :bal_after, :desc, "completed", "Cash", NOW()
                )
            ');
            $ins->execute([
                ':ref'       => $refId,
                ':acc_id'    => $accountId,
                ':cp_name'   => $purpose,
                ':amt'       => $amount,
                ':bal_after' => $newBalance,
                ':desc'      => "Withdrawal: {$purpose}"
            ]);

            $notif = $db->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (:uid, "Cash Withdrawn", :msg, "transaction")');
            $notif->execute([
                ':uid' => $user['id'],
                ':msg' => sprintf('Account %s debited for cash withdrawal of %s.', $acc['account_number'], formatINR($amount))
            ]);

            AuditLogger::log('WITHDRAWAL_EXECUTED', (int)$user['id'], $user['role'], "Withdrawal of " . formatINR($amount) . " from account {$acc['account_number']} (Ref: {$refId})");

            $db->commit();

            jsonResponse(true, 'Withdrawal processed successfully.', [
                'reference_id' => $refId,
                'account_number' => $acc['account_number'],
                'amount' => $amount,
                'formatted_amount' => formatINR($amount),
                'new_balance' => $newBalance,
                'formatted_new_balance' => formatINR($newBalance),
                'timestamp' => date('d M Y, h:i A')
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Withdrawal Error: ' . $e->getMessage());
            jsonResponse(false, 'Withdrawal could not be processed.', [], 500);
        }
        break;

    case 'statement':
        $accountId = (int)($_GET['account_id'] ?? 0);
        $startDate = !empty($_GET['start_date']) ? $_GET['start_date'] . ' 00:00:00' : date('Y-m-01 00:00:00');
        $endDate = !empty($_GET['end_date']) ? $_GET['end_date'] . ' 23:59:59' : date('Y-m-d 23:59:59');

        if ($accountId <= 0) {
            jsonResponse(false, 'Valid account must be selected for statement.', [], 400);
        }

        $accStmt = $db->prepare('
            SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.national_id, u.address, u.city, u.state, u.postal_code, u.country
            FROM accounts a
            JOIN users u ON a.user_id = u.id
            WHERE a.id = :id AND (a.user_id = :uid OR :is_staff = 1)
            LIMIT 1
        ');
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true) ? 1 : 0;
        $accStmt->execute([':id' => $accountId, ':uid' => $user['id'], ':is_staff' => $isStaff]);
        $account = $accStmt->fetch();

        if (!$account) {
            jsonResponse(false, 'Account not found or access denied.', [], 404);
        }

        $stmt = $db->prepare('
            SELECT * FROM transactions
            WHERE account_id = :acc_id
              AND created_at >= :start
              AND created_at <= :end
            ORDER BY created_at ASC, id ASC
        ');
        $stmt->execute([':acc_id' => $accountId, ':start' => $startDate, ':end' => $endDate]);
        $transactions = $stmt->fetchAll();

        // Calculate opening balance before start_date
        $priorStmt = $db->prepare('
            SELECT balance_after FROM transactions
            WHERE account_id = :acc_id AND created_at < :start
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ');
        $priorStmt->execute([':acc_id' => $accountId, ':start' => $startDate]);
        $prior = $priorStmt->fetch();

        $openingBalance = $prior ? (float)$prior['balance_after'] : 0.00;

        $totalCredits = 0.00;
        $totalDebits = 0.00;
        $formattedTxns = [];

        foreach ($transactions as $t) {
            $amt = (float)$t['amount'];
            if ($t['direction'] === 'credit') {
                $totalCredits += $amt;
            } else {
                $totalDebits += $amt;
            }

            $formattedTxns[] = [
                'date' => date('d M Y, h:i A', strtotime($t['created_at'])),
                'reference_id' => $t['reference_id'],
                'description' => $t['description'],
                'counterparty' => $t['counterparty_name'] ?? 'Direct Settlement',
                'channel' => $t['transfer_channel'] ?? 'IMPS',
                'type' => ucfirst($t['transaction_type']),
                'direction' => $t['direction'],
                'amount' => $amt,
                'formatted_amount' => ($t['direction'] === 'credit' ? '+' : '-') . formatINR($amt),
                'balance_after' => (float)$t['balance_after'],
                'formatted_balance_after' => formatINR((float)$t['balance_after'])
            ];
        }

        $closingBalance = !empty($transactions) ? (float)end($transactions)['balance_after'] : $openingBalance;

        jsonResponse(true, 'Statement generated.', [
            'bank_info' => [
                'name' => BANK_FULL_NAME,
                'headquarters' => 'WEBANK House, Nariman Point, Mumbai - 400021',
                'ifsc' => $account['ifsc_code'] ?: BANK_IFSC,
                'micr' => BANK_MICR,
                'branch' => $account['branch_name'] ?: BANK_BRANCH
            ],
            'customer' => [
                'name' => $account['first_name'] . ' ' . $account['last_name'],
                'email' => $account['email'],
                'phone' => $account['phone'],
                'pan' => $account['national_id'] ?? 'PAN-XXXXX0000X',
                'address' => trim($account['address'] . ', ' . $account['city'] . ' ' . $account['state'] . ' ' . $account['postal_code'])
            ],
            'account' => [
                'account_number' => $account['account_number'],
                'nickname' => $account['nickname'] ?? '',
                'type' => ucfirst($account['account_type']) . ' Account',
                'currency' => 'INR (₹)'
            ],
            'period' => [
                'start_date' => date('d M Y', strtotime($startDate)),
                'end_date' => date('d M Y', strtotime($endDate))
            ],
            'summary' => [
                'opening_balance' => $openingBalance,
                'formatted_opening_balance' => formatINR($openingBalance),
                'total_credits' => $totalCredits,
                'formatted_total_credits' => formatINR($totalCredits),
                'total_debits' => $totalDebits,
                'formatted_total_debits' => formatINR($totalDebits),
                'closing_balance' => $closingBalance,
                'formatted_closing_balance' => formatINR($closingBalance),
                'net_flow' => $totalCredits - $totalDebits,
                'formatted_net_flow' => ($totalCredits >= $totalDebits ? '+' : '-') . formatINR(abs($totalCredits - $totalDebits)),
                'transaction_count' => count($transactions)
            ],
            'transactions' => $formattedTxns
        ]);
        break;

    default:
        jsonResponse(false, 'Unsupported transactions action.', [], 400);
        break;
}
