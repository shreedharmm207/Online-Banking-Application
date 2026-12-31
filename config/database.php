<?php
// WEBANK Database Connection Singleton & Self-Healing Schema Migrator
declare(strict_types=1);

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static bool $migrated = false;

    private function __construct() {}
    private function __clone() {}

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];

            // Enable TLS/SSL for managed MySQL hosts (e.g., TiDB Cloud, Aiven) when DB_SSL=true
            if (defined('DB_SSL') && DB_SSL) {
                $caPath = (defined('DB_SSL_CA') && DB_SSL_CA !== '') ? DB_SSL_CA : '/etc/ssl/certs/ca-certificates.crt';
                if (file_exists($caPath)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                }
            }

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                if (!self::$migrated) {
                    self::ensureSchemaUpgrades(self::$instance);
                    self::$migrated = true;
                }
            } catch (PDOException $e) {
                error_log('Database Connection Failure: ' . $e->getMessage());
                if (defined('APP_ENV') && APP_ENV === 'development') {
                    die('Database Connection Error: ' . $e->getMessage());
                } else {
                    http_response_code(500);
                    die(json_encode([
                        'success' => false,
                        'message' => 'Secure core banking database connection error.'
                    ]));
                }
            }
        }

        return self::$instance;
    }

    private static function ensureSchemaUpgrades(PDO $db): void {
        try {
            // Check accounts table columns
            $colsStmt = $db->query("SHOW COLUMNS FROM accounts");
            $existingCols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('nickname', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN nickname VARCHAR(50) DEFAULT NULL AFTER account_number");
            }
            if (!in_array('daily_limit', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN daily_limit DECIMAL(15, 2) NOT NULL DEFAULT 200000.00 AFTER balance");
            }
            if (!in_array('is_locked', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN is_locked TINYINT(1) NOT NULL DEFAULT 0 AFTER daily_limit");
            }
            if (!in_array('ifsc_code', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN ifsc_code VARCHAR(15) NOT NULL DEFAULT 'WEBK0001042' AFTER interest_rate");
            }
            if (!in_array('branch_name', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN branch_name VARCHAR(100) NOT NULL DEFAULT 'Nariman Point, Mumbai' AFTER ifsc_code");
            }

            // Check transactions table columns
            $txColsStmt = $db->query("SHOW COLUMNS FROM transactions");
            $existingTxCols = $txColsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('counterparty_ifsc', $existingTxCols, true)) {
                $db->exec("ALTER TABLE transactions ADD COLUMN counterparty_ifsc VARCHAR(15) DEFAULT 'WEBK0001042' AFTER counterparty_account_number");
            }
            if (!in_array('transfer_channel', $existingTxCols, true)) {
                $db->exec("ALTER TABLE transactions ADD COLUMN transfer_channel VARCHAR(15) DEFAULT 'IMPS' AFTER transaction_type");
            }

            // Check beneficiaries table columns
            $benColsStmt = $db->query("SHOW COLUMNS FROM beneficiaries");
            $existingBenCols = $benColsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('ifsc_code', $existingBenCols, true)) {
                $db->exec("ALTER TABLE beneficiaries ADD COLUMN ifsc_code VARCHAR(15) NOT NULL DEFAULT 'WEBK0001042' AFTER account_number");
            }

            // Update currency from USD to INR across existing accounts if needed
            $db->exec("UPDATE accounts SET currency = 'INR' WHERE currency = 'USD'");

            // Add upi_id column to accounts for QR / UPI payments
            if (!in_array('upi_id', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN upi_id VARCHAR(80) DEFAULT NULL AFTER ifsc_code");
            }

            // Expand transaction_type and transfer_channel so payments, QR, gateway, card, FD, loan fit cleanly
            $db->exec("ALTER TABLE transactions MODIFY COLUMN transaction_type VARCHAR(25) NOT NULL DEFAULT 'transfer'");
            $db->exec("ALTER TABLE transactions MODIFY COLUMN transfer_channel VARCHAR(20) NOT NULL DEFAULT 'INTERNAL'");

            // Create gateway_orders table (Online Payment Gateway & Bill Payments)
            $db->exec("
                CREATE TABLE IF NOT EXISTS gateway_orders (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    order_id VARCHAR(40) NOT NULL UNIQUE,
                    payment_id VARCHAR(40) DEFAULT NULL,
                    reference_id VARCHAR(36) DEFAULT NULL,
                    user_id INT NOT NULL,
                    account_id INT NOT NULL,
                    card_id INT DEFAULT NULL,
                    order_type ENUM('bill_payment', 'merchant_checkout', 'wallet_topup', 'qr_payment') NOT NULL DEFAULT 'merchant_checkout',
                    category VARCHAR(40) NOT NULL DEFAULT 'Bills',
                    merchant_name VARCHAR(120) NOT NULL,
                    merchant_ref VARCHAR(80) DEFAULT NULL,
                    payment_method ENUM('netbanking', 'upi', 'debit_card', 'qr') NOT NULL DEFAULT 'netbanking',
                    upi_vpa VARCHAR(80) DEFAULT NULL,
                    amount DECIMAL(15, 2) NOT NULL,
                    fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
                    currency VARCHAR(3) NOT NULL DEFAULT 'INR',
                    status ENUM('pending', 'captured', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
                    failure_reason VARCHAR(255) DEFAULT NULL,
                    description VARCHAR(255) DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    captured_at DATETIME DEFAULT NULL,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                    INDEX idx_gw_user (user_id),
                    INDEX idx_gw_status (status),
                    INDEX idx_gw_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Create fixed_deposits table (FD Management)
            $db->exec("
                CREATE TABLE IF NOT EXISTS fixed_deposits (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    fd_number VARCHAR(30) NOT NULL UNIQUE,
                    user_id INT NOT NULL,
                    funding_account_id INT NOT NULL,
                    principal_amount DECIMAL(15, 2) NOT NULL,
                    interest_rate DECIMAL(5, 2) NOT NULL,
                    tenure_months INT NOT NULL,
                    payout_type ENUM('cumulative', 'monthly') NOT NULL DEFAULT 'cumulative',
                    is_senior_citizen TINYINT(1) NOT NULL DEFAULT 0,
                    auto_renew TINYINT(1) NOT NULL DEFAULT 0,
                    maturity_amount DECIMAL(15, 2) NOT NULL,
                    interest_earned DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    payout_amount DECIMAL(15, 2) DEFAULT NULL,
                    start_date DATE NOT NULL,
                    maturity_date DATE NOT NULL,
                    closed_at DATETIME DEFAULT NULL,
                    status ENUM('active', 'matured', 'closed') NOT NULL DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (funding_account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                    INDEX idx_fd_user (user_id),
                    INDEX idx_fd_status (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Create loan_applications table (Loan Applications & Management)
            $db->exec("
                CREATE TABLE IF NOT EXISTS loan_applications (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    loan_number VARCHAR(30) NOT NULL UNIQUE,
                    user_id INT NOT NULL,
                    account_id INT NOT NULL,
                    loan_type ENUM('personal', 'home', 'vehicle', 'education') NOT NULL,
                    amount DECIMAL(15, 2) NOT NULL,
                    interest_rate DECIMAL(5, 2) NOT NULL,
                    tenure_months INT NOT NULL,
                    monthly_emi DECIMAL(15, 2) NOT NULL,
                    total_interest DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    total_payable DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    outstanding_balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    emis_paid INT NOT NULL DEFAULT 0,
                    next_due_date DATE DEFAULT NULL,
                    monthly_income DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    employment_type VARCHAR(50) DEFAULT 'Salaried',
                    purpose TEXT DEFAULT NULL,
                    status ENUM('pending', 'approved', 'rejected', 'closed') NOT NULL DEFAULT 'pending',
                    reviewed_by INT DEFAULT NULL,
                    review_notes TEXT DEFAULT NULL,
                    reviewed_at DATETIME DEFAULT NULL,
                    disbursed_at DATETIME DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_loan_user (user_id),
                    INDEX idx_loan_status (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Create loan_repayments table
            $db->exec("
                CREATE TABLE IF NOT EXISTS loan_repayments (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    loan_id INT NOT NULL,
                    account_id INT NOT NULL,
                    reference_id VARCHAR(36) NOT NULL,
                    installment_number INT NOT NULL,
                    amount DECIMAL(15, 2) NOT NULL,
                    principal_component DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    interest_component DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    balance_after DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
                    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (loan_id) REFERENCES loan_applications(id) ON DELETE CASCADE,
                    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                    INDEX idx_lr_loan (loan_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Create debit_cards table
            $db->exec("
                CREATE TABLE IF NOT EXISTS debit_cards (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    account_id INT NOT NULL,
                    card_number VARCHAR(19) NOT NULL UNIQUE,
                    card_holder_name VARCHAR(100) NOT NULL,
                    card_network ENUM('Visa', 'RuPay', 'Mastercard') NOT NULL DEFAULT 'RuPay',
                    card_tier ENUM('Classic', 'Platinum', 'Select') NOT NULL DEFAULT 'Platinum',
                    expiry_month TINYINT NOT NULL,
                    expiry_year SMALLINT NOT NULL,
                    cvv VARCHAR(4) NOT NULL,
                    pin_hash VARCHAR(255) NOT NULL,
                    daily_limit DECIMAL(15, 2) NOT NULL DEFAULT 50000.00,
                    is_online_enabled TINYINT(1) NOT NULL DEFAULT 1,
                    is_international_enabled TINYINT(1) NOT NULL DEFAULT 0,
                    is_contactless_enabled TINYINT(1) NOT NULL DEFAULT 1,
                    status ENUM('active', 'frozen', 'blocked') NOT NULL DEFAULT 'active',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
                    INDEX idx_card_user (user_id),
                    INDEX idx_card_account (account_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Create support_tickets & support_messages tables (Banking Assistance)
            $db->exec("
                CREATE TABLE IF NOT EXISTS support_tickets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ticket_number VARCHAR(30) NOT NULL UNIQUE,
                    user_id INT NOT NULL,
                    category ENUM('account', 'transaction', 'cards', 'loans', 'fd', 'qr_upi', 'technical', 'general') NOT NULL DEFAULT 'general',
                    priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
                    subject VARCHAR(160) NOT NULL,
                    status ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
                    assigned_to INT DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_ticket_user (user_id),
                    INDEX idx_ticket_status (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $db->exec("
                CREATE TABLE IF NOT EXISTS support_messages (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ticket_id INT NOT NULL,
                    sender_id INT NOT NULL,
                    sender_role VARCHAR(20) NOT NULL DEFAULT 'user',
                    message TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
                    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_smsg_ticket (ticket_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Populate missing UPI IDs for existing accounts
            $noUpiStmt = $db->query("
                SELECT a.id, a.account_number, u.first_name, u.last_name
                FROM accounts a
                JOIN users u ON a.user_id = u.id
                WHERE a.upi_id IS NULL OR a.upi_id = ''
                ORDER BY a.id ASC
            ");
            $noUpiAccounts = $noUpiStmt->fetchAll();
            $usedHandles = [];
            $existingUpiStmt = $db->query("SELECT upi_id FROM accounts WHERE upi_id IS NOT NULL AND upi_id != ''");
            foreach ($existingUpiStmt->fetchAll(PDO::FETCH_COLUMN) as $h) {
                $usedHandles[strtolower($h)] = true;
            }
            $updUpi = $db->prepare("UPDATE accounts SET upi_id = :upi WHERE id = :id");
            foreach ($noUpiAccounts as $accRow) {
                $firstClean = preg_replace('/[^a-z0-9]/', '', strtolower($accRow['first_name']));
                $lastClean = preg_replace('/[^a-z0-9]/', '', strtolower($accRow['last_name']));
                $base = trim($firstClean . '.' . $lastClean, '.');
                $candidate = $base . '@webank';
                if (isset($usedHandles[$candidate])) {
                    $candidate = $base . '.' . substr($accRow['account_number'], -4) . '@webank';
                }
                $usedHandles[$candidate] = true;
                $updUpi->execute([':upi' => $candidate, ':id' => $accRow['id']]);
            }

            // Auto-provision a default virtual Debit Card for any active savings/current account lacking one
            $noCardStmt = $db->query("
                SELECT a.id AS account_id, a.user_id, a.account_type, a.account_number, u.first_name, u.last_name
                FROM accounts a
                JOIN users u ON a.user_id = u.id
                LEFT JOIN debit_cards c ON c.account_id = a.id AND c.status != 'blocked'
                WHERE a.status = 'active' AND a.account_type IN ('savings', 'current') AND c.id IS NULL
            ");
            $accountsNeedingCards = $noCardStmt->fetchAll();
            if (!empty($accountsNeedingCards)) {
                $defaultPinHash = password_hash('1234', PASSWORD_BCRYPT);
                $insCard = $db->prepare("
                    INSERT INTO debit_cards (user_id, account_id, card_number, card_holder_name, card_network, card_tier, expiry_month, expiry_year, cvv, pin_hash, daily_limit, status)
                    VALUES (:uid, :aid, :cnum, :holder, :network, :tier, :em, :ey, :cvv, :pin, :lim, 'active')
                ");
                foreach ($accountsNeedingCards as $row) {
                    $bin = $row['account_type'] === 'current' ? '4532' : '6070';
                    $mid = str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
                    $last = substr(str_pad($row['account_number'], 4, '0', STR_PAD_LEFT), -4);
                    $cardNum = $bin . $mid . $last;
                    $network = $row['account_type'] === 'current' ? 'Visa' : 'RuPay';
                    $tier = $row['account_type'] === 'current' ? 'Select' : 'Platinum';
                    $limit = $row['account_type'] === 'current' ? 100000.00 : 50000.00;
                    $insCard->execute([
                        ':uid'     => $row['user_id'],
                        ':aid'     => $row['account_id'],
                        ':cnum'    => $cardNum,
                        ':holder'  => strtoupper(trim($row['first_name'] . ' ' . $row['last_name'])),
                        ':network' => $network,
                        ':tier'    => $tier,
                        ':em'      => (int)date('n'),
                        ':ey'      => (int)date('Y') + 5,
                        ':cvv'     => str_pad((string)random_int(100, 999), 3, '0', STR_PAD_LEFT),
                        ':pin'     => $defaultPinHash,
                        ':lim'     => $limit
                    ]);
                }
            }

            // Seed 1 sample FD if fixed_deposits table is empty
            $fdCount = (int)$db->query("SELECT COUNT(*) FROM fixed_deposits")->fetchColumn();
            if ($fdCount === 0) {
                $firstAcc = $db->query("SELECT id, user_id FROM accounts WHERE account_type = 'savings' AND status = 'active' ORDER BY id ASC LIMIT 1")->fetch();
                if ($firstAcc) {
                    $principal = 50000.00;
                    $rate = 7.10;
                    $months = 12;
                    $maturity = round($principal * pow(1 + ($rate / 100) / 4, 4 * ($months / 12)), 2);
                    $start = date('Y-m-d', strtotime('-45 days'));
                    $matDate = date('Y-m-d', strtotime($start . " +{$months} months"));
                    $fdIns = $db->prepare("
                        INSERT INTO fixed_deposits (fd_number, user_id, funding_account_id, principal_amount, interest_rate, tenure_months, payout_type, auto_renew, maturity_amount, interest_earned, start_date, maturity_date, status)
                        VALUES (:fdn, :uid, :aid, :prin, :rate, :months, 'cumulative', 1, :mat, :ie, :sd, :md, 'active')
                    ");
                    $fdIns->execute([
                        ':fdn'    => 'FD-' . date('Y') . '-104201',
                        ':uid'    => $firstAcc['user_id'],
                        ':aid'    => $firstAcc['id'],
                        ':prin'   => $principal,
                        ':rate'   => $rate,
                        ':months' => $months,
                        ':mat'    => $maturity,
                        ':ie'     => round($maturity - $principal, 2),
                        ':sd'     => $start,
                        ':md'     => $matDate
                    ]);
                }
            }

            // Seed 1 pending loan application if loan_applications table is empty (for Manager approval testing)
            $loanCount = (int)$db->query("SELECT COUNT(*) FROM loan_applications")->fetchColumn();
            if ($loanCount === 0) {
                $sampleAcc = $db->query("SELECT id, user_id FROM accounts WHERE status = 'active' ORDER BY id ASC LIMIT 1")->fetch();
                if ($sampleAcc) {
                    $loanAmt = 200000.00;
                    $r = 10.75 / 12 / 100;
                    $n = 24;
                    $emi = round($loanAmt * $r * pow(1 + $r, $n) / (pow(1 + $r, $n) - 1), 2);
                    $totPay = round($emi * $n, 2);
                    $loanIns = $db->prepare("
                        INSERT INTO loan_applications (loan_number, user_id, account_id, loan_type, amount, interest_rate, tenure_months, monthly_emi, total_interest, total_payable, outstanding_balance, monthly_income, employment_type, purpose, status)
                        VALUES (:ln, :uid, :aid, 'personal', :amt, 10.75, :n, :emi, :ti, :tp, :ob, 85000.00, 'Salaried', 'Home renovation and furnishing expenses.', 'pending')
                    ");
                    $loanIns->execute([
                        ':ln'  => 'LN-' . date('Y') . '-204101',
                        ':uid' => $sampleAcc['user_id'],
                        ':aid' => $sampleAcc['id'],
                        ':amt' => $loanAmt,
                        ':n'   => $n,
                        ':emi' => $emi,
                        ':ti'  => round($totPay - $loanAmt, 2),
                        ':tp'  => $totPay,
                        ':ob'  => $loanAmt
                    ]);
                }
            }

            // Seed 1 open support ticket if support_tickets is empty
            $tktCount = (int)$db->query("SELECT COUNT(*) FROM support_tickets")->fetchColumn();
            if ($tktCount === 0) {
                $firstUser = $db->query("SELECT id FROM users WHERE role = 'user' ORDER BY id ASC LIMIT 1")->fetch();
                if ($firstUser) {
                    $db->prepare("INSERT INTO support_tickets (ticket_number, user_id, category, priority, subject, status) VALUES (:tn, :uid, 'cards', 'medium', 'Request for international debit card limit activation', 'open')")
                       ->execute([':tn' => 'SUP-' . date('Y') . '-1001', ':uid' => $firstUser['id']]);
                    $tid = (int)$db->lastInsertId();
                    $db->prepare("INSERT INTO support_messages (ticket_id, sender_id, sender_role, message) VALUES (:tid, :uid, 'user', 'Hello WEBANK team, I will be travelling next month. Please confirm if international e-commerce payments are enabled on my Platinum Debit Card.')")
                       ->execute([':tid' => $tid, ':uid' => $firstUser['id']]);
                }
            }

        } catch (Exception $e) {
            // Silently continue if tables don't exist yet or already up to date
            error_log('Schema upgrade check: ' . $e->getMessage());
        }
    }
}
