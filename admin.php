<?php
/**
 * Blogzilla — панель управления (PHP 8.x, UTF-8, CSRF).
 * Модульная структура inc/mod/*.mdu в традициях Strawberry 1.1.3 (GPLv2).
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
require_once includes_directory . '/show.news.php';

header('Content-Type: text/html; charset=UTF-8');
bz_session_start();

$mod = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($_GET['mod'] ?? 'main')) ?: 'main';
$loginError = '';

if ($mod === 'logout') {
    bz_logout();
    bz_redirect(bz_url('admin.php'));
}

// Обработка входа (включая 2-шаговый 2FA TOTP)
if (!bz_is_logged_in()) {
    if (isset($_GET['cancel_2fa'])) {
        unset($_SESSION['bz_2fa_pending']);
        bz_redirect(bz_url('admin.php'));
    }

    $hasUsers = $sql->table_count('users') > 0;
    $pending2faUser = bz_2fa_pending_user();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!bz_csrf_verify()) {
            $loginError = 'Ошибка CSRF. Обновите страницу.';
        } elseif (($_POST['action'] ?? '') === 'verify_2fa') {
            $code = trim((string) ($_POST['totp_code'] ?? ''));
            $res2fa = bz_complete_2fa_login($code);
            if ($res2fa['ok']) {
                bz_redirect(bz_url('admin.php'));
            }
            $loginError = $res2fa['error'];
            $pending2faUser = bz_2fa_pending_user();
        } elseif (!$hasUsers && ($_POST['action'] ?? '') === 'setup_admin') {
            $u = trim((string) ($_POST['username'] ?? 'admin'));
            $p = (string) ($_POST['password'] ?? '');
            if ($u === '' || mb_strlen($p) < 6) {
                $loginError = 'Укажите логин и пароль (не менее 6 символов).';
            } else {
                $sql->insert([
                    'table'  => 'users',
                    'values' => [
                        'date'      => time(),
                        'usergroup' => 1,
                        'username'  => $u,
                        'password'  => password_hash($p, PASSWORD_DEFAULT),
                        'name'      => $u,
                    ],
                ]);
                bz_attempt_login($u, $p);
                bz_redirect(bz_url('admin.php'));
            }
        } else {
            $u = trim((string) ($_POST['username'] ?? ''));
            $p = (string) ($_POST['password'] ?? '');
            $status = bz_attempt_login($u, $p);
            if ($status === 'ok') {
                bz_redirect(bz_url('admin.php'));
            } elseif ($status === '2fa') {
                $pending2faUser = bz_2fa_pending_user();
            } else {
                $loginError = 'Неверный логин или пароль.';
            }
        }
    }
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход — <?php echo bz_e(BLOGZILLA_NAME); ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f2f4f7; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,.08); width: 100%; max-width: 380px; }
        h1 { margin: 0 0 1rem; font-size: 1.4rem; }
        label { display: block; margin-bottom: .75rem; font-size: .9rem; }
        input[type=text], input[type=password] { width: 100%; box-sizing: border-box; padding: .55rem .7rem; margin-top: .25rem; border: 1px solid #cbd5e1; border-radius: 5px; }
        button { width: 100%; padding: .65rem; background: #2563eb; color: #fff; border: 0; border-radius: 5px; font-weight: 600; cursor: pointer; }
        .err { background: #fee2e2; color: #991b1b; padding: .6rem .8rem; border-radius: 5px; margin-bottom: 1rem; font-size: .9rem; }
        .hint { font-size: .84rem; color: #475569; margin: 0 0 1rem; line-height: 1.45; }
        .foot { margin-top: 1rem; font-size: .8rem; color: #64748b; text-align: center; }
    </style>
</head>
<body>
<div class="box">
    <?php if ($pending2faUser !== null): ?>
        <h1>Подтверждение 2FA</h1>
        <p class="hint">Введите 6-значный код из приложения-аутентификатора или одноразовый recovery-код (<code>XXXX-XXXX</code>) для <strong><?php echo bz_e($pending2faUser['username'] ?? ''); ?></strong>.</p>
        <?php if ($loginError !== ''): ?><div class="err"><?php echo bz_e($loginError); ?></div><?php endif; ?>
        <form method="post">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="verify_2fa">
            <label>Код 2FA / Recovery-код<input type="text" name="totp_code" required autofocus autocomplete="one-time-code" placeholder="123456 или XXXX-XXXX"></label>
            <button type="submit">Подтвердить вход</button>
        </form>
        <div class="foot"><a href="admin.php?cancel_2fa=1">&larr; Вернуться к вводу пароля</a></div>
    <?php else: ?>
        <h1><?php echo $hasUsers ? 'Вход в Blogzilla' : 'Первичная настройка'; ?></h1>
        <?php if ($loginError !== ''): ?><div class="err"><?php echo bz_e($loginError); ?></div><?php endif; ?>
        <form method="post">
            <?php echo bz_csrf_field(); ?>
            <?php if (!$hasUsers): ?><input type="hidden" name="action" value="setup_admin"><?php endif; ?>
            <label>Логин<input type="text" name="username" required autofocus value="<?php echo $hasUsers ? '' : 'admin'; ?>"></label>
            <label>Пароль<input type="password" name="password" required></label>
            <button type="submit"><?php echo $hasUsers ? 'Войти' : 'Создать администратора'; ?></button>
        </form>
        <div class="foot"><a href="<?php echo bz_e(bz_url('index.php')); ?>">&larr; На сайт</a></div>
    <?php endif; ?>
</div>
</body>
</html>
    <?php
    exit;
}

$currentUser = bz_current_user();
$allowedMods = ['main', 'addnews', 'editnews', 'categories', 'comments', 'themes', 'syscon', 'users'];
if (!in_array($mod, $allowedMods, true)) {
    $mod = 'main';
}

$flashSuccess = '';
$flashError = '';

ob_start();
require modules_directory . '/' . $mod . '.mdu';
$moduleOutput = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админка — <?php echo bz_e(bz_config('site_title', 'Blogzilla')); ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; background: #f4f6f9; color: #1e293b; }
        .topbar { background: #1e293b; color: #fff; padding: .75rem 1.5rem; display: flex; align-items: center; justify-content: space-between; }
        .topbar a { color: #cbd5e1; text-decoration: none; margin-left: 1rem; font-size: .9rem; }
        .topbar a:hover { color: #fff; }
        .wrap { display: flex; min-height: calc(100vh - 48px); }
        .nav { width: 210px; background: #fff; border-right: 1px solid #e2e8f0; padding: 1rem 0; flex-shrink: 0; }
        .nav a { display: block; padding: .55rem 1.25rem; color: #334155; text-decoration: none; font-size: .92rem; }
        .nav a:hover, .nav a.active { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
        .main { flex: 1; padding: 1.5rem 2rem; max-width: 1100px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; }
        .stat .num { font-size: 1.8rem; font-weight: 700; color: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: .6rem .75rem; text-align: left; font-size: .9rem; vertical-align: top; }
        th { background: #f8fafc; font-weight: 600; }
        label { display: block; margin-bottom: .8rem; font-size: .9rem; font-weight: 500; }
        input[type=text], input[type=url], input[type=number], input[type=password], input[type=datetime-local], select, textarea {
            width: 100%; box-sizing: border-box; padding: .5rem .65rem; margin-top: .25rem; border: 1px solid #cbd5e1; border-radius: 5px; font-family: inherit; font-size: .92rem;
        }
        textarea { min-height: 110px; }
        .row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .btn { display: inline-block; padding: .5rem .95rem; background: #2563eb; color: #fff; border: 0; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: .88rem; }
        .btn-sec { background: #64748b; }
        .btn-danger { background: #dc2626; }
        .btn-sm { padding: .3rem .6rem; font-size: .8rem; }
        .alert { padding: .7rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: .9rem; }
        .alert-ok { background: #dcfce7; color: #166534; }
        .alert-err { background: #fee2e2; color: #991b1b; }
        .badge { display: inline-block; padding: .15rem .45rem; border-radius: 4px; font-size: .78rem; background: #e2e8f0; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-hidden { background: #fee2e2; color: #991b1b; }
        .badge-edited { background: #dbeafe; color: #1e40af; }
    </style>
</head>
<body>
<div class="topbar">
    <div><strong><?php echo bz_e(BLOGZILLA_NAME); ?></strong> <small>v<?php echo bz_e(BLOGZILLA_VERSION); ?></small></div>
    <div>
        <span><?php echo bz_e($currentUser['username'] ?? 'admin'); ?></span>
        <a href="<?php echo bz_e(bz_url('index.php')); ?>" target="_blank">Открыть сайт &nearr;</a>
        <a href="admin.php?mod=logout">Выйти</a>
    </div>
</div>
<div class="wrap">
    <nav class="nav">
        <a href="admin.php?mod=main" class="<?php echo $mod === 'main' ? 'active' : ''; ?>">Дашборд</a>
        <a href="admin.php?mod=addnews" class="<?php echo $mod === 'addnews' ? 'active' : ''; ?>">+ Добавить запись</a>
        <a href="admin.php?mod=editnews" class="<?php echo $mod === 'editnews' ? 'active' : ''; ?>">Записи и модерация</a>
        <a href="admin.php?mod=categories" class="<?php echo $mod === 'categories' ? 'active' : ''; ?>">Категории</a>
        <a href="admin.php?mod=comments" class="<?php echo $mod === 'comments' ? 'active' : ''; ?>">Комментарии</a>
        <a href="admin.php?mod=themes" class="<?php echo $mod === 'themes' ? 'active' : ''; ?>">Темы оформления</a>
        <a href="admin.php?mod=syscon" class="<?php echo $mod === 'syscon' ? 'active' : ''; ?>">Настройки</a>
        <a href="admin.php?mod=users" class="<?php echo $mod === 'users' ? 'active' : ''; ?>">Пользователи</a>
    </nav>
    <main class="main">
        <?php if ($flashSuccess !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashSuccess); ?></div><?php endif; ?>
        <?php if ($flashError !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashError); ?></div><?php endif; ?>
        <?php echo $moduleOutput; ?>
    </main>
</div>
</body>
</html>
