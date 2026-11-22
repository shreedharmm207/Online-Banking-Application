<?php
// SDBANK Notifications API Controller
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$user = AuthGuard::requireAuth(true);
$db = Database::getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        $stmt = $db->prepare('
            SELECT id, title, message, type, is_read, link, created_at
            FROM notifications
            WHERE user_id = :uid
            ORDER BY created_at DESC
            LIMIT 25
        ');
        $stmt->execute([':uid' => $user['id']]);
        $notifications = $stmt->fetchAll();

        // Count unread
        $unreadStmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $unreadStmt->execute([':uid' => $user['id']]);
        $unreadCount = (int)$unreadStmt->fetchColumn();

        $formatted = [];
        foreach ($notifications as $n) {
            $formatted[] = [
                'id' => (int)$n['id'],
                'title' => $n['title'],
                'message' => $n['message'],
                'type' => $n['type'],
                'is_read' => (bool)$n['is_read'],
                'link' => $n['link'],
                'time_ago' => date('M d, h:i A', strtotime($n['created_at']))
            ];
        }

        jsonResponse(true, 'Notifications retrieved.', [
            'unread_count' => $unreadCount,
            'notifications' => $formatted
        ]);
        break;

    case 'mark_read':
        CSRF::verifyOrDie();
        $notifId = isset($_POST['id']) ? (int)$_POST['id'] : null;

        if ($notifId !== null && $notifId > 0) {
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
            $stmt->execute([':id' => $notifId, ':uid' => $user['id']]);
        } else {
            // Mark all read
            $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid');
            $stmt->execute([':uid' => $user['id']]);
        }

        jsonResponse(true, 'Notifications marked as read.');
        break;

    default:
        jsonResponse(false, 'Unsupported notification action.', [], 400);
        break;
}
