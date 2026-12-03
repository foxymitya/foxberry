<?php
/**
 * Foxberry Plugin: Sharing is Caring (v1.1.0)
 * Кнопки «Поделиться» (Telegram, VK, X, WhatsApp, Копировать) + счётчик репостов.
 *
 * @package Foxberry
 * @copyright Copyright (C) 2026 foxymitya
 * @license GPL-2.0-or-later
 */

function bz_sharing_settings(): array
{
    $all = (array) bz_config('plugins_settings', []);
    $cfg = is_array($all['sharing'] ?? null) ? $all['sharing'] : [];
    return array_merge([
        'networks'     => ['telegram', 'vk', 'x', 'whatsapp', 'copy'],
        'show_counter' => true,
        'only_full'    => true,
    ], $cfg);
}

// 1. Обработка инкремента счётчика репостов (POST index.php?bz_plugin_action=share_hit)
bz_add_action('public_request', function (array $get, array $server): void {
    if (($get['bz_plugin_action'] ?? '') !== 'share_hit') {
        return;
    }
    if (($server['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit;
    }

    global $sql;
    bz_session_start();
    header('Content-Type: application/json; charset=UTF-8');

    $postId = (int) ($_POST['post_id'] ?? 0);
    $net = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($_POST['network'] ?? '')));
    $allowedNets = ['telegram', 'vk', 'x', 'whatsapp', 'copy'];

    if ($postId <= 0 || !in_array($net, $allowedNets, true)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'invalid_params']);
        exit;
    }

    // Серверный IP rate-limit против cookie-less спама (макс. 30 репостов за 60 сек с одного IP)
    $rlBucket = 'share_hit';
    if (function_exists('bz_rate_limit_blocked') && bz_rate_limit_blocked($rlBucket, 30, 60)) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'rate_limited']);
        exit;
    }

    $lockDir = rtrim(cache_directory, '/\\');
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, BZ_CHMOD_DIR, true);
    }
    $lockFp = @fopen($lockDir . '/share_hit.lock', 'c+b');
    if ($lockFp === false || !flock($lockFp, LOCK_EX)) {
        if ($lockFp !== false) {
            fclose($lockFp);
        }
        http_response_code(503);
        echo json_encode(['ok' => false, 'error' => 'busy']);
        exit;
    }

    try {
        $rows = $sql->select(['table' => 'news', 'where' => ['id' => $postId], 'limit' => [0, 1]]);
        if (empty($rows)) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'not_found']);
            exit;
        }

        $post = $rows[0];
        if (!bz_is_post_publicly_visible($post)) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'not_found']);
            exit;
        }
        $xfields = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
        $count = (int) ($xfields['shares_count'] ?? 0);
        $byNet = is_array($xfields['shares_by_net'] ?? null) ? $xfields['shares_by_net'] : [];

        // Анти-спам: 1 засчитанный шэр на (post_id, network) за сессию + серверный rate-limit по IP
        $sessKey = $postId . ':' . $net;
        if (!isset($_SESSION['bz_shared']) || !is_array($_SESSION['bz_shared'])) {
            $_SESSION['bz_shared'] = [];
        }
        if (empty($_SESSION['bz_shared'][$sessKey])) {
            if (function_exists('bz_rate_limit_hit')) {
                bz_rate_limit_hit($rlBucket, 60);
            }
            $count++;
            $byNet[$net] = (int) ($byNet[$net] ?? 0) + 1;
            $xfields['shares_count'] = $count;
            $xfields['shares_by_net'] = $byNet;
            $sql->update([
                'table'  => 'news',
                'where'  => ['id' => $postId],
                'values' => ['xfields' => $xfields],
            ]);
            $_SESSION['bz_shared'][$sessKey] = time();
        }
    } finally {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
    }

    echo json_encode(['ok' => true, 'shares_count' => $count, 'shares_by_net' => $byNet]);
    exit;
}, 5);

