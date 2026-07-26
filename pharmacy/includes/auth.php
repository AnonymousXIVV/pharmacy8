<?php
declare(strict_types=1);

/**
 * GrandRX — session-based auth for pharmacy customers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name('grandrx_sess');
    session_start();
}

function rx_current_user(): ?array {
    if (empty($_SESSION['rx_user_id'])) return null;
    $user = rx_one('SELECT * FROM rx_users WHERE id = ? AND status = ?',
                   [$_SESSION['rx_user_id'], 'active']);
    if (!$user) { rx_logout(); return null; }
    return $user;
}

function rx_require_auth(string $redirect = '/login'): array {
    $user = rx_current_user();
    if (!$user) {
        header('Location: ' . $redirect);
        exit;
    }
    return $user;
}

function rx_redirect_if_auth(string $redirect = '/account'): void {
    if (rx_current_user()) {
        header('Location: ' . $redirect);
        exit;
    }
}

function rx_login_user(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['rx_user_id'] = $userId;
}

function rx_logout(): void {
    $_SESSION = [];
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    session_destroy();
}

function rx_hash_password(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT);
}

function rx_verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}
