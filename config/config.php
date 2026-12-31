<?php
// WEBANK Configuration
declare(strict_types=1);

// Configure secure local session storage
$sessionDir = realpath(__DIR__ . '/../sessions') ?: (__DIR__ . '/../sessions');
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0777, true);
}
@session_save_path($sessionDir);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Application Constants
define('APP_NAME', 'WEBANK');
define('APP_VERSION', '3.0.0');
define('APP_ENV', 'production');

// Banking Regulatory & Institutional Details (Indian Commercial Banking Standard)
define('BANK_FULL_NAME', 'WEBANK Ltd.');
define('BANK_IFSC', 'WEBK0001042');
define('BANK_MICR', '400240002');
define('BANK_BRANCH', 'Nariman Point, Mumbai - 400021');
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');

// Base URLs (supports HTTPS reverse proxies & tunnels)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8000';
define('BASE_URL', $protocol . $host);

// Database Credentials (reads Render/cloud environment variables, falls back to local XAMPP defaults)
define('DB_HOST', getenv('DB_HOST') !== false && getenv('DB_HOST') !== '' ? getenv('DB_HOST') : '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') !== false && getenv('DB_PORT') !== '' ? (int)getenv('DB_PORT') : 3306);
define('DB_NAME', getenv('DB_NAME') !== false && getenv('DB_NAME') !== '' ? getenv('DB_NAME') : 'sdbank');
define('DB_USER', getenv('DB_USER') !== false && getenv('DB_USER') !== '' ? getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_SSL', in_array(strtolower((string)(getenv('DB_SSL') ?: 'false')), ['1', 'true', 'yes', 'on'], true));
define('DB_SSL_CA', getenv('DB_SSL_CA') !== false ? getenv('DB_SSL_CA') : '');

// Financial Rules & Limits (in INR ₹)
define('DAILY_TRANSFER_LIMIT', 1000000.00);    // ₹10,00,000.00 Daily Limit
define('SINGLE_TRANSFER_MIN', 10.00);          // ₹10.00 Minimum Transfer
define('SINGLE_TRANSFER_MAX', 500000.00);      // ₹5,00,000.00 Single IMPS/NEFT Limit
define('SUSPICIOUS_TXN_THRESHOLD', 200000.00); // ₹2,00,000.00 Surveillance Alert Threshold

// Security Settings
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION_MINUTES', 15);
define('PASSWORD_RESET_EXPIRY_MINUTES', 15);

// Currency formatting helper using standard Indian numbering system
function formatINR(float $amount, bool $includeSymbol = true): string {
    $isNegative = $amount < 0;
    $amount = abs($amount);
    
    $decimal = sprintf('%0.2f', $amount);
    $parts = explode('.', $decimal);
    $intPart = $parts[0];
    $decPart = $parts[1] ?? '00';
    
    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $otherNumbers = substr($intPart, 0, -3);
        $otherNumbers = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $otherNumbers);
        $formatted = $otherNumbers . ',' . $lastThree . '.' . $decPart;
    } else {
        $formatted = $intPart . '.' . $decPart;
    }

    $res = ($isNegative ? '-' : '') . $formatted;
    return $includeSymbol ? (CURRENCY_SYMBOL . ' ' . $res) : $res;
}

// JSON response helper
function jsonResponse(bool $success, string $message = '', array $data = [], int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('c')
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// User input sanitization helper
function sanitizeString(?string $str): string {
    if ($str === null) return '';
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}
