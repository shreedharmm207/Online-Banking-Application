<?php
// WEBANK QR Code & UPI Instant Payments API (INR ₹)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['user'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'my_qr';

switch ($action) {
    case 'my_qr':
        $stmt = $db->prepare('
            SELECT id, account_number, nickname, account_type, upi_id, balance, ifsc_code, status
            FROM accounts
            WHERE user_id = :uid AND status = "active" AND account_type IN ("savings", "current")
            ORDER BY id ASC
        ');
        $stmt->execute([':uid' => $user['id']]);
        $accounts = $stmt->fetchAll();

        $formatted = [];
        foreach ($accounts as $acc) {
            $upi = $acc['upi_id'] ?: (strtolower($user['first_name'] . '.' . $user['last_name']) . '@webank');
            $formatted[] = [
                'id' => (int)$acc['id'],
                'account_number' => $acc['account_number'],
                'masked_account' => '•••• ' . substr($acc['account_number'], -4),
                'display_name' => $acc['nickname'] ?: ucfirst($acc['account_type']) . ' Account',
                'upi_id' => $upi,
                'payee_name' => $user['first_name'] . ' ' . $user['last_name'],
                'balance' => (float)$acc['balance'],
                'formatted_balance' => formatINR((float)$acc['balance']),
                'ifsc_code' => $acc['ifsc_code'] ?: BANK_IFSC
            ];
        }

        // Recent QR/UPI transactions
        $txStmt = $db->prepare('
            SELECT t.reference_id, t.counterparty_name, t.counterparty_account_number, t.direction, t.amount, t.description, t.status, t.transfer_channel, t.created_at
            FROM transactions t
            JOIN accounts a ON t.account_id = a.id
            WHERE a.user_id = :uid AND t.transfer_channel IN ("QR", "UPI")
            ORDER BY t.created_at DESC, t.id DESC
            LIMIT 10
        ');
        $txStmt->execute([':uid' => $user['id']]);
        $recent = [];
        foreach ($txStmt->fetchAll() as $r) {
            $recent[] = [
                'reference_id' => $r['reference_id'],
                'counterparty_name' => $r['counterparty_name'],
                'handle' => $r['counterparty_account_number'],
                'direction' => $r['direction'],
                'channel' => $r['transfer_channel'],
                'amount' => (float)$r['amount'],
                'formatted_amount' => ($r['direction'] === 'credit' ? '+' : '-') . formatINR((float)$r['amount']),
                'description' => $r['description'],
                'status' => $r['status'],
                'formatted_date' => date('d M Y, h:i A', strtotime($r['created_at']))
            ];
        }

        jsonResponse(true, 'QR accounts loaded.', [
            'accounts' => $formatted,
            'recent_qr_transactions' => $recent
        ]);
        break;

    case 'lookup_upi':
        $handle = strtolower(trim($_GET['upi_id'] ?? ''));
        if (empty($handle)) {
            jsonResponse(false, 'UPI ID is required.', [], 400);
        }

        // Search internal WEBANK accounts by upi_id or account_number
        $stmt = $db->prepare('
            SELECT a.id, a.account_number, a.upi_id, a.user_id, u.first_name, u.last_name
            FROM accounts a
            JOIN users u ON a.user_id = u.id
            WHERE (LOWER(a.upi_id) = :h OR a.account_number = :h2) AND a.status = "active"
            LIMIT 1
        ');
        $stmt->execute([':h' => $handle, ':h2' => $handle]);
        $found = $stmt->fetch();

        if ($found) {
            jsonResponse(true, 'Verified WEBANK recipient.', [
                'is_internal' => true,
                'upi_id' => $found['upi_id'],
                'payee_name' => $found['first_name'] . ' ' . $found['last_name'],
                'bank_name' => 'WEBANK',
                'is_self' => ((int)$found['user_id'] === (int)$user['id'])
            ]);
        }

        // External UPI format validation
        if (!preg_match('/^[a-zA-Z0-9._-]{2,60}@[a-zA-Z]{2,20}$/', $handle)) {
            jsonResponse(false, 'Invalid UPI ID format. Use name@bankhandle (e.g., merchant@okhdfcbank).', [], 400);
        }

        $parts = explode('@', $handle);
        $guessedName = ucwords(str_replace(['.', '_', '-'], ' ', $parts[0]));
        jsonResponse(true, 'External UPI handle validated.', [
            'is_internal' => false,
            'upi_id' => $handle,
            'payee_name' => $guessedName,
            'bank_name' => strtoupper($parts[1]) . ' Network',
            'is_self' => false
        ]);
        break;

    case 'pay':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $upiId = strtolower(trim($_POST['upi_id'] ?? ''));
        $payeeName = sanitizeString($_POST['payee_name'] ?? '');
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $note = sanitizeString($_POST['note'] ?? 'QR Scan & Pay');

        if ($accountId <= 0) {
            jsonResponse(false, 'Please select your funding account.', [], 400);
        }
        if (empty($upiId) || !preg_match('/^[a-zA-Z0-9._-]{2,60}@[a-zA-Z]{2,20}$/', $upiId)) {
            jsonResponse(false, 'Valid recipient UPI ID is required.', [], 400);
        }
        if ($amount < 1.00 || $amount > 100000.00) {
            jsonResponse(false, 'QR/UPI payment amount must be between ₹ 1.00 and ₹ 1,00,000.00.', [], 400);
        }

        $db->beginTransaction();
        try {
            $srcStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $srcStmt->execute([':id' => $accountId, ':uid' => $user['id']]);
            $srcAcc = $srcStmt->fetch();

            if (!$srcAcc || $srcAcc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, 'Funding account is not active.', [], 400);
            }
            if (!empty($srcAcc['is_locked'])) {
                $db->rollBack();
                jsonResponse(false, 'Account debits are currently locked.', [], 400);
            }
            if (strtolower((string)$srcAcc['upi_id']) === $upiId) {
                $db->rollBack();
                jsonResponse(false, 'Cannot pay to the same account QR code.', [], 400);
            }
            if ((float)$srcAcc['balance'] < $amount) {
                $db->rollBack();
                jsonResponse(false, 'Insufficient balance. Available: ' . formatINR((float)$srcAcc['balance']), [], 400);
            }

            // Check if internal WEBANK recipient
            $dstStmt = $db->prepare('
                SELECT a.*, u.first_name, u.last_name
                FROM accounts a
                JOIN users u ON a.user_id = u.id
                WHERE LOWER(a.upi_id) = :upi AND a.status = "active"
                LIMIT 1 FOR UPDATE
            ');
            $dstStmt->execute([':upi' => $upiId]);
            $dstAcc = $dstStmt->fetch();

            $finalPayee = $dstAcc
                ? ($dstAcc['first_name'] . ' ' . $dstAcc['last_name'])
                : (!empty($payeeName) ? $payeeName : ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $upiId)[0])));

            $srcNewBal = round((float)$srcAcc['balance'] - $amount, 2);
            $refDebit = 'QR-' . date('Ymd') . '-' . random_int(100000, 999999);

            $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id')
               ->execute([':b' => $srcNewBal, ':id' => $srcAcc['id']]);

            $txIns = $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, ip_address, created_at
                ) VALUES (
                    :ref, :aid, :cp_aid, :cp_name, :cp_acc, :cp_ifsc,
                    "transfer", "QR", :dir, :amt, 0.00, :bal_after, :desc, "completed", "QR Payment", :ip, NOW()
                )
            ');
            $txIns->execute([
                ':ref'       => $refDebit,
                ':aid'       => $srcAcc['id'],
                ':cp_aid'    => $dstAcc ? $dstAcc['id'] : null,
                ':cp_name'   => $finalPayee,
                ':cp_acc'    => $upiId,
                ':cp_ifsc'   => $dstAcc ? ($dstAcc['ifsc_code'] ?: BANK_IFSC) : 'UPI-EXT',
                ':dir'       => 'debit',
                ':amt'       => $amount,
                ':bal_after' => $srcNewBal,
                ':desc'      => $note ?: "QR payment to {$finalPayee}",
                ':ip'        => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            if ($dstAcc) {
                $dstNewBal = round((float)$dstAcc['balance'] + $amount, 2);
                $refCredit = 'QR-' . date('Ymd') . '-' . random_int(100000, 999999);
                $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id')
                   ->execute([':b' => $dstNewBal, ':id' => $dstAcc['id']]);

                $txIns->execute([
                    ':ref'       => $refCredit,
                    ':aid'       => $dstAcc['id'],
                    ':cp_aid'    => $srcAcc['id'],
                    ':cp_name'   => $user['first_name'] . ' ' . $user['last_name'],
                    ':cp_acc'    => $srcAcc['upi_id'] ?: $srcAcc['account_number'],
                    ':cp_ifsc'   => $srcAcc['ifsc_code'] ?: BANK_IFSC,
                    ':dir'       => 'credit',
                    ':amt'       => $amount,
                    ':bal_after' => $dstNewBal,
                    ':desc'      => $note ?: "QR payment received from {$user['first_name']} {$user['last_name']}",
                    ':ip'        => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                ]);

                $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "QR Payment Received", :msg, "transaction", "qr-payments.php")')
                   ->execute([
                       ':uid' => $dstAcc['user_id'],
                       ':msg' => formatINR($amount) . " received via QR/UPI from {$user['first_name']} {$user['last_name']} (Ref: {$refCredit})."
                   ]);
            }

            // Record in gateway_orders for unified history
            $orderId = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $payId = 'PAY-' . strtoupper(bin2hex(random_bytes(5)));
            $db->prepare('
                INSERT INTO gateway_orders (order_id, payment_id, reference_id, user_id, account_id, order_type, category, merchant_name, merchant_ref, payment_method, upi_vpa, amount, fee, status, description, captured_at)
                VALUES (:oid, :pid, :ref, :uid, :aid, "qr_payment", "QR Payment", :mname, :mref, "qr", :vpa, :amt, 0.00, "captured", :desc, NOW())
            ')->execute([
                ':oid'   => $orderId,
                ':pid'   => $payId,
                ':ref'   => $refDebit,
                ':uid'   => $user['id'],
                ':aid'   => $srcAcc['id'],
                ':mname' => $finalPayee,
                ':mref'  => $upiId,
                ':vpa'   => $upiId,
                ':amt'   => $amount,
                ':desc'  => $note
            ]);

            $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "QR Payment Sent", :msg, "transaction", "qr-payments.php")')
               ->execute([
                   ':uid' => $user['id'],
                   ':msg' => formatINR($amount) . " paid to {$finalPayee} ({$upiId}) via QR/UPI (Ref: {$refDebit})."
               ]);

            AuditLogger::log('QR_PAYMENT_EXECUTED', (int)$user['id'], $user['role'], "QR payment of " . formatINR($amount) . " to {$upiId} (Ref: {$refDebit}).");

            $db->commit();

            jsonResponse(true, 'QR payment completed.', [
                'reference_id' => $refDebit,
                'order_id' => $orderId,
                'payee_name' => $finalPayee,
                'upi_id' => $upiId,
                'is_internal' => (bool)$dstAcc,
                'amount' => $amount,
                'formatted_amount' => formatINR($amount),
                'new_balance' => $srcNewBal,
                'formatted_new_balance' => formatINR($srcNewBal),
                'timestamp' => date('d M Y, h:i A')
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('QR Pay Error: ' . $e->getMessage());
            jsonResponse(false, 'QR payment failed. Please retry.', [], 500);
        }
        break;

    default:
        jsonResponse(false, 'Unsupported QR action.', [], 400);
        break;
}
