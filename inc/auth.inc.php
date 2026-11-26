<?php
/**
 * Blogzilla — аутентификация (password_hash/verify) и CSRF-защита.
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

function bz_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        @session_start();
    }
}

function bz_csrf_token(): string
{
    bz_session_start();
    if (empty($_SESSION['bz_csrf'])) {
        $_SESSION['bz_csrf'] = bin2hex(random_bytes(24));
    }
    return (string) $_SESSION['bz_csrf'];
}

function bz_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . bz_e(bz_csrf_token()) . '">';
}

function bz_csrf_verify(?string $token = null): bool
{
    bz_session_start();
    $provided = $token ?? (string) ($_POST['csrf_token'] ?? '');
    $expected = (string) ($_SESSION['bz_csrf'] ?? '');
    return $provided !== '' && $expected !== '' && hash_equals($expected, $provided);
}

function bz_current_user(): ?array
{
    bz_session_start();
    if (empty($_SESSION['bz_user_id'])) {
        return null;
    }
    global $sql;
    $rows = $sql->select([
        'table' => 'users',
        'where' => ['id' => (int) $_SESSION['bz_user_id'], 'deleted' => 0],
        'limit' => [1],
    ]);
    return $rows[0] ?? null;
}

function bz_is_logged_in(): bool
{
    return bz_current_user() !== null;
}

function bz_attempt_login(string $username, string $password): bool
{
    global $sql;
    bz_session_start();
    $rows = $sql->select([
        'table' => 'users',
        'where' => ['username' => trim($username), 'deleted' => 0],
        'limit' => [1],
    ]);
    if (empty($rows)) {
        return false;
    }
    $user = $rows[0];
    $storedHash = (string) ($user['password'] ?? '');

    $ok = false;
    if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
        $ok = password_verify($password, $storedHash);
    } elseif ($storedHash !== '' && hash_equals($storedHash, md5($password))) {
        // Плавная миграция legacy MD5-хэша в современный password_hash()
        $ok = true;
        $sql->update([
            'table'  => 'users',
            'where'  => ['id' => (int) $user['id']],
            'values' => ['password' => password_hash($password, PASSWORD_DEFAULT)],
        ]);
    }

    if (!$ok) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['bz_user_id'] = (int) $user['id'];
    $sql->update([
        'table'  => 'users',
        'where'  => ['id' => (int) $user['id']],
        'values' => ['last_visit' => time()],
    ]);
    return true;
}

function bz_logout(): void
{
    bz_session_start();
    $_SESSION = [];
    session_destroy();
}