// 2. Подключение CSS и JS плагина
bz_add_filter('head_html', function (string $html): string {
    $css = bz_e(bz_plugin_url('sharing-is-caring', 'style.css'));
    $js  = bz_e(bz_plugin_url('sharing-is-caring', 'script.js'));
    return $html
        . "\n<link rel=\"stylesheet\" href=\"{$css}\">\n"
        . "<script src=\"{$js}\" defer></script>\n";
});

// 3. Рендер панели кнопок «Поделиться» после контента поста
bz_add_filter('post_after_content', function (string $html, array $post, string $mode = 'full'): string {
    $s = bz_sharing_settings();
    if (!empty($s['only_full']) && $mode !== 'full' && $mode !== 'full.tpl') {
        return $html;
    }

    $postId = (int) ($post['id'] ?? 0);
    if ($postId <= 0) {
        return $html;
    }

    $url = bz_url('index.php?id=' . $postId);
    if (!preg_match('#^https?://#i', $url)) {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host !== '' && preg_match('/^[a-zA-Z0-9\.\-:\[\]]+$/', $host)) {
            $url = ($isHttps ? 'https://' : 'http://') . $host . '/' . ltrim($url, '/');
        }
    }
    $title = (string) ($post['title'] ?? bz_config('site_title', 'Foxberry'));
    $encUrl = rawurlencode($url);
    $encTitle = rawurlencode($title);

    $xfields = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $sharesCount = (int) ($xfields['shares_count'] ?? 0);
    $enabled = (array) ($s['networks'] ?? []);

    $buttonsMap = [
        'telegram' => ['label' => 'Telegram', 'href' => "https://t.me/share/url?url={$encUrl}&text={$encTitle}"],
        'vk'       => ['label' => 'VK',       'href' => "https://vk.com/share.php?url={$encUrl}&title={$encTitle}"],
        'x'        => ['label' => 'X',        'href' => "https://twitter.com/intent/tweet?url={$encUrl}&text={$encTitle}"],
        'whatsapp' => ['label' => 'WhatsApp', 'href' => "https://wa.me/?text={$encTitle}%20{$encUrl}"],
        'copy'     => ['label' => bz_pt('sharing-is-caring', 'btn_copy_link'), 'href' => '#copy'],
    ];

    $btnsHtml = '';
    foreach ($buttonsMap as $key => $meta) {
        if (!in_array($key, $enabled, true)) {
            continue;
        }
        if ($key === 'copy') {
            $btnsHtml .= '<button type="button" class="bz-share-btn" data-net="copy" data-url="' . bz_e($url) . '" data-copied="' . bz_e_pt('sharing-is-caring', 'copied') . '">' . bz_e($meta['label']) . '</button>';
        } else {
            $btnsHtml .= '<a class="bz-share-btn" data-net="' . bz_e($key) . '" href="' . bz_e($meta['href']) . '" target="_blank" rel="noopener noreferrer">' . bz_e($meta['label']) . '</a>';
        }
    }

    if ($btnsHtml === '') {
        return $html;
    }

    $counterHtml = '';
    if (!empty($s['show_counter'])) {
        $counterHtml = '<span class="bz-share-count">' . bz_e_pt('sharing-is-caring', 'shared_count_label') . ' <span class="bz-share-count-num">' . $sharesCount . '</span></span>';
    }

    return $html . '<div class="bz-share-bar" data-post-id="' . $postId . '">'
        . '<span class="bz-share-label">' . bz_e_pt('sharing-is-caring', 'share_label') . '</span>'
        . $btnsHtml
        . $counterHtml
        . '</div>';
}, 15);

