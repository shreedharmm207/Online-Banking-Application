<?php
// SDBANK Authentication Guard & Authorization Service
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class AuthGuard {
    public static function isAuthenticated(): bool {
        return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
    }

    public static function getCurrentUser(): ?array {
        if (!self::isAuthenticated()) {
            return null;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, uuid, role, first_name, last_name, email, phone, status, national_id, address, city, state, postal_code, country FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'active') {
            // Invalidate session if user disabled or removed
            self::logout();
            return null;
        }

        return $user;
    }

    public static function requireAuth(bool $isApi = false): ?array {
        if (!self::isAuthenticated()) {
            if ($isApi) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Your session has expired. Please sign in again to continue.',
                    'code'    => 'UNAUTHORIZED'
                ]);
                exit;
            } else {
                header('Location: ' . BASE_URL . '/login.php');
                exit;
            }
        }

        $user = self::getCurrentUser();
        if (!$user) {
            if ($isApi) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Account is suspended or inactive.']);
                exit;
            } else {
                header('Location: ' . BASE_URL . '/login.php?error=inactive');
                exit;
            }
        }

        return $user;
    }

    public static function requireRole(array $allowedRoles, bool $isApi = false): array {
        $user = self::requireAuth($isApi);
        if (!in_array($user['role'], $allowedRoles, true)) {
            if ($isApi) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Forbidden: You do not possess the necessary clearance for this action.'
                ]);
                exit;
            } else {
                // If customer tried to enter admin, redirect to customer dashboard
                if ($user['role'] === 'user') {
                    header('Location: ' . BASE_URL . '/dashboard.php');
                } else {
                    header('Location: ' . BASE_URL . '/admin/index.php');
                }
                exit;
            }
        }
        return $user;
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }
}
