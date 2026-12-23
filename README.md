# WEBANK – Professional Digital Banking Web Application

**WEBANK** is an enterprise-grade digital banking web application architected with clean fintech design principles, secure double-entry transaction ledgers, role-based access control, and complete frontend-backend integration.

---

## 1. Key Architectural Highlights

- **Backend & Database**: PHP 8+ with PDO, strict type declarations, prepared statements, and MySQL (InnoDB) with foreign key constraints, row-locking transactions (`SELECT ... FOR UPDATE`), and database rollbacks.
- **Security & Hardening**:
  - Bcrypt password hashing (`password_hash` / `password_verify`).
  - Session regeneration on login (`session_regenerate_id(true)`).
  - CSRF protection via tokens on all state-changing endpoints (`X-CSRF-Token`).
  - Transaction idempotency keys to eliminate double-submit issues.
  - Rate limiting and automatic lockout tracking for brute-force protection.
  - Comprehensive immutable audit logging (`audit_logs` table).
- **Frontend & UI/UX**:
  - Clean, minimal, trustworthy aesthetic: deep navy primary (`#0a192f`), light grey surfaces (`#f8fafc`), subtle blue accents (`#1d4ed8`).
  - Responsive layout (Desktop, Tablet, Mobile) without AI-clutter or excessive glassmorphism.
  - Real-time data visualization using Chart.js.
  - Lucide icons, toast notifications, confirmation dialogs, and balance privacy masking.

---

## 2. Portals & Role-Based Access Control

### A. Customer Online Banking Portal (`role = user`)
- **Dashboard**: Personalized greeting, available balance summary, Savings and Current account cards, show/hide balance toggle, quick actions, 6-month financial activity chart, current month income vs. expense metrics, unread notification center.
- **Account Management**: View active accounts, interest rates (APY), and apply for additional accounts (Current, Savings, Fixed Deposit).
- **7-Step Money Transfer Wizard**:
  1. *Source Account Selection*: Verifies account ownership, debit lock status, and available balance.
  2. *Recipient Specification*: Select saved beneficiary or enter account number and IFSC with instant real-time verification.
  3. *Payment Channel Selection*: Choose transfer rail: **IMPS** (Instant 24x7 up to ₹5,00,000), **NEFT** (Batch settlement), or **RTGS** (Large value ≥ ₹2,00,000).
  4. *Transfer Amount*: Enforces min (₹1.00), single transfer max (₹5,00,000.00), and account-specific daily limits (up to ₹10,00,000.00).
  5. *Memo & Purpose*: Add narrative ledger notes and payment purpose.
  6. *Review & Confirmation*: Full breakdown of zero transaction fees and net debited amount.
  7. *Official Advice Receipt*: Commits double-entry ledger records with UTR reference and printable bank advice.
- **Deposit & Withdrawal**: Simulated electronic netbanking/UPI deposits and ATM cash withdrawals with real balance updates.
- **Beneficiary Directory**: Add, search, verify (with IFSC), and remove saved payees with customizable daily transfer limits.
- **Transaction History (Passbook)**: Filter by account, transaction channel (IMPS/NEFT/RTGS/UPI), date range, status, or search query with full pagination.
- **Bank Statements**: Select account and date range to calculate opening balance, total credits, total debits, closing balance, and generate an official printable/PDF statement complete with IFSC, MICR, and DICGC insurance notice.
- **Profile & Security**: Update contact details and change password with visibility toggles and verified PAN dossier.

### B. Staff & Administrator Operations Portal (`employee`, `manager`, `admin`)
- **Operations Dashboard**: Total customers, active accounts, pending account applications, completed/failed transactions, total deposit volume (in ₹), and risk alert monitors.
- **Customer Directory & Dossier**: Search all customers by name, phone, or PAN, inspect KYC profiles and linked accounts, and suspend or activate customer accounts.
- **Account Opening Approvals**: Managers/Admins review pending customer account applications, approve (auto-generating unique account numbers and crediting opening deposits), or reject with review notes.
- **Transaction Surveillance**: Monitor bank-wide transactions with rule-based risk alerts flagging high-value transactions (≥ ₹2,00,000.00) and anomalies.
- **System Audit Trail**: Complete immutable event logging recording operator IDs, actions, IP addresses, client agents, and timestamps.

