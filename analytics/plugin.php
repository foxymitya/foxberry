<?php
/**
 * Foxberry Plugin: Analytics (GA4, Yandex Metrika, Plausible / Umami) (v1.0.0)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_analytics_settings(): array
{
    $all = (array) bz_config('plugins_settings', []);
    $cfg = is_array($all['analytics'] ?? null) ? $all['analytics'] : [];
    return array_merge([
        'ga4_id'           => '',
        'ym_id'            => '',
        'ym_webvisor'      => true,
        'custom_src'       => '',
        'plausible_domain' => '',
        'umami_website_id' => '',
        'skip_logged_in'   => true,
    ], $cfg);
}

// 1. Регистрируем пункт меню «Аналитика» в админке
bz_register_admin_page(
    'analytics',
    'Аналитика',
    function (?array $currentUser): void {
        global $config;
        $flashOk = '';
        $flashErr = '';
        $s = bz_analytics_settings();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'save_analytics') {
            if (!bz_csrf_verify()) {
                $flashErr = 'Ошибка CSRF.';
            } else {
                $ga4 = strtoupper(trim((string) ($_POST['ga4_id'] ?? '')));
                $ym  = trim((string) ($_POST['ym_id'] ?? ''));
                $src = trim((string) ($_POST['custom_src'] ?? ''));
                $dom = trim((string) ($_POST['plausible_domain'] ?? ''));
                $uma = trim((string) ($_POST['umami_website_id'] ?? ''));

                if ($ga4 !== '' && !preg_match('/^G-[A-Z0-9]{6,20}$/', $ga4)) {
                    $flashErr = 'Неверный формат Google Analytics 4 ID (ожидается G-XXXXXXXXXX).';
                } elseif ($ym !== '' && !preg_match('/^\d{5,12}$/', $ym)) {
                    $flashErr = 'Неверный формат ID Яндекс.Метрики (ожидается 5–12 цифр).';
                } elseif ($src !== '' && bz_safe_http_url($src) === '') {
                    $flashErr = 'URL скрипта Plausible/Umami должен быть корректным http(s)-адресом.';
                } else {
                    $safeSrc = $src !== '' ? bz_safe_http_url($src) : '';
                    $s = [
                        'ga4_id'           => $ga4,
                        'ym_id'            => $ym,
                        'ym_webvisor'      => !empty($_POST['ym_webvisor']),
                        'custom_src'       => $safeSrc,
                        'plausible_domain' => $dom,
                        'umami_website_id' => $uma,
                        'skip_logged_in'   => !empty($_POST['skip_logged_in']),
                    ];
                    if (!isset($config['plugins_settings']) || !is_array($config['plugins_settings'])) {
                        $config['plugins_settings'] = [];
                    }
                    $config['plugins_settings']['analytics'] = $s;
                    if (bz_save_config($config)) {
                        bz_cache_clear();
                        bz_audit_log('settings_update', 'Обновлены настройки плагина Analytics', $currentUser);
                        $flashOk = 'Настройки аналитики сохранены.';
                    } else {
                        $flashErr = 'Не удалось сохранить data/config.php.';
                    }
                }
            }
        }
        ?>
        <h2>Аналитика сайта</h2>
        <?php if ($flashOk !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashOk); ?></div><?php endif; ?>
        <?php if ($flashErr !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashErr); ?></div><?php endif; ?>

        <form method="post" class="card">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="save_analytics">

            <h3 style="margin-top:0">Google Analytics 4</h3>
            <label style="max-width:360px">Measurement ID (<code>G-XXXXXXXXXX</code>)
                <input type="text" name="ga4_id" placeholder="G-XXXXXXXXXX" value="<?php echo bz_e($s['ga4_id']); ?>">
            </label>

            <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.1rem 0">
            <h3 style="margin-top:0">Яндекс.Метрика</h3>
            <label style="max-width:360px">Номер счётчика (только цифры)
                <input type="text" name="ym_id" inputmode="numeric" placeholder="12345678" value="<?php echo bz_e($s['ym_id']); ?>">
            </label>
            <label><input type="checkbox" name="ym_webvisor" value="1" style="width:auto" <?php echo !empty($s['ym_webvisor']) ? 'checked' : ''; ?>> Включить Вебвизор, карту кликов и точный показатель отказов</label>

            <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.1rem 0">
            <h3 style="margin-top:0">Plausible / Umami (self-hosted или облако)</h3>
            <label>URL скрипта трекера (например <code>https://plausible.io/js/script.js</code> или Umami <code>script.js</code>)
                <input type="url" name="custom_src" placeholder="https://..." value="<?php echo bz_e($s['custom_src']); ?>">
            </label>
            <div class="row2">
                <label>Plausible <code>data-domain</code> (опционально)
                    <input type="text" name="plausible_domain" placeholder="example.com" value="<?php echo bz_e($s['plausible_domain']); ?>">
                </label>
                <label>Umami <code>data-website-id</code> (опционально)
                    <input type="text" name="umami_website_id" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" value="<?php echo bz_e($s['umami_website_id']); ?>">
                </label>
            </div>

            <hr style="border:0;border-top:1px solid #e2e8f0;margin:1.1rem 0">
            <label><input type="checkbox" name="skip_logged_in" value="1" style="width:auto" <?php echo !empty($s['skip_logged_in']) ? 'checked' : ''; ?>> Не учитывать визиты залогиненных админов и авторов</label>

            <button type="submit" class="btn">Сохранить настройки аналитики</button>
        </form>
        <?php
    },
    'manage_settings',
    '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 13.5h11M4.5 11V8M8 11V4.5M11.5 11V6.5"/></svg>'
);

// 2. Вставка сниппетов счётчиков на публичных страницах (через head_html)
bz_add_filter('head_html', function (string $html): string {
    $s = bz_analytics_settings();
    if (!empty($s['skip_logged_in']) && bz_is_logged_in()) {
        return $html;
    }

    $snippets = [];

    if ($s['ga4_id'] !== '' && preg_match('/^G-[A-Z0-9]{6,20}$/', $s['ga4_id'])) {
        $gid = bz_e($s['ga4_id']);
        $snippets[] = '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $gid . '"></script>'
            . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","' . $gid . '");</script>';
    }

    if ($s['ym_id'] !== '' && preg_match('/^\d{5,12}$/', $s['ym_id'])) {
        $yid = (int) $s['ym_id'];
        $wv = !empty($s['ym_webvisor']) ? 'true' : 'false';
        $snippets[] = '<script>(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};'
            . 'm[i].l=1*new Date();for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}'
            . 'k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})'
            . '(window,document,"script","https://mc.yandex.ru/metrika/tag.js","ym");'
            . 'ym(' . $yid . ',"init",{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:' . $wv . '});</script>'
            . '<noscript><div><img src="https://mc.yandex.ru/watch/' . $yid . '" style="position:absolute;left:-9999px;" alt=""></div></noscript>';
    }

    $safeCustomSrc = $s['custom_src'] !== '' ? bz_safe_http_url($s['custom_src']) : '';
    if ($safeCustomSrc !== '') {
        $attrs = ' defer src="' . bz_e($safeCustomSrc) . '"';
        if ($s['plausible_domain'] !== '') {
            $attrs .= ' data-domain="' . bz_e($s['plausible_domain']) . '"';
        }
        if ($s['umami_website_id'] !== '') {
            $attrs .= ' data-website-id="' . bz_e($s['umami_website_id']) . '"';
        }
        $snippets[] = '<script' . $attrs . '></script>';
    }

    if (empty($snippets)) {
        return $html;
    }

    $joined = implode("\n    ", $snippets);
    return $html !== '' ? ($html . "\n    " . $joined) : $joined;
});

// 3. REST API capability
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['analytics'] = true;
    return $caps;
});
