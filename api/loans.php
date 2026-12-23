<?php
// WEBANK Loan Application, Disbursement & EMI Repayment API (INR ₹)
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/AuditLogger.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireAuth(true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function getLoanRate(string $type): float {
    return match ($type) {
        'home' => 8.50,
        'education' => 8.90,
        'vehicle' => 9.20,
        default => 10.75
    };
}

function calcEmiDetails(float $principal, float $annualRate, int $months): array {
    $r = ($annualRate / 12.0) / 100.0;
    if ($r <= 0) {
        $emi = round($principal / max(1, $months), 2);
    } else {
        $emi = round($principal * $r * pow(1 + $r, $months) / (pow(1 + $r, $months) - 1), 2);
    }
    $totalPayable = round($emi * $months, 2);
    $totalInterest = round($totalPayable - $principal, 2);
    return [
        'emi' => $emi,
        'total_interest' => $totalInterest,
        'total_payable' => $totalPayable
    ];
}

switch ($action) {
    case 'list':
        if ($user['role'] !== 'user') {
            jsonResponse(false, 'Use admin_list for staff operations.', [], 403);
        }
        $stmt = $db->prepare('
            SELECT l.*, a.account_number
            FROM loan_applications l
            JOIN accounts a ON l.account_id = a.id
            WHERE l.user_id = :uid
            ORDER BY FIELD(l.status, "approved", "pending", "closed", "rejected"), l.created_at DESC
        ');
        $stmt->execute([':uid' => $user['id']]);
        $rows = $stmt->fetchAll();

        $totalOutstanding = 0.00;
        $activeCount = 0;
        $pendingCount = 0;
        $list = [];

        foreach ($rows as $r) {
            if ($r['status'] === 'approved') {
                $activeCount++;
                $totalOutstanding += (float)$r['outstanding_balance'];
            } elseif ($r['status'] === 'pending') {
                $pendingCount++;
            }

            $list[] = [
                'id' => (int)$r['id'],
                'loan_number' => $r['loan_number'],
                'loan_type' => $r['loan_type'],
                'account_id' => (int)$r['account_id'],
                'account_masked' => '•••• ' . substr($r['account_number'], -4),
                'amount' => (float)$r['amount'],
                'formatted_amount' => formatINR((float)$r['amount']),
                'interest_rate' => (float)$r['interest_rate'],
                'tenure_months' => (int)$r['tenure_months'],
                'monthly_emi' => (float)$r['monthly_emi'],
                'formatted_emi' => formatINR((float)$r['monthly_emi']),
                'total_interest' => (float)$r['total_interest'],
                'formatted_total_interest' => formatINR((float)$r['total_interest']),
                'total_payable' => (float)$r['total_payable'],
                'formatted_total_payable' => formatINR((float)$r['total_payable']),
                'outstanding_balance' => (float)$r['outstanding_balance'],
                'formatted_outstanding' => formatINR((float)$r['outstanding_balance']),
                'emis_paid' => (int)$r['emis_paid'],
                'next_due_date' => $r['next_due_date'] ? date('d M Y', strtotime($r['next_due_date'])) : '-',
                'purpose' => $r['purpose'],
                'status' => $r['status'],
                'review_notes' => $r['review_notes'],
                'applied_date' => date('d M Y', strtotime($r['created_at']))
            ];
        }

        // Fetch recent repayments
        $repStmt = $db->prepare('
            SELECT lr.*, l.loan_number, l.loan_type
            FROM loan_repayments lr
            JOIN loan_applications l ON lr.loan_id = l.id
            WHERE l.user_id = :uid
            ORDER BY lr.paid_at DESC
            LIMIT 10
        ');
        $repStmt->execute([':uid' => $user['id']]);
        $repayments = [];
        foreach ($repStmt->fetchAll() as $rp) {
            $repayments[] = [
                'loan_number' => $rp['loan_number'],
                'installment_number' => (int)$rp['installment_number'],
                'reference_id' => $rp['reference_id'],
                'formatted_amount' => formatINR((float)$rp['amount']),
                'formatted_principal' => formatINR((float)$rp['principal_component']),
                'formatted_interest' => formatINR((float)$rp['interest_component']),
                'formatted_balance_after' => formatINR((float)$rp['balance_after']),
                'paid_date' => date('d M Y, h:i A', strtotime($rp['paid_at']))
            ];
        }

        jsonResponse(true, 'Loans retrieved.', [
            'loans' => $list,
            'repayments' => $repayments,
            'summary' => [
                'active_count' => $activeCount,
                'pending_count' => $pendingCount,
                'total_outstanding' => $totalOutstanding,
                'formatted_outstanding' => formatINR($totalOutstanding)
            ]
        ]);
        break;

    case 'apply':
        if ($user['role'] !== 'user') {
            jsonResponse(false, 'Only customer accounts can apply for loans.', [], 403);
        }
        CSRF::verifyOrDie();

        $accountId = (int)($_POST['account_id'] ?? 0);
        $loanType = in_array($_POST['loan_type'] ?? '', ['personal', 'home', 'vehicle', 'education'], true) ? $_POST['loan_type'] : 'personal';
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $tenureMonths = (int)($_POST['tenure_months'] ?? 24);
        $monthlyIncome = round((float)($_POST['monthly_income'] ?? 0), 2);
        $employmentType = sanitizeString($_POST['employment_type'] ?? 'Salaried');
        $purpose = sanitizeString($_POST['purpose'] ?? '');

        if ($accountId <= 0) {
            jsonResponse(false, 'Please select a disbursement bank account.', [], 400);
        }
        if ($amount < 10000.00 || $amount > 10000000.00) {
            jsonResponse(false, 'Loan amount must be between ₹ 10,000.00 and ₹ 1,00,00,000.00.', [], 400);
        }
        if ($tenureMonths < 6 || $tenureMonths > 240) {
            jsonResponse(false, 'Tenure must be between 6 and 240 months.', [], 400);
        }
        if ($monthlyIncome < 5000.00) {
            jsonResponse(false, 'Please enter a valid monthly income (min ₹ 5,000).', [], 400);
        }

        // Ownership check
        $accStmt = $db->prepare('SELECT id FROM accounts WHERE id = :id AND user_id = :uid AND status = "active" LIMIT 1');
        $accStmt->execute([':id' => $accountId, ':uid' => $user['id']]);
        if (!$accStmt->fetch()) {
            jsonResponse(false, 'Selected disbursement account is invalid or inactive.', [], 400);
        }

        $rate = getLoanRate($loanType);
        $calc = calcEmiDetails($amount, $rate, $tenureMonths);
        $loanNumber = 'LN-' . date('Y') . '-' . random_int(100000, 999999);

        $ins = $db->prepare('
            INSERT INTO loan_applications (
                loan_number, user_id, account_id, loan_type, amount, interest_rate, tenure_months,
                monthly_emi, total_interest, total_payable, outstanding_balance,
                monthly_income, employment_type, purpose, status
            ) VALUES (
                :ln, :uid, :aid, :ltype, :amt, :rate, :tenure,
                :emi, :ti, :tp, :ob,
                :inc, :emp, :purpose, "pending"
            )
        ');
        $ins->execute([
            ':ln'      => $loanNumber,
            ':uid'     => $user['id'],
            ':aid'     => $accountId,
            ':ltype'   => $loanType,
            ':amt'     => $amount,
            ':rate'    => $rate,
            ':tenure'  => $tenureMonths,
            ':emi'     => $calc['emi'],
            ':ti'      => $calc['total_interest'],
            ':tp'      => $calc['total_payable'],
            ':ob'      => $amount,
            ':inc'     => $monthlyIncome,
            ':emp'     => $employmentType,
            ':purpose' => $purpose ?: ucfirst($loanType) . ' loan application'
        ]);

        $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "Loan Application Submitted", :msg, "account", "loans.php")')
           ->execute([
               ':uid' => $user['id'],
               ':msg' => "Your " . ucfirst($loanType) . " Loan application ({$loanNumber}) for " . formatINR($amount) . " is pending Manager review."
           ]);

        AuditLogger::log('LOAN_APPLIED', (int)$user['id'], $user['role'], "Loan {$loanNumber} applied for " . formatINR($amount) . " ({$loanType}, {$tenureMonths}M).");

        jsonResponse(true, 'Loan application submitted for Manager review.', [
            'loan_number' => $loanNumber,
            'formatted_emi' => formatINR($calc['emi']),
            'interest_rate' => $rate
        ]);
        break;

    case 'pay_emi':
        if ($user['role'] !== 'user') {
            jsonResponse(false, 'Only customers can repay EMIs.', [], 403);
        }
        CSRF::verifyOrDie();
        $loanId = (int)($_POST['loan_id'] ?? 0);
        $payAccountId = (int)($_POST['account_id'] ?? 0);

        $db->beginTransaction();
        try {
            $lStmt = $db->prepare('SELECT * FROM loan_applications WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $lStmt->execute([':id' => $loanId, ':uid' => $user['id']]);
            $loan = $lStmt->fetch();

            if (!$loan || $loan['status'] !== 'approved') {
                $db->rollBack();
                jsonResponse(false, 'Active loan not found.', [], 404);
            }

            $accId = $payAccountId > 0 ? $payAccountId : (int)$loan['account_id'];
            $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id AND user_id = :uid LIMIT 1 FOR UPDATE');
            $accStmt->execute([':id' => $accId, ':uid' => $user['id']]);
            $acc = $accStmt->fetch();

            if (!$acc || $acc['status'] !== 'active') {
                $db->rollBack();
                jsonResponse(false, 'Selected debit account is not active.', [], 400);
            }

            $monthlyRate = ((float)$loan['interest_rate'] / 12.0) / 100.0;
            $outstanding = (float)$loan['outstanding_balance'];
            $interestPart = round($outstanding * $monthlyRate, 2);
            $emiAmt = (float)$loan['monthly_emi'];

            // Final installment adjustment
            if ($outstanding + $interestPart <= $emiAmt + 5.00) {
                $emiAmt = round($outstanding + $interestPart, 2);
                $principalPart = $outstanding;
            } else {
                $principalPart = round(max(0, $emiAmt - $interestPart), 2);
            }

            if ((float)$acc['balance'] < $emiAmt) {
                $db->rollBack();
                jsonResponse(false, 'Insufficient balance to pay EMI of ' . formatINR($emiAmt) . '.', [], 400);
            }

            $newAccBal = round((float)$acc['balance'] - $emiAmt, 2);
            $newOutstanding = round(max(0, $outstanding - $principalPart), 2);
            $newStatus = ($newOutstanding <= 0.01) ? 'closed' : 'approved';
            $nextDue = ($newStatus === 'closed') ? null : date('Y-m-d', strtotime(($loan['next_due_date'] ?: date('Y-m-d')) . ' +1 month'));
            $instNum = (int)$loan['emis_paid'] + 1;
            $refId = 'EMI-' . date('Ymd') . '-' . random_int(100000, 999999);

            $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id')->execute([':b' => $newAccBal, ':id' => $acc['id']]);
            $db->prepare('UPDATE loan_applications SET outstanding_balance = :ob, emis_paid = :ep, next_due_date = :nd, status = :st WHERE id = :id')
               ->execute([':ob' => $newOutstanding, ':ep' => $instNum, ':nd' => $nextDue, ':st' => $newStatus, ':id' => $loan['id']]);

            $db->prepare('
                INSERT INTO loan_repayments (loan_id, account_id, reference_id, installment_number, amount, principal_component, interest_component, balance_after)
                VALUES (:lid, :aid, :ref, :inum, :amt, :prin, :intc, :bal)
            ')->execute([
                ':lid'  => $loan['id'],
                ':aid'  => $acc['id'],
                ':ref'  => $refId,
                ':inum' => $instNum,
                ':amt'  => $emiAmt,
                ':prin' => $principalPart,
                ':intc' => $interestPart,
                ':bal'  => $newOutstanding
            ]);

            $db->prepare('
                INSERT INTO transactions (
                    reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                    transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                ) VALUES (
                    :ref, :aid, "WEBANK Loan EMI", :ln, "WEBK0001042",
                    "loan", "LOAN", "debit", :amt, 0.00, :bal, :desc, "completed", "Loan EMI", NOW()
                )
            ')->execute([
                ':ref'  => $refId,
                ':aid'  => $acc['id'],
                ':ln'   => $loan['loan_number'],
                ':amt'  => $emiAmt,
                ':bal'  => $newAccBal,
                ':desc' => "EMI #{$instNum} paid for {$loan['loan_number']}"
            ]);

            AuditLogger::log('LOAN_EMI_PAID', (int)$user['id'], $user['role'], "EMI #{$instNum} of " . formatINR($emiAmt) . " paid for {$loan['loan_number']}.");
            $db->commit();

            jsonResponse(true, $newStatus === 'closed' ? 'Final EMI paid! Loan is now closed.' : 'EMI payment successful.', [
                'reference_id' => $refId,
                'installment_number' => $instNum,
                'formatted_amount' => formatINR($emiAmt),
                'formatted_outstanding' => formatINR($newOutstanding),
                'loan_status' => $newStatus
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Loan EMI Error: ' . $e->getMessage());
            jsonResponse(false, 'Unable to process EMI payment.', [], 500);
        }
        break;

    // Staff / Manager endpoints
    case 'admin_list':
        if (!in_array($user['role'], ['employee', 'manager', 'admin'], true)) {
            jsonResponse(false, 'Unauthorized.', [], 403);
        }
        $stmt = $db->query('
            SELECT l.*, u.first_name, u.last_name, u.email, u.national_id, a.account_number
            FROM loan_applications l
            JOIN users u ON l.user_id = u.id
            JOIN accounts a ON l.account_id = a.id
            ORDER BY FIELD(l.status, "pending", "approved", "closed", "rejected"), l.created_at DESC
        ');
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $inc = max(1, (float)$r['monthly_income']);
            $foir = round(((float)$r['monthly_emi'] / $inc) * 100, 1);
            $rows[] = [
                'id' => (int)$r['id'],
                'loan_number' => $r['loan_number'],
                'customer_name' => $r['first_name'] . ' ' . $r['last_name'],
                'customer_email' => $r['email'],
                'pan' => $r['national_id'] ?: 'Pending',
                'account_number' => $r['account_number'],
                'loan_type' => ucfirst($r['loan_type']),
                'amount' => (float)$r['amount'],
                'formatted_amount' => formatINR((float)$r['amount']),
                'interest_rate' => (float)$r['interest_rate'],
                'tenure_months' => (int)$r['tenure_months'],
                'formatted_emi' => formatINR((float)$r['monthly_emi']),
                'formatted_income' => formatINR((float)$r['monthly_income']),
                'employment_type' => $r['employment_type'],
                'foir_pct' => $foir,
                'purpose' => $r['purpose'],
                'status' => $r['status'],
                'review_notes' => $r['review_notes'],
                'applied_date' => date('d M Y', strtotime($r['created_at']))
            ];
        }
        jsonResponse(true, 'Loan queue loaded.', ['loans' => $rows]);
        break;

    case 'admin_review':
        if (!in_array($user['role'], ['manager', 'admin'], true)) {
            jsonResponse(false, 'Only Branch Managers or Administrators can approve/reject loans.', [], 403);
        }
        CSRF::verifyOrDie();
        $loanId = (int)($_POST['id'] ?? 0);
        $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approve' : 'reject';
        $notes = sanitizeString($_POST['review_notes'] ?? '');

        $db->beginTransaction();
        try {
            $lStmt = $db->prepare('SELECT * FROM loan_applications WHERE id = :id LIMIT 1 FOR UPDATE');
            $lStmt->execute([':id' => $loanId]);
            $loan = $lStmt->fetch();

            if (!$loan || $loan['status'] !== 'pending') {
                $db->rollBack();
                jsonResponse(false, 'Pending loan application not found.', [], 404);
            }

            if ($decision === 'approve') {
                $accStmt = $db->prepare('SELECT * FROM accounts WHERE id = :id LIMIT 1 FOR UPDATE');
                $accStmt->execute([':id' => $loan['account_id']]);
                $acc = $accStmt->fetch();
                if (!$acc || $acc['status'] !== 'active') {
                    $db->rollBack();
                    jsonResponse(false, 'Customer disbursement account is not active.', [], 400);
                }

                $disbAmt = (float)$loan['amount'];
                $newBal = round((float)$acc['balance'] + $disbAmt, 2);
                $refId = 'LND-' . date('Ymd') . '-' . random_int(100000, 999999);
                $nextDue = date('Y-m-d', strtotime('+1 month'));

                $db->prepare('UPDATE accounts SET balance = :b WHERE id = :id')->execute([':b' => $newBal, ':id' => $acc['id']]);
                $db->prepare('
                    UPDATE loan_applications
                    SET status = "approved", reviewed_by = :rb, review_notes = :rn, reviewed_at = NOW(), disbursed_at = NOW(), next_due_date = :nd
                    WHERE id = :id
                ')->execute([':rb' => $user['id'], ':rn' => $notes ?: 'Approved & disbursed by Manager.', ':nd' => $nextDue, ':id' => $loan['id']]);

                $db->prepare('
                    INSERT INTO transactions (
                        reference_id, account_id, counterparty_name, counterparty_account_number, counterparty_ifsc,
                        transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at
                    ) VALUES (
                        :ref, :aid, "WEBANK Loan Disbursement", :ln, "WEBK0001042",
                        "loan", "LOAN", "credit", :amt, 0.00, :bal, :desc, "completed", "Loan", NOW()
                    )
                ')->execute([
                    ':ref'  => $refId,
                    ':aid'  => $acc['id'],
                    ':ln'   => $loan['loan_number'],
                    ':amt'  => $disbAmt,
                    ':bal'  => $newBal,
                    ':desc' => ucfirst($loan['loan_type']) . " Loan disbursed ({$loan['loan_number']})"
                ]);

                $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "Loan Approved & Disbursed", :msg, "account", "loans.php")')
                   ->execute([
                       ':uid' => $loan['user_id'],
                       ':msg' => "Your loan {$loan['loan_number']} of " . formatINR($disbAmt) . " has been approved and credited to A/C " . substr($acc['account_number'], -4) . "."
                   ]);

                AuditLogger::log('LOAN_APPROVED', (int)$user['id'], $user['role'], "Approved & disbursed {$loan['loan_number']} (" . formatINR($disbAmt) . ").");
                $msg = "Loan {$loan['loan_number']} approved and " . formatINR($disbAmt) . " disbursed to customer account.";
            } else {
                $db->prepare('
                    UPDATE loan_applications
                    SET status = "rejected", reviewed_by = :rb, review_notes = :rn, reviewed_at = NOW()
                    WHERE id = :id
                ')->execute([':rb' => $user['id'], ':rn' => $notes ?: 'Application declined after credit review.', ':id' => $loan['id']]);

                $db->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (:uid, "Loan Application Declined", :msg, "account", "loans.php")')
                   ->execute([
                       ':uid' => $loan['user_id'],
                       ':msg' => "Your loan application {$loan['loan_number']} could not be approved. Notes: " . ($notes ?: 'Contact branch for details.')
                   ]);

                AuditLogger::log('LOAN_REJECTED', (int)$user['id'], $user['role'], "Rejected {$loan['loan_number']}. Notes: {$notes}");
                $msg = "Loan {$loan['loan_number']} has been rejected.";
            }

            $db->commit();
            jsonResponse(true, $msg);
        } catch (Exception $e) {
            $db->rollBack();
            error_log('Loan Review Error: ' . $e->getMessage());
            jsonResponse(false, 'Failed to update loan decision.', [], 500);
        }
        break;

    default:
        jsonResponse(false, 'Unsupported loan action.', [], 400);
        break;
}
