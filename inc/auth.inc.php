<?php
/**
 * Foxberry — аутентификация (password_hash/verify) и CSRF-защита.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && !headers_sent()) {
        @ini_set('session.use_strict_mode', '1');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        session_set_cookie_params([
            'httponly' => true,
            'secure'   => $isHttps,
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

// ------------------------------------------------------------------
// RBAC: Роли и проверка прав доступа
// ------------------------------------------------------------------

function bz_role_label(int $role): string
{
    return match ($role) {
        BZ_ROLE_CREATOR => bz_t('role.creator'),
        BZ_ROLE_ADMIN   => bz_t('role.admin'),
        BZ_ROLE_EDITOR  => bz_t('role.editor'),
        BZ_ROLE_AUTHOR  => bz_t('role.author'),
        default         => bz_t('role.guest'),
    };
}

/**
 * Список ролей, доступных для назначения новым/обычным пользователям (без Создателя!).
 *
 * @return array<int, string>
 */
function bz_assignable_roles(): array
{
    return [
        BZ_ROLE_ADMIN  => bz_t('role.admin'),
        BZ_ROLE_EDITOR => bz_t('role.editor'),
        BZ_ROLE_AUTHOR => bz_t('role.author'),
    ];
}

function bz_user_role(?array $user = null): int
{
    $u = $user ?? bz_current_user();
    if ($u === null) {
        return 0;
    }
    return (int) ($u['usergroup'] ?? BZ_ROLE_AUTHOR);
}

function bz_user_display_name(?array $user = null): string
{
    $u = $user ?? bz_current_user();
    if ($u === null) {
        return bz_t('role.guest');
    }
    $name = trim((string) ($u['name'] ?? ''));
    return $name !== '' ? $name : (string) ($u['username'] ?? 'user');
}

function bz_is_post_owner(array $post, array $user): bool
{
    $uid = (int) ($user['id'] ?? 0);
    $postAuthorId = (int) ($post['author_id'] ?? 0);
    if ($postAuthorId > 0 && $uid > 0) {
        return $postAuthorId === $uid;
    }
    // Фолбэк для старых/импортированных постов без author_id (сравниваем только с неизменяемым username)
    $postAuthor = mb_strtolower(trim((string) ($post['author'] ?? '')), 'UTF-8');
    if ($postAuthor === '') {
        return false;
    }
    $uname = mb_strtolower(trim((string) ($user['username'] ?? '')), 'UTF-8');
    return ($uname !== '' && $postAuthor === $uname);
}

/**
 * Единая проверка прав доступа (RBAC).
 *
 * Поддерживаемые capabilities:
 *   view_dashboard, create_post, edit_post, delete_post,
 *   manage_categories, manage_comments, manage_themes, manage_settings,
 *   manage_users, modify_user, view_profile, view_audit.
 */
function bz_can(string $capability, ?array $resource = null, ?array $user = null): bool
{
    $u = $user ?? bz_current_user();
    if ($u === null) {
        return false;
    }
    $role = bz_user_role($u);

    return match ($capability) {
        'view_dashboard',
        'create_post',
        'view_profile' => in_array($role, [BZ_ROLE_CREATOR, BZ_ROLE_ADMIN, BZ_ROLE_EDITOR, BZ_ROLE_AUTHOR], true),

        'edit_post' => match ($role) {
            BZ_ROLE_CREATOR, BZ_ROLE_ADMIN, BZ_ROLE_EDITOR => true,
            BZ_ROLE_AUTHOR => $resource === null ? true : bz_is_post_owner($resource, $u),
            default => false,
        },

        'delete_post' => match ($role) {
            BZ_ROLE_CREATOR, BZ_ROLE_ADMIN => true,
            BZ_ROLE_EDITOR, BZ_ROLE_AUTHOR => $resource !== null && bz_is_post_owner($resource, $u),
            default => false,
        },

        'manage_categories',
        'manage_pages',
        'manage_comments',
        'manage_themes',
        'manage_plugins',
        'manage_settings',
        'manage_users',
        'manage_backups',
        'manage_updates',
        'view_audit' => in_array($role, [BZ_ROLE_CREATOR, BZ_ROLE_ADMIN], true),

        'modify_user' => (function () use ($role, $resource): bool {
            if (!in_array($role, [BZ_ROLE_CREATOR, BZ_ROLE_ADMIN], true)) {
                return false;
            }
            if ($resource === null) {
                return false;
            }
            // Жёсткая защита: Создателя нельзя удалить, заблокировать или разжаловать никому!
            if ((int) ($resource['usergroup'] ?? 0) === BZ_ROLE_CREATOR) {
                return false;
            }
            return true;
        })(),

        default => false,
    };
}

