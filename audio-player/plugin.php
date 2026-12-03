<?php
/**
 * Foxberry Plugin: Audio Player & Podcasting (v1.1.0)
 *
 * Возможности:
 * - Загрузка аудиофайлов в data/attach/audio/ (mp3, m4a, ogg, wav, opus) или ссылка на CDN
 * - Стильный HTML5-плеер (<audio controls preload="metadata">) с названием, длительностью и кнопкой скачивания
 * - Шорткод [audio url="..." title="..." duration="..."] в тексте поста
 * - Автоматический тег <enclosure .../> в rss.php для подкаст-клиентов
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_audio_mime_for_ext(string $ext): string
{
    return match (strtolower($ext)) {
        'mp3'  => 'audio/mpeg',
        'm4a'  => 'audio/mp4',
        'ogg'  => 'audio/ogg',
        'opus' => 'audio/opus',
        'wav'  => 'audio/wav',
        default => 'audio/mpeg',
    };
}

function bz_audio_safe_url(string $url): string
{
    $trimmed = trim($url);
    if ($trimmed === '' || preg_match('/[\s"\'\x00-\x1f<>]/', $trimmed)) {
        return '';
    }
    if (preg_match('#^/?data/attach/audio/[a-zA-Z0-9_\-./]+$#', $trimmed) && !str_contains($trimmed, '..')) {
        return $trimmed;
    }
    return bz_safe_http_url($trimmed);
}

function bz_audio_render_player(string $url, string $title = '', string $duration = '', string $mime = ''): string
{
    $safeUrl = bz_audio_safe_url($url);
    if ($safeUrl === '') {
        return '';
    }
    $ext = strtolower(pathinfo((string) (parse_url($safeUrl, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
    $type = $mime !== '' ? $mime : bz_audio_mime_for_ext($ext);
    $label = trim($title) !== '' ? trim($title) : bz_pt('audio-player', 'default_title');

    $meta = '';
    if (trim($duration) !== '') {
        $meta = '<span class="bz-audio-dur">' . bz_e(trim($duration)) . '</span>';
    }

    return '<div class="bz-audio-card">'
        . '<div class="bz-audio-head">'
        . '<span class="bz-audio-title">&#127911; ' . bz_e($label) . '</span>'
        . $meta
        . '</div>'
        . '<audio class="bz-audio-el" controls preload="metadata">'
        . '<source src="' . bz_e($safeUrl) . '" type="' . bz_e($type) . '">'
        . bz_e_pt('audio-player', 'no_audio_support')
        . '</audio>'
        . '<div class="bz-audio-foot">'
        . '<a class="bz-audio-dl" href="' . bz_e($safeUrl) . '" download rel="noopener">' . bz_e_pt('audio-player', 'download_audio') . ' &darr;</a>'
        . '</div>'
        . '</div>';
}

// 1. Подключаем CSS плеера в <head>
bz_add_filter('head_html', function (string $html): string {
    $cssUrl = bz_plugin_url('audio-player', 'style.css');
    $link = '<link rel="stylesheet" href="' . bz_e($cssUrl) . '">';
    return $html !== '' ? ($html . "\n    " . $link) : $link;
});

// 2. Поля плагина в форме добавления / редактирования поста
bz_add_action('admin_post_form', function (?array $post): void {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $audioUrl = (string) ($xf['audio_url'] ?? '');
    $audioTitle = (string) ($xf['audio_title'] ?? '');
    $audioDur = (string) ($xf['audio_duration'] ?? '');
    ?>
    <fieldset style="border:1px solid #e2e8f0;border-radius:8px;padding:1rem;margin:1rem 0;background:#f8fafc">
        <legend style="font-weight:600;padding:0 .5rem"><?php echo bz_e_pt('audio-player', 'fieldset_legend'); ?></legend>
        <div class="row2">
            <label><?php echo bz_e_pt('audio-player', 'field_url_label'); ?>
                <input type="url" name="bz_audio_url" placeholder="https://cdn.example.com/episode-01.mp3" value="<?php echo bz_e($audioUrl); ?>">
            </label>
            <label><?php echo bz_e_pt('audio-player', 'field_file_label'); ?>
                <input type="file" name="bz_audio_file" accept=".mp3,.m4a,.ogg,.wav,.opus,audio/*">
            </label>
        </div>
        <div class="row2">
            <label><?php echo bz_e_pt('audio-player', 'field_title_label'); ?>
                <input type="text" name="bz_audio_title" placeholder="<?php echo bz_e_pt('audio-player', 'field_title_placeholder'); ?>" value="<?php echo bz_e($audioTitle); ?>">
            </label>
            <label><?php echo bz_e_pt('audio-player', 'field_duration_label'); ?>
                <input type="text" name="bz_audio_duration" placeholder="14:35" value="<?php echo bz_e($audioDur); ?>">
            </label>
        </div>
        <?php if ($audioUrl !== ''): ?>
            <label style="margin-bottom:0"><input type="checkbox" name="bz_audio_remove" value="1" style="width:auto"> <?php echo bz_e_pt('audio-player', 'field_remove_label'); ?></label>
        <?php endif; ?>
    </fieldset>
    <?php
});

// 3. Обработка сохранения полей / загрузки аудиофайла в xfields
bz_add_filter('admin_post_save', function (array $xfields, array $postData, array $files): array {
    if (!empty($postData['bz_audio_remove'])) {
        unset($xfields['audio_url'], $xfields['audio_title'], $xfields['audio_duration'], $xfields['audio_mime'], $xfields['audio_size']);
        return $xfields;
    }

    $audioUrl = bz_audio_safe_url((string) ($postData['bz_audio_url'] ?? ''));
    $audioTitle = trim((string) ($postData['bz_audio_title'] ?? ''));
    $audioDur = trim((string) ($postData['bz_audio_duration'] ?? ''));
    $audioMime = (string) ($xfields['audio_mime'] ?? '');
    $audioSize = (int) ($xfields['audio_size'] ?? 0);

    // Загрузка локального аудиофайла (если выбран)
    $upload = $files['bz_audio_file'] ?? null;
    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($upload['tmp_name'])) {
        $origName = (string) ($upload['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['mp3', 'm4a', 'ogg', 'wav', 'opus'];
        $allowedMimes = ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'video/mp4', 'audio/ogg', 'application/ogg', 'audio/wav', 'audio/x-wav', 'audio/opus', 'audio/webm'];
        $maxBytes = 50 * 1024 * 1024; // 50 МБ
        $fileSize = (int) ($upload['size'] ?? 0);
        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $detectedMime = strtolower((string) @finfo_file($fi, (string) $upload['tmp_name']));
            }
        }
        // Fail-closed: отклоняем, если MIME не определён или не входит в белый список
        $mimeOk = ($detectedMime !== '' && in_array($detectedMime, $allowedMimes, true));

        if (is_uploaded_file((string) $upload['tmp_name']) && in_array($ext, $allowedExt, true) && $mimeOk && $fileSize > 0 && $fileSize <= $maxBytes) {
            $audioDir = rtrim(data_directory, '/\\') . '/attach/audio';
            if (!is_dir($audioDir)) {
                @mkdir($audioDir, BZ_CHMOD_DIR, true);
            }
            // Разрешаем отдачу только аудиофайлов в подпапке audio/ (переопределяя data/.htaccess)
            $htPath = $audioDir . '/.htaccess';
            if (!is_file($htPath)) {
                @file_put_contents(
                    $htPath,
                    "Options -Indexes -ExecCGI\n"
                    . "<IfModule mod_headers.c>\n    Header set X-Content-Type-Options \"nosniff\"\n</IfModule>\n"
                    . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                    . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n"
                    . "<FilesMatch \"\\.(mp3|m4a|ogg|wav|opus)$\">\n"
                    . "    <IfModule mod_authz_core.c>\n        Require all granted\n    </IfModule>\n"
                    . "    <IfModule !mod_authz_core.c>\n        Allow from all\n    </IfModule>\n"
                    . "</FilesMatch>\n"
                );
            }

            $baseSlug = bz_slugify(pathinfo($origName, PATHINFO_FILENAME));
            $uniqueName = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '-' . mb_substr($baseSlug, 0, 40, 'UTF-8') . '.' . $ext;
            $destPath = $audioDir . '/' . $uniqueName;

            if (@move_uploaded_file((string) $upload['tmp_name'], $destPath)) {
                $audioUrl = bz_url('data/attach/audio/' . $uniqueName);
                bz_audit_log('audio_upload', bz_pt('audio-player', 'audit_uploaded', ['file' => $uniqueName]));
                $audioMime = bz_audio_mime_for_ext($ext);
                $audioSize = $fileSize;
            }
        }
    }

    if ($audioUrl !== '') {
        $ext = strtolower(pathinfo((string) (parse_url($audioUrl, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
        $xfields['audio_url'] = $audioUrl;
        $xfields['audio_title'] = $audioTitle;
        $xfields['audio_duration'] = $audioDur;
        $xfields['audio_mime'] = $audioMime !== '' ? $audioMime : bz_audio_mime_for_ext($ext);
        $xfields['audio_size'] = $audioSize;
    }

    return $xfields;
}, 10);

// 4. Вывод HTML5-плеера после тела поста
bz_add_filter('post_after_content', function (string $html, array $post): string {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $url = (string) ($xf['audio_url'] ?? '');
    if ($url === '') {
        return $html;
    }
    return $html . bz_audio_render_player(
        $url,
        (string) ($xf['audio_title'] ?? ''),
        (string) ($xf['audio_duration'] ?? ''),
        (string) ($xf['audio_mime'] ?? '')
    );
});

// 5. Поддержка шорткода [audio url="..." title="..." duration="..."] в тексте поста
bz_add_filter('post_content', function (string $content): string {
    if (!str_contains($content, '[audio')) {
        return $content;
    }
    return (string) preg_replace_callback('/\[audio\s+([^\]]+)\]/i', function (array $m): string {
        $attrsRaw = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $attrs = [];
        if (preg_match_all('/([a-zA-Z0-9_\-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/', $attrsRaw, $pairs, PREG_SET_ORDER)) {
            foreach ($pairs as $p) {
                $val = $p[2] !== '' ? $p[2] : ($p[3] !== '' ? $p[3] : ($p[4] ?? ''));
                $attrs[strtolower($p[1])] = $val;
            }
        }
        $url = (string) ($attrs['url'] ?? $attrs['src'] ?? '');
        if ($url === '') {
            return '';
        }
        return bz_audio_render_player($url, (string) ($attrs['title'] ?? ''), (string) ($attrs['duration'] ?? ''));
    }, $content);
});

// 6. Подкаст-тег <enclosure .../> в RSS 2.0
bz_add_filter('rss_item', function (string $extraXml, array $post): string {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $url = bz_audio_safe_url((string) ($xf['audio_url'] ?? ''));
    if ($url === '') {
        return $extraXml;
    }
    $ext = strtolower(pathinfo((string) (parse_url($url, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
    $mime = (string) ($xf['audio_mime'] ?? bz_audio_mime_for_ext($ext));
    $length = max(0, (int) ($xf['audio_size'] ?? 0));
    $enclosure = '        <enclosure url="' . bz_e($url) . '" length="' . $length . '" type="' . bz_e($mime) . '" />';
    return $extraXml !== '' ? ($extraXml . "\n" . $enclosure) : $enclosure;
});

/**
 * Безопасная загрузка аудиофайла в data/attach/audio/ (используется и в админке, и в REST API).
 *
 * @return array{ok: bool, error: string, audio: array}
 */
