<?php
/**
 * Foxberry — браузерный пошаговый мастер установки (4 шага).
 *
 * После завершения установки ОБЯЗАТЕЛЬНО удалите этот файл с сервера
 * (кнопка самоуничтожения доступна на шаге 4 и в админ-панели).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/inc/bootstrap.inc.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow, noarchive');
bz_session_start();

// Выбор языка в мастере установки (GET ?lang= -> POST -> сессия -> Accept-Language)
$availableLocales = bz_available_locales();
$requestedLang = bz_sanitize_locale((string) ($_GET['lang'] ?? $_POST['language'] ?? ''));
if ($requestedLang !== '' && isset($availableLocales[$requestedLang])) {
    $_SESSION['bz_install_lang'] = $requestedLang;
}
$wizardLang = (string) ($_SESSION['bz_install_lang'] ?? '');
if ($wizardLang === '' || !isset($availableLocales[$wizardLang])) {
    $wizardLang = is_file(config_file) ? bz_locale() : bz_detect_browser_locale('en');
    $_SESSION['bz_install_lang'] = $wizardLang;
}
bz_set_locale($wizardLang);
$localeMeta = bz_locale_meta($wizardLang);

$alreadyInstalled = is_file(config_file) || $sql->table_count('users') > 0;
$wizardUid = (int) ($_SESSION['bz_install_wizard_uid'] ?? 0);
$inWizardFlow = ($wizardUid > 0 && (int) ($_SESSION['bz_user_id'] ?? 0) === $wizardUid);

$step = max(1, min(4, (int) ($_GET['step'] ?? $_POST['step'] ?? 1)));
$error = '';
$notice = '';

// Обработка самоуничтожения install.php (доступно на экране блокировки и шаге 4)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'self_delete') {
    if (!bz_csrf_verify()) {
        $error = bz_t('error.csrf');
    } else {
        unset($_SESSION['bz_install_wizard_uid'], $_SESSION['bz_install_totp_secret'], $_SESSION['bz_install_recovery'], $_SESSION['bz_install_lang']);
        if (@unlink(__FILE__)) {
            bz_redirect(bz_url('admin.php'));
        } else {
            $error = bz_t('install.self_delete_failed');
        }
    }
}

// Защита от повторного запуска, если Foxberry уже установлен
if ($alreadyInstalled && !$inWizardFlow) {
    ?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo bz_e_t('install.locked_title'); ?> — <?php echo bz_e(FOXBERRY_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
</head>
<body class="login-page">
<div class="box" style="max-width:460px">
    <div class="login-brand">
        <img src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
        <h1><?php echo bz_e_t('install.already_installed_heading', ['name' => FOXBERRY_NAME]); ?></h1>
    </div>
    <?php if ($error !== ''): ?><div class="alert alert-err"><?php echo bz_e($error); ?></div><?php endif; ?>
    <p class="hint"><?php echo bz_e_t('install.already_installed_hint'); ?></p>
    <form method="post" style="margin-bottom:.75rem">
        <?php echo bz_csrf_field(); ?>
        <input type="hidden" name="action" value="self_delete">
        <button type="submit" class="btn btn-danger" style="width:100%"><?php echo bz_e_t('install.delete_now'); ?></button>
    </form>
    <div class="foot">
        <a href="<?php echo bz_e(bz_url('admin.php')); ?>"><?php echo bz_e_t('install.go_admin'); ?> &rarr;</a>
        &nbsp;&middot;&nbsp;
        <a href="<?php echo bz_e(bz_url('index.php')); ?>"><?php echo bz_e_t('nav.open_site'); ?></a>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

// Проверка окружения (шаг 1)
$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$extChecks = [
    ['name' => 'json',     'ok' => extension_loaded('json'),     'required' => true,  'desc' => bz_t('install.ext_json_desc')],
    ['name' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'required' => true,  'desc' => bz_t('install.ext_mbstring_desc')],
    ['name' => 'zip',      'ok' => class_exists('ZipArchive'),   'required' => false, 'desc' => bz_t('install.ext_zip_desc')],
    ['name' => 'curl',     'ok' => extension_loaded('curl'),     'required' => false, 'desc' => bz_t('install.ext_curl_desc')],
];

$dirTargets = [
    'data/'          => data_directory,
    'data/db/base/'  => data_directory . '/db/base',
    'data/upimages/' => data_directory . '/upimages',
    'data/attach/'   => data_directory . '/attach',
    'cache/'         => cache_directory,
    'backup/'        => backup_directory,
];
$dirChecks = [];
$envReady = $phpOk;
foreach ($extChecks as $ec) {
    if ($ec['required'] && !$ec['ok']) {
        $envReady = false;
    }
}
foreach ($dirTargets as $label => $path) {
    if (!is_dir($path)) {
        @mkdir($path, BZ_CHMOD_DIR, true);
    }
    $writable = is_dir($path) && is_writable($path);
    $dirChecks[] = ['label' => $label, 'ok' => $writable];
    if (!$writable) {
        $envReady = false;
    }
}

// Обработка POST на шаге 2 (создание config.php, БД и Создателя)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'do_install') {
    $step = 2;
    if ($alreadyInstalled || $inWizardFlow) {
        $error = bz_t('install.err_already_installed');
    } elseif (!bz_csrf_verify()) {
        $error = bz_t('error.csrf');
    } elseif (!$envReady) {
        $error = bz_t('install.err_env_failed');
    } else {
        $lockFp = @fopen(data_directory . '/.install.lock', 'c+b');
        $locked = ($lockFp !== false && flock($lockFp, LOCK_EX));
        if (!$locked) {
            if ($lockFp !== false) {
                fclose($lockFp);
            }
            $error = bz_t('install.err_lock_failed');
        } elseif (is_file(config_file) || $sql->table_count('users') > 0) {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
            $alreadyInstalled = true;
            $error = bz_t('install.err_parallel');
        } else {
            register_shutdown_function(static function () use ($lockFp): void {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            });
            $siteTitle = trim((string) ($_POST['site_title'] ?? 'Foxberry')) ?: 'Foxberry';
            $siteDesc  = trim((string) ($_POST['site_description'] ?? ''));
            $themeSlug = bz_sanitize_theme_slug((string) ($_POST['theme'] ?? 'simple-modern'));
            if (!bz_theme_exists($themeSlug)) {
                $themeSlug = 'default';
            }
            $selectedLang = bz_sanitize_locale((string) ($_POST['language'] ?? $wizardLang));
            if (!isset($availableLocales[$selectedLang])) {
                $selectedLang = $wizardLang;
            }
            $noindex   = !empty($_POST['noindex_enabled']);
            $withDemo  = !empty($_POST['with_demo']);

            $username  = trim((string) ($_POST['username'] ?? 'admin'));
            $name      = trim((string) ($_POST['name'] ?? '')) ?: $username;
            $mail      = trim((string) ($_POST['mail'] ?? ''));
            $pass1     = (string) ($_POST['password'] ?? '');
            $pass2     = (string) ($_POST['password_confirm'] ?? '');

            if (!preg_match('/^[a-zA-Z0-9_\-\.]{2,40}$/', $username)) {
                $error = bz_t('install.err_username');
            } elseif (mb_strlen($pass1) < 8) {
                $error = bz_t('install.err_password_short');
            } elseif ($pass1 !== $pass2) {
                $error = bz_t('install.err_password_mismatch');
            } else {
                bz_set_locale($selectedLang);
                $selectedMeta = bz_locale_meta($selectedLang);
                $newCfg = $config;
                $newCfg['site_title']       = $siteTitle;
                $newCfg['site_subtitle']    = bz_t('install.default_site_subtitle');
                $newCfg['site_description'] = $siteDesc;
                $newCfg['language']         = $selectedLang;
                $newCfg['date_format']      = $selectedMeta['date_format'];
                $newCfg['theme']            = $themeSlug;
                $newCfg['noindex_enabled']  = $noindex;
                $newCfg['site_lock_title']  = '';
                $newCfg['site_lock_message'] = '';
                $newCfg['sources_map']      = [
                    'manual' => bz_t('install.default_source_manual'),
                    'api'    => 'API',
                ];

                if (!bz_save_config($newCfg)) {
                    $error = bz_t('install.err_config_write');
                } else {
                    $config = $newCfg;
                    bz_set_locale($selectedLang);
                    $_SESSION['bz_install_lang'] = $selectedLang;
                    $creatorId = $sql->insert([
                        'table'  => 'users',
                        'values' => [
                            'date'      => time(),
                            'usergroup' => BZ_ROLE_CREATOR,
                            'username'  => $username,
                            'password'  => password_hash($pass1, PASSWORD_DEFAULT),
                            'name'      => mb_substr($name, 0, 80, 'UTF-8'),
                            'mail'      => mb_substr($mail, 0, 120, 'UTF-8'),
                            'deleted'   => 0,
                        ],
                    ]);

                    if (!$creatorId) {
                        $error = bz_t('install.err_creator_db');
                    } else {
                        if ($sql->table_count('categories') === 0) {
                            $sql->insert([
                                'table'  => 'categories',
                                'values' => [
                                    'name'        => bz_t('install.default_category_name'),
                                    'url'         => 'notes',
                                    'description' => bz_t('install.default_category_desc'),
                                ],
                            ]);
                        }

                        if ($withDemo) {
                            $demoCandidates = $selectedLang === 'ru'
                                ? [data_directory . '/demo/sample_posts.json']
                                : [
                                    data_directory . '/demo/sample_posts.' . $selectedLang . '.json',
                                    data_directory . '/demo/sample_posts.en.json',
                                    data_directory . '/demo/sample_posts.json',
                                ];
                            $demoFile = '';
                            foreach ($demoCandidates as $cand) {
                                if (is_file($cand)) {
                                    $demoFile = $cand;
                                    break;
                                }
                            }
                            if ($demoFile !== '') {
                                $items = json_decode((string) file_get_contents($demoFile), true);
                                if (is_array($items)) {
                                    foreach ($items as $item) {
                                        $ts = isset($item['date'])
                                            ? (is_numeric($item['date']) ? (int) $item['date'] : (strtotime((string) $item['date']) ?: time()))
                                            : time();
                                        $short = (string) ($item['short_story'] ?? '');
                                        $full  = (string) ($item['full_story'] ?? '');
                                        $pid = $sql->insert([
                                            'table'  => 'news',
                                            'values' => [
                                                'date'              => $ts,
                                                'author'            => $name,
                                                'author_id'         => (int) $creatorId,
                                                'title'             => (string) ($item['title'] ?? 'Demo post'),
                                                'short'             => mb_strlen($short, 'UTF-8'),
                                                'full'              => mb_strlen($full, 'UTF-8'),
                                                'category'          => '1',
                                                'url'               => bz_slugify((string) ($item['title'] ?? 'demo')),
                                                'hidden'            => 0,
                                                'source'            => (string) ($item['source'] ?? ''),
                                                'source_url'        => (string) ($item['source_url'] ?? ''),
                                                'tags'              => bz_parse_tags($item['tags'] ?? []),
                                                'moderation_status' => 'approved',
                                                'author_note'       => (string) ($item['author_note'] ?? ''),
                                                'format'            => 'html',
                                                'xfields'           => is_array($item['xfields'] ?? null) ? $item['xfields'] : [],
                                            ],
                                        ]);
                                        if ($pid) {
                                            $sql->insert([
                                                'table'  => 'story',
                                                'values' => ['post_id' => (int) $pid, 'short' => $short, 'full' => $full],
                                            ]);
                                        }
                                    }
                                }
                            }
                        }

                        $creatorRow = ['id' => (int) $creatorId, 'username' => $username, 'name' => $name, 'usergroup' => BZ_ROLE_CREATOR];
                        bz_finalize_user_session((int) $creatorId);
                        bz_audit_log('install', 'Installed Foxberry v' . FOXBERRY_VERSION . ' (theme: ' . $themeSlug . ', lang: ' . $selectedLang . ')', $creatorRow);
                        bz_cache_clear();

                        $_SESSION['bz_install_wizard_uid'] = (int) $creatorId;
                        $_SESSION['bz_install_totp_secret'] = bz_totp_generate_secret(20);
                        bz_redirect('install.php?step=3');
                    }
                }
            }
        }
    }
}

// Обработка POST на шаге 3 (активация 2FA или пропуск)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $inWizardFlow) {
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'skip_2fa') {
        if (bz_csrf_verify()) {
            unset($_SESSION['bz_install_totp_secret']);
            bz_redirect('install.php?step=4');
        }
    } elseif ($act === 'enable_2fa') {
        $step = 3;
        if (!bz_csrf_verify()) {
            $error = bz_t('error.csrf');
        } else {
            $secret = (string) ($_SESSION['bz_install_totp_secret'] ?? '');
            $code = trim((string) ($_POST['totp_code'] ?? ''));
            $matchedStep = bz_totp_verify($secret, $code, 0);
            if ($secret === '' || $matchedStep === null) {
                $error = bz_t('install.err_totp');
            } else {
                $rec = bz_totp_generate_recovery_codes(8);
                $sql->update([
                    'table'  => 'users',
                    'where'  => ['id' => $wizardUid],
                    'values' => [
                        'totp_enabled'         => 1,
                        'totp_secret'          => $secret,
                        'totp_recovery_hashes' => $rec['hashes'],
                        'totp_last_step'       => $matchedStep,
                    ],
                ]);
                bz_audit_log('2fa_enable', '2FA (TOTP) enabled in installation wizard', bz_current_user());
                unset($_SESSION['bz_install_totp_secret']);
                $_SESSION['bz_install_recovery'] = $rec['plain'];
                bz_redirect('install.php?step=4');
            }
        }
    }
}

// Не пускаем на шаги 3–4 без завершённого шага 2
if ($step >= 3 && !$inWizardFlow) {
    $step = 1;
}

$themes = bz_list_themes();
$recoveryCodes = (array) ($_SESSION['bz_install_recovery'] ?? []);
?>
<!DOCTYPE html>
<html lang="<?php echo bz_e($localeMeta['html_lang']); ?>" dir="<?php echo bz_e($localeMeta['dir']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo bz_e_t('install.page_title', ['name' => FOXBERRY_NAME, 'step' => $step]); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
    <style>
        .wizard-wrap { max-width: 680px; margin: 2.25rem auto; padding: 0 1rem; }
        .wizard-head { display: flex; align-items: center; justify-content: space-between; gap: .85rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .wizard-brand { display: flex; align-items: center; gap: .85rem; }
        .wizard-head img { width: 44px; height: 44px; }
        .wizard-lang { display: flex; gap: .35rem; flex-wrap: wrap; }
        .wizard-lang a { padding: .25rem .55rem; border: 1px solid #cbd5e1; border-radius: 5px; font-size: .78rem; text-decoration: none; color: #334155; background: #fff; }
        .wizard-lang a.active { border-color: #b91c1c; background: #fef2f2; color: #991b1b; font-weight: 700; }
        .wizard-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin-bottom: 1.25rem; }
        .wizard-step { background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: .5rem .65rem; font-size: .8rem; color: #64748b; text-align: center; }
        .wizard-step.active { border-color: #b91c1c; background: #fef2f2; color: #991b1b; font-weight: 700; }
        .wizard-step.done { border-color: #86efac; background: #f0fdf4; color: #166534; }
    </style>
</head>
<body>
<div class="wizard-wrap">
    <div class="wizard-head">
        <div class="wizard-brand">
            <img src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
            <div>
                <h1 style="margin:0;font-size:1.45rem"><?php echo bz_e_t('install.heading', ['name' => FOXBERRY_NAME]); ?> <small style="font-weight:400;color:#64748b">v<?php echo bz_e(FOXBERRY_VERSION); ?></small></h1>
                <div style="font-size:.86rem;color:#64748b"><?php echo bz_e_t('install.subtitle'); ?></div>
            </div>
        </div>
        <div class="wizard-lang" aria-label="<?php echo bz_e_t('settings.language'); ?>">
            <?php foreach ($availableLocales as $lCode => $lMeta): ?>
                <a href="install.php?step=<?php echo $step; ?>&amp;lang=<?php echo bz_e($lCode); ?>" class="<?php echo $lCode === $wizardLang ? 'active' : ''; ?>"><?php echo bz_e($lMeta['native_name']); ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="wizard-steps">
        <div class="wizard-step <?php echo $step === 1 ? 'active' : ($step > 1 ? 'done' : ''); ?>"><?php echo bz_e_t('install.step1_short'); ?></div>
        <div class="wizard-step <?php echo $step === 2 ? 'active' : ($step > 2 ? 'done' : ''); ?>"><?php echo bz_e_t('install.step2_short'); ?></div>
        <div class="wizard-step <?php echo $step === 3 ? 'active' : ($step > 3 ? 'done' : ''); ?>"><?php echo bz_e_t('install.step3_short'); ?></div>
        <div class="wizard-step <?php echo $step === 4 ? 'active' : ''; ?>"><?php echo bz_e_t('install.step4_short'); ?></div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-err"><?php echo bz_e($error); ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="alert alert-ok"><?php echo bz_e($notice); ?></div><?php endif; ?>

    <?php if ($step === 1): ?>
    <div class="card">
        <h2 style="margin-top:0"><?php echo bz_e_t('install.step1_title'); ?></h2>
        <table>
            <thead><tr><th><?php echo bz_e_t('install.col_check'); ?></th><th><?php echo bz_e_t('install.col_status'); ?></th><th><?php echo bz_e_t('install.col_note'); ?></th></tr></thead>
            <tbody>
                <tr>
                    <td><strong>PHP &gt;= 8.0</strong></td>
                    <td><span class="badge <?php echo $phpOk ? 'badge-approved' : 'badge-hidden'; ?>"><?php echo bz_e(PHP_VERSION); ?></span></td>
                    <td><?php echo $phpOk ? 'OK' : bz_e_t('install.php_required'); ?></td>
                </tr>
                <?php foreach ($extChecks as $ec): ?>
                <tr>
                    <td><?php echo bz_e_t('install.extension'); ?> <code><?php echo bz_e($ec['name']); ?></code></td>
                    <td>
                        <span class="badge <?php echo $ec['ok'] ? 'badge-approved' : ($ec['required'] ? 'badge-hidden' : 'badge-pending'); ?>">
                            <?php echo $ec['ok'] ? bz_e_t('install.status_available') : ($ec['required'] ? bz_e_t('install.status_missing') : bz_e_t('install.status_optional')); ?>
                        </span>
                    </td>
                    <td><?php echo bz_e($ec['desc']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php foreach ($dirChecks as $dc): ?>
                <tr>
                    <td><?php echo bz_e_t('install.writable_dir'); ?> <code><?php echo bz_e($dc['label']); ?></code></td>
                    <td><span class="badge <?php echo $dc['ok'] ? 'badge-approved' : 'badge-hidden'; ?>"><?php echo $dc['ok'] ? bz_e_t('install.status_writable') : bz_e_t('install.status_no_perm'); ?></span></td>
                    <td><?php echo $dc['ok'] ? 'OK' : bz_e_t('install.chmod_hint'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:1.25rem;display:flex;justify-content:space-between;align-items:center">
            <a class="btn btn-sec" href="install.php?step=1"><?php echo bz_e_t('install.recheck'); ?></a>
            <?php if ($envReady): ?>
                <a class="btn" href="install.php?step=2"><?php echo bz_e_t('install.continue'); ?> &rarr;</a>
            <?php else: ?>
                <span style="color:#991b1b;font-size:.88rem"><?php echo bz_e_t('install.fix_red'); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($step === 2): ?>
    <form method="post" class="card">
        <?php echo bz_csrf_field(); ?>
        <input type="hidden" name="action" value="do_install">
        <input type="hidden" name="step" value="2">
        <input type="hidden" name="language" value="<?php echo bz_e($wizardLang); ?>">
        <h2 style="margin-top:0"><?php echo bz_e_t('install.step2_title'); ?></h2>

        <div class="row2">
            <label><?php echo bz_e_t('install.site_title'); ?> *<input type="text" name="site_title" required value="<?php echo bz_e($_POST['site_title'] ?? bz_t('install.default_site_title')); ?>"></label>
            <label><?php echo bz_e_t('install.initial_theme'); ?>
                <select name="theme">
                    <?php
                    $prefTheme = (string) ($_POST['theme'] ?? (isset($themes['simple-modern']) ? 'simple-modern' : 'default'));
                    foreach ($themes as $slug => $meta):
                    ?>
                        <option value="<?php echo bz_e($slug); ?>" <?php echo $prefTheme === $slug ? 'selected' : ''; ?>><?php echo bz_e($meta['name'] . ' (' . $slug . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label><?php echo bz_e_t('install.site_desc'); ?><input type="text" name="site_description" value="<?php echo bz_e($_POST['site_description'] ?? bz_t('install.default_site_desc')); ?>"></label>
        <label><input type="checkbox" name="noindex_enabled" value="1" style="width:auto" <?php echo !empty($_POST['noindex_enabled']) ? 'checked' : ''; ?>> <?php echo bz_e_t('install.noindex_label'); ?> (<code>noindex, nofollow</code>)</label>
        <label><input type="checkbox" name="with_demo" value="1" style="width:auto" <?php echo (!isset($_POST['action']) || !empty($_POST['with_demo'])) ? 'checked' : ''; ?>> <?php echo bz_e_t('install.with_demo'); ?></label>

        <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0">
        <h3 style="margin-top:0"><?php echo bz_e_t('install.creator_heading'); ?></h3>
        <div class="row2">
            <label><?php echo bz_e_t('install.username'); ?> *<input type="text" name="username" required pattern="[a-zA-Z0-9_\-\.]{2,40}" value="<?php echo bz_e($_POST['username'] ?? 'admin'); ?>"></label>
            <label><?php echo bz_e_t('install.display_name'); ?><input type="text" name="name" maxlength="80" value="<?php echo bz_e($_POST['name'] ?? ''); ?>" placeholder="<?php echo bz_e_t('install.display_name_placeholder'); ?>"></label>
        </div>
        <label><?php echo bz_e_t('install.email'); ?><input type="text" name="mail" maxlength="120" value="<?php echo bz_e($_POST['mail'] ?? ''); ?>" placeholder="you@example.com"></label>
        <div class="row2">
            <label><?php echo bz_e_t('install.password'); ?> *<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label><?php echo bz_e_t('install.password_confirm'); ?> *<input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        </div>

        <div style="margin-top:1rem;display:flex;justify-content:space-between">
            <a class="btn btn-sec" href="install.php?step=1">&larr; <?php echo bz_e_t('pagination.prev'); ?></a>
            <button type="submit" class="btn"><?php echo bz_e_t('install.submit'); ?> &rarr;</button>
        </div>
    </form>

    <?php elseif ($step === 3):
        $secret = (string) ($_SESSION['bz_install_totp_secret'] ?? '');
        if ($secret === '') {
            $secret = bz_totp_generate_secret(20);
            $_SESSION['bz_install_totp_secret'] = $secret;
        }
        $me = bz_current_user();
        $otpUri = bz_totp_otpauth_uri((string) bz_config('site_title', 'Foxberry'), (string) ($me['username'] ?? 'admin'), $secret);
        $qrSvg = bz_qr_render_svg($otpUri, 190);
    ?>
    <div class="card">
        <h2 style="margin-top:0"><?php echo bz_e_t('install.step3_title'); ?></h2>
        <p><?php echo bz_e_t('install.step3_intro'); ?></p>

        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:flex-start;margin:1rem 0">
            <div style="background:#fff;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px"><?php echo $qrSvg; ?></div>
            <div style="flex:1;min-width:220px">
                <p style="margin-top:0"><strong><?php echo bz_e_t('install.secret_key'); ?>:</strong><br><code style="font-size:1rem;user-select:all;background:#f1f5f9;padding:.25rem .45rem;border-radius:4px"><?php echo bz_e($secret); ?></code></p>
                <p><a class="btn btn-sm btn-sec" href="<?php echo bz_e($otpUri); ?>"><?php echo bz_e_t('install.open_otpauth'); ?></a></p>
                <form method="post" style="margin-top:1rem">
                    <?php echo bz_csrf_field(); ?>
                    <input type="hidden" name="action" value="enable_2fa">
                    <input type="hidden" name="step" value="3">
                    <label><?php echo bz_e_t('install.totp_code_label'); ?> *<input type="text" name="totp_code" required autofocus inputmode="numeric" pattern="[0-9]{6}" placeholder="123456"></label>
                    <button type="submit" class="btn"><?php echo bz_e_t('install.enable_2fa'); ?> &rarr;</button>
                </form>
            </div>
        </div>

        <form method="post" style="margin-top:1rem;border-top:1px solid #e2e8f0;padding-top:1rem">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="skip_2fa">
            <button type="submit" class="btn btn-sec"><?php echo bz_e_t('install.skip_2fa'); ?></button>
        </form>
    </div>

    <?php else: ?>
    <div class="card">
        <h2 style="margin-top:0"><?php echo bz_e_t('install.step4_title'); ?></h2>
        <p><strong><?php echo bz_e(FOXBERRY_NAME); ?></strong> <?php echo bz_e_t('install.step4_ready'); ?></p>

        <?php if (!empty($recoveryCodes)): ?>
        <div class="alert alert-ok" style="border:2px solid #16a34a">
            <strong><?php echo bz_e_t('install.recovery_title'); ?></strong>
            <pre style="background:#fff;padding:.75rem 1rem;border:1px solid #86efac;border-radius:6px;margin:.5rem 0 0;font-size:.95rem;user-select:all"><?php echo bz_e(implode("\n", $recoveryCodes)); ?></pre>
        </div>
        <?php endif; ?>

        <p style="font-size:.9rem;color:#475569"><?php echo bz_e_t('install.step4_delete_hint'); ?></p>
        <form method="post" style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1rem">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="self_delete">
            <button type="submit" class="btn"><?php echo bz_e_t('install.delete_and_admin'); ?> &rarr;</button>
            <a class="btn btn-sec" href="<?php echo bz_e(bz_url('index.php')); ?>" target="_blank" rel="noopener"><?php echo bz_e_t('nav.open_site'); ?> &nearr;</a>
        </form>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
