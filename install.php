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

$alreadyInstalled = is_file(config_file) || $sql->table_count('users') > 0;
$wizardUid = (int) ($_SESSION['bz_install_wizard_uid'] ?? 0);
$inWizardFlow = ($wizardUid > 0 && (int) ($_SESSION['bz_user_id'] ?? 0) === $wizardUid);

$step = max(1, min(4, (int) ($_GET['step'] ?? $_POST['step'] ?? 1)));
$error = '';
$notice = '';

// Обработка самоуничтожения install.php (доступно на экране блокировки и шаге 4)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'self_delete') {
    if (!bz_csrf_verify()) {
        $error = 'Ошибка безопасности (CSRF). Обновите страницу.';
    } else {
        unset($_SESSION['bz_install_wizard_uid'], $_SESSION['bz_install_totp_secret'], $_SESSION['bz_install_recovery']);
        if (@unlink(__FILE__)) {
            bz_redirect(bz_url('admin.php'));
        } else {
            $error = 'Не удалось удалить install.php автоматически (недостаточно прав ФС). Удалите файл install.php вручную по FTP/SFTP, затем откройте admin.php.';
        }
    }
}

// Защита от повторного запуска, если Foxberry уже установлен
if ($alreadyInstalled && !$inWizardFlow) {
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Установка заблокирована — <?php echo bz_e(FOXBERRY_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
</head>
<body class="login-page">
<div class="box" style="max-width:460px">
    <div class="login-brand">
        <img src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
        <h1><?php echo bz_e(FOXBERRY_NAME); ?> уже установлен!</h1>
    </div>
    <?php if ($error !== ''): ?><div class="alert alert-err"><?php echo bz_e($error); ?></div><?php endif; ?>
    <p class="hint">Конфигурация <code>data/config.php</code> и учётная запись Создателя уже существуют. Повторная установка заблокирована. Удалите файл <code>install.php</code> с сервера ради безопасности.</p>
    <form method="post" style="margin-bottom:.75rem">
        <?php echo bz_csrf_field(); ?>
        <input type="hidden" name="action" value="self_delete">
        <button type="submit" class="btn btn-danger" style="width:100%">Удалить install.php сейчас</button>
    </form>
    <div class="foot">
        <a href="<?php echo bz_e(bz_url('admin.php')); ?>">Перейти в админку &rarr;</a>
        &nbsp;&middot;&nbsp;
        <a href="<?php echo bz_e(bz_url('index.php')); ?>">На сайт</a>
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
    ['name' => 'json',     'ok' => extension_loaded('json'),     'required' => true,  'desc' => 'Хранилище FlatFileDB'],
    ['name' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'required' => true,  'desc' => 'Корректная работа с UTF-8'],
    ['name' => 'zip',      'ok' => class_exists('ZipArchive'),   'required' => false, 'desc' => 'ZIP-архивы бэкапов (без него — JSON-бандл)'],
    ['name' => 'curl',     'ok' => extension_loaded('curl'),     'required' => false, 'desc' => 'Turnstile / hCaptcha (фолбэк: file_get_contents)'],
];

$dirTargets = [
    'data/'         => data_directory,
    'data/db/base/' => data_directory . '/db/base',
    'data/upimages/'=> data_directory . '/upimages',
    'data/attach/'  => data_directory . '/attach',
    'cache/'        => cache_directory,
    'backup/'       => backup_directory,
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
        $error = 'Foxberry уже установлен. Повторная установка заблокирована.';
    } elseif (!bz_csrf_verify()) {
        $error = 'Ошибка безопасности (CSRF). Обновите страницу.';
    } elseif (!$envReady) {
        $error = 'Окружение не прошло обязательные проверки на шаге 1.';
    } else {
        $lockFp = @fopen(data_directory . '/.install.lock', 'c+b');
        $locked = ($lockFp !== false && flock($lockFp, LOCK_EX));
        if (!$locked) {
            if ($lockFp !== false) {
                fclose($lockFp);
            }
            $error = 'Не удалось получить блокировку установки (data/.install.lock). Попробуйте снова.';
        } elseif (is_file(config_file) || $sql->table_count('users') > 0) {
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
            $alreadyInstalled = true;
            $error = 'Foxberry уже был установлен параллельным запросом.';
        } else {
            // Снимаем блокировку автоматически в конце запроса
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
        $noindex   = !empty($_POST['noindex_enabled']);
        $withDemo  = !empty($_POST['with_demo']);

        $username  = trim((string) ($_POST['username'] ?? 'admin'));
        $name      = trim((string) ($_POST['name'] ?? '')) ?: $username;
        $mail      = trim((string) ($_POST['mail'] ?? ''));
        $pass1     = (string) ($_POST['password'] ?? '');
        $pass2     = (string) ($_POST['password_confirm'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_\-\.]{2,40}$/', $username)) {
            $error = 'Логин должен содержать 2–40 латинских символов, цифр или _-.';
        } elseif (mb_strlen($pass1) < 8) {
            $error = 'Пароль Создателя должен быть не короче 8 символов.';
        } elseif ($pass1 !== $pass2) {
            $error = 'Пароли не совпадают.';
        } else {
            $newCfg = $config;
            $newCfg['site_title']       = $siteTitle;
            $newCfg['site_description'] = $siteDesc;
            $newCfg['theme']            = $themeSlug;
            $newCfg['noindex_enabled']  = $noindex;

            if (!bz_save_config($newCfg)) {
                $error = 'Не удалось записать data/config.php. Проверьте права на папку data/ (chmod 755 / 775).';
            } else {
                $config = $newCfg;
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
                    $error = 'Не удалось создать учётную запись Создателя в FlatFileDB.';
                } else {
                    if ($sql->table_count('categories') === 0) {
                        $sql->insert([
                            'table'  => 'categories',
                            'values' => ['name' => 'Заметки', 'url' => 'notes', 'description' => 'Основная категория'],
                        ]);
                    }

                    if ($withDemo) {
                        $demoFile = data_directory . '/demo/sample_posts.json';
                        if (is_file($demoFile)) {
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
                                            'title'             => (string) ($item['title'] ?? 'Демо-запись'),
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
                    bz_audit_log('install', 'Установлен Foxberry v' . FOXBERRY_VERSION . ' (тема: ' . $themeSlug . ')', $creatorRow);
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
            $error = 'Ошибка CSRF.';
        } else {
            $secret = (string) ($_SESSION['bz_install_totp_secret'] ?? '');
            $code = trim((string) ($_POST['totp_code'] ?? ''));
            $matchedStep = bz_totp_verify($secret, $code, 0);
            if ($secret === '' || $matchedStep === null) {
                $error = 'Неверный 6-значный код TOTP. Проверьте время на телефоне и повторите ввод.';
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
                bz_audit_log('2fa_enable', '2FA (TOTP) активирована в мастере установки', bz_current_user());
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
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Установка <?php echo bz_e(FOXBERRY_NAME); ?> — Шаг <?php echo $step; ?> из 4</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>">
    <link rel="stylesheet" href="<?php echo bz_e(bz_url('assets/admin.css')); ?>">
    <style>
        .wizard-wrap { max-width: 680px; margin: 2.25rem auto; padding: 0 1rem; }
        .wizard-head { display: flex; align-items: center; gap: .85rem; margin-bottom: 1.25rem; }
        .wizard-head img { width: 44px; height: 44px; }
        .wizard-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin-bottom: 1.25rem; }
        .wizard-step { background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; padding: .5rem .65rem; font-size: .8rem; color: #64748b; text-align: center; }
        .wizard-step.active { border-color: #b91c1c; background: #fef2f2; color: #991b1b; font-weight: 700; }
        .wizard-step.done { border-color: #86efac; background: #f0fdf4; color: #166534; }
    </style>
</head>
<body>
<div class="wizard-wrap">
    <div class="wizard-head">
        <img src="<?php echo bz_e(bz_url('assets/foxberry-logo.svg')); ?>" alt="<?php echo bz_e(FOXBERRY_NAME); ?>">
        <div>
            <h1 style="margin:0;font-size:1.45rem">Установка <?php echo bz_e(FOXBERRY_NAME); ?> <small style="font-weight:400;color:#64748b">v<?php echo bz_e(FOXBERRY_VERSION); ?></small></h1>
            <div style="font-size:.86rem;color:#64748b">Flat-file PHP 8.x движок без СУБД (GPLv2)</div>
        </div>
    </div>

    <div class="wizard-steps">
        <div class="wizard-step <?php echo $step === 1 ? 'active' : ($step > 1 ? 'done' : ''); ?>">1. Окружение</div>
        <div class="wizard-step <?php echo $step === 2 ? 'active' : ($step > 2 ? 'done' : ''); ?>">2. Сайт и Создатель</div>
        <div class="wizard-step <?php echo $step === 3 ? 'active' : ($step > 3 ? 'done' : ''); ?>">3. 2FA (TOTP)</div>
        <div class="wizard-step <?php echo $step === 4 ? 'active' : ''; ?>">4. Готово</div>
    </div>

    <?php if ($error !== ''): ?><div class="alert alert-err"><?php echo bz_e($error); ?></div><?php endif; ?>
    <?php if ($notice !== ''): ?><div class="alert alert-ok"><?php echo bz_e($notice); ?></div><?php endif; ?>

    <?php if ($step === 1): ?>
    <div class="card">
        <h2 style="margin-top:0">Шаг 1. Проверка окружения сервера</h2>
        <table>
            <thead><tr><th>Проверка</th><th>Статус</th><th>Примечание</th></tr></thead>
            <tbody>
                <tr>
                    <td><strong>PHP &gt;= 8.0</strong></td>
                    <td><span class="badge <?php echo $phpOk ? 'badge-approved' : 'badge-hidden'; ?>"><?php echo bz_e(PHP_VERSION); ?></span></td>
                    <td><?php echo $phpOk ? 'OK' : 'Требуется PHP 8.0 или выше'; ?></td>
                </tr>
                <?php foreach ($extChecks as $ec): ?>
                <tr>
                    <td>Расширение <code><?php echo bz_e($ec['name']); ?></code></td>
                    <td>
                        <span class="badge <?php echo $ec['ok'] ? 'badge-approved' : ($ec['required'] ? 'badge-hidden' : 'badge-pending'); ?>">
                            <?php echo $ec['ok'] ? 'Доступно' : ($ec['required'] ? 'Отсутствует' : 'Опционально'); ?>
                        </span>
                    </td>
                    <td><?php echo bz_e($ec['desc']); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php foreach ($dirChecks as $dc): ?>
                <tr>
                    <td>Запись в <code><?php echo bz_e($dc['label']); ?></code></td>
                    <td><span class="badge <?php echo $dc['ok'] ? 'badge-approved' : 'badge-hidden'; ?>"><?php echo $dc['ok'] ? 'Доступна' : 'Нет прав'; ?></span></td>
                    <td><?php echo $dc['ok'] ? 'OK' : 'Выполните chmod 755 или chmod 775'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="margin-top:1.25rem;display:flex;justify-content:space-between;align-items:center">
            <a class="btn btn-sec" href="install.php?step=1">Перепроверить</a>
            <?php if ($envReady): ?>
                <a class="btn" href="install.php?step=2">Продолжить &rarr;</a>
            <?php else: ?>
                <span style="color:#991b1b;font-size:.88rem">Исправьте красные пункты перед продолжением.</span>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($step === 2): ?>
    <form method="post" class="card">
        <?php echo bz_csrf_field(); ?>
        <input type="hidden" name="action" value="do_install">
        <input type="hidden" name="step" value="2">
        <h2 style="margin-top:0">Шаг 2. Настройки сайта и аккаунт Создателя</h2>

        <div class="row2">
            <label>Название сайта *<input type="text" name="site_title" required value="<?php echo bz_e($_POST['site_title'] ?? 'Мой блог на Foxberry'); ?>"></label>
            <label>Начальная тема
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
        <label>Краткое описание сайта<input type="text" name="site_description" value="<?php echo bz_e($_POST['site_description'] ?? 'Личный блог и заметки без СУБД'); ?>"></label>
        <label><input type="checkbox" name="noindex_enabled" value="1" style="width:auto" <?php echo !empty($_POST['noindex_enabled']) ? 'checked' : ''; ?>> Запретить индексацию поисковиками (<code>noindex, nofollow</code>)</label>
        <label><input type="checkbox" name="with_demo" value="1" style="width:auto" <?php echo (!isset($_POST['action']) || !empty($_POST['with_demo'])) ? 'checked' : ''; ?>> Добавить демонстрационные записи</label>

        <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.25rem 0">
        <h3 style="margin-top:0">Учётная запись Создателя (полные права)</h3>
        <div class="row2">
            <label>Логин (латиница, 2–40) *<input type="text" name="username" required pattern="[a-zA-Z0-9_\-\.]{2,40}" value="<?php echo bz_e($_POST['username'] ?? 'admin'); ?>"></label>
            <label>Отображаемое имя<input type="text" name="name" maxlength="80" value="<?php echo bz_e($_POST['name'] ?? ''); ?>" placeholder="Например: Митя"></label>
        </div>
        <label>E-mail (для Gravatar в комментариях)<input type="text" name="mail" maxlength="120" value="<?php echo bz_e($_POST['mail'] ?? ''); ?>" placeholder="you@example.com"></label>
        <div class="row2">
            <label>Пароль (минимум 8 символов) *<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Повторите пароль *<input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        </div>

        <div style="margin-top:1rem;display:flex;justify-content:space-between">
            <a class="btn btn-sec" href="install.php?step=1">&larr; Назад</a>
            <button type="submit" class="btn">Установить Foxberry &rarr;</button>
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
        <h2 style="margin-top:0">Шаг 3. Двухфакторная аутентификация (2FA / TOTP)</h2>
        <p>Рекомендуется защитить вход Создателя одноразовыми кодами (Google Authenticator, Apple Passwords, 1Password, Bitwarden). QR-код генерируется <strong>100% локально</strong>.</p>

        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;align-items:flex-start;margin:1rem 0">
            <div style="background:#fff;padding:.6rem;border:1px solid #cbd5e1;border-radius:8px"><?php echo $qrSvg; ?></div>
            <div style="flex:1;min-width:220px">
                <p style="margin-top:0"><strong>Секретный ключ (Base32):</strong><br><code style="font-size:1rem;user-select:all;background:#f1f5f9;padding:.25rem .45rem;border-radius:4px"><?php echo bz_e($secret); ?></code></p>
                <p><a class="btn btn-sm btn-sec" href="<?php echo bz_e($otpUri); ?>">Открыть в приложении (otpauth://)</a></p>
                <form method="post" style="margin-top:1rem">
                    <?php echo bz_csrf_field(); ?>
                    <input type="hidden" name="action" value="enable_2fa">
                    <input type="hidden" name="step" value="3">
                    <label>Введите 6-значный код из приложения *<input type="text" name="totp_code" required autofocus inputmode="numeric" pattern="[0-9]{6}" placeholder="123456"></label>
                    <button type="submit" class="btn">Включить 2FA и продолжить &rarr;</button>
                </form>
            </div>
        </div>

        <form method="post" style="margin-top:1rem;border-top:1px solid #e2e8f0;padding-top:1rem">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="skip_2fa">
            <button type="submit" class="btn btn-sec">Пропустить (настрою позже)</button>
        </form>
    </div>

    <?php else: ?>
    <div class="card">
        <h2 style="margin-top:0">Шаг 4. Установка завершена!</h2>
        <p><strong><?php echo bz_e(FOXBERRY_NAME); ?></strong> готов к работе. Вы уже авторизованы как Создатель.</p>

        <?php if (!empty($recoveryCodes)): ?>
        <div class="alert alert-ok" style="border:2px solid #16a34a">
            <strong>Сохраните одноразовые Recovery-коды 2FA (показываются один раз!):</strong>
            <pre style="background:#fff;padding:.75rem 1rem;border:1px solid #86efac;border-radius:6px;margin:.5rem 0 0;font-size:.95rem;user-select:all"><?php echo bz_e(implode("\n", $recoveryCodes)); ?></pre>
        </div>
        <?php endif; ?>

        <p style="font-size:.9rem;color:#475569">Последний важный шаг безопасности — удалить файл <code>install.php</code> с сервера.</p>
        <form method="post" style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1rem">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="self_delete">
            <button type="submit" class="btn">Удалить install.php и перейти в админку &rarr;</button>
            <a class="btn btn-sec" href="<?php echo bz_e(bz_url('index.php')); ?>" target="_blank" rel="noopener">Открыть сайт &nearr;</a>
        </form>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