---

## 3. Seeded Accounts & Credentials

| Role | Name | Email | Password |
|---|---|---|---|
| **Customer** | Sarah Jenkins | `sarah.jenkins@example.com` | `Password@123` |
| **Customer** | Michael Ross | `michael.ross@example.com` | `Password@123` |
| **Customer** | Elena Rostova | `elena.rostova@example.com` | `Password@123` |
| **Banking Employee** | David Chen | `employee@webank.com` | `Password@123` |
| **Branch Manager** | Eleanor Hughes | `manager@webank.com` | `Password@123` |
| **System Admin** | Alexander Vance | `admin@webank.com` | `Password@123` |

*Note: The login page includes quick-fill buttons for instant testing and evaluation.*

---

## 4. Project Directory Structure

```
d:\Bank Management Software/
├── config/
│   ├── config.php            # App constants, limits, session and JSON helpers
│   └── database.php          # Singleton PDO connection with UTF8mb4
├── includes/
│   ├── csrf.php              # CSRF token generator & validator
│   ├── AuditLogger.php       # Enterprise audit trail service
│   ├── auth_guard.php        # Role-based access control & session guards
│   ├── header.php            # Customer layout topbar & sidebar
│   ├── footer.php            # Customer layout modals & scripts
│   ├── admin_header.php      # Staff & Admin layout topbar & navigation
│   └── admin_footer.php      # Staff & Admin modals & scripts
├── api/
│   ├── auth.php              # Login, register, logout, forgot/reset password
│   ├── accounts.php          # Account portfolio & applications
│   ├── transactions.php      # Transfers, deposits, withdrawals, statements
│   ├── beneficiaries.php     # Payee management & instant account lookup
│   ├── notifications.php     # Notification feeds & read status
│   └── admin.php             # Admin metrics, underwriting, audit logs
├── assets/
│   ├── css/
│   │   ├── style.css         # Inter typography, navy palette, responsive UI
│   │   └── admin.css         # Staff badges, surveillance tags, audit chips
│   └── js/
│       ├── api.js            # Central Fetch API client with CSRF injection
│       ├── ui.js             # Toasts, modals, currency & masking utilities
│       ├── auth.js           # Multi-portal login & registration handlers
│       ├── dashboard.js      # Customer dashboard & Chart.js cashflow
│       ├── transfer.js       # 7-step funds transfer wizard & receipt
│       ├── accounts.js       # Account management & application modal
│       ├── beneficiaries.js  # Beneficiary CRUD & lookup
│       ├── transactions.js   # Ledger filters, pagination & receipt modal
│       ├── statement.js      # Statement generator & print formatting
│       ├── profile.js        # Contact update & password change
│       └── admin.js          # Operations metrics, dossier, approvals
├── index.php                 # Smart portal router
├── login.php                 # Multi-role portal login (Customer vs Staff)
├── register.php              # Customer KYC onboarding & account opening
├── forgot-password.php       # Password recovery & reset interface
├── dashboard.php             # Customer banking dashboard
├── transfer.php              # Money transfer wizard page
├── accounts.php              # Customer accounts page
├── beneficiaries.php         # Beneficiary directory page
├── transactions.php          # Ledger history page
├── statement.php             # Bank statement generator page
├── profile.php               # Customer profile & security page
├── admin/
│   ├── index.php             # Staff & Admin overview dashboard
│   ├── customers.php         # Customer directory & KYC dossiers
│   ├── approvals.php         # Account opening approvals
│   ├── transactions.php      # Central ledger surveillance & risk alerts
│   └── audit-logs.php        # System security & audit trail
└── database.sql              # MySQL schema & initial seed data
```

---

## 5. Running the Application

1. **MySQL Service**: Ensure MariaDB/MySQL is active on port `3306` with database `WEBANK`.
2. **Web Server**: Launch PHP's built-in web server:
   ```powershell
   php -S 127.0.0.1:8000 -t "d:\Bank Management Software"
   ```
3. **Access**: Navigate to `http://127.0.0.1:8000` in any web browser.
