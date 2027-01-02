# WEBANK – Digital Banking & Operations Platform

**WEBANK** (`WEBANK Ltd.`) is a full-stack online banking web application and installable Progressive Web App (PWA) built with **HTML5, CSS3, JavaScript (ES6+), PHP 8+, and MySQL / MariaDB (InnoDB)** using the Indian commercial banking standard (**INR ₹**, **IFSC `WEBK0001042`**, **MICR `400240002`**, **UPI `@webank`**).

It provides two role-separated portals — a **Customer Online Banking Portal** and a **Staff & Administrator Operations Portal** — backed by atomic double-entry ledger transactions, role-based access control, CSRF protection, and immutable audit logging.

---

## Table of Contents

1. [Project Objectives & Overview](#1-project-objectives--overview)
2. [Technology Stack](#2-technology-stack)
3. [System Architecture](#3-system-architecture)
4. [Functional Modules](#4-functional-modules)
   - [Authentication & Role-Based Greetings](#a-authentication--role-based-greetings)
   - [Customer Banking Portal](#b-customer-banking-portal)
   - [Staff & Administrator Operations Portal](#c-staff--administrator-operations-portal)
   - [Mobile App (PWA & Capacitor Android Wrapper)](#d-mobile-app-pwa--capacitor-android-wrapper)
5. [Database Schema (15 Tables)](#5-database-schema-15-tables)
6. [REST-Style API Reference](#6-rest-style-api-reference)
7. [Financial Rules & Calculations](#7-financial-rules--calculations)
8. [Security Architecture](#8-security-architecture)
9. [UI/UX & Design System](#9-uiux--design-system)
10. [Project Directory Structure](#10-project-directory-structure)
11. [Local Development Setup (XAMPP)](#11-local-development-setup-xampp)
12. [Cloud Deployment (Render + Docker)](#12-cloud-deployment-render--docker)
13. [Seeded Demo Credentials](#13-seeded-demo-credentials)
14. [Testing & Verification Checklist](#14-testing--verification-checklist)
15. [Limitations & Future Enhancements](#15-limitations--future-enhancements)

---

## 1. Project Objectives & Overview

WEBANK is designed to simulate the end-to-end workflows of a modern Indian digital bank with clean, understated institutional styling (no decorative clutter or hardcoded dummy balances):

- Separate authentication, authorization, and workspaces for **Customers**, **Employees**, **Branch Managers**, and **Administrators**.
- Real MySQL/MariaDB persistence with row-level locking (`SELECT ... FOR UPDATE`), idempotency keys, and ACID transaction rollbacks.
- Full retail banking capabilities: account portfolio, multi-step transfers, online payment gateway & bill pay, QR/UPI payments, fixed deposits, loan applications with manager approval & EMI repayment, debit card security controls, expense analytics, and banking assistance with support tickets.
- Installable mobile experience (PWA with bottom tab bar, slide-out drawer, dark mode, and offline fallback screen) plus a ready-to-compile Capacitor Android project scaffold.

---

## 2. Technology Stack

| Layer | Technologies Used |
|---|---|
| **Frontend** | HTML5, CSS3 (custom design system + CSS variables + dark mode), JavaScript ES6+ (`Fetch API`), Lucide Icons, Chart.js, QRCode.js, jsQR |
| **Backend** | PHP 8+ (strict types, modular REST-style JSON API controllers, PDO prepared statements) |
| **Database** | MySQL 8+ / MariaDB 10.11+ (`InnoDB`, `utf8mb4_unicode_ci`, foreign keys, indexes, ACID transactions) |
| **Mobile App** | Progressive Web App (`manifest.json`, `service-worker.js`, `offline.html`) + Capacitor 6 Android wrapper (`mobile-app/`) |
| **Container & Hosting** | Docker (`php:8.2-apache` + optional bundled `mariadb-server`), Render (`render.yaml`), TLS MySQL support (`DB_SSL=true`) |
| **Version Control** | Git & GitHub ([Online-Banking-Application](https://github.com/shreedharmm207/Online-Banking-Application.git)) |

---

## 3. System Architecture

```mermaid
flowchart LR
    U["Customer / Staff Browser & PWA"] -->|HTTPS / Fetch + X-CSRF-Token| AP["Apache / PHP 8+ Server"]
    AP --> AUTH["AuthGuard & CSRF Middleware"]
    AUTH --> API["Modular REST APIs (/api/*.php)"]
    API --> DB["MySQL / MariaDB (InnoDB)"]
    API --> LOG["AuditLogger (audit_logs)"]
    U --> SW["Service Worker (Static Shell + offline.html)"]
```

- **Strict separation of concerns**: UI pages render layout shells, centralized JS client ([assets/js/api.js](assets/js/api.js)) handles HTTP/CSRF/error handling, and PHP API endpoints validate ownership, roles, limits, and database commits on the server.
- **No cached financial data**: The Service Worker explicitly bypasses `/api/*` and all non-`GET` requests so balances and ledger records are always live.
- **Self-healing database migrator**: [config/database.php](config/database.php) automatically verifies and upgrades missing columns, tables, UPI IDs, and starter debit cards on first connection without wiping existing records.

---

## 4. Functional Modules

### A. Authentication & Role-Based Greetings
- **Clean Sign-In Pages** ([index.html](index.html), [login.php](login.php)): Modern architectural background slideshow, **Customer** and **Staff** portal tabs, password visibility toggle, dark mode toggle, floating **Demo Logins** helper modal, and minimal copyright footer (`© 2026 WEBANK Ltd. All rights reserved.`).
- **Customer Onboarding** ([register.php](register.php)): KYC registration with PAN, DOB, address, account type selection, and opening deposit.
- **Password Recovery** ([forgot-password.php](forgot-password.php)): Token-based forgot/reset password flow with expiry window (`15 minutes`).
- **Role-Specific Welcome After Login**:
  - Customer → **`Welcome, Customer`** (heading + welcome toast on [dashboard.php](dashboard.php))
  - Branch Manager → **`Welcome, Manager`** (on [admin/index.php](admin/index.php))
  - Employee → **`Welcome, Employee`**
  - Administrator → **`Welcome, Administrator`**

### B. Customer Banking Portal

| Module | File | Key Capabilities |
|---|---|---|
| **Dashboard (Overview)** | `dashboard.php` | Net balance card with show/hide privacy toggle, quick-action bar, Savings/Current account cards, 6-month Cashflow Chart.js graph, monthly inflow/outflow/net position, live product snapshot cards (FDs, Loans, Cards), recent transactions, notification drawer |
| **Account Portfolio** | `accounts.php` | Consolidated balance summary (Total, Savings, Current, Interest Rate), category filter tabs (`All`, `Savings`, `Current`, `Fixed Deposits`), responsive cards with masked Account Number toggle + copy, IFSC copy, **UPI ID copy**, debit security lock status, nickname & daily limit settings, apply for new account |
| **7-Step Fund Transfer** | `transfer.php` | Source account selection → beneficiary or manual account/IFSC lookup → rail selection (**IMPS / NEFT / RTGS**) → amount & limit check → purpose/memo → confirmation summary → atomic double-entry commit + printable receipt with UTR reference |
| **Pay & Bills (Payment Gateway)** | `payments.php` | Simulated Razorpay/BillDesk-style checkout for utility bills & merchants (Electricity, Broadband, Recharge, Gas, Shopping, Insurance) plus **Add Funds via Gateway**; supports **NetBanking**, **UPI / VPA**, and **Debit Card** (enforces real card status, online toggle, daily limit, and 4-digit PIN), failure simulation toggle, order history, and printable receipt |
| **QR Code & UPI Payments** | `qr-payments.php` | Generate scannable `upi://pay?...` **Receive QR** per account (with optional fixed amount, Copy UPI ID, Download PNG, Print); **Scan & Pay** via live camera, QR image upload (`jsQR`), or manual UPI ID lookup with instant internal `@webank` settlement crediting both accounts |
| **Beneficiaries** | `beneficiaries.php` | Add, search, verify (IFSC & internal account check), set daily limits, prevent duplicates, and remove saved payees |
| **Debit Cards** | `cards.php` | Flat-navy virtual debit card view (RuPay / Visa / Mastercard), **Freeze / Unfreeze**, toggle **Online / E-Commerce**, **International**, and **Contactless (NFC)** usage, adjust daily spending limit (`₹1,000–₹5,00,000`), password-verified **Reveal Full Number & CVV**, set/reset **4-digit PIN** (bcrypt hashed), permanent block, and replacement card issuance |
| **Fixed Deposits (FD)** | `fixed-deposits.php` | Interest rate schedule (`4.50%–7.25% p.a.`, Senior Citizen `+0.50%`), live quarterly-compounding maturity calculator, book FD (debits funding account), progress bar, auto-renewal toggle, premature closure (1% rate adjustment after 7 days) crediting net payout back, printable FD advice |
| **Loans & EMI** | `loans.php` | Interactive EMI calculator with Chart.js Principal vs Interest doughnut chart, apply for Personal (`10.75%`), Home (`8.50%`), Vehicle (`9.20%`), or Education (`8.90%`) loans, view approval status & notes, pay monthly EMIs directly from linked account (auto-closes at ₹0), repayment history |
| **Passbook (Transactions)** | `transactions.php` | Search by reference/counterparty, filter by account/type/direction/status/date range, pagination, detailed printable transaction receipt |
| **Expense Analytics** | `analytics.php` | Real SQL aggregations with account & timeframe filters (`All Time`, `This Month`, `Last 3M`, `Last 6M`), KPI strip (Inflow, Spending, Savings Rate %, Top Category), Income vs Spending bar chart, Category doughnut chart, payment channel mix, rule-based summary notes, inline transaction recategorization |
| **Bank Statements** | `statement.php` | Account & date-range statement generator computing opening balance, total credits, total debits, closing balance, and printable/PDF layout with IFSC, MICR, and DICGC notice |
| **Banking Assistance** | `assistance.php` | Rule-based **Instant Banking Assistant** querying live DB data (balances, last 5 transactions, IFSC/UPI, FDs, loans, card status, limits), quick-question chips, FAQ accordion, helpline directory (`1800 200 1042`, `support@webank.com`), and full **Support Tickets** creation & threaded replies |
| **Profile & Security** | `profile.php` | Update contact/address details, change password with visibility toggles, view verified PAN KYC information |

### C. Staff & Administrator Operations Portal

| Module | File | Role Access & Capabilities |
|---|---|---|
| **Operations Overview** | `admin/index.php` | Live metrics: total customers, active accounts, pending approvals, completed/failed transactions, total volume (`₹`), risk alerts count, recent audit stream |
| **Customer Directory** | `admin/customers.php` | Search customers by name, email, phone, or PAN; inspect full customer dossier and linked accounts; activate/suspend customer accounts |
| **Account Approvals** | `admin/approvals.php` | Review pending savings/current/FD account applications; approve (auto-generates unique account number & credits initial deposit) or reject with notes |
| **Loan Applications Queue** | `admin/loans.php` | Review pending customer loans with PAN, monthly income, and **FOIR %** ratio; Branch Managers/Admins can **Approve & Disburse** (atomically credits customer account) or **Reject** with notes |
| **Ledger & Risk Surveillance** | `admin/transactions.php` | View bank-wide transactions, filter by date/status/flagged status, rule-based alerts for high-value transactions (`≥ ₹2,00,000.00`), detailed transaction inspection modal |
| **Support Tickets Queue** | `admin/support.php` | View all customer support tickets, inspect conversation threads, reply to customers, update status (`open`, `in_progress`, `resolved`, `closed`), triggers customer notification |
| **System Audit Logs** | `admin/audit-logs.php` | Immutable security & operations log tracking user ID, action code, role, IP address, user-agent, details, and timestamp |

### D. Mobile App (PWA & Capacitor Android Wrapper)
- **Installable PWA**:
  - [manifest.json](manifest.json) (`standalone` portrait mode, theme color `#0c1a2e`, shortcuts for Home / Transfer / QR Pay / Cards)
  - Custom generated PNG & SVG icons in `assets/icons/` (`icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`, `icon.svg`) and `favicon.png`
  - [service-worker.js](service-worker.js) & [offline.html](offline.html)
  - [assets/js/pwa.js](assets/js/pwa.js) handles `beforeinstallprompt` install button on Android/Desktop and guided instructions on iOS Safari
- **Mobile Navigation UX**:
  - Fixed **Bottom Tab Bar** (`Home`, `Accounts`, `Transfer`, `QR Pay`, `More`) on viewports `≤ 768px`
  - Slide-out sidebar with tap-outside **backdrop overlay**, close (`×`) button, and `Escape` key dismissal
  - `16px` mobile inputs (prevents iOS auto-zoom), responsive `2-column` quick-action grids, bottom-anchored modals, horizontal-scrolling tables, and `span-2` grid collapse fixes
- **Capacitor Android Wrapper** (`mobile-app/`): Ready-to-build config (`package.json`, `capacitor.config.json`, `www/index.html`, `mobile-app/README.md`) for generating a native `.apk` once Android Studio & SDK are installed.

---

## 5. Database Schema (15 Tables)

Engine: **InnoDB**, Charset: **`utf8mb4_unicode_ci`**, Default DB Name: **`sdbank`** (configurable via `DB_NAME` env var).

| # | Table | Purpose |
|---|---|---|
| 1 | `users` | Customers, Employees, Managers, and Admins with bcrypt `password_hash`, KYC fields (`national_id`/PAN), status, login lockout, and reset tokens |
| 2 | `accounts` | Savings, Current, and Fixed Deposit accounts (`account_number`, `nickname`, `balance`, `daily_limit`, `is_locked`, `ifsc_code`, `upi_id`, `branch_name`, `status`) |
| 3 | `transactions` | Double-entry financial ledger (`reference_id`, `account_id`, `counterparty_*`, `transaction_type`, `transfer_channel`, `direction`, `amount`, `balance_after`, `category`, `is_flagged`) |
| 4 | `beneficiaries` | Saved payees with IFSC, bank name, daily limit, verification status, unique `(user_id, account_number)` |
| 5 | `account_applications` | Pending/approved/rejected new account requests |
| 6 | `notifications` | User transaction, security, account, and system alerts with read status |
| 7 | `audit_logs` | Immutable event log (user, action, role, IP, user agent, details, timestamp) |
| 8 | `idempotency_keys` | Prevents duplicate transfer submissions |
| 9 | `gateway_orders` | Online payment gateway & bill payment orders (`order_id`, `payment_id`, `payment_method`, `upi_vpa`, `card_id`, `status`) |
| 10 | `fixed_deposits` | Booked FDs (`fd_number`, `principal_amount`, `interest_rate`, `tenure_months`, `payout_type`, `auto_renew`, `maturity_amount`, `status`) |
| 11 | `loan_applications` | Loan applications & active loans (`loan_number`, `loan_type`, `amount`, `monthly_emi`, `outstanding_balance`, `emis_paid`, `next_due_date`, `monthly_income`, `status`) |
| 12 | `loan_repayments` | Individual EMI payment breakdowns (principal component, interest component, balance after) |
| 13 | `debit_cards` | Virtual debit cards (`card_number`, `card_network`, `card_tier`, `expiry`, `cvv`, `pin_hash`, `daily_limit`, online/international/contactless flags, `status`) |
| 14 | `support_tickets` | Customer helpdesk tickets (`ticket_number`, `category`, `priority`, `subject`, `status`, `assigned_to`) |
| 15 | `support_messages` | Threaded messages between customers and bank staff |

---

## 6. REST-Style API Reference

All state-changing `POST` endpoints require a valid session and the `X-CSRF-Token` header. Responses return standardized JSON (`{ success, message, data, timestamp }`).

| Endpoint | Actions | Role |
|---|---|---|
| `/api/auth.php` | `check-session`, `login`, `register`, `logout`, `forgot-password`, `reset-password` | Public / Auth |
| `/api/accounts.php` | `list`, `details`, `apply`, `update_settings` | Customer / Staff |
| `/api/transactions.php` | `list`, `details`, `monthly_summary`, `transfer`, `deposit`, `withdraw`, `statement` | Customer / Staff |
| `/api/beneficiaries.php` | `list`, `add`, `delete`, `verify_account` | Customer |
| `/api/payments.php` | `list`, `create_order`, `capture_order` | Customer |
| `/api/qr.php` | `my_qr`, `lookup_upi`, `pay` | Customer |
| `/api/fixed-deposits.php` | `list`, `create`, `toggle_autorenew`, `close` | Customer |
| `/api/loans.php` | `list`, `apply`, `pay_emi`, `admin_list`, `admin_review` | Customer / Manager / Admin |
| `/api/cards.php` | `list`, `update_controls`, `reveal`, `set_pin`, `issue_new` | Customer |
| `/api/analytics.php` | `summary`, `recategorize` | Customer |
| `/api/assistance.php` | `ask`, `tickets`, `ticket_messages`, `create_ticket`, `reply_ticket` | Customer / Staff |
| `/api/notifications.php` | `list`, `mark_read` | Auth |
| `/api/admin.php` | `dashboard_metrics`, `customers`, `customer_details`, `toggle_customer_status`, `pending_applications`, `review_application`, `transactions`, `audit_logs` | Staff / Manager / Admin |
| `/health.php` | Lightweight JSON health check (`{"status":"ok"}`) | Public |

---

## 7. Financial Rules & Calculations

- **Currency Format**: Indian numbering system (`₹ 1,42,500.00`) implemented server-side in `formatINR()` and client-side in `UI.formatCurrency()`.
- **Transfer & Risk Limits** ([config/config.php](config/config.php)):
  - Single transfer minimum: `₹ 10.00`
  - Single IMPS/NEFT maximum: `₹ 5,00,000.00`
  - Daily transfer limit: `₹ 10,00,000.00`
  - QR/UPI single payment maximum: `₹ 1,00,000.00`
  - Risk surveillance flag threshold: `₹ 2,00,000.00`
- **Fixed Deposit Compounding (Cumulative)**:
  $$A = P \left(1 + \frac{r}{4}\right)^{4t}$$
  Premature closure: nil interest under 7 days; `1.00%` rate adjustment after 7 days.
- **Loan Reducing-Balance EMI**:
  $$\text{EMI} = \frac{P \cdot r \cdot (1+r)^n}{(1+r)^n - 1}$$
  where $r = \text{Annual Rate} / 12 / 100$ and $n = \text{tenure in months}$.
- **FOIR (Fixed Obligation to Income Ratio)**: Displayed for Managers in `admin/loans.php`: $\text{FOIR} = (\text{EMI} / \text{Monthly Income}) \times 100\%$.

---

## 8. Security Architecture

- **Password Security**: `password_hash(..., PASSWORD_BCRYPT)` and `password_verify()` for both user login passwords and 4-digit Debit Card PINs.
- **Session Hardening**: `HttpOnly`, `SameSite=Lax`, `use_only_cookies`, local writable `sessions/` directory, and `session_regenerate_id(true)` on login.
- **Role-Based Access Control (RBAC)**: `AuthGuard::requireRole()` enforces strict portal isolation on every PHP page and API endpoint.
- **CSRF Protection**: Token generated per session (`CSRF::getToken()`), injected into `<meta name="csrf-token">`, and validated via `hash_equals()` on all mutating endpoints.
- **Brute-Force Lockout**: Tracks failed login attempts (`MAX_LOGIN_ATTEMPTS = 5`, `LOCKOUT_DURATION_MINUTES = 15`).
- **SQL Injection & XSS Mitigation**: 100% PDO prepared statements (`EMULATE_PREPARES = false`) and consistent output escaping (`htmlspecialchars` / `escapeHtml`).
- **Financial Integrity**: InnoDB transactions with `SELECT ... FOR UPDATE` row locks, server-side balance & ownership verification, atomic rollbacks on error, and idempotency keys.
- **Auditability**: Every login, lockout, transfer, gateway capture, QR payment, FD booking/closure, loan decision, card change, and ticket event is logged in `audit_logs`.
- **Reverse-Proxy HTTPS Detection**: `config/config.php` detects `HTTP_X_FORWARDED_PROTO: https` so redirects stay on HTTPS behind Render or tunnels.

---

## 9. UI/UX & Design System

- **Brand Identity**: **WEBANK** — minimal, trustworthy institutional design without excessive gradients, neon colors, or emojis.
- **Light Mode**: Deep navy (`#0a192f` / `#0c1a2e`), light grey canvas (`#f8fafc`), crisp white cards (`#ffffff`), subtle borders (`#e2e8f0`), blue accent (`#1d4ed8`).
- **Dark Mode**: Slate navy palette (`#0b1220` page, `#111a2b` surface, `#243249` borders, `#f1f5f9` text) toggled from any portal header or sign-in page, persisted in `localStorage` (`webank_theme`), initialized before CSS paint to prevent flash. Chart.js charts dynamically adapt colors on toggle, and QR canvases stay white for reliable camera scanning.
- **Typography**: `Inter` with `tabular-nums` on monetary values and monospace fonts on account numbers, IFSC codes, and reference IDs.
- **Breakpoints**: Desktop, Tablet (`≤ 1100px`, `≤ 992px`), Mobile (`≤ 768px`, `≤ 480px`).

---

## 10. Project Directory Structure

```text
Online-Banking-Application/
├── config/
│   ├── config.php              # Env-aware DB config, limits, HTTPS detection, formatINR()
│   └── database.php            # Singleton PDO, optional TLS SSL, self-healing schema migrator
├── includes/
│   ├── auth_guard.php          # Session & RBAC guards
│   ├── csrf.php                # CSRF token generator & validator
│   ├── AuditLogger.php         # Enterprise audit logger
│   ├── header.php              # Customer topbar, sidebar, dark-mode & PWA meta tags
│   ├── footer.php              # Customer footer (©), mobile bottom nav, global modals
│   ├── admin_header.php        # Staff/Admin topbar & sidebar
│   └── admin_footer.php        # Staff/Admin footer (©) & inspection modals
├── api/
│   ├── auth.php                # Login (welcome roles), register, logout, reset password
│   ├── accounts.php            # Account portfolio, UPI ID, settings & applications
│   ├── transactions.php        # Ledger, transfers, deposits, withdrawals, statements
│   ├── beneficiaries.php       # Beneficiary CRUD & account verification
│   ├── payments.php            # Payment gateway orders & capture (NetBanking/UPI/Card)
│   ├── qr.php                  # Receive QR, UPI lookup & atomic QR payments
│   ├── fixed-deposits.php      # FD booking, auto-renew & premature closure
│   ├── loans.php               # Loan apply, EMI repayment & manager approval/disbursement
│   ├── cards.php               # Debit card controls, reveal, PIN reset & reissue
│   ├── analytics.php           # Expense analytics aggregations & inline recategorization
│   ├── assistance.php          # Rule-based live assistant & support ticket messaging
│   ├── notifications.php       # Notification feed & mark-read
│   └── admin.php               # Staff metrics, customer dossier, approvals, risk & audits
├── assets/
│   ├── css/
│   │   ├── style.css           # Complete light/dark design system & mobile layout
│   │   └── admin.css           # Staff role tags, risk indicators, audit chips
│   ├── icons/                  # PWA icons (192, 512, maskable-512, apple-touch, SVG)
│   └── js/                     # api.js, ui.js, pwa.js, auth.js, dashboard.js, accounts.js,
│                               # transfer.js, beneficiaries.js, transactions.js, statement.js,
│                               # profile.js, admin.js
├── admin/
│   ├── index.php / index.html  # Staff/Manager overview ("Welcome, Manager")
│   ├── customers.php           # Customer directory & dossiers
│   ├── approvals.php           # Account application approvals
│   ├── loans.php               # Loan review & disbursement queue
│   ├── transactions.php        # Ledger & high-value risk surveillance
│   ├── support.php             # Customer support ticket queue
│   └── audit-logs.php          # System audit trail
├── mobile-app/                 # Capacitor 6 Android wrapper scaffold
│   ├── package.json
│   ├── capacitor.config.json
│   ├── www/index.html
│   └── README.md
├── index.html                  # Primary pure-HTML Sign-In (modern bank slideshow)
├── index.php                   # Smart portal router
├── login.php                   # Synchronized PHP Sign-In page
├── register.php                # Customer onboarding
├── forgot-password.php         # Password recovery
├── dashboard.php               # Customer Overview ("Welcome, Customer")
├── accounts.php                # Responsive Account Portfolio
├── transfer.php                # 7-step fund transfer wizard
├── payments.php                # Online payment gateway & bill payments
├── qr-payments.php             # QR code generator & scanner
├── beneficiaries.php           # Beneficiary management
├── cards.php                   # Debit card management
├── fixed-deposits.php          # Fixed deposit management
├── loans.php                   # Loan application, EMI calculator & repayments
├── transactions.php            # Passbook / ledger history
├── analytics.php               # Expense & cashflow analytics
├── statement.php               # Printable/PDF bank statements
├── assistance.php              # Banking assistant, FAQs & support tickets
├── profile.php                 # Profile & security settings
├── manifest.json               # PWA Web App Manifest
├── service-worker.js           # Banking-safe Service Worker
├── offline.html                # Offline fallback page
├── favicon.png                 # Browser favicon
├── health.php                  # Render health check endpoint
├── database.sql                # Full SQL schema & initial seed data
├── Dockerfile                  # All-in-one PHP 8.2 + Apache + MariaDB container
├── docker-entrypoint.sh        # Dynamic PORT + auto-DB bootstrap script
├── render.yaml                 # Render Blueprint configuration
├── .dockerignore
├── .gitattributes              # Enforces LF line endings for Docker & shell scripts
└── .gitignore
```

---

## 11. Local Development Setup (XAMPP)

1. **Start MySQL / MariaDB** (port `3306`) via XAMPP Control Panel or CLI.
2. **Create database `sdbank`** and import [database.sql](database.sql):
   ```powershell
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS sdbank CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root sdbank < "d:\Bank Management Software\database.sql"
   ```
3. **Start the PHP 8+ development server**:
   ```powershell
   php -S 127.0.0.1:8000 -t "d:\Bank Management Software"
   ```
4. **Open in browser**: `http://127.0.0.1:8000/index.html`

> On first load, `config/database.php` automatically runs any needed schema upgrades and provisions virtual debit cards, UPI IDs, a sample FD, a pending loan application, and an open support ticket.

---

## 12. Cloud Deployment (Render + Docker)

This repository includes an **all-in-one Docker image** (`php:8.2-apache` + tuned `mariadb-server`):

1. On **Render Dashboard**, choose **New → Web Service** (or **New → Blueprint**).
2. Connect **`shreedharmm207/Online-Banking-Application`**, branch **`main`**.
3. Settings:
   - **Root Directory**: *(leave blank)*
   - **Language / Runtime**: **`Docker`**
   - **Dockerfile Path**: **`./Dockerfile`**
   - **Health Check Path**: **`/health.php`**
   - **Instance Type**: `Free` (demo) or `Starter` (always-on)
4. **Database Mode**:
   - **Bundled MariaDB (Default — zero extra setup)**: Leave `DB_HOST=127.0.0.1` (default in `render.yaml`). On startup, `docker-entrypoint.sh` starts MariaDB, creates `sdbank`, imports `database.sql`, and runs the PHP schema bootstrap automatically. *(Note: On Render's Free tier, container disk is ephemeral and resets on restart/redeploy.)*
   - **External Persistent MySQL (Production)**: Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (and `DB_SSL=true` for TLS hosts such as TiDB Cloud Serverless or Aiven for MySQL). Bundled MariaDB is automatically skipped.

---

## 13. Seeded Demo Credentials

| Portal | Role | Name | Email | Password |
|---|---|---|---|---|
| **Customer** | Customer | Sarah Jenkins | `sarah.jenkins@example.com` | `Password@123` |
| **Customer** | Customer | Michael Ross | `michael.ross@example.com` | `Password@123` |
| **Customer** | Customer | Elena Rostova | `elena.rostova@example.com` | `Password@123` |
| **Staff** | Banking Employee | David Chen | `employee@webank.com` | `Password@123` |
| **Staff** | Branch Manager | Eleanor Hughes | `manager@webank.com` | `Password@123` |
| **Staff** | System Admin | Alexander Vance | `admin@webank.com` | `Password@123` |

- **Default Debit Card PIN** (for seeded/auto-issued virtual cards): **`1234`** (resettable in **Debit Cards**).
- **Sample Internal UPI Handles**: `sarah.jenkins@webank`, `michael.ross@webank`, `elena.rostova@webank`.

---

## 14. Testing & Verification Checklist

The following workflows have been implemented and smoke-tested:

- [x] Customer & Staff login, role isolation, lockout tracking, and welcome greetings (`Welcome, Customer` / `Welcome, Manager`).
- [x] Customer registration, logout, and forgot/reset password flow.
- [x] Account portfolio summary, masked account toggle, IFSC/UPI copy, custom daily limits, and customer debit lock.
- [x] Deposits, withdrawals, 7-step transfers, insufficient balance rejection, and duplicate/idempotency prevention.
- [x] Online payment gateway orders, NetBanking/UPI/Debit Card checkout, card-control enforcement, decline simulation, and receipts.
- [x] Receive QR code generation (PNG download) and internal/external UPI lookup & payment.
- [x] Fixed deposit booking, quarterly compounding calculator, auto-renew toggle, and premature closure payout.
- [x] Loan application submission, EMI calculator, Manager approve & disburse workflow, and customer EMI repayment.
- [x] Debit card freeze/unfreeze, online/international/contactless toggles, password-verified CVV/number reveal, PIN reset, block, and reissue.
- [x] Expense analytics aggregations, charts, rule-based insights, and inline recategorization.
- [x] Rule-based Banking Assistant live DB queries and Customer ↔ Staff support ticket threads.
- [x] Printable bank statements, audit logs, light/dark mode toggle, mobile bottom navigation, and PWA manifest/service worker validation.

---

## 15. Limitations & Future Enhancements

- **Simulated External Rails**: Payment gateway, external UPI banks, card network settlement, and SMS/email OTP delivery are simulated against the real local MySQL ledger (no live third-party API keys or real money).
- **Native APK Compilation**: The `mobile-app/` Capacitor Android scaffold is ready; compiling a signed `.apk`/`.aab` requires installing Android Studio & the Android SDK.
- **Planned Enhancements**: Live Razorpay/Stripe sandbox integration, SMTP email OTP/reset delivery, two-factor authentication (TOTP), standing instructions/scheduled transfers, and multi-currency forex wallets.

---

© 2026 WEBANK Ltd. All rights reserved.
