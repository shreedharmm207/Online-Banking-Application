<?php
// WEBANK Online Payment Gateway & Bill Payments API (INR ₹)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['user'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        $limit = min(50, max(5, (int)($_GET['limit'] ?? 20)));
        $stmt = $db->prepare('
            SELECT g.*, a.account_number, a.account_type
            FROM gateway_orders g
            JOIN accounts a ON g.account_id = a.id
            WHERE g.user_id = :uid
            ORDER BY g.created_at DESC, g.id DESC
            LIMIT :lim
        ');
        $stmt->bindValue(':uid', $user['id'], PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $orders = [];
        foreach ($rows as $r) {
            $amt = (float)$r['amount'];
            $len = strlen($r['account_number']);
            $orders[] = [
                'id' => (int)$r['id'],
                'order_id' => $r['order_id'],
                'payment_id' => $r['payment_id'],
                'reference_id' => $r['reference_id'],
                'order_type' => $r['order_type'],
                'category' => $r['category'],
                'merchant_name' => $r['merchant_name'],
                'merchant_ref' => $r['merchant_ref'],
                'payment_method' => strtoupper(str_replace('_', ' ', $r['payment_method'])),
                'upi_vpa' => $r['upi_vpa'],
                'account_masked' => str_repeat('•', max(0, $len - 4)) . ' ' . substr($r['account_number'], -4),
                'amount' => $amt,
                'formatted_amount' => formatINR($amt),
                'fee' => (float)$r['fee'],
                'status' => $r['status'],
                'description' => $r['description'],
                'formatted_date' => date('d M Y, h:i A', strtotime($r['created_at']))
            ];
        }

        // Summary stats
        $sumStmt = $db->prepare("
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status = 'captured' AND order_type != 'wallet_topup' THEN amount ELSE 0 END), 0) AS total_spent,
                COALESCE(SUM(CASE WHEN status = 'captured' AND order_type = 'wallet_topup' THEN amount ELSE 0 END), 0) AS total_added
            FROM gateway_orders
            WHERE user_id = :uid
        ");
        $sumStmt->execute([':uid' => $user['id']]);
        $stats = $sumStmt->fetch();

        jsonResponse(true, 'Payment gateway orders loaded.', [
            'orders' => $orders,
            'summary' => [
                'total_orders' => (int)$stats['total_orders'],
                'total_spent' => (float)$stats['total_spent'],
                'formatted_total_spent' => formatINR((float)$stats['total_spent']),
                'total_added' => (float)$stats['total_added'],
                'formatted_total_added' => formatINR((float)$stats['total_added'])
            ]
        ]);
        break;

    case 'create_order':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $orderType = in_array($_POST['order_type'] ?? '', ['bill_payment', 'merchant_checkout', 'wallet_topup'], true)
            ? $_POST['order_type'] : 'bill_payment';
        $category = sanitizeString($_POST['category'] ?? 'Bills');
        $merchantName = sanitizeString($_POST['merchant_name'] ?? '');
        $merchantRef = sanitizeString($_POST['merchant_ref'] ?? '');
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $description = sanitizeString($_POST['description'] ?? '');

        if ($accountId <= 0) {
            jsonResponse(false, 'Please select a valid bank account.', [], 400);
        }
        if (empty($merchantName)) {
            jsonResponse(false, 'Merchant or biller name is required.', [], 400);
        }
        if ($amount < 1.00 || $amount > SINGLE_TRANSFER_MAX) {
            jsonResponse(false, 'Amount must be between ' . formatINR(1.00) . ' and ' . formatINR(SINGLE_TRANSFER_MAX) . '.', [], 400);
        }

        // Verify ownership
        $accStmt = $db->prepare('SELECT id, account_number, balance, status, is_locked FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1');
        $accStmt->execute([':id' => $accountId, ':uid' => $user['id']]);
        $acc = $accStmt->fetch();
        if (!$acc) {
            jsonResponse(false, 'Selected bank account was not found.', [], 404);
        }
        if ($acc['status'] !== 'active') {
            jsonResponse(false, 'Selected bank account is not active.', [], 400);
        }
        if ($orderType !== 'wallet_topup') {
            if (!empty($acc['is_locked'])) {
                jsonResponse(false, 'Account debits are currently locked. Unlock your account in Accounts page first.', [], 400);
            }
            if ((float)$acc['balance'] < $amount) {
                jsonResponse(false, 'Insufficient balance in selected account. Available: ' . formatINR((float)$acc['balance']), [], 400);
            }
        }

        $orderId = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        if (empty($description)) {
            $description = $orderType === 'wallet_topup'
                ? "Online Gateway Add Funds via {$merchantName}"
                : "{$category} payment to {$merchantName}";
        }

        $ins = $db->prepare('
            INSERT INTO gateway_orders (order_id, user_id, account_id, order_type, category, merchant_name, merchant_ref, amount, fee, status, description)
            VALUES (:oid, :uid, :aid, :otype, :cat, :mname, :mref, :amt, 0.00, "pending", :desc)
        ');
        $ins->execute([
            ':oid'   => $orderId,
            ':uid'   => $user['id'],
            ':aid'   => $accountId,
            ':otype' => $orderType,
            ':cat'   => $category ?: 'Bills',
            ':mname' => $merchantName,
            ':mref'  => $merchantRef ?: null,
            ':amt'   => $amount,
            ':desc'  => $description
        ]);

        jsonResponse(true, 'Payment order initialized.', [
            'order_id' => $orderId,
            'account_id' => $accountId,
            'order_type' => $orderType,
            'category' => $category,
            'merchant_name' => $merchantName,
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'formatted_amount' => formatINR($amount),
            'description' => $description
        ]);
        break;

    case 'capture_order':
        CSRF::verifyOrDie();
        $orderId = trim($_POST['order_id'] ?? '');
        $method = in_array($_POST['payment_method'] ?? '', ['netbanking', 'upi', 'debit_card'], true)
            ? $_POST['payment_method'] : 'netbanking';
        $upiVpa = sanitizeString($_POST['upi_vpa'] ?? '');
        $cardId = isset($_POST['card_id']) && $_POST['card_id'] !== '' ? (int)$_POST['card_id'] : null;
        $cardPin = trim($_POST['card_pin'] ?? '');
        $simulateFail = !empty($_POST['simulate_fail']);

        if (empty($orderId)) {
            jsonResponse(false, 'Order ID is required.', [], 400);
        }

        if ($method === 'upi' && (empty($upiVpa) || !preg_match('/^[a-zA-Z0-9._-]{2,50}@[a-zA-Z]{2,20}$/', $upiVpa))) {
            jsonResponse(false, 'Please enter a valid UPI ID (e.g., name@webank or user@okaxis).', [], 400);
        }

        $db->beginTransaction();
        try {
            $ordStmt = $db->prepare('SELECT * FROM gateway_orders WHERE order_id = :oid AND user_id = :uid LIMIT 1 FOR UPDATE');
            $ordStmt->execute([':oid' => $orderId, ':uid' => $user['id']]);
            $order = $ordStmt->fetch();

            if (!$order) {
                $db->rollBack();
                jsonResponse(false, 'Payment order not found.', [], 404);
            }
            if ($order['status'] !== 'pending') {
                $db->rollBack();
                jsonResponse(false, 'This payment order has already been processed (' . $order['status'] . ').', [], 409);
            }

            if ($simulateFail) {
                $failStmt = $db->prepare('UPDATE gateway_orders SET status = "failed", payment_method = :pm, failure_reason = "Declined at payment gateway simulation." WHERE id = :id');
                $failStmt->execute([':pm' => $method, ':id' => $order['id']]);
                AuditLogger::log('GATEWAY_PAYMENT_FAILED', (int)$user['id'], $user['role'], "Order {$orderId} declined ({$order['merchant_name']}).");
                $db->commit();
                jsonResponse(false, 'Payment declined by issuing gateway. No funds were debited.', ['order_id' => $orderId, 'status' => 'failed'], 402);
            }

            $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :aid AND user_id = :uid LIMIT 1 FOR UPDATE');
            $accStmt->execute([':aid' => $order['account_id'], ':uid' => $user['id']]);
            $acc = $accStmt->fetch();

            if (!$acc || $acc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, 'Linked bank account is unavailable or inactive.', [], 400);
            }

            $amount = (float)$order['amount'];
            $isTopup = ($order['order_type'] === 'wallet_topup');

            // Verify debit card controls if debit_card method used for outflow
            if (!$isTopup && $method === 'debit_card') {
                if (!$cardId) {
                    $db->rollBack();
                    jsonResponse(false, 'Please select a Debit Card for payment.', [], 400);
                }
                $cStmt = $db->prepare('SELECT * FROM debit_cards WHERE id = :cid AND user_id = :uid LIMIT 1 FOR UPDATE');
                $cStmt->execute([':cid' => $cardId, ':uid' => $user['id']]);
                $card = $cStmt->fetch();
                if (!$card) {
                    $db->rollBack();
                    jsonResponse(false, 'Selected Debit Card was not found.', [], 404);
                }
                if ($card['status'] !== 'active') {
                    $db->rollBack();
                    jsonResponse(false, "Selected Debit Card is currently {$card['status']}. Please unfreeze or choose another card.", [], 400);
                }
                if (empty($card['is_online_enabled'])) {
                    $db->rollBack();
                    jsonResponse(false, 'Online/E-Commerce payments are disabled on this card. Enable it in Debit Cards.', [], 400);
                }
                if ($amount > (float)$card['daily_limit']) {
                    $db->rollBack();
                    jsonResponse(false, 'Amount exceeds your card daily spending limit of ' . formatINR((float)$card['daily_limit']) . '.', [], 400);
                }
                if (empty($cardPin) || !password_verify($cardPin, $card['pin_hash'])) {
                    $db->rollBack();
                    jsonResponse(false, 'Invalid 4-digit Debit Card PIN. (Default PIN for demo cards: 1234)', [], 401);
                }
            }

            $currentBal = (float)$acc['balance'];
            if (!$isTopup) {
                if (!empty($acc['is_locked'])) {
                    $db->rollBack();
                    jsonResponse(false, 'Debit operations on this account are locked.', [], 400);
                }
                if ($currentBal < $amount) {
                    $failStmt = $db->prepare('UPDATE gateway_orders SET status = "failed", payment_method = :pm, failure_reason = "Insufficient funds." WHERE id = :id');
                    $failStmt->execute([':pm' => $method, ':id' => $order['id']]);
                    $db->commit();
                    jsonResponse(false, 'Insufficient balance. Available: ' . formatINR($currentBal), [], 400);
                }
                $newBalance = round($currentBal - $amount, 2);
                $direction = 'debit';
                $txType = 'payment';
            } else {
                $newBalance = round($currentBal + $amount, 2);
                $direction = 'credit';
                $txType = 'deposit';
            }

            $channel = match ($method) {
                'debit_card' => 'CARD',
                'upi' => 'UPI',
                default => 'GATEWAY'
            };

            $paymentId = 'PAY-' . strtoupper(bin2hex(random_bytes(5)));
            $refId = 'GW-' . date('Ymd') . '-' . random_int(100000, 999999);

            // Update balance
            $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :aid')
               ->execute([':bal' => $newBalance, ':aid' => $acc['id']]);

            // Record transaction in ledger
            $txIns = $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, ip_address, created_at
                ) VALUES (
                    :ref, :aid, :cp, :cp_acc, "WEBK0001042",
                    :ttype, :channel, :dir, :amt, 0.00, :bal_after, :desc, "completed", :cat, :ip, NOW()
                )
            ');
            $txIns->execute([
                ':ref'       => $refId,
                ':aid'       => $acc['id'],
                ':cp'        => $order['merchant_name'],
                ':cp_acc'    => $order['merchant_ref'] ?: $order['order_id'],
                ':ttype'     => $txType,
                ':channel'   => $channel,
                ':dir'       => $direction,
                ':amt'       => $amount,
                ':bal_after' => $newBalance,
                ':desc'      => $order['description'],
                ':cat'       => $order['category'],
                ':ip'        => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            // Mark gateway order captured
            $db->prepare('
                UPDATE gateway_orders
                SET status = "captured", payment_id = :pid, reference_id = :ref, payment_method = :pm,
                    card_id = :cid, upi_vpa = :vpa, captured_at = NOW()
                WHERE id = :id
            ')->execute([
                ':pid' => $paymentId,
                ':ref' => $refId,
                ':pm'  => $method,
                ':cid' => $cardId ?: null,
                ':vpa' => $upiVpa ?: null,
                ':id'  => $order['id']
            ]);

            // Notification & Audit Log
            $notifTitle = $isTopup ? 'Funds Added via Gateway' : 'Online Payment Successful';
            $notifMsg = $isTopup
                ? formatINR($amount) . " credited to A/C " . substr($acc['account_number'], -4) . " (Payment ID: {$paymentId})."
                : formatINR($amount) . " paid to {$order['merchant_name']} via " . strtoupper(str_replace('_', ' ', $method)) . " (Payment ID: {$paymentId}).";

            $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, :title, :msg, "transaction", "payments.php")')
               ->execute([':uid' => $user['id'], ':title' => $notifTitle, ':msg' => $notifMsg]);

            AuditLogger::log('GATEWAY_PAYMENT_CAPTURED', (int)$user['id'], $user['role'], "Order {$orderId} / {$paymentId} captured for " . formatINR($amount) . " ({$order['merchant_name']}).");

            $db->commit();

            jsonResponse(true, 'Payment completed successfully.', [
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'reference_id' => $refId,
                'merchant_name' => $order['merchant_name'],
                'merchant_ref' => $order['merchant_ref'],
                'category' => $order['category'],
                'order_type' => $order['order_type'],
                'payment_method' => strtoupper(str_replace('_', ' ', $method)),
                'amount' => $amount,
                'formatted_amount' => formatINR($amount),
                'new_balance' => $newBalance,
                'formatted_new_balance' => formatINR($newBalance),
                'account_number' => $acc['account_number'],
                'timestamp' => date('d M Y, h:i A')
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Gateway Capture Error: ' . $e->getMessage());
            jsonResponse(false, 'Payment could not be processed. Please try again.', [], 500);
        }
        break;

    default:
        jsonResponse(false, 'Unsupported payment gateway action.', [], 400);
        break;
}
