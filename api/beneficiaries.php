<?php
// WEBANK Beneficiaries API Controller (INR ₹ Standard)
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
        $search = trim($_GET['search'] ?? '');
        $sql = 'SELECT * FROM beneficiaries WHERE user_id = :uid';
        $params = [':uid' => $user['id']];

        if (!empty($search)) {
            $sql .= ' AND (beneficiary_name LIKE :s OR nickname LIKE :s OR account_number LIKE :s OR bank_name LIKE :s)';
            $params[':s'] = "%{$search}%";
        }

        $sql .= ' ORDER BY beneficiary_name ASC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $beneficiaries = $stmt->fetchAll();

        $formatted = [];
        foreach ($beneficiaries as $b) {
            $len = strlen($b['account_number']);
            $masked = str_repeat('•', max(0, $len - 4)) . ' ' . substr($b['account_number'], -4);
            $formatted[] = [
                'id' => (int)$b['id'],
                'beneficiary_name' => $b['beneficiary_name'],
                'nickname' => $b['nickname'] ?: $b['beneficiary_name'],
                'account_number' => $b['account_number'],
                'masked_account_number' => $masked,
                'ifsc_code' => $b['ifsc_code'] ?? BANK_IFSC,
                'bank_name' => $b['bank_name'],
                'email' => $b['email'],
                'phone' => $b['phone'],
                'daily_limit' => (float)$b['daily_limit'],
                'formatted_daily_limit' => formatINR((float)$b['daily_limit']),
                'status' => $b['status'],
                'created_at' => $b['created_at']
            ];
        }

        jsonResponse(true, 'Beneficiaries retrieved.', ['beneficiaries' => $formatted]);
        break;

    case 'lookup':
        $accountNumber = trim($_GET['account_number'] ?? '');
        if (empty($accountNumber)) {
            jsonResponse(false, 'Account number required for verification.', [], 400);
        }

        $stmt = $db->prepare('
            SELECT a.id, a.account_number, a.account_type, a.status, a.ifsc_code, u.first_name, u.last_name
            FROM accounts a
            JOIN users u ON a.user_id = u.id
            WHERE a.account_number = :num
            LIMIT 1
        ');
        $stmt->execute([':num' => $accountNumber]);
        $acc = $stmt->fetch();

        if ($acc) {
            jsonResponse(true, 'Verified WEBANK account.', [
                'is_internal' => true,
                'bank_name' => BANK_FULL_NAME,
                'ifsc_code' => $acc['ifsc_code'] ?: BANK_IFSC,
                'account_number' => $acc['account_number'],
                'account_type' => ucfirst($acc['account_type']) . ' Account',
                'holder_name' => $acc['first_name'] . ' ' . $acc['last_name'],
                'status' => $acc['status']
            ]);
        } else {
            jsonResponse(true, 'Other Bank Beneficiary.', [
                'is_internal' => false,
                'bank_name' => 'Other Commercial Bank (IMPS / NEFT)',
                'ifsc_code' => BANK_IFSC,
                'account_number' => $accountNumber,
                'holder_name' => '',
                'status' => 'verified'
            ]);
        }
        break;

    case 'add':
        CSRF::verifyOrDie();
        $name = sanitizeString($_POST['beneficiary_name'] ?? '');
        $nickname = sanitizeString($_POST['nickname'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $ifscCode = strtoupper(trim($_POST['ifsc_code'] ?? BANK_IFSC));
        $bankName = sanitizeString($_POST['bank_name'] ?? BANK_FULL_NAME);
        $email = trim($_POST['email'] ?? '');
        $phone = sanitizeString($_POST['phone'] ?? '');
        $dailyLimit = floatval($_POST['daily_limit'] ?? 200000.00);

        if (empty($name) || empty($accountNumber)) {
            jsonResponse(false, 'Beneficiary name and account number are required.', [], 400);
        }

        // Duplicate check
        $check = $db->prepare('SELECT id FROM beneficiaries WHERE user_id = :uid AND account_number = :acc LIMIT 1');
        $check->execute([':uid' => $user['id'], ':acc' => $accountNumber]);
        if ($check->fetch()) {
            jsonResponse(false, 'This account is already saved in your beneficiaries directory.', [], 409);
        }

        // Cannot add own account
        $ownCheck = $db->prepare('SELECT id FROM accounts WHERE user_id = :uid AND account_number = :acc LIMIT 1');
        $ownCheck->execute([':uid' => $user['id'], ':acc' => $accountNumber]);
        if ($ownCheck->fetch()) {
            jsonResponse(false, 'You cannot register your own account as an external beneficiary.', [], 400);
        }

        // If WEBANK, verify existence
        if (strpos(strtoupper($bankName), 'WEBANK') !== false || $ifscCode === BANK_IFSC) {
            $accCheck = $db->prepare('SELECT id, status FROM accounts WHERE account_number = :num LIMIT 1');
            $accCheck->execute([':num' => $accountNumber]);
            $foundAcc = $accCheck->fetch();
            if (!$foundAcc) {
                jsonResponse(false, 'The WEBANK account number does not exist.', [], 404);
            }
        }

        $ins = $db->prepare('
            INSERT INTO beneficiaries (user_id, beneficiary_name, nickname, account_number, ifsc_code, bank_name, email, phone, daily_limit, status)
            VALUES (:uid, :name, :nick, :acc, :ifsc, :bank, :em, :ph, :lim, "verified")
        ');
        $ins->execute([
            ':uid'  => $user['id'],
            ':name' => $name,
            ':nick' => !empty($nickname) ? $nickname : $name,
            ':acc'  => $accountNumber,
            ':ifsc' => $ifscCode ?: BANK_IFSC,
            ':bank' => $bankName,
            ':em'   => !empty($email) ? $email : null,
            ':ph'   => !empty($phone) ? $phone : null,
            ':lim'  => $dailyLimit > 0 ? $dailyLimit : 200000.00
        ]);

        $newId = (int)$db->lastInsertId();

        AuditLogger::log('BENEFICIARY_ADDED', (int)$user['id'], $user['role'], "Added beneficiary {$name} ({$accountNumber})");

        jsonResponse(true, 'Beneficiary registered successfully.', ['id' => $newId], 201);
        break;

    case 'delete':
        CSRF::verifyOrDie();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(false, 'Valid beneficiary ID required.', [], 400);
        }

        $del = $db->prepare('DELETE FROM beneficiaries WHERE id = :id AND user_id = :uid');
        $del->execute([':id' => $id, ':uid' => $user['id']]);

        if ($del->rowCount() > 0) {
            AuditLogger::log('BENEFICIARY_REMOVED', (int)$user['id'], $user['role'], "Removed beneficiary ID {$id}");
            jsonResponse(true, 'Beneficiary deleted successfully.');
        } else {
            jsonResponse(false, 'Beneficiary not found or unauthorized.', [], 404);
        }
        break;

    default:
        jsonResponse(false, 'Unsupported beneficiary action.', [], 400);
        break;
}
