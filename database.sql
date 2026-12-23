-- WEBANK Database Schema & Initial Seed
-- High Security Financial Banking Architecture (INR ₹ Indian Commercial Banking Standard)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS idempotency_keys;
DROP TABLE IF EXISTS beneficiaries;
DROP TABLE IF EXISTS account_applications;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS accounts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table (Customer, Employee, Manager, Admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    role ENUM('user', 'employee', 'manager', 'admin') NOT NULL DEFAULT 'user',
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(25) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    avatar_url VARCHAR(255) DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    national_id VARCHAR(50) DEFAULT NULL, -- PAN / Aadhaar Card
    address TEXT DEFAULT NULL,
    city VARCHAR(50) DEFAULT NULL,
    state VARCHAR(50) DEFAULT NULL,
    postal_code VARCHAR(20) DEFAULT NULL,
    country VARCHAR(50) DEFAULT 'India',
    status ENUM('active', 'inactive', 'suspended', 'pending') NOT NULL DEFAULT 'active',
    failed_login_attempts INT DEFAULT 0,
    lockout_until DATETIME DEFAULT NULL,
    reset_token VARCHAR(64) DEFAULT NULL,
    reset_token_expires_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_role (role),
    INDEX idx_user_email (email),
    INDEX idx_user_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bank Accounts Table
CREATE TABLE accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_number VARCHAR(20) NOT NULL UNIQUE,
    nickname VARCHAR(50) DEFAULT NULL,
    account_type ENUM('savings', 'current', 'fixed_deposit') NOT NULL DEFAULT 'savings',
    currency VARCHAR(3) NOT NULL DEFAULT 'INR',
    balance DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    daily_limit DECIMAL(15, 2) NOT NULL DEFAULT 200000.00,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('active', 'pending', 'frozen', 'closed') NOT NULL DEFAULT 'active',
    interest_rate DECIMAL(5, 2) NOT NULL DEFAULT 3.50,
    ifsc_code VARCHAR(15) NOT NULL DEFAULT 'WEBK0001042',
    branch_name VARCHAR(100) NOT NULL DEFAULT 'Nariman Point, Mumbai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_account_user (user_id),
    INDEX idx_account_num (account_number),
    INDEX idx_account_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Financial Transactions Ledger
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_id VARCHAR(36) NOT NULL UNIQUE,
    account_id INT NOT NULL,
    counterparty_account_id INT DEFAULT NULL,
    counterparty_name VARCHAR(100) DEFAULT NULL,
    counterparty_account_number VARCHAR(30) DEFAULT NULL,
    counterparty_ifsc VARCHAR(15) DEFAULT 'WEBK0001042',
    transaction_type ENUM('transfer', 'deposit', 'withdrawal', 'interest', 'fee') NOT NULL,
    transfer_channel ENUM('INTERNAL', 'IMPS', 'NEFT', 'RTGS', 'UPI') DEFAULT 'INTERNAL',
    direction ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    balance_after DECIMAL(15, 2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    status ENUM('completed', 'pending', 'failed', 'flagged') NOT NULL DEFAULT 'completed',
    category VARCHAR(50) DEFAULT 'Transfer',
    ip_address VARCHAR(45) DEFAULT NULL,
    is_flagged TINYINT(1) DEFAULT 0,
    flagged_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (counterparty_account_id) REFERENCES accounts(id) ON DELETE SET NULL,
    INDEX idx_txn_account (account_id),
    INDEX idx_txn_ref (reference_id),
    INDEX idx_txn_type (transaction_type),
    INDEX idx_txn_status (status),
    INDEX idx_txn_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Beneficiaries Table
CREATE TABLE beneficiaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    beneficiary_name VARCHAR(100) NOT NULL,
    nickname VARCHAR(50) DEFAULT NULL,
    account_number VARCHAR(30) NOT NULL,
    ifsc_code VARCHAR(15) NOT NULL DEFAULT 'WEBK0001042',
    bank_name VARCHAR(100) NOT NULL DEFAULT 'WEBANK',
    email VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(25) DEFAULT NULL,
    daily_limit DECIMAL(15, 2) NOT NULL DEFAULT 200000.00,
    status ENUM('verified', 'pending', 'inactive') NOT NULL DEFAULT 'verified',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_ben_acc (user_id, account_number),
    INDEX idx_ben_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Account Applications Table
CREATE TABLE account_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_type ENUM('savings', 'current', 'fixed_deposit') NOT NULL,
    initial_deposit DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    reason TEXT DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT DEFAULT NULL,
    review_notes TEXT DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_app_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Notifications Table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('transaction', 'security', 'account', 'system') NOT NULL DEFAULT 'transaction',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    link VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Audit Logs Table
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    role VARCHAR(20) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    details TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_action (action),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Idempotency Keys
CREATE TABLE idempotency_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    idempotency_key VARCHAR(64) NOT NULL UNIQUE,
    response_body LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_idem_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Users (Bcrypt hash of 'Password@123': $2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG)
INSERT INTO users (id, uuid, role, first_name, last_name, email, phone, password_hash, date_of_birth, national_id, address, city, state, postal_code, country, status) VALUES
(1, UUID(), 'admin', 'Alexander', 'Vance', 'admin@webank.com', '+91-9820011041', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1982-04-12', 'PAN-ALXV1904A', 'WEBANK Towers, BKC Bandra East', 'Mumbai', 'Maharashtra', '400051', 'India', 'active'),
(2, UUID(), 'manager', 'Eleanor', 'Hughes', 'manager@webank.com', '+91-9820011042', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1986-09-23', 'PAN-ELNH2901B', '42 Nariman Point Financial Plaza', 'Mumbai', 'Maharashtra', '400021', 'India', 'active'),
(3, UUID(), 'employee', 'David', 'Chen', 'employee@webank.com', '+91-9820011043', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1992-11-05', 'PAN-DVCH3391C', 'Ground Floor, Branch Operations, MG Road', 'Bengaluru', 'Karnataka', '560001', 'India', 'active'),
(4, UUID(), 'user', 'Sarah', 'Jenkins', 'sarah.jenkins@example.com', '+91-9810045210', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1990-06-15', 'PAN-SRHJ9821K', 'Apt 1204, Lodha Bellissimo, Mahalaxmi', 'Mumbai', 'Maharashtra', '400011', 'India', 'active'),
(5, UUID(), 'user', 'Michael', 'Ross', 'michael.ross@example.com', '+91-9820077430', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1988-02-28', 'PAN-MCHR1188M', 'Villa 45, Palm Meadows, Whitefield', 'Bengaluru', 'Karnataka', '560066', 'India', 'active'),
(6, UUID(), 'user', 'Elena', 'Rostova', 'elena.rostova@example.com', '+91-9830099540', '$2y$10$cxZaxIks3WtkecwxvKvhxupBoKyxsEr11PbX2NO5HUSEvNwXmz2rG', '1994-08-19', 'PAN-ELNR3490P', 'Block C-4, Vasant Vihar', 'New Delhi', 'Delhi', '110057', 'India', 'active');

-- Seed Accounts in Indian Rupees (₹)
INSERT INTO accounts (id, user_id, account_number, nickname, account_type, currency, balance, daily_limit, is_locked, status, interest_rate, ifsc_code, branch_name) VALUES
(1, 4, '100100452101', 'Primary Savings Account', 'savings', 'INR', 142500.00, 200000.00, 0, 'active', 3.50, 'WEBK0001042', 'Nariman Point, Mumbai'),
(2, 4, '100200883204', 'Business Checking', 'current', 'INR', 58200.00, 500000.00, 0, 'active', 0.00, 'WEBK0001042', 'Nariman Point, Mumbai'),
(3, 5, '100100774302', 'Personal Savings', 'savings', 'INR', 89450.00, 200000.00, 0, 'active', 3.50, 'WEBK0001042', 'MG Road, Bengaluru'),
(4, 6, '100100995403', 'Growth Savings', 'savings', 'INR', 224000.00, 300000.00, 0, 'active', 3.50, 'WEBK0001042', 'Connaught Place, New Delhi');

-- Seed Transactions in INR (₹)
INSERT INTO transactions (id, reference_id, account_id, counterparty_account_id, counterparty_name, counterparty_account_number, counterparty_ifsc, transaction_type, transfer_channel, direction, amount, fee, balance_after, description, status, category, created_at) VALUES
(1, 'TXN-20261101-104921', 1, NULL, 'Corporate Salary Payroll', 'CMS-TECH-INFY', 'HDFC0000060', 'deposit', 'NEFT', 'credit', 85000.00, 0.00, 115000.00, 'Monthly Corporate Salary Credit', 'completed', 'Salary', '2026-11-01 09:15:00'),
(2, 'TXN-20261104-203819', 1, NULL, 'ATM Cash Withdrawal', 'ATM-MUM-402', 'WEBK0001042', 'withdrawal', 'INTERNAL', 'debit', 5000.00, 0.00, 110000.00, 'Cash Withdrawal ATM Nariman Point', 'completed', 'Cash', '2026-11-04 14:22:10'),
(3, 'TXN-20261108-847291', 1, 3, 'Michael Ross', '100100774302', 'WEBK0001042', 'transfer', 'IMPS', 'debit', 12500.00, 0.00, 97500.00, 'Apartment Maintenance & Utilities', 'completed', 'Transfer', '2026-11-08 11:05:40'),
(4, 'TXN-20261108-847292', 3, 1, 'Sarah Jenkins', '100100452101', 'WEBK0001042', 'transfer', 'IMPS', 'credit', 12500.00, 0.00, 89450.00, 'Apartment Maintenance & Utilities', 'completed', 'Transfer', '2026-11-08 11:05:40'),
(5, 'TXN-20261112-901842', 1, NULL, 'Fixed Deposit Dividend', 'WEBK-TREASURY', 'WEBK0001042', 'deposit', 'INTERNAL', 'credit', 60000.00, 0.00, 157500.00, 'Maturity Proceed Credit', 'completed', 'Interest', '2026-11-12 16:40:00'),
(6, 'TXN-20261115-384912', 1, NULL, 'Tata Power Co. Ltd.', 'BPAY-49028', 'SBIN0000124', 'withdrawal', 'UPI', 'debit', 3200.00, 0.00, 154300.00, 'Electricity Utility Bill Payment', 'completed', 'Bills', '2026-11-15 10:10:00'),
(7, 'TXN-20261118-501923', 1, 4, 'Elena Rostova', '100100995403', 'WEBK0001042', 'transfer', 'IMPS', 'debit', 11800.00, 0.00, 142500.00, 'Design Consulting Retainer', 'completed', 'Transfer', '2026-11-18 13:50:22'),
(8, 'TXN-20261118-501924', 4, 1, 'Sarah Jenkins', '100100452101', 'WEBK0001042', 'transfer', 'IMPS', 'credit', 11800.00, 0.00, 224000.00, 'Design Consulting Retainer', 'completed', 'Transfer', '2026-11-18 13:50:22'),
(9, 'TXN-20261119-918231', 2, NULL, 'Client Inward Remittance', 'CMS-CORP-401', 'ICIC0000004', 'deposit', 'RTGS', 'credit', 65000.00, 0.00, 65000.00, 'Consulting Services Inward Remittance', 'completed', 'Deposit', '2026-11-19 12:00:00'),
(10, 'TXN-20261120-410294', 2, NULL, 'Google Cloud India', 'GST-PAY-882', 'HDFC0000060', 'withdrawal', 'NEFT', 'debit', 6800.00, 0.00, 58200.00, 'Cloud Infrastructure Hosting Charges', 'completed', 'Bills', '2026-11-20 15:30:00');

-- Beneficiaries for Sarah Jenkins
INSERT INTO beneficiaries (user_id, beneficiary_name, nickname, account_number, ifsc_code, bank_name, email, phone, daily_limit, status) VALUES
(4, 'Michael Ross', 'Mike Colleague', '100100774302', 'WEBK0001042', 'WEBANK', 'michael.ross@example.com', '+91-9820077430', 200000.00, 'verified'),
(4, 'Elena Rostova', 'Elena Designer', '100100995403', 'WEBK0001042', 'WEBANK', 'elena.rostova@example.com', '+91-9830099540', 300000.00, 'verified'),
(4, 'Rajesh Sharma', 'Landlord Escrow', '200400119934', 'HDFC0000060', 'HDFC Bank', 'rajesh.sharma@example.com', '+91-9811122334', 150000.00, 'verified');

-- Notifications
INSERT INTO notifications (user_id, title, message, type, is_read, link) VALUES
(4, 'Salary Credited', 'Your account (•••• 2101) has been credited with ₹85,000.00 via NEFT from Corporate Salary Payroll.', 'transaction', 0, 'transactions.php'),
(4, 'Security Notification', 'Your internet banking login was verified from Mumbai (IP: 192.168.1.104).', 'security', 0, 'profile.php'),
(4, 'Transfer Successful', '₹11,800.00 sent via IMPS to Elena Rostova (Ref: TXN-20261118-501923).', 'transaction', 1, 'transactions.php'),
(5, 'Funds Received', '₹12,500.00 received from Sarah Jenkins via IMPS.', 'transaction', 0, 'transactions.php');

-- Audit Logs
INSERT INTO audit_logs (user_id, action, role, ip_address, details) VALUES
(1, 'SYSTEM_STARTUP', 'admin', '127.0.0.1', 'WEBANK Core Banking Engine initialized with INR currency ledger.'),
(4, 'USER_LOGIN', 'user', '127.0.0.1', 'Sarah Jenkins authenticated into digital banking portal.'),
(4, 'TRANSFER_DISPATCHED', 'user', '127.0.0.1', 'IMPS Transfer of ₹11,800.00 executed. Reference TXN-20261118-501923.');

-- Account Applications
INSERT INTO account_applications (user_id, account_type, initial_deposit, reason, status) VALUES
(5, 'current', 25000.00, 'Commercial checking account for GST registered IT consulting firm.', 'pending');

-- =====================================================================
-- Extended Banking Modules (Payment Gateway, QR, FD, Loans, Cards, Help)
-- =====================================================================

ALTER TABLE accounts ADD COLUMN upi_id VARCHAR(80) DEFAULT NULL AFTER ifsc_code;
ALTER TABLE transactions MODIFY COLUMN transaction_type VARCHAR(25) NOT NULL DEFAULT 'transfer';
ALTER TABLE transactions MODIFY COLUMN transfer_channel VARCHAR(20) NOT NULL DEFAULT 'INTERNAL';

UPDATE accounts SET upi_id = 'sarah.jenkins@webank' WHERE id = 1;
UPDATE accounts SET upi_id = 'sarah.jenkins.3204@webank' WHERE id = 2;
UPDATE accounts SET upi_id = 'michael.ross@webank' WHERE id = 3;
UPDATE accounts SET upi_id = 'elena.rostova@webank' WHERE id = 4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
