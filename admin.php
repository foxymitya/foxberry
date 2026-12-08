<?php
/**
 * Foxberry — панель управления (PHP 8.x, UTF-8, CSRF).
 * Модульная структура inc/mod/*.mdu в традициях Strawberry 1.1.3 (GPLv2).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';
require_once includes_directory . '/show.news.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate');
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
            $loginError = bz_t('error.csrf');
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
                $loginError = bz_t('admin.login_setup_err');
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
                $loginError = bz_t('admin.login_invalid');
            }
        }
    }
    $localeMeta = bz_locale_meta();
    ?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo bz_e_t('admin.login_page_title'); ?> — <?php echo bz_e(FOXBERRY_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
</head>
<body class="login-page">
<div class="login-box">
    <div class="login-brand">
        <img class="login-logo" src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
        <div class="login-brand-name">
            <?php echo bz_e(FOXBERRY_NAME); ?><span class="login-brand-ver">v<?php echo bz_e(FOXBERRY_VERSION); ?></span>
        </div>
    </div>

    <?php if ($pending2faUser !== null): ?>
        <h1><?php echo bz_e_t('admin.2fa_heading'); ?></h1>
        <p class="hint"><?php echo bz_e_t('admin.2fa_hint', ['user' => (string) ($pending2faUser['username'] ?? '')]); ?></p>
        <?php if ($loginError !== ''): ?><div class="err"><?php echo bz_e($loginError); ?></div><?php endif; ?>
        <form method="post">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="verify_2fa">
            <label><?php echo bz_e_t('admin.2fa_code_label'); ?><input type="text" name="totp_code" required autofocus autocomplete="one-time-code" placeholder="<?php echo bz_e_t('admin.2fa_code_placeholder'); ?>"></label>
            <button type="submit" class="btn btn-login"><?php echo bz_e_t('admin.2fa_submit'); ?></button>
        </form>
        <div class="foot"><a href="admin.php?cancel_2fa=1">&larr; <?php echo bz_e_t('admin.2fa_back'); ?></a></div>
    <?php else: ?>
        <h1><?php echo $hasUsers ? bz_e_t('admin.login_heading') : bz_e_t('admin.setup_heading'); ?></h1>
        <?php if ($loginError !== ''): ?><div class="err"><?php echo bz_e($loginError); ?></div><?php endif; ?>
        <form method="post">
            <?php echo bz_csrf_field(); ?>
            <?php if (!$hasUsers): ?><input type="hidden" name="action" value="setup_admin"><?php endif; ?>
            <label><?php echo bz_e_t('admin.username_label'); ?><input type="text" name="username" required autofocus value="<?php echo $hasUsers ? '' : 'admin'; ?>"></label>
            <label><?php echo bz_e_t('admin.password_label'); ?><input type="password" name="password" required></label>
            <button type="submit" class="btn btn-login"><?php echo $hasUsers ? bz_e_t('admin.login_submit') : bz_e_t('admin.setup_submit'); ?></button>
        </form>
        <div class="foot"><a href="<?php echo bz_e(bz_url('index.php')); ?>">&larr; <?php echo bz_e_t('admin.back_to_site'); ?></a></div>
    <?php endif; ?>
</div>
</body>
</html>
    <?php
    exit;
}

$currentUser = bz_current_user();
$modCaps = [
    'main'       => 'view_dashboard',
    'addnews'    => 'create_post',
    'editnews'   => 'edit_post',
    'pages'      => 'manage_pages',
    'menu'       => 'manage_pages',
    'categories' => 'manage_categories',
    'comments'   => 'manage_comments',
    'themes'     => 'manage_themes',
    'plugins'    => 'manage_plugins',
    'syscon'     => 'manage_settings',
    'users'      => 'view_profile',
    'backup'     => 'manage_backups',
    'updates'    => 'manage_updates',
    'audit'      => 'view_audit',
    'plugin_page'=> 'view_dashboard',
];
if (!array_key_exists($mod, $modCaps)) {
    $mod = 'main';
}
$pluginPages = bz_get_admin_pages();
$activePluginPageSlug = $mod === 'plugin_page' ? bz_sanitize_plugin_slug((string) ($_GET['page'] ?? '')) : '';

// Защищённые AJAX-эндпоинты для активных плагинов (admin.php?ajax=<action>)
if (!empty($_GET['ajax'])) {
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    $ajaxAction = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $_GET['ajax']);
    if ($ajaxAction !== '' && bz_has_action('admin_ajax_' . $ajaxAction)) {
        bz_do_action('admin_ajax_' . $ajaxAction, $currentUser);
        exit;
    }
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Unknown AJAX action']);
    exit;
}

// Безопасное скачивание файла резервной копии до вывода HTML
if ($mod === 'backup' && !empty($_GET['download'])) {
    if (!bz_can('manage_backups', null, $currentUser)) {
        http_response_code(403);
        exit('Forbidden');
    }
    $dlName = (string) $_GET['download'];
    $dlPath = bz_backup_path($dlName);
    if ($dlPath === null || !is_file($dlPath)) {
        http_response_code(404);
        exit('Backup file not found');
    }
    $ext = strtolower(pathinfo($dlPath, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($ext === 'zip' ? 'application/zip' : 'application/json; charset=UTF-8'));
    header('Content-Disposition: attachment; filename="' . basename($dlPath) . '"');
    header('Content-Length: ' . (string) filesize($dlPath));
    header('X-Content-Type-Options: nosniff');
    readfile($dlPath);
    exit;
}

$flashSuccess = '';
$flashError = '';

// Безопасное удаление install.php в 1 клик из админки (только Создатель и Админ)
if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_POST['action'] ?? '') === 'delete_installer'
    && bz_can('manage_settings', null, $currentUser)
) {
    if (!bz_csrf_verify()) {
        $flashError = bz_t('error.csrf');
    } else {
        $instPath = root_directory . '/install.php';
        if (!is_file($instPath)) {
            $flashSuccess = bz_t('admin.installer_already_deleted');
        } elseif (@unlink($instPath)) {
            bz_audit_log('installer_delete', 'Deleted install.php from admin panel', $currentUser);
            bz_redirect(bz_url('admin.php', ['mod' => $mod]));
        } else {
            $flashError = bz_t('admin.installer_delete_failed');
        }
    }
}

if ($mod === 'plugin_page') {
    if ($activePluginPageSlug === '' || !isset($pluginPages[$activePluginPageSlug])) {
        http_response_code(404);
        $moduleOutput = '<div class="card"><h2>' . bz_e_t('admin.plugin_page_not_found') . '</h2><p><a class="btn btn-sm" href="admin.php?mod=main">&larr; ' . bz_e_t('admin.back_dashboard') . '</a></p></div>';
    } elseif (!bz_can((string) ($pluginPages[$activePluginPageSlug]['capability'] ?? 'manage_settings'), null, $currentUser)) {
        http_response_code(403);
        $moduleOutput = '<div class="card"><h2>' . bz_e_t('admin.forbidden_title') . '</h2><p>' . bz_e_t('admin.forbidden_plugin_page') . '</p></div>';
    } else {
        ob_start();
        ($pluginPages[$activePluginPageSlug]['renderer'])($currentUser);
        $moduleOutput = ob_get_clean();
    }
} elseif (!bz_can($modCaps[$mod], null, $currentUser)) {
    http_response_code(403);
    $moduleOutput = '<div class="card"><h2>' . bz_e_t('admin.forbidden_title') . '</h2><p>'
        . bz_e_t('admin.forbidden_role', ['role' => bz_role_label(bz_user_role($currentUser))])
        . '</p><p><a class="btn btn-sm" href="admin.php?mod=main">&larr; ' . bz_e_t('admin.back_dashboard') . '</a></p></div>';
} else {
    ob_start();
    require modules_directory . '/' . $mod . '.mdu';
    $moduleOutput = ob_get_clean();
}

$updateNotice = bz_can('manage_updates', null, $currentUser) ? bz_updater_check(false) : null;
$localeMeta = bz_locale_meta();
?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo bz_e_t('nav.admin'); ?> — <?php echo bz_e(bz_config('site_title', 'Foxberry')); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
</head>
<body>
<header class="topbar">
    <a class="topbar-brand" href="admin.php?mod=main">
        <img class="topbar-logo" src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
        <span class="topbar-title"><?php echo bz_e(FOXBERRY_NAME); ?></span>
        <span class="topbar-ver">v<?php echo bz_e(FOXBERRY_VERSION); ?></span>
    </a>
    <div class="topbar-right">
        <span class="topbar-user"><?php echo bz_e(bz_user_display_name($currentUser)); ?> <small style="opacity:.75">(<?php echo bz_e(bz_role_label(bz_user_role($currentUser))); ?>)</small></span>
        <a href="<?php echo bz_e(bz_url('index.php')); ?>" target="_blank" rel="noopener"><?php echo bz_e_t('nav.open_site'); ?> &nearr;</a>
        <a href="admin.php?mod=logout"><?php echo bz_e_t('admin.logout'); ?></a>
    </div>
</header>
<div class="wrap">
    <nav class="nav" aria-label="<?php echo bz_e_t('admin.nav_aria'); ?>">
        <a href="admin.php?mod=main" class="<?php echo $mod === 'main' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="5" height="5" rx="1"/><rect x="9" y="2" width="5" height="5" rx="1"/><rect x="2" y="9" width="5" height="5" rx="1"/><rect x="9" y="9" width="5" height="5" rx="1"/></svg>
            <?php echo bz_e_t('admin.menu_dashboard'); ?>
        </a>
        <?php if (bz_can('create_post', null, $currentUser)): ?>
        <a href="admin.php?mod=addnews" class="<?php echo $mod === 'addnews' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"/><path d="M8 5.2v5.6M5.2 8h5.6"/></svg>
            <?php echo bz_e_t('admin.menu_add_post'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('edit_post', null, $currentUser)): ?>
        <a href="admin.php?mod=editnews" class="<?php echo $mod === 'editnews' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3.5h10M3 8h10M3 12.5h6.5"/></svg>
            <?php echo bz_user_role($currentUser) === BZ_ROLE_AUTHOR ? bz_e_t('admin.menu_my_posts') : bz_e_t('admin.menu_posts'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_pages', null, $currentUser)): ?>
        <a href="admin.php?mod=pages" class="<?php echo $mod === 'pages' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 2h5.5L13 5.5V14H4z"/><path d="M9.5 2v3.5H13M6 8.5h5M6 11h3.5"/></svg>
            <?php echo bz_e_t('admin.menu_pages'); ?>
        </a>
        <a href="admin.php?mod=menu" class="<?php echo $mod === 'menu' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 4h11M2.5 8h11M2.5 12h7.5"/></svg>
            <?php echo bz_e_t('admin.menu_site_menu'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_categories', null, $currentUser)): ?>
        <a href="admin.php?mod=categories" class="<?php echo $mod === 'categories' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4.5h4l1.5 1.5H14v6.5a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/></svg>
            <?php echo bz_e_t('admin.menu_categories'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_comments', null, $currentUser)): ?>
        <a href="admin.php?mod=comments" class="<?php echo $mod === 'comments' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 3.5h11a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1H6.5L3 14v-2.5h-.5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1z"/></svg>
            <?php echo bz_e_t('admin.menu_comments'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_themes', null, $currentUser)): ?>
        <a href="admin.php?mod=themes" class="<?php echo $mod === 'themes' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="6"/><circle cx="6" cy="6.2" r="0.8" fill="currentColor"/><circle cx="9.8" cy="5.8" r="0.8" fill="currentColor"/><circle cx="10.8" cy="9.2" r="0.8" fill="currentColor"/><path d="M6.5 11.2a1.5 1.5 0 0 0 1.5 1.5"/></svg>
            <?php echo bz_e_t('admin.menu_themes'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_plugins', null, $currentUser)): ?>
        <a href="admin.php?mod=plugins" class="<?php echo $mod === 'plugins' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2.5v3M10 2.5v3M4 5.5h8v2a4 4 0 0 1-8 0zM8 11.5v2.5"/></svg>
            <?php echo bz_e_t('admin.menu_plugins'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_settings', null, $currentUser)): ?>
        <a href="admin.php?mod=syscon" class="<?php echo $mod === 'syscon' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="2.2"/><path d="M8 2v1.6M8 12.4V14M2 8h1.6M12.4 8H14M3.8 3.8l1.1 1.1M11.1 11.1l1.1 1.1M12.2 3.8l-1.1 1.1M4.9 11.1l-1.1 1.1"/></svg>
            <?php echo bz_e_t('admin.menu_settings'); ?>
        </a>
        <?php endif; ?>
        <a href="admin.php?mod=users" class="<?php echo $mod === 'users' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="5.2" r="2.7"/><path d="M3 13.5c.6-2.5 2.4-3.8 5-3.8s4.4 1.3 5 3.8"/></svg>
            <?php echo bz_can('manage_users', null, $currentUser) ? bz_e_t('admin.menu_users') : bz_e_t('admin.menu_profile'); ?>
        </a>
        <?php if (bz_can('manage_backups', null, $currentUser)): ?>
        <a href="admin.php?mod=backup" class="<?php echo $mod === 'backup' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 4.5C2.5 3.4 5 2.5 8 2.5s5.5.9 5.5 2v7c0 1.1-2.5 2-5.5 2s-5.5-.9-5.5-2z"/><path d="M2.5 4.5c0 1.1 2.5 2 5.5 2s5.5-.9 5.5-2M2.5 8c0 1.1 2.5 2 5.5 2s5.5-.9 5.5-2"/></svg>
            <?php echo bz_e_t('admin.menu_backup'); ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('manage_updates', null, $currentUser)): ?>
        <a href="admin.php?mod=updates" class="<?php echo $mod === 'updates' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.5 8a5.5 5.5 0 1 1-1.6-3.9L13.5 5.5M13.5 2.5v3h-3"/></svg>
            <?php echo bz_e_t('admin.menu_updates'); ?><?php if (!empty($updateNotice['has_update'])): ?> <span class="badge <?php echo !empty($updateNotice['is_critical']) ? 'badge-hidden' : 'badge-approved'; ?>" style="margin-left:auto">v<?php echo bz_e($updateNotice['latest']); ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if (bz_can('view_audit', null, $currentUser)): ?>
        <a href="admin.php?mod=audit" class="<?php echo $mod === 'audit' ? 'active' : ''; ?>">
            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="2" width="10" height="12" rx="1.5"/><path d="M5.5 5.5h5M5.5 8.2h5M5.5 10.9h3"/></svg>
            <?php echo bz_e_t('admin.menu_audit'); ?>
        </a>
        <?php endif; ?>
        <?php foreach ($pluginPages as $pSlug => $pMeta):
            if (!bz_can((string) ($pMeta['capability'] ?? 'manage_settings'), null, $currentUser)) {
                continue;
            }
            $pActive = ($mod === 'plugin_page' && $activePluginPageSlug === $pSlug);
            $pIcon = trim((string) ($pMeta['icon_svg'] ?? ''));
            if ($pIcon === '') {
                $pIcon = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="5.5"/><path d="M8 5.5v5M5.5 8h5"/></svg>';
            }
        ?>
        <a href="admin.php?mod=plugin_page&page=<?php echo rawurlencode($pSlug); ?>" class="<?php echo $pActive ? 'active' : ''; ?>">
            <?php echo $pIcon; ?>
            <?php echo bz_e($pMeta['title']); ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="main-col">
        <main class="main">
            <?php if (is_file(root_directory . '/install.php') && bz_can('manage_settings', null, $currentUser)): ?>
                <div class="alert alert-err" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
                    <div><?php echo bz_e_t('admin.installer_warning'); ?></div>
                    <form method="post" style="margin:0">
                        <?php echo bz_csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_installer">
                        <button type="submit" class="btn btn-sm btn-danger"><?php echo bz_e_t('install.delete_now'); ?></button>
                    </form>
                </div>
            <?php endif; ?>
            <?php if (!empty($updateNotice['has_update']) && $mod !== 'updates'): ?>
                <?php if (!empty($updateNotice['is_critical'])): ?>
                    <div class="alert alert-err" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
                        <div><strong><?php echo bz_e_t('admin.critical_update_banner', ['name' => FOXBERRY_NAME, 'version' => (string) $updateNotice['latest']]); ?></strong></div>
                        <a class="btn btn-sm btn-danger" href="admin.php?mod=updates"><?php echo bz_e_t('admin.update_now'); ?> &rarr;</a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-ok" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
                        <div><?php echo bz_e_t('admin.update_available_banner', ['name' => FOXBERRY_NAME, 'latest' => (string) $updateNotice['latest'], 'current' => (string) $updateNotice['current']]); ?></div>
                        <a class="btn btn-sm" href="admin.php?mod=updates"><?php echo bz_e_t('admin.update_btn'); ?> &rarr;</a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($flashSuccess !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashSuccess); ?></div><?php endif; ?>
            <?php if ($flashError !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashError); ?></div><?php endif; ?>
            <?php echo $moduleOutput; ?>
        </main>
        <footer class="admin-footer">
            <div><strong><a href="https://mitya.su/foxberry/" target="_blank" rel="noopener"><?php echo bz_e(FOXBERRY_NAME); ?></a></strong> v<?php echo bz_e(FOXBERRY_VERSION); ?> &middot; Based on Strawberry 1.1.3 (GPLv2)</div>
            <div><a href="https://mitya.su/foxberry/" target="_blank" rel="noopener"><?php echo bz_e_t('admin.project_site'); ?> &nearr;</a> &middot; <a href="https://github.com/foxymitya/foxberry" target="_blank" rel="noopener">GitHub &nearr;</a></div>
        </footer>
    </div>
</div>
</body>
</html>