function bz_audio_process_upload(array $upload, string $title = '', string $duration = ''): array
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($upload['tmp_name'])) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_not_uploaded'), 'audio' => []];
    }

    $origName = (string) ($upload['name'] ?? '');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExt = ['mp3', 'm4a', 'ogg', 'wav', 'opus'];
    $allowedMimes = ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'video/mp4', 'audio/ogg', 'application/ogg', 'audio/wav', 'audio/x-wav', 'audio/opus', 'audio/webm'];
    $maxBytes = 50 * 1024 * 1024; // 50 МБ
    $fileSize = (int) ($upload['size'] ?? 0);

    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_ext_not_allowed'), 'audio' => []];
    }
    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_file_size'), 'audio' => []];
    }
    $tmpPath = (string) $upload['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_invalid_upload'), 'audio' => []];
    }
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        if ($fi !== false) {
            $detectedMime = strtolower((string) @finfo_file($fi, $tmpPath));
        }
    }
    if ($detectedMime === '' || !in_array($detectedMime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_invalid_mime'), 'audio' => []];
    }

    $audioDir = rtrim(data_directory, '/\\') . '/attach/audio';
    if (!is_dir($audioDir)) {
        @mkdir($audioDir, BZ_CHMOD_DIR, true);
    }
    $htPath = $audioDir . '/.htaccess';
    if (!is_file($htPath)) {
        @file_put_contents(
            $htPath,
            "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_headers.c>\n    Header set X-Content-Type-Options \"nosniff\"\n</IfModule>\n"
            . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n"
            . "<FilesMatch \"\\.(mp3|m4a|ogg|wav|opus)$\">\n"
            . "    <IfModule mod_authz_core.c>\n        Require all granted\n    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n        Allow from all\n    </IfModule>\n"
            . "</FilesMatch>\n"
        );
    }

    $baseSlug = bz_slugify(pathinfo($origName, PATHINFO_FILENAME));
    $uniqueName = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '-' . mb_substr($baseSlug, 0, 40, 'UTF-8') . '.' . $ext;
    $destPath = $audioDir . '/' . $uniqueName;

    if (!@move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'error' => bz_pt('audio-player', 'err_save_failed'), 'audio' => []];
    }
    bz_audit_log('audio_upload', bz_pt('audio-player', 'audit_uploaded_api', ['file' => $uniqueName]));

    return [
        'ok'    => true,
        'error' => '',
        'audio' => [
            'url'      => bz_url('data/attach/audio/' . $uniqueName),
            'title'    => trim($title),
            'duration' => trim($duration),
            'mime'     => bz_audio_mime_for_ext($ext),
            'size'     => $fileSize,
        ],
    ];
}