// ------------------------------------------------------------------
// Журнал аудита действий (Audit Log, автоограничение до 2 000 записей)
// ------------------------------------------------------------------

function bz_audit_log(string $action, string $details = '', ?array $actor = null): void
{
    global $sql;
    if (!isset($sql) || !$sql->table_exists('audit_log')) {
        return;
    }

    $u = $actor ?? bz_current_user();
    $ip = PHP_SAPI === 'cli' ? 'cli' : (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    $newId = $sql->insert([
        'table'  => 'audit_log',
        'values' => [
            'date'     => time(),
            'user_id'  => (int) ($u['id'] ?? 0),
            'username' => (string) ($u['username'] ?? ($u['name'] ?? 'guest')),
            'role'     => (int) ($u['usergroup'] ?? 0),
            'action'   => trim($action),
            'details'  => mb_substr(trim($details), 0, 500, 'UTF-8'),
            'ip'       => $ip,
        ],
    ]);

    // Автоограничение до последних 2 000 записей
    if (is_int($newId) && $newId > 2000 && $sql->table_count('audit_log') > 2000) {
        $cutoff = $newId - 2000;
        $sql->delete([
            'table' => 'audit_log',
            'where' => ['id <= ' . $cutoff],
        ]);
    }
}

function bz_finalize_user_session(int $userId): void
{
    global $sql;
    bz_session_start();
    session_regenerate_id(true);
    $_SESSION['bz_user_id'] = $userId;
    unset($_SESSION['bz_2fa_pending']);
    $sql->update([
        'table'  => 'users',
        'where'  => ['id' => $userId],
        'values' => ['last_visit' => time()],
    ]);
}

function bz_verify_user_password(array $user, string $password): bool
{
    global $sql;
    $storedHash = (string) ($user['password'] ?? '');
    if (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2')) {
        return password_verify($password, $storedHash);
    }
    if ($storedHash !== '' && hash_equals($storedHash, md5($password))) {
        $sql->update([
            'table'  => 'users',
            'where'  => ['id' => (int) $user['id']],
            'values' => ['password' => password_hash($password, PASSWORD_DEFAULT)],
        ]);
        return true;
    }
    return false;
}

function bz_rate_limit_path(string $bucket): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    return rtrim(cache_directory, '/\\') . '/rl_' . sha1($bucket . '|' . $ip) . '.json';
}

function bz_rate_limit_blocked(string $bucket, int $maxFails = 5, int $windowSec = 300): bool
{
    $path = bz_rate_limit_path($bucket);
    if (!is_file($path)) {
        return false;
    }
    $raw = @file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return false;
    }
    $now = time();
    $fails = array_values(array_filter((array) ($data['ts'] ?? []), static fn($t): bool => is_int($t) && ($now - $t) < $windowSec));
    return count($fails) >= $maxFails;
}

function bz_rate_limit_hit(string $bucket, int $windowSec = 300): void
{
    if (!is_dir(cache_directory)) {
        @mkdir(cache_directory, BZ_CHMOD_DIR, true);
    }
    $path = bz_rate_limit_path($bucket);
    $now = time();
    $fails = [];
    if (is_file($path)) {
        $raw = @file_get_contents($path);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($data)) {
            $fails = array_values(array_filter((array) ($data['ts'] ?? []), static fn($t): bool => is_int($t) && ($now - $t) < $windowSec));
        }
    }
    $fails[] = $now;
    @file_put_contents($path, json_encode(['ts' => $fails]), LOCK_EX);
}

