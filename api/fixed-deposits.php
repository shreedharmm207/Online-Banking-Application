<?php
// WEBANK Fixed Deposit Management API (INR ₹)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['user'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function getFdRateForTenure(int $months, bool $isSenior = false): float {
    $base = match (true) {
        $months < 3 => 4.50,
        $months < 6 => 5.50,
        $months < 12 => 6.25,
        $months <= 24 => 7.10,
        $months <= 36 => 7.25,
        default => 7.00
    };
    return $isSenior ? round($base + 0.50, 2) : $base;
}

function calcFdMaturity(float $principal, float $rate, int $months, string $payoutType = 'cumulative'): array {
    $years = $months / 12.0;
    if ($payoutType === 'monthly') {
        $totalInterest = round($principal * ($rate / 100) * $years, 2);
        return [
            'maturity_amount' => $principal,
            'interest_earned' => $totalInterest,
            'monthly_payout' => round($totalInterest / max(1, $months), 2)
        ];
    }
    // Quarterly compounding (Indian banking standard)
    $maturity = round($principal * pow(1 + ($rate / 100) / 4, 4 * $years), 2);
    return [
        'maturity_amount' => $maturity,
        'interest_earned' => round($maturity - $principal, 2),
        'monthly_payout' => 0.00
    ];
}