// 7. REST API интеграция (capabilities, serialize, save, POST api.php?action=upload_audio)
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['audio_podcast'] = true;
    return $caps;
});

bz_add_filter('api_serialize_post', function (array $payload, array $post): array {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $url = bz_audio_safe_url((string) ($xf['audio_url'] ?? ''));
    if ($url !== '') {
        $ext = strtolower(pathinfo((string) (parse_url($url, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
        $payload['audio'] = [
            'url'      => $url,
            'title'    => (string) ($xf['audio_title'] ?? ''),
            'duration' => (string) ($xf['audio_duration'] ?? ''),
            'mime'     => (string) ($xf['audio_mime'] ?? bz_audio_mime_for_ext($ext)),
            'size'     => (int) ($xf['audio_size'] ?? 0),
        ];
    }
    return $payload;
});

bz_add_filter('api_save_post', function (array $xfields, array $data): array {
    if (array_key_exists('audio_url', $data)) {
        $url = bz_audio_safe_url((string) $data['audio_url']);
        if ($url === '') {
            unset($xfields['audio_url'], $xfields['audio_title'], $xfields['audio_duration'], $xfields['audio_mime'], $xfields['audio_size']);
            return $xfields;
        }
        $ext = strtolower(pathinfo((string) (parse_url($url, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
        $xfields['audio_url'] = $url;
        if (array_key_exists('audio_title', $data)) {
            $xfields['audio_title'] = trim((string) $data['audio_title']);
        }
        if (array_key_exists('audio_duration', $data)) {
            $xfields['audio_duration'] = trim((string) $data['audio_duration']);
        }
        if (array_key_exists('audio_mime', $data)) {
            $xfields['audio_mime'] = trim((string) $data['audio_mime']) ?: bz_audio_mime_for_ext($ext);
        } elseif (empty($xfields['audio_mime'])) {
            $xfields['audio_mime'] = bz_audio_mime_for_ext($ext);
        }
        if (array_key_exists('audio_size', $data)) {
            $xfields['audio_size'] = max(0, (int) $data['audio_size']);
        }
    }
    return $xfields;
});

bz_add_action('api_action_upload_audio', function (array $ctx): void {
    if (($ctx['method'] ?? '') !== 'POST') {
        bz_api_json(405, ['ok' => false, 'error' => bz_pt('audio-player', 'err_api_method')]);
    }
    if (empty($ctx['is_authed'])) {
        bz_api_json(401, ['ok' => false, 'error' => bz_pt('audio-player', 'err_api_auth')]);
    }
    $files = (array) ($ctx['files'] ?? []);
    $file = $files['file'] ?? $files['audio'] ?? null;
    if (!is_array($file)) {
        bz_api_json(400, ['ok' => false, 'error' => bz_pt('audio-player', 'err_api_field')]);
    }
    $data = (array) ($ctx['data'] ?? []);
    $res = bz_audio_process_upload($file, (string) ($data['title'] ?? ''), (string) ($data['duration'] ?? ''));
    if (!$res['ok']) {
        bz_api_json(400, ['ok' => false, 'error' => $res['error']]);
    }
    bz_api_json(201, ['ok' => true, 'audio' => $res['audio']]);
});
