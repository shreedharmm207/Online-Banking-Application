<?php
// WEBANK Expense & Cashflow Analytics API (INR ₹)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireRole(['user'], true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'summary';

switch ($action) {
    case 'summary':
        $range = $_GET['range'] ?? 'all'; // month, 3m, 6m, all
        $accountId = isset($_GET['account_id']) && $_GET['account_id'] !== '' ? (int)$_GET['account_id'] : null;

        $accStmt = $db->prepare('SELECT id FROM accounts WHERE user_id = :uid');
        $accStmt->execute([':uid' => $user['id']]);
        $userAccIds = $accStmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($userAccIds)) {
            jsonResponse(true, 'No accounts.', [
                'kpis' => ['income' => 0, 'expense' => 0, 'net' => 0, 'savings_rate' => 0, 'top_category' => 'None'],
                'categories' => [],
                'channels' => [],
                'monthly' => ['labels' => [], 'income' => [], 'expense' => []],
                'insights' => [],
                'transactions' => []
            ]);
        }

        if ($accountId !== null && !in_array($accountId, $userAccIds, true)) {
            jsonResponse(false, 'Unauthorized account.', [], 403);
        }

        $targetIds = $accountId !== null ? [$accountId] : $userAccIds;
        $ph = implode(',', array_fill(0, count($targetIds), '?'));
        $where = ["t.account_id IN ($ph)", "t.status = 'completed'"];
        $params = $targetIds;

        if ($range === 'month') {
            $where[] = "t.created_at >= ?";
            $params[] = date('Y-m-01 00:00:00');
        } elseif ($range === '3m') {
            $where[] = "t.created_at >= ?";
            $params[] = date('Y-m-d 00:00:00', strtotime('-3 months'));
        } elseif ($range === '6m') {
            $where[] = "t.created_at >= ?";
            $params[] = date('Y-m-d 00:00:00', strtotime('-6 months'));
        }

        $whereSql = implode(' AND ', $where);

        // Totals
        $totStmt = $db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN t.direction = 'credit' THEN t.amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN t.direction = 'debit' THEN t.amount ELSE 0 END), 0) AS total_expense,
                COUNT(*) AS tx_count
            FROM transactions t
            WHERE {$whereSql}
        ");
        $totStmt->execute($params);
        $tot = $totStmt->fetch();
        $income = (float)$tot['total_income'];
        $expense = (float)$tot['total_expense'];
        $net = $income - $expense;
        $savingsRate = $income > 0 ? round(($net / $income) * 100, 1) : 0.0;

        // Category breakdown (Debits)
        $catStmt = $db->prepare("
            SELECT COALESCE(NULLIF(t.category, ''), 'General') AS cat, SUM(t.amount) AS total, COUNT(*) AS cnt
            FROM transactions t
            WHERE {$whereSql} AND t.direction = 'debit'
            GROUP BY cat
            ORDER BY total DESC
        ");
        $catStmt->execute($params);
        $categories = [];
        $topCategory = 'None';
        foreach ($catStmt->fetchAll() as $idx => $row) {
            $val = (float)$row['total'];
            if ($idx === 0) $topCategory = $row['cat'];
            $categories[] = [
                'category' => $row['cat'],
                'total' => $val,
                'formatted_total' => formatINR($val),
                'count' => (int)$row['cnt'],
                'percentage' => $expense > 0 ? round(($val / $expense) * 100, 1) : 0
            ];
        }

        // Channel breakdown (All completed txns)
        $chStmt = $db->prepare("
            SELECT COALESCE(NULLIF(t.transfer_channel, ''), 'INTERNAL') AS channel, SUM(t.amount) AS total, COUNT(*) AS cnt
            FROM transactions t
            WHERE {$whereSql}
            GROUP BY channel
            ORDER BY total DESC
        ");
        $chStmt->execute($params);
        $channels = [];
        foreach ($chStmt->fetchAll() as $row) {
            $channels[] = [
                'channel' => $row['channel'],
                'total' => (float)$row['total'],
                'formatted_total' => formatINR((float)$row['total']),
                'count' => (int)$row['cnt']
            ];
        }

        // Monthly trend (last 6 months)
        $monthMap = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("-{$i} months"));
            $monthMap[$key] = ['label' => date('M Y', strtotime("-{$i} months")), 'income' => 0.0, 'expense' => 0.0];
        }
        $phAll = implode(',', array_fill(0, count($targetIds), '?'));
        $trendStmt = $db->prepare("
            SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
                   SUM(CASE WHEN direction = 'credit' THEN amount ELSE 0 END) AS inc,
                   SUM(CASE WHEN direction = 'debit' THEN amount ELSE 0 END) AS exp
            FROM transactions
            WHERE account_id IN ($phAll) AND status = 'completed' AND created_at >= ?
            GROUP BY ym
        ");
        $trendStmt->execute(array_merge($targetIds, [date('Y-m-01 00:00:00', strtotime('-5 months'))]));
        foreach ($trendStmt->fetchAll() as $tr) {
            if (isset($monthMap[$tr['ym']])) {
                $monthMap[$tr['ym']]['income'] = (float)$tr['inc'];
                $monthMap[$tr['ym']]['expense'] = (float)$tr['exp'];
            }
        }
        $monthly = [
            'labels' => array_column($monthMap, 'label'),
            'income' => array_column($monthMap, 'income'),
            'expense' => array_column($monthMap, 'expense')
        ];

        // Highest debit transaction
        $maxStmt = $db->prepare("
            SELECT description, counterparty_name, amount, created_at
            FROM transactions t
            WHERE {$whereSql} AND t.direction = 'debit'
            ORDER BY t.amount DESC
            LIMIT 1
        ");
        $maxStmt->execute($params);
        $maxTx = $maxStmt->fetch();

        // Rule-based banking insights (grounded purely in real DB numbers)
        $insights = [];
        if ($income > 0 && $savingsRate >= 30) {
            $insights[] = "Healthy savings rate of {$savingsRate}% during this period. Surplus funds can earn up to 7.25% p.a. in a Fixed Deposit.";
        } elseif ($income > 0 && $savingsRate >= 0) {
            $insights[] = "Your net savings rate is {$savingsRate}%. Consider reviewing your top spending category ({$topCategory}).";
        } elseif ($expense > $income) {
            $insights[] = "Outflows exceed inflows by " . formatINR(abs($net)) . " in the selected period.";
        }
        if ($topCategory !== 'None' && !empty($categories)) {
            $insights[] = "Highest outflow category is {$topCategory} at " . $categories[0]['formatted_total'] . " ({$categories[0]['percentage']}% of spending).";
        }
        if ($maxTx) {
            $insights[] = "Largest single debit: " . formatINR((float)$maxTx['amount']) . " to " . ($maxTx['counterparty_name'] ?: $maxTx['description']) . " on " . date('d M Y', strtotime($maxTx['created_at'])) . ".";
        }

        // Recent debit transactions for inline recategorization
        $recStmt = $db->prepare("
            SELECT t.id, t.reference_id, t.counterparty_name, t.description, t.amount, t.category, t.transfer_channel, t.created_at
            FROM transactions t
            WHERE {$whereSql} AND t.direction = 'debit'
            ORDER BY t.created_at DESC, t.id DESC
            LIMIT 12
        ");
        $recStmt->execute($params);
        $recentDebits = [];
        foreach ($recStmt->fetchAll() as $r) {
            $recentDebits[] = [
                'id' => (int)$r['id'],
                'reference_id' => $r['reference_id'],
                'counterparty_name' => $r['counterparty_name'] ?: $r['description'],
                'category' => $r['category'] ?: 'General',
                'channel' => $r['transfer_channel'],
                'formatted_amount' => formatINR((float)$r['amount']),
                'formatted_date' => date('d M Y', strtotime($r['created_at']))
            ];
        }

        jsonResponse(true, 'Analytics calculated.', [
            'kpis' => [
                'income' => $income,
                'formatted_income' => formatINR($income),
                'expense' => $expense,
                'formatted_expense' => formatINR($expense),
                'net' => $net,
                'formatted_net' => ($net >= 0 ? '+' : '-') . formatINR(abs($net)),
                'savings_rate' => $savingsRate,
                'top_category' => $topCategory,
                'tx_count' => (int)$tot['tx_count']
            ],
            'categories' => $categories,
            'channels' => $channels,
            'monthly' => $monthly,
            'insights' => $insights,
            'transactions' => $recentDebits
        ]);
        break;

    case 'recategorize':
        CSRF::verifyOrDie();
        $txId = (int)($_POST['transaction_id'] ?? 0);
        $category = sanitizeString($_POST['category'] ?? '');
        $allowed = ['Bills', 'Shopping', 'Food & Dining', 'Travel', 'Utilities', 'Transfer', 'Cash', 'Investment', 'Loan EMI', 'Education', 'QR Payment', 'Health', 'General'];
        if (!in_array($category, $allowed, true)) {
            jsonResponse(false, 'Please choose a valid category.', [], 400);
        }

        $upd = $db->prepare('
            UPDATE transactions t
            JOIN accounts a ON t.account_id = a.id
            SET t.category = :cat
            WHERE t.id = :tid AND a.user_id = :uid
        ');
        $upd->execute([':cat' => $category, ':tid' => $txId, ':uid' => $user['id']]);
        if ($upd->rowCount() === 0) {
            jsonResponse(false, 'Transaction not found or unchanged.', [], 404);
        }
        jsonResponse(true, 'Transaction category updated to ' . $category . '.');
        break;

    default:
        jsonResponse(false, 'Unsupported analytics action.', [], 400);
        break;
}
