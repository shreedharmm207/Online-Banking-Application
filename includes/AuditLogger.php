<?php
// WEBANK Enterprise Audit Logger
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class AuditLogger {
    public static function log(
        string $action,
        ?int $userId = null,
        ?string $role = null,
        ?string $details = null
    ): void {
        try {
            $db = Database::getConnection();
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
            }
            $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 250);

            if ($userId === null && isset($_SESSION['user_id'])) {
                $userId = (int)$_SESSION['user_id'];
            }
            if ($role === null && isset($_SESSION['user_role'])) {
                $role = (string)$_SESSION['user_role'];
            }

            $stmt = $db->prepare('
                INSERT INTO audit_logs (user_id, action, role, ip_address, user_agent, details, created_at)
                VALUES (:user_id, :action, :role, :ip, :ua, :details, NOW())
            ');
            $stmt->execute([
                ':user_id' => $userId,
                ':action'  => strtoupper($action),
                ':role'    => $role,
                ':ip'      => $ip,
                ':ua'      => $userAgent,
                ':details' => $details
            ]);
        } catch (Exception $e) {
            error_log('AuditLogger Error: ' . $e->getMessage());
        }
    }
}