// 4. Страница настроек в админке
bz_register_admin_page(
    'sharing-is-caring',
    bz_pt('sharing-is-caring', 'menu_title'),
    function (?array $currentUser): void {
        global $config;
        $flashOk = '';
        $flashErr = '';
        $s = bz_sharing_settings();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'save_sharing') {
            if (!bz_csrf_verify()) {
                $flashErr = bz_pt('sharing-is-caring', 'err_csrf');
            } else {
                $allowed = ['telegram', 'vk', 'x', 'whatsapp', 'copy'];
                $picked = array_values(array_intersect($allowed, (array) ($_POST['networks'] ?? [])));
                $s = [
                    'networks'     => $picked,
                    'show_counter' => !empty($_POST['show_counter']),
                    'only_full'    => !empty($_POST['only_full']),
                ];
                if (!isset($config['plugins_settings']) || !is_array($config['plugins_settings'])) {
                    $config['plugins_settings'] = [];
                }
                $config['plugins_settings']['sharing'] = $s;
                if (bz_save_config($config)) {
                    bz_cache_clear();
                    bz_audit_log('settings_update', bz_pt('sharing-is-caring', 'audit_updated'), $currentUser);
                    $flashOk = bz_pt('sharing-is-caring', 'msg_saved');
                } else {
                    $flashErr = bz_pt('sharing-is-caring', 'err_save_config');
                }
            }
        }
        $nets = (array) ($s['networks'] ?? []);
        ?>
        <h2><?php echo bz_e_pt('sharing-is-caring', 'page_heading'); ?></h2>
        <?php if ($flashOk !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashOk); ?></div><?php endif; ?>
        <?php if ($flashErr !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashErr); ?></div><?php endif; ?>
        <div class="card">
            <form method="post">
                <?php echo bz_csrf_field(); ?>
                <input type="hidden" name="action" value="save_sharing">
                <p><strong><?php echo bz_e_pt('sharing-is-caring', 'active_buttons'); ?></strong></p>
                <?php foreach (['telegram' => 'Telegram', 'vk' => 'VK', 'x' => 'X / Twitter', 'whatsapp' => 'WhatsApp', 'copy' => bz_pt('sharing-is-caring', 'btn_copy_link')] as $k => $lbl): ?>
                    <label style="display:flex;align-items:center;gap:.5rem;font-weight:normal;">
                        <input type="checkbox" name="networks[]" value="<?php echo bz_e($k); ?>" style="width:auto;margin:0;" <?php echo in_array($k, $nets, true) ? 'checked' : ''; ?>>
                        <?php echo bz_e($lbl); ?>
                    </label>
                <?php endforeach; ?>
                <hr style="border:0;border-top:1px solid #ece8e1;margin:1rem 0;">
                <label style="display:flex;align-items:center;gap:.5rem;font-weight:normal;">
                    <input type="checkbox" name="show_counter" value="1" style="width:auto;margin:0;" <?php echo !empty($s['show_counter']) ? 'checked' : ''; ?>>
                    <?php echo bz_e_pt('sharing-is-caring', 'show_counter'); ?>
                </label>
                <label style="display:flex;align-items:center;gap:.5rem;font-weight:normal;">
                    <input type="checkbox" name="only_full" value="1" style="width:auto;margin:0;" <?php echo !empty($s['only_full']) ? 'checked' : ''; ?>>
                    <?php echo bz_e_pt('sharing-is-caring', 'only_full'); ?>
                </label>
                <button type="submit" class="btn"><?php echo bz_e_pt('sharing-is-caring', 'btn_save'); ?></button>
            </form>
        </div>
        <?php
    },
    'manage_settings',
    '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="3.5" r="1.8"/><circle cx="4" cy="8" r="1.8"/><circle cx="12" cy="12.5" r="1.8"/><path d="M5.6 7.1l4.8-2.7M5.6 8.9l4.8 2.7"/></svg>'
);

// 5. REST API интеграция
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['sharing'] = true;
    return $caps;
});

bz_add_filter('api_serialize_post', function (array $out, array $post): array {
    $xfields = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $out['shares_count'] = (int) ($xfields['shares_count'] ?? 0);
    $out['shares_by_net'] = is_array($xfields['shares_by_net'] ?? null) ? $xfields['shares_by_net'] : [];
    return $out;
});