function bz_rate_limit_clear(string $bucket): void
{
    $path = bz_rate_limit_path($bucket);
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Шаг 1 входа в админку.
 * Возвращает: 'ok' | '2fa' | 'fail'.
 */
function bz_attempt_login(string $username, string $password): string
{
    global $sql;
    bz_session_start();
    $cleanUser = mb_substr(trim($username), 0, 60, 'UTF-8');
    $bucket = 'login:' . strtolower($cleanUser);
    if (bz_rate_limit_blocked($bucket, 5, 300)) {
        usleep(350000);
        return 'fail';
    }
    $rows = $sql->select([
        'table' => 'users',
        'where' => ['username' => $cleanUser, 'deleted' => 0],
        'limit' => [1],
    ]);
    if (empty($rows)) {
        bz_rate_limit_hit($bucket, 300);
        usleep(250000);
        bz_audit_log('login_failed', 'Неизвестный логин: ' . $cleanUser, ['id' => 0, 'username' => $cleanUser, 'usergroup' => 0]);
        return 'fail';
    }
    $user = $rows[0];
    if (!bz_verify_user_password($user, $password)) {
        bz_rate_limit_hit($bucket, 300);
        usleep(250000);
        bz_audit_log('login_failed', 'Неверный пароль', $user);
        return 'fail';
    }
    bz_rate_limit_clear($bucket);

    if (!empty($user['totp_enabled']) && trim((string) ($user['totp_secret'] ?? '')) !== '') {
        session_regenerate_id(true);
        $_SESSION['bz_2fa_pending'] = [
            'user_id' => (int) $user['id'],
            'ts'      => time(),
            'fails'   => 0,
        ];
        return '2fa';
    }

    bz_finalize_user_session((int) $user['id']);
    bz_audit_log('login', 'Вход в панель управления', $user);
    return 'ok';
}

/**
 * Возвращает пользователя, ожидающего ввод 2FA (TTL 5 минут), либо null.
 */
function bz_2fa_pending_user(): ?array
{
    global $sql;
    bz_session_start();
    $pending = $_SESSION['bz_2fa_pending'] ?? null;
    if (!is_array($pending) || empty($pending['user_id'])) {
        return null;
    }
    if (time() - (int) ($pending['ts'] ?? 0) > 300) {
        unset($_SESSION['bz_2fa_pending']);
        return null;
    }
    $rows = $sql->select([
        'table' => 'users',
        'where' => ['id' => (int) $pending['user_id'], 'deleted' => 0],
        'limit' => [1],
    ]);
    return $rows[0] ?? null;
}

/**
 * Шаг 2 входа: проверка 6-значного TOTP кода или одноразового recovery-кода.
 *
 * @return array{ok: bool, error: string}
 */
function bz_complete_2fa_login(string $code): array
{
    global $sql;
    bz_session_start();
    $user = bz_2fa_pending_user();
    if ($user === null) {
        return ['ok' => false, 'error' => bz_t('auth.2fa_expired')];
    }

    usleep(300000);
    $uid = (int) $user['id'];
    $rlBucket = '2fa:' . $uid;
    if (bz_rate_limit_blocked($rlBucket, 5, 300)) {
        unset($_SESSION['bz_2fa_pending']);
        return ['ok' => false, 'error' => bz_t('auth.2fa_rate_limited')];
    }
    $secret = (string) ($user['totp_secret'] ?? '');
    $lastStep = (int) ($user['totp_last_step'] ?? 0);

    // 1. Проверка 6-значного TOTP
    $matchedStep = bz_totp_verify($secret, $code, $lastStep);
    if ($matchedStep !== null) {
        bz_rate_limit_clear($rlBucket);
        $sql->update([
            'table'  => 'users',
            'where'  => ['id' => $uid],
            'values' => ['totp_last_step' => $matchedStep],
        ]);
        bz_finalize_user_session($uid);
        bz_audit_log('login_2fa_ok', 'Успешный вход с 2FA (TOTP)', $user);
        return ['ok' => true, 'error' => ''];
    }

    // 2. Проверка одноразового recovery-кода XXXX-XXXX
    $hashes = is_array($user['totp_recovery_hashes'] ?? null) ? $user['totp_recovery_hashes'] : [];
    $remaining = bz_totp_consume_recovery_code($code, $hashes);
    if ($remaining !== null) {
        bz_rate_limit_clear($rlBucket);
        $sql->update([
            'table'  => 'users',
            'where'  => ['id' => $uid],
            'values' => ['totp_recovery_hashes' => $remaining],
        ]);
        bz_finalize_user_session($uid);
        bz_audit_log('login_2fa_ok', 'Успешный вход по одноразовому recovery-коду (осталось: ' . count($remaining) . ')', $user);
        return ['ok' => true, 'error' => ''];
    }

    // Лимит неудачных попыток (серверный + сессионный)
    bz_rate_limit_hit($rlBucket, 300);
    bz_audit_log('login_failed', 'Неверный код 2FA', $user);
    $fails = (int) ($_SESSION['bz_2fa_pending']['fails'] ?? 0) + 1;
    $_SESSION['bz_2fa_pending']['fails'] = $fails;
    if ($fails >= 5) {
        unset($_SESSION['bz_2fa_pending']);
        return ['ok' => false, 'error' => bz_t('auth.2fa_too_many')];
    }

    return ['ok' => false, 'error' => bz_t('auth.2fa_invalid')];
}

function bz_logout(): void
{
    $u = bz_current_user();
    if ($u !== null) {
        bz_audit_log('logout', 'Выход из панели управления', $u);
    }
    bz_session_start();
    $_SESSION = [];
    session_destroy();
}

/**
 * Проверяет, активен ли запрет индексации (явно или при включённом замке на сайт).
 */
function bz_is_noindex_active(): bool
{
    return (bool) bz_config('noindex_enabled', false)
        || (bool) bz_config('site_lock_enabled', false);
}

/**
 * Отправляет HTTP-заголовок X-Robots-Tag при активном noindex / site_lock.
 */
function bz_send_noindex_header(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    if (bz_is_noindex_active()) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
}

/**
 * Единый гейт приватного режима («Замок на сайт / техработы»).
 * Вызывается в начале всех публичных точек входа: index.php, show_news.php,
 * show_search.php, print.php, rss.php.
 *
 * @param bool $isFeed true для RSS / JSON-фидов — возвращает 403 Forbidden без HTML.
 */
function bz_enforce_site_lock(bool $isFeed = false): void
{
    bz_send_noindex_header();

    if (PHP_SAPI === 'cli' || !bz_config('site_lock_enabled', false)) {
        return;
    }

    bz_session_start();

    // Выход из гостевого доступа по ?bz_lock_logout=1
    if (isset($_GET['bz_lock_logout'])) {
        unset($_SESSION['bz_site_unlocked'], $_SESSION['bz_site_unlock_fp']);
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? bz_url('index.php'));
        $cleanUri = preg_replace('/([?&])bz_lock_logout=[^&]*(&?)/', '$1', $uri);
        $cleanUri = rtrim((string) $cleanUri, '?&');
        // Защита от protocol-relative open redirect (//evil.example/)
        if ($cleanUri === '' || str_starts_with($cleanUri, '//') || !str_starts_with($cleanUri, '/') || str_contains($cleanUri, '\\')) {
            $cleanUri = bz_url('index.php');
        }
        bz_redirect($cleanUri);
    }

    // Авторизованные пользователи админки проходят без ввода гостевого пароля
    if (bz_current_user() !== null) {
        return;
    }

    $storedHash = (string) bz_config('site_lock_password_hash', '');
    $expectedFp = $storedHash !== '' ? hash('sha256', $storedHash) : '';

    // Проверяем активную гостевую сессию (и что пароль не был сменён админом)
    if (
        !empty($_SESSION['bz_site_unlocked'])
        && $expectedFp !== ''
        && hash_equals($expectedFp, (string) ($_SESSION['bz_site_unlock_fp'] ?? ''))
    ) {
        return;
    }

    // Для RSS / JSON-фидов не показываем HTML-форму — сразу 403 Forbidden
    if ($isFeed) {
        http_response_code(403);
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        exit;
    }

    $error = '';
    $now = time();
    $lockUntil = (int) ($_SESSION['bz_lock_until'] ?? 0);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'site_unlock') {
        if (!bz_csrf_verify()) {
            $error = bz_t('error.csrf');
        } elseif ($lockUntil > $now) {
            $wait = $lockUntil - $now;
            $error = bz_t('lock.too_many_wait', ['seconds' => $wait]);
        } elseif ($storedHash === '') {
            $error = bz_t('lock.no_guest_password');
        } else {
            // Задержка для защиты от перебора
            usleep(350000);
            $inputPass = (string) ($_POST['site_password'] ?? '');
            if ($inputPass !== '' && password_verify($inputPass, $storedHash)) {
                session_regenerate_id(true);
                $_SESSION['bz_site_unlocked'] = true;
                $_SESSION['bz_site_unlock_fp'] = $expectedFp;
                unset($_SESSION['bz_lock_fails'], $_SESSION['bz_lock_until']);

                $target = (string) ($_SERVER['REQUEST_URI'] ?? '');
                if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//') || str_contains($target, '\\')) {
                    $target = bz_url('index.php');
                }
                bz_redirect($target);
            } else {
                $fails = (int) ($_SESSION['bz_lock_fails'] ?? 0) + 1;
                $_SESSION['bz_lock_fails'] = $fails;
                if ($fails >= 5) {
                    $_SESSION['bz_lock_until'] = $now + 60;
                    $_SESSION['bz_lock_fails'] = 0;
                    $error = bz_t('lock.blocked_60s');
                } else {
                    $error = bz_t('lock.wrong_password');
                }
            }
        }
    }

    $lockTitle = trim((string) bz_config('site_lock_title', '')) ?: bz_t('lock.default_title');
    $lockMessage = trim((string) bz_config('site_lock_message', '')) ?: bz_t('lock.default_message');
    $siteTitle = (string) bz_config('site_title', 'Foxberry');
    $adminUrl = bz_url('admin.php');
    $hasPassword = ($storedHash !== '');
    $localeMeta = bz_locale_meta();

    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    ?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo bz_e($lockTitle . ' — ' . $siteTitle); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #0f172a;
        }
        .lock-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 12px;
            padding: 2rem 1.85rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
            text-align: center;
        }
        .lock-icon {
            width: 52px;
            height: 52px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .lock-site {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        h1 {
            margin: 0 0 0.65rem;
            font-size: 1.4rem;
            line-height: 1.3;
        }
        .lock-msg {
            margin: 0 0 1.4rem;
            font-size: 0.95rem;
            line-height: 1.55;
            color: #475569;
        }
        .lock-err {
            background: #fee2e2;
            color: #991b1b;
            border-radius: 6px;
            padding: 0.65rem 0.85rem;
            margin-bottom: 1rem;
            font-size: 0.88rem;
            text-align: left;
        }
        .lock-form { text-align: left; }
        .lock-form input[type="password"] {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.98rem;
            margin-bottom: 0.8rem;
        }
        .lock-form input[type="password"]:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .lock-form button {
            width: 100%;
            padding: 0.7rem 1rem;
            background: #2563eb;
            color: #fff;
            border: 0;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }
        .lock-form button:hover { background: #1d4ed8; }
        .lock-foot {
            margin-top: 1.35rem;
            padding-top: 1rem;
            border-top: 1px solid #f1f5f9;
            font-size: 0.84rem;
            color: #64748b;
        }
        .lock-foot a { color: #2563eb; text-decoration: none; }
        .lock-foot a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="lock-card">
    <div class="lock-icon" aria-hidden="true">&#128274;</div>
    <div class="lock-site"><?php echo bz_e($siteTitle); ?></div>
    <h1><?php echo bz_e($lockTitle); ?></h1>
    <?php if ($lockMessage !== ''): ?>
        <p class="lock-msg"><?php echo nl2br(bz_e($lockMessage)); ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="lock-err"><?php echo bz_e($error); ?></div>
    <?php endif; ?>

    <?php if ($hasPassword): ?>
        <form method="post" class="lock-form">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="site_unlock">
            <input type="password" name="site_password" placeholder="<?php echo bz_e_t('lock.password_placeholder'); ?>" required autofocus>
            <button type="submit"><?php echo bz_e_t('lock.submit'); ?></button>
        </form>
    <?php else: ?>
        <p class="lock-msg" style="margin-bottom:0;font-size:.86rem;color:#64748b"><?php echo bz_e_t('lock.admin_only'); ?></p>
    <?php endif; ?>

    <div class="lock-foot">
        <a href="<?php echo bz_e($adminUrl); ?>"><?php echo bz_e_t('lock.admin_login'); ?> &rarr;</a>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}
