<?php
// SDBANK Database Connection Singleton & Self-Healing Schema Migrator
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
                $db->exec("ALTER TABLE accounts ADD COLUMN ifsc_code VARCHAR(15) NOT NULL DEFAULT 'SDBK0001042' AFTER interest_rate");
            }
            if (!in_array('branch_name', $existingCols, true)) {
                $db->exec("ALTER TABLE accounts ADD COLUMN branch_name VARCHAR(100) NOT NULL DEFAULT 'Nariman Point, Mumbai' AFTER ifsc_code");
            }

            // Check transactions table columns
            $txColsStmt = $db->query("SHOW COLUMNS FROM transactions");
            $existingTxCols = $txColsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('counterparty_ifsc', $existingTxCols, true)) {
                $db->exec("ALTER TABLE transactions ADD COLUMN counterparty_ifsc VARCHAR(15) DEFAULT 'SDBK0001042' AFTER counterparty_account_number");
            }
            if (!in_array('transfer_channel', $existingTxCols, true)) {
                $db->exec("ALTER TABLE transactions ADD COLUMN transfer_channel VARCHAR(15) DEFAULT 'IMPS' AFTER transaction_type");
            }

            // Check beneficiaries table columns
            $benColsStmt = $db->query("SHOW COLUMNS FROM beneficiaries");
            $existingBenCols = $benColsStmt->fetchAll(PDO::FETCH_COLUMN);

            if (!in_array('ifsc_code', $existingBenCols, true)) {
                $db->exec("ALTER TABLE beneficiaries ADD COLUMN ifsc_code VARCHAR(15) NOT NULL DEFAULT 'SDBK0001042' AFTER account_number");
            }

            // Update currency from USD to INR across existing accounts if needed
            $db->exec("UPDATE accounts SET currency = 'INR' WHERE currency = 'USD'");

        } catch (Exception $e) {
            // Silently continue if tables don't exist yet or already up to date
            error_log('Schema upgrade check: ' . $e->getMessage());
        }
    }
}