switch ($action) {
    case 'list':
        $stmt = $db->prepare('
            SELECT f.*, a.account_number, a.nickname
            FROM fixed_deposits f
            JOIN accounts a ON f.funding_account_id = a.id
            WHERE f.user_id = :uid
            ORDER BY FIELD(f.status, "active", "matured", "closed"), f.created_at DESC
        ');
        $stmt->execute([':uid' => $user['id']]);
        $rows = $stmt->fetchAll();

        $totalInvested = 0.00;
        $totalExpectedInterest = 0.00;
        $activeCount = 0;
        $list = [];

        $today = time();
        foreach ($rows as $r) {
            $prin = (float)$r['principal_amount'];
            $matAmt = (float)$r['maturity_amount'];
            $intEarn = (float)$r['interest_earned'];
            $startTs = strtotime($r['start_date']);
            $matTs = strtotime($r['maturity_date']);
            $totalSpan = max(1, $matTs - $startTs);
            $elapsed = max(0, min($totalSpan, $today - $startTs));
            $progressPct = round(($elapsed / $totalSpan) * 100, 1);

            if ($r['status'] === 'active') {
                $activeCount++;
                $totalInvested += $prin;
                $totalExpectedInterest += $intEarn;
            }

            $list[] = [
                'id' => (int)$r['id'],
                'fd_number' => $r['fd_number'],
                'funding_account_id' => (int)$r['funding_account_id'],
                'funding_account_masked' => '•••• ' . substr($r['account_number'], -4),
                'principal_amount' => $prin,
                'formatted_principal' => formatINR($prin),
                'interest_rate' => (float)$r['interest_rate'],
                'tenure_months' => (int)$r['tenure_months'],
                'payout_type' => $r['payout_type'],
                'is_senior_citizen' => (bool)$r['is_senior_citizen'],
                'auto_renew' => (bool)$r['auto_renew'],
                'maturity_amount' => $matAmt,
                'formatted_maturity' => formatINR($matAmt),
                'interest_earned' => $intEarn,
                'formatted_interest' => formatINR($intEarn),
                'payout_amount' => $r['payout_amount'] !== null ? (float)$r['payout_amount'] : null,
                'formatted_payout' => $r['payout_amount'] !== null ? formatINR((float)$r['payout_amount']) : null,
                'start_date' => date('d M Y', $startTs),
                'maturity_date' => date('d M Y', $matTs),
                'progress_pct' => $r['status'] === 'closed' ? 100 : $progressPct,
                'status' => $r['status']
            ];
        }

        jsonResponse(true, 'Fixed deposits loaded.', [
            'fixed_deposits' => $list,
            'summary' => [
                'active_count' => $activeCount,
                'total_invested' => $totalInvested,
                'formatted_total_invested' => formatINR($totalInvested),
                'total_interest' => $totalExpectedInterest,
                'formatted_total_interest' => formatINR($totalExpectedInterest)
            ]
        ]);
        break;

    case 'create':
        CSRF::verifyOrDie();
        $accountId = (int)($_POST['account_id'] ?? 0);
        $principal = round((float)($_POST['principal_amount'] ?? 0), 2);
        $tenureMonths = (int)($_POST['tenure_months'] ?? 12);
        $payoutType = ($_POST['payout_type'] ?? 'cumulative') === 'monthly' ? 'monthly' : 'cumulative';
        $isSenior = !empty($_POST['is_senior_citizen']);
        $autoRenew = !empty($_POST['auto_renew']);

        if ($accountId <= 0) {
            jsonResponse(false, 'Please select a funding account.', [], 400);
        }
        if ($principal < 1000.00 || $principal > 10000000.00) {
            jsonResponse(false, 'FD principal must be between ₹ 1,000.00 and ₹ 1,00,00,000.00.', [], 400);
        }
        if (!in_array($tenureMonths, [3, 6, 9, 12, 18, 24, 36, 60], true)) {
            jsonResponse(false, 'Please choose a valid deposit tenure.', [], 400);
        }

        $rate = getFdRateForTenure($tenureMonths, $isSenior);
        $calc = calcFdMaturity($principal, $rate, $tenureMonths, $payoutType);

        $db->beginTransaction();
        try {
            $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $accStmt->execute([':id' => $accountId, ':uid' => $user['id']]);
            $acc = $accStmt->fetch();

            if (!$acc || $acc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, 'Selected account is not active.', [], 400);
            }
            if (!empty($acc['is_locked'])) {
                $db->rollBack();
                jsonResponse(false, 'Debits on this account are locked.', [], 400);
            }
            if ((float)$acc['balance'] < $principal) {
                $db->rollBack();
                jsonResponse(false, 'Insufficient balance. Available: ' . formatINR((float)$acc['balance']), [], 400);
            }

            $newBalance = round((float)$acc['balance'] - $principal, 2);
            $fdNumber = 'FD-' . date('Y') . '-' . random_int(100000, 999999);
            $refId = 'FDX-' . date('Ymd') . '-' . random_int(100000, 999999);
            $startDate = date('Y-m-d');
            $maturityDate = date('Y-m-d', strtotime("+{$tenureMonths} months"));

            $db->prepare('UPDATE accounts SET balance = :bal WHERE id = :id')
               ->execute([':bal' => $newBalance, ':id' => $acc['id']]);

            $db->prepare('
                INSERT INTO fixed_deposits (
                    fd_number, user_id, funding_account_id, principal_amount, interest_rate,
                    tenure_months, payout_type, is_senior_citizen, auto_renew,
                    maturity_amount, interest_earned, start_date, maturity_date, status
                ) VALUES (
                    :fdn, :uid, :aid, :prin, :rate,
                    :months, :ptype, :sen, :ar,
                    :mat, :ie, :sd, :md, "active"
                )
            ')->execute([
                ':fdn'    => $fdNumber,
                ':uid'    => $user['id'],
                ':aid'    => $acc['id'],
                ':prin'   => $principal,
                ':rate'   => $rate,
                ':months' => $tenureMonths,
                ':ptype'  => $payoutType,
                ':sen'    => $isSenior ? 1 : 0,
                ':ar'     => $autoRenew ? 1 : 0,
                ':mat'    => $calc['maturity_amount'],
                ':ie'     => $calc['interest_earned'],
                ':sd'     => $startDate,
                ':md'     => $maturityDate
            ]);

            $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                ) VALUES (
                    :ref, :aid, "WEBANK Fixed Deposit", :fdn, "WEBK0001042",
                    "fd", "FD", "debit", :amt, 0.00, :bal, :desc, "completed", "Investment", NOW()
                )
            ')->execute([
                ':ref'  => $refId,
                ':aid'  => $acc['id'],
                ':fdn'  => $fdNumber,
                ':amt'  => $principal,
                ':bal'  => $newBalance,
                ':desc' => "Fixed Deposit booked ({$tenureMonths}M @ {$rate}% p.a.)"
            ]);

            $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "Fixed Deposit Opened", :msg, "account", "fixed-deposits.php")')
               ->execute([
                   ':uid' => $user['id'],
                   ':msg' => "FD {$fdNumber} created for " . formatINR($principal) . " at {$rate}% p.a. Maturity: " . date('d M Y', strtotime($maturityDate)) . "."
               ]);

            AuditLogger::log('FD_CREATED', (int)$user['id'], $user['role'], "Booked {$fdNumber} for " . formatINR($principal) . " @ {$rate}% ({$tenureMonths}M).");

            $db->commit();

            jsonResponse(true, 'Fixed deposit booked successfully.', [
                'fd_number' => $fdNumber,
                'principal' => formatINR($principal),
                'interest_rate' => $rate,
                'maturity_amount' => formatINR($calc['maturity_amount']),
                'maturity_date' => date('d M Y', strtotime($maturityDate)),
                'reference_id' => $refId,
                'new_balance' => formatINR($newBalance)
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('FD Create Error: ' . $e->getMessage());
            jsonResponse(false, 'Unable to book Fixed Deposit.', [], 500);
        }
        break;

    case 'toggle_autorenew':
        CSRF::verifyOrDie();
        $fdId = (int)($_POST['id'] ?? 0);
        $autoRenew = !empty($_POST['auto_renew']) ? 1 : 0;
        $stmt = $db->prepare('UPDATE fixed_deposits SET auto_renew = :ar WHERE id = :id AND user_id = :uid AND status = "active"');
        $stmt->execute([':ar' => $autoRenew, ':id' => $fdId, ':uid' => $user['id']]);
        if ($stmt->rowCount() === 0) {
            jsonResponse(false, 'Active FD not found.', [], 404);
        }
        jsonResponse(true, 'Auto-renewal preference updated.', ['auto_renew' => (bool)$autoRenew]);
        break;

    case 'close':
        CSRF::verifyOrDie();
        $fdId = (int)($_POST['id'] ?? 0);
        if ($fdId <= 0) {
            jsonResponse(false, 'Valid FD ID is required.', [], 400);
        }

        $db->beginTransaction();
        try {
            $fdStmt = $db->prepare('SELECT * FROM fixed_deposits WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $fdStmt->execute([':id' => $fdId, ':uid' => $user['id']]);
            $fd = $fdStmt->fetch();

            if (!$fd || $fd['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, 'Active Fixed Deposit not found.', [], 404);
            }

            $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $accStmt->execute([':id' => $fd['funding_account_id'], ':uid' => $user['id']]);
            $acc = $accStmt->fetch();
            if (!$acc) {
                $db->rollBack();
                jsonResponse(false, 'Linked payout account not found.', [], 404);
            }

            $principal = (float)$fd['principal_amount'];
            $daysHeld = max(0, (int)floor((time() - strtotime($fd['start_date'])) / 86400));
            $isMatured = (time() >= strtotime($fd['maturity_date']));

            if ($isMatured) {
                $netInterest = (float)$fd['interest_earned'];
                $penalty = 0.00;
            } elseif ($daysHeld < 7) {
                $netInterest = 0.00;
                $penalty = 0.00;
            } else {
                $applicableRate = max(1.00, (float)$fd['interest_rate'] - 1.00); // 1% premature penalty
                $netInterest = round($principal * ($applicableRate / 100) * ($daysHeld / 365), 2);
                $penalty = round($principal * 0.01 * ($daysHeld / 365), 2);
            }

            $payout = round($principal + $netInterest, 2);
            $newBalance = round((float)$acc['balance'] + $payout, 2);
            $refId = 'FDC-' . date('Ymd') . '-' . random_int(100000, 999999);

            $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id')->execute([':b' => $newBalance, ':id' => $acc['id']]);
            $db->prepare('UPDATE fixed_deposits SET status = :st, interest_earned = :ie, payout_amount = :pa, closed_at = NOW() WHERE id = :id')
               ->execute([
                   ':st' => $isMatured ? 'matured' : 'closed',
                   ':ie' => $netInterest,
                   ':pa' => $payout,
                   ':id' => $fd['id']
               ]);

            $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                ) VALUES (
                    :ref, :aid, "WEBANK FD Closure", :fdn, "WEBK0001042",
                    "fd", "FD", "credit", :amt, 0.00, :bal, :desc, "completed", "Investment", NOW()
                )
            ')->execute([
                ':ref'  => $refId,
                ':aid'  => $acc['id'],
                ':fdn'  => $fd['fd_number'],
                ':amt'  => $payout,
                ':bal'  => $newBalance,
                ':desc' => ($isMatured ? "FD maturity payout " : "FD premature closure ") . $fd['fd_number']
            ]);

            $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "FD Closed & Credited", :msg, "account", "fixed-deposits.php")')
               ->execute([
                   ':uid' => $user['id'],
                   ':msg' => "FD {$fd['fd_number']} closed. " . formatINR($payout) . " credited to A/C " . substr($acc['account_number'], -4) . "."
               ]);

            AuditLogger::log('FD_CLOSED', (int)$user['id'], $user['role'], "Closed {$fd['fd_number']}, credited " . formatINR($payout) . " (Ref: {$refId}).");

            $db->commit();

            jsonResponse(true, 'Fixed Deposit closed and funds credited.', [
                'fd_number' => $fd['fd_number'],
                'payout_amount' => formatINR($payout),
                'interest_credited' => formatINR($netInterest),
                'days_held' => $daysHeld,
                'penalty_note' => $isMatured ? 'None (Matured)' : ($daysHeld < 7 ? 'Nil interest (< 7 days)' : '1.00% premature rate adjustment'),
                'reference_id' => $refId,
                'new_balance' => formatINR($newBalance)
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('FD Close Error: ' . $e->getMessage());
            jsonResponse(false, 'Unable to close Fixed Deposit.', [], 500);
        }
        break;

    default:
        jsonResponse(false, 'Unsupported FD action.', [], 400);
        break;
}
