<?php
// WEBANK Banking Assistance (Live Rule-Based Helper & Support Tickets API)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireAuth(true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'tickets';

switch ($action) {
    case 'ask':
        CSRF::verifyOrDie();
        $q = strtolower(trim($_POST['question'] ?? ''));
        if (empty($q)) {
            jsonResponse(false, 'Please enter a question.', [], 400);
        }

        $reply = '';
        $link = null;
        $linkLabel = null;

        if (str_contains($q, 'balance') || str_contains($q, 'how much')) {
            $stmt = $db->prepare('SELECT account_number, account_type, nickname, balance FROM accounts WHERE user_id = :uid AND status = "active"');
            $stmt->execute([':uid' => $user['id']]);
            $accs = $stmt->fetchAll();
            if (empty($accs)) {
                $reply = 'You currently do not have any active accounts on file.';
            } else {
                $total = 0.0;
                $lines = [];
                foreach ($accs as $a) {
                    $total += (float)$a['balance'];
                    $label = $a['nickname'] ?: ucfirst($a['account_type']) . ' Account';
                    $lines[] = "{$label} (•••• " . substr($a['account_number'], -4) . "): " . formatINR((float)$a['balance']);
                }
                $reply = "Here are your current account balances:\n" . implode("\n", $lines) . "\nTotal Available Balance: " . formatINR($total);
                $link = '/accounts.php';
                $linkLabel = 'View Accounts';
            }
        } elseif (str_contains($q, 'recent') || str_contains($q, 'transaction') || str_contains($q, 'last')) {
            $stmt = $db->prepare('
                SELECT t.counterparty_name, t.direction, t.amount, t.reference_id, t.created_at
                FROM transactions t
                JOIN accounts a ON t.account_id = a.id
                WHERE a.user_id = :uid
                ORDER BY t.created_at DESC, t.id DESC
                LIMIT 5
            ');
            $stmt->execute([':uid' => $user['id']]);
            $rows = $stmt->fetchAll();
            if (empty($rows)) {
                $reply = 'No transactions have been recorded yet.';
            } else {
                $lines = [];
                foreach ($rows as $r) {
                    $sign = $r['direction'] === 'credit' ? '+' : '-';
                    $lines[] = date('d M', strtotime($r['created_at'])) . " · " . $r['counterparty_name'] . " ({$sign}" . formatINR((float)$r['amount']) . ")";
                }
                $reply = "Your last 5 transactions:\n" . implode("\n", $lines);
                $link = '/transactions.php';
                $linkLabel = 'Open Passbook';
            }
        } elseif (str_contains($q, 'ifsc') || str_contains($q, 'branch') || str_contains($q, 'micr') || str_contains($q, 'upi')) {
            $stmt = $db->prepare('SELECT account_number, ifsc_code, branch_name, upi_id FROM accounts WHERE user_id = :uid ORDER BY id ASC LIMIT 1');
            $stmt->execute([':uid' => $user['id']]);
            $a = $stmt->fetch();
            $reply = "WEBANK Details:\nIFSC Code: " . ($a['ifsc_code'] ?? BANK_IFSC) . "\nMICR Code: " . BANK_MICR . "\nBranch: " . ($a['branch_name'] ?? BANK_BRANCH) . "\nPrimary UPI ID: " . ($a['upi_id'] ?? 'Not assigned');
            $link = '/qr-payments.php';
            $linkLabel = 'Open QR Payments';
        } elseif (str_contains($q, 'fd') || str_contains($q, 'fixed deposit') || str_contains($q, 'interest rate')) {
            $stmt = $db->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(principal_amount),0) AS tot FROM fixed_deposits WHERE user_id = :uid AND status = "active"');
            $stmt->execute([':uid' => $user['id']]);
            $r = $stmt->fetch();
            $reply = "You have {$r['cnt']} active Fixed Deposit(s) totaling " . formatINR((float)$r['tot']) . ".\nCurrent FD Rates: 1–2 Years 7.10% p.a., 3 Years 7.25% p.a., 5 Years 7.00% p.a. (Senior citizens earn +0.50% extra).";
            $link = '/fixed-deposits.php';
            $linkLabel = 'Manage Fixed Deposits';
        } elseif (str_contains($q, 'loan') || str_contains($q, 'emi')) {
            $stmt = $db->prepare('SELECT loan_number, loan_type, status, outstanding_balance, monthly_emi FROM loan_applications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 3');
            $stmt->execute([':uid' => $user['id']]);
            $loans = $stmt->fetchAll();
            if (empty($loans)) {
                $reply = "You have no active loan applications. Current rates start at 8.50% p.a. (Home), 8.90% (Education), 9.20% (Vehicle), and 10.75% (Personal).";
            } else {
                $lines = array_map(fn($l) => "{$l['loan_number']} (" . ucfirst($l['loan_type']) . ") — " . strtoupper($l['status']) . ", EMI: " . formatINR((float)$l['monthly_emi']), $loans);
                $reply = "Your loan summary:\n" . implode("\n", $lines);
            }
            $link = '/loans.php';
            $linkLabel = 'Open Loans';
        } elseif (str_contains($q, 'card') || str_contains($q, 'freeze') || str_contains($q, 'pin') || str_contains($q, 'block') || str_contains($q, 'lost')) {
            $stmt = $db->prepare('SELECT COUNT(*) AS cnt, SUM(CASE WHEN status="active" THEN 1 ELSE 0 END) AS act FROM debit_cards WHERE user_id = :uid');
            $stmt->execute([':uid' => $user['id']]);
            $c = $stmt->fetch();
            $reply = "You have {$c['cnt']} debit card(s) ({$c['act']} active). You can freeze/unfreeze, toggle online & international usage, reset your 4-digit PIN, or permanently block a lost card in Debit Cards. For urgent card loss, call 1800 200 1042.";
            $link = '/cards.php';
            $linkLabel = 'Manage Debit Cards';
        } elseif (str_contains($q, 'limit') || str_contains($q, 'neft') || str_contains($q, 'rtgs') || str_contains($q, 'imps')) {
            $reply = "WEBANK Transfer Limits:\n• IMPS: 24x7 instant up to " . formatINR(SINGLE_TRANSFER_MAX) . " per txn\n• NEFT: Batch settlement, zero fee\n• RTGS: High-value transfers (₹ 2,00,000+)\n• QR/UPI: Up to ₹ 1,00,000 per txn\n• Overall Daily Limit: " . formatINR(DAILY_TRANSFER_LIMIT);
            $link = '/transfer.php';
            $linkLabel = 'Go to Fund Transfer';
        } elseif (str_contains($q, 'qr') || str_contains($q, 'scan') || str_contains($q, 'bill') || str_contains($q, 'gateway')) {
            $reply = "Use Pay & Bills for online electricity, broadband, recharge, and merchant checkouts via NetBanking, UPI, or Debit Card. Use QR Payments to scan a UPI QR, upload a QR image, or download your own receive QR code.";
            $link = '/payments.php';
            $linkLabel = 'Open Pay & Bills';
        } else {
            $reply = "I can help with your account balances, recent transactions, IFSC/branch/UPI details, transfer limits, Fixed Deposits, Loans/EMIs, and Debit Card controls. For specific disputes or account requests, please raise a Support Ticket below.";
        }

        jsonResponse(true, 'Answer generated.', [
            'reply' => $reply,
            'link' => $link,
            'link_label' => $linkLabel
        ]);
        break;

    case 'tickets':
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true);
        if ($isStaff) {
            $stmt = $db->query('
                SELECT t.*, u.first_name, u.last_name, u.email,
                       (SELECT COUNT(*) FROM support_messages m WHERE m.ticket_id = t.id) AS message_count
                FROM support_tickets t
                JOIN users u ON t.user_id = u.id
                ORDER BY FIELD(t.status, "open", "in_progress", "resolved", "closed"), t.updated_at DESC
            ');
        } else {
            $stmt = $db->prepare('
                SELECT t.*, u.first_name, u.last_name, u.email,
                       (SELECT COUNT(*) FROM support_messages m WHERE m.ticket_id = t.id) AS message_count
                FROM support_tickets t
                JOIN users u ON t.user_id = u.id
                WHERE t.user_id = :uid
                ORDER BY t.updated_at DESC
            ');
            $stmt->execute([':uid' => $user['id']]);
        }

        $tickets = [];
        foreach ($stmt->fetchAll() as $t) {
            $tickets[] = [
                'id' => (int)$t['id'],
                'ticket_number' => $t['ticket_number'],
                'customer_name' => $t['first_name'] . ' ' . $t['last_name'],
                'customer_email' => $t['email'],
                'category' => $t['category'],
                'priority' => $t['priority'],
                'subject' => $t['subject'],
                'status' => $t['status'],
                'message_count' => (int)$t['message_count'],
                'updated_at' => date('d M Y, h:i A', strtotime($t['updated_at']))
            ];
        }
        jsonResponse(true, 'Support tickets loaded.', ['tickets' => $tickets]);
        break;

    case 'ticket_messages':
        $ticketId = (int)($_GET['id'] ?? 0);
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true);
        $tStmt = $db->prepare('SELECT * FROM support_tickets WHERE id = :id LIMIT 1');
        $tStmt->execute([':id' => $ticketId]);
        $ticket = $tStmt->fetch();

        if (!$ticket || (!$isStaff && (int)$ticket['user_id'] !== (int)$user['id'])) {
            jsonResponse(false, 'Ticket not found or access denied.', [], 404);
        }

        $mStmt = $db->prepare('
            SELECT m.*, u.first_name, u.last_name
            FROM support_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.ticket_id = :tid
            ORDER BY m.created_at ASC
        ');
        $mStmt->execute([':tid' => $ticketId]);
        $msgs = array_map(fn($m) => [
            'id' => (int)$m['id'],
            'sender_name' => $m['first_name'] . ' ' . $m['last_name'],
            'sender_role' => $m['sender_role'],
            'message' => $m['message'],
            'created_at' => date('d M Y, h:i A', strtotime($m['created_at']))
        ], $mStmt->fetchAll());

        jsonResponse(true, 'Messages loaded.', ['ticket' => $ticket, 'messages' => $msgs]);
        break;

    case 'create_ticket':
        CSRF::verifyOrDie();
        $category = in_array($_POST['category'] ?? '', ['account', 'transaction', 'cards', 'loans', 'fd', 'qr_upi', 'technical', 'general'], true)
            ? $_POST['category'] : 'general';
        $priority = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['priority'] : 'medium';
        $subject = sanitizeString($_POST['subject'] ?? '');
        $message = sanitizeString($_POST['message'] ?? '');

        if (empty($subject) || empty($message)) {
            jsonResponse(false, 'Subject and message are required.', [], 400);
        }

        $ticketNum = 'SUP-' . date('Y') . '-' . random_int(1000, 9999);
        $db->prepare('INSERT INTO support_tickets (ticket_number, user_id, category, priority, subject, status) VALUES (:tn, :uid, :cat, :pri, :sub, "open")')
           ->execute([':tn' => $ticketNum, ':uid' => $user['id'], ':cat' => $category, ':pri' => $priority, ':sub' => $subject]);
        $tid = (int)$db->lastInsertId();

        $db->prepare('INSERT INTO support_messages (ticket_id, sender_id, sender_role, message) VALUES (:tid, :sid, :role, :msg)')
           ->execute([':tid' => $tid, ':sid' => $user['id'], ':role' => $user['role'], ':msg' => $message]);

        AuditLogger::log('SUPPORT_TICKET_CREATED', (int)$user['id'], $user['role'], "Created ticket {$ticketNum}: {$subject}");
        jsonResponse(true, "Support ticket {$ticketNum} created. Our banking team will respond shortly.", ['ticket_number' => $ticketNum, 'ticket_id' => $tid]);
        break;

    case 'reply_ticket':
        CSRF::verifyOrDie();
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $message = sanitizeString($_POST['message'] ?? '');
        $newStatus = trim($_POST['status'] ?? '');
        $isStaff = in_array($user['role'], ['employee', 'manager', 'admin'], true);

        if (empty($message)) {
            jsonResponse(false, 'Reply message cannot be empty.', [], 400);
        }

        $tStmt = $db->prepare('SELECT * FROM support_tickets WHERE id = :id LIMIT 1');
        $tStmt->execute([':id' => $ticketId]);
        $ticket = $tStmt->fetch();
        if (!$ticket || (!$isStaff && (int)$ticket['user_id'] !== (int)$user['id'])) {
            jsonResponse(false, 'Ticket not found or access denied.', [], 404);
        }

        $db->prepare('INSERT INTO support_messages (ticket_id, sender_id, sender_role, message) VALUES (:tid, :sid, :role, :msg)')
           ->execute([':tid' => $ticketId, ':sid' => $user['id'], ':role' => $user['role'], ':msg' => $message]);

        if ($isStaff && in_array($newStatus, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            $db->prepare('UPDATE support_tickets SET status = :st, assigned_to = :at, updated_at = NOW() WHERE id = :id')
               ->execute([':st' => $newStatus, ':at' => $user['id'], ':id' => $ticketId]);
            $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, :title, :msg, "system", "assistance.php")')
               ->execute([
                   ':uid' => $ticket['user_id'],
                   ':title' => "Support Reply ({$ticket['ticket_number']})",
                   ':msg' => "Bank staff replied to your ticket \"{$ticket['subject']}\". Status: " . strtoupper(str_replace('_', ' ', $newStatus)) . "."
               ]);
        } else {
            $db->prepare('UPDATE support_tickets SET updated_at = NOW() WHERE id = :id')->execute([':id' => $ticketId]);
        }

        jsonResponse(true, 'Reply sent.');
        break;

    default:
        jsonResponse(false, 'Unsupported assistance action.', [], 400);
        break;
}
