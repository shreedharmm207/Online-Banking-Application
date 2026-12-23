<?php
// WEBANK Debit Card Management API
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['user'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function formatMaskedCard(string $num): string {
    $digits = preg_replace('/\D/', '', $num);
    if (strlen($digits) < 16) return $digits;
    return substr($digits, 0, 4) . ' •••• •••• ' . substr($digits, -4);
}

switch ($action) {
    case 'list':
        $stmt = $db->prepare('
            SELECT c.*, a.account_number, a.account_type, a.balance
            FROM debit_cards c
            JOIN accounts a ON c.account_id = a.id
            WHERE c.user_id = :uid
            ORDER BY FIELD(c.status, "active", "frozen", "blocked"), c.created_at DESC
        ');
        $stmt->execute([':uid' => $user['id']]);
        $cards = [];
        foreach ($stmt->fetchAll() as $c) {
            $cards[] = [
                'id' => (int)$c['id'],
                'account_id' => (int)$c['account_id'],
                'account_number_masked' => '•••• ' . substr($c['account_number'], -4),
                'account_type' => ucfirst($c['account_type']),
                'masked_number' => formatMaskedCard($c['card_number']),
                'card_holder_name' => $c['card_holder_name'],
                'card_network' => $c['card_network'],
                'card_tier' => $c['card_tier'],
                'expiry' => str_pad((string)$c['expiry_month'], 2, '0', STR_PAD_LEFT) . '/' . substr((string)$c['expiry_year'], -2),
                'daily_limit' => (float)$c['daily_limit'],
                'formatted_limit' => formatINR((float)$c['daily_limit']),
                'is_online_enabled' => (bool)$c['is_online_enabled'],
                'is_international_enabled' => (bool)$c['is_international_enabled'],
                'is_contactless_enabled' => (bool)$c['is_contactless_enabled'],
                'status' => $c['status']
            ];
        }
        jsonResponse(true, 'Debit cards loaded.', ['cards' => $cards]);
        break;

    case 'update_controls':
        CSRF::verifyOrDie();
        $cardId = (int)($_POST['card_id'] ?? 0);
        $field = trim($_POST['field'] ?? '');
        $value = $_POST['value'] ?? '';

        $allowed = ['is_online_enabled', 'is_international_enabled', 'is_contactless_enabled', 'daily_limit', 'status'];
        if (!in_array($field, $allowed, true)) {
            jsonResponse(false, 'Invalid card control field.', [], 400);
        }

        $cStmt = $db->prepare('SELECT * FROM debit_cards WHERE id = :id AND user_id = :uid LIMIT 1');
        $cStmt->execute([':id' => $cardId, ':uid' => $user['id']]);
        $card = $cStmt->fetch();
        if (!$card) {
            jsonResponse(false, 'Card not found.', [], 404);
        }
        if ($card['status'] === 'blocked') {
            jsonResponse(false, 'This card is permanently blocked and cannot be modified.', [], 400);
        }

        if ($field === 'daily_limit') {
            $lim = round((float)$value, 2);
            if ($lim < 1000 || $lim > 500000) {
                jsonResponse(false, 'Daily spending limit must be between ₹ 1,000 and ₹ 5,00,000.', [], 400);
            }
            $db->prepare('UPDATE debit_cards SET daily_limit = :v WHERE id = :id')->execute([':v' => $lim, ':id' => $cardId]);
            $msg = 'Daily spending limit updated to ' . formatINR($lim) . '.';
        } elseif ($field === 'status') {
            if (!in_array($value, ['active', 'frozen', 'blocked'], true)) {
                jsonResponse(false, 'Invalid card status.', [], 400);
            }
            $db->prepare('UPDATE debit_cards SET status = :v WHERE id = :id')->execute([':v' => $value, ':id' => $cardId]);
            $msg = match ($value) {
                'frozen' => 'Card temporarily frozen. Online and POS transactions are paused.',
                'blocked' => 'Card permanently blocked.',
                default => 'Card reactivated.'
            };
        } else {
            $boolVal = !empty($value) && $value !== '0' && $value !== 'false' ? 1 : 0;
            $db->prepare("UPDATE debit_cards SET {$field} = :v WHERE id = :id")->execute([':v' => $boolVal, ':id' => $cardId]);
            $msg = 'Card security setting updated.';
        }

        AuditLogger::log('CARD_CONTROL_UPDATED', (int)$user['id'], $user['role'], "Card #{$cardId} {$field} updated to {$value}.");
        jsonResponse(true, $msg);
        break;

    case 'reveal':
        CSRF::verifyOrDie();
        $cardId = (int)($_POST['card_id'] ?? 0);
        $password = $_POST['password'] ?? '';

        $uStmt = $db->prepare('SELECT password_hash FROM users WHERE id = :uid LIMIT 1');
        $uStmt->execute([':uid' => $user['id']]);
        $u = $uStmt->fetch();
        if (!$u || !password_verify($password, $u['password_hash'])) {
            jsonResponse(false, 'Incorrect login password.', [], 401);
        }

        $cStmt = $db->prepare('SELECT card_number, cvv, expiry_month, expiry_year FROM debit_cards WHERE id = :id AND user_id = :uid LIMIT 1');
        $cStmt->execute([':id' => $cardId, ':uid' => $user['id']]);
        $card = $cStmt->fetch();
        if (!$card) {
            jsonResponse(false, 'Card not found.', [], 404);
        }

        $spaced = trim(chunk_split($card['card_number'], 4, ' '));
        AuditLogger::log('CARD_DETAILS_VIEWED', (int)$user['id'], $user['role'], "Revealed full card details for Card #{$cardId}.");
        jsonResponse(true, 'Card details verified.', [
            'card_number' => $spaced,
            'cvv' => $card['cvv'],
            'expiry' => str_pad((string)$card['expiry_month'], 2, '0', STR_PAD_LEFT) . '/' . substr((string)$card['expiry_year'], -2)
        ]);
        break;

    case 'set_pin':
        CSRF::verifyOrDie();
        $cardId = (int)($_POST['card_id'] ?? 0);
        $newPin = trim($_POST['new_pin'] ?? '');
        $confirmPin = trim($_POST['confirm_pin'] ?? '');

        if (!preg_match('/^\d{4}$/', $newPin)) {
            jsonResponse(false, 'Card PIN must be exactly 4 digits.', [], 400);
        }
        if ($newPin !== $confirmPin) {
            jsonResponse(false, 'PIN entries do not match.', [], 400);
        }

        $stmt = $db->prepare('UPDATE debit_cards SET pin_hash = :ph WHERE id = :id AND user_id = :uid AND status != "blocked"');
        $stmt->execute([':ph' => password_hash($newPin, PASSWORD_BCRYPT), ':id' => $cardId, ':uid' => $user['id']]);
        if ($stmt->rowCount() === 0) {
            jsonResponse(false, 'Active card not found.', [], 404);
        }
        AuditLogger::log('CARD_PIN_RESET', (int)$user['id'], $user['role'], "Card #{$cardId} PIN updated.");
        jsonResponse(true, 'Debit Card PIN updated successfully.');
        break;

    case 'issue_new':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $network = in_array($_POST['card_network'] ?? '', ['RuPay', 'Visa', 'Mastercard'], true) ? $_POST['card_network'] : 'RuPay';

        $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid AND status = "active" AND account_type IN ("savings", "current") LIMIT 1');
        $accStmt->execute([':id' => $accountId, ':uid' => $user['id']]);
        $acc = $accStmt->fetch();
        if (!$acc) {
            jsonResponse(false, 'Eligible active savings/current account not found.', [], 404);
        }

        $activeCheck = $db->prepare('SELECT COUNT(*) FROM debit_cards WHERE account_id = :aid AND status != "blocked"');
        $activeCheck->execute([':aid' => $accountId]);
        if ((int)$activeCheck->fetchColumn() > 0) {
            jsonResponse(false, 'This account already has an active or frozen card. Permanently block it first to issue a replacement.', [], 409);
        }

        $bin = $network === 'Visa' ? '4532' : ($network === 'Mastercard' ? '5241' : '6070');
        $cardNum = $bin . str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT) . str_pad((string)random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $cvv = str_pad((string)random_int(100, 999), 3, '0', STR_PAD_LEFT);
        $holder = strtoupper(trim($user['first_name'] . ' ' . $user['last_name']));
        $db->prepare('
            INSERT INTO debit_cards (user_id, account_id, card_number, card_holder_name, card_network, card_tier, expiry_month, expiry_year, cvv, pin_hash, daily_limit, status)
            VALUES (:uid, :aid, :cn, :hn, :net, "Platinum", :em, :ey, :cvv, :pin, 50000.00, "active")
        ')->execute([
            ':uid' => $user['id'],
            ':aid' => $accountId,
            ':cn'  => $cardNum,
            ':hn'  => $holder,
            ':net' => $network,
            ':em'  => (int)date('n'),
            ':ey'  => (int)date('Y') + 5,
            ':cvv' => $cvv,
            ':pin' => password_hash('1234', PASSWORD_BCRYPT)
        ]);

        AuditLogger::log('CARD_ISSUED', (int)$user['id'], $user['role'], "Issued new {$network} debit card for A/C {$acc['account_number']}.");
        jsonResponse(true, "New {$network} Platinum Debit Card issued. Default PIN is 1234 — please reset it immediately.");
        break;

    default:
        jsonResponse(false, 'Unsupported card action.', [], 400);
        break;
}
