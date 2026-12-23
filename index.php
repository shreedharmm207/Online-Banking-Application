<?php
// WEBANK Root Entry Point
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (AuthGuard::isAuthenticated()) {
    $user = AuthGuard::getCurrentUser();
    if ($user) {
        if ($user['role'] === 'user') {
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        } else {
            header('Location: ' . BASE_URL . '/admin/index.php');
            exit;
        }
    }
}

header('Location: ' . BASE_URL . '/login.php');
exit;
