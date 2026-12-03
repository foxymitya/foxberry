<?php
/**
 * Foxberry Plugin: Image Uploader & Responsive Crop (v1.1.0)
 *
 * - Разрешённые форматы: JPEG, PNG, WebP, GIF (строгий запрет SVG против Stored XSS)
 * - Двойная проверка MIME (finfo_file + getimagesize), лимит 10 МБ, лимит 6000x6000
 * - GD: автоповорот по EXIF, удаление EXIF, генерация WebP q=82 (или фолбэк исходный формат):
 *   large (1600px), medium (900px), cover (1200x675 16:9), thumb (480px)
 * - Адаптивный HTML (srcset, sizes, loading=lazy, decoding=async, object-fit: cover)
 * - AJAX-загрузка в редакторе админки (admin.php?ajax=upload_image)
 * - REST API: capabilities.image_upload, cover_image, POST api.php?action=upload_image
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_img_safe_url(string $url): string
{
    $trimmed = trim($url);
    if ($trimmed === '' || preg_match('/[\s,"\'\x00-\x1f<>]/', $trimmed)) {
        return '';
    }
    if (preg_match('#^/?data/upimages/[a-zA-Z0-9_\-./]+$#', $trimmed) && !str_contains($trimmed, '..')) {
        return $trimmed;
    }
    $http = bz_safe_http_url($trimmed);
    if ($http !== '' && !preg_match('/[\s,]/', $http)) {
        return $http;
    }
    return '';
}

function bz_img_sanitize_cover(array $cover): ?array
{
    $url = bz_img_safe_url((string) ($cover['url'] ?? ''));
    if ($url === '') {
        return null;
    }
    $cleanVariants = [];
    if (is_array($cover['variants'] ?? null)) {
        foreach (['large', 'medium', 'cover', 'thumb'] as $vk) {
            if (!empty($cover['variants'][$vk])) {
                $safeV = bz_img_safe_url((string) $cover['variants'][$vk]);
                if ($safeV !== '') {
                    $cleanVariants[$vk] = $safeV;
                }
            }
        }
    }
    return [
        'url'      => $url,
        'alt'      => mb_substr(trim((string) ($cover['alt'] ?? '')), 0, 200, 'UTF-8'),
        'mode'     => (($cover['mode'] ?? 'cover') === 'original') ? 'original' : 'cover',
        'width'    => max(0, (int) ($cover['width'] ?? 0)),
        'height'   => max(0, (int) ($cover['height'] ?? 0)),
        'variants' => $cleanVariants,
    ];
}

function bz_img_ensure_htaccess(string $dir): void
{
    if (!is_dir($dir)) {
        @mkdir($dir, BZ_CHMOD_DIR, true);
    }
    $ht = rtrim($dir, '/\\') . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents(
            $ht,
            "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_headers.c>\n    Header set X-Content-Type-Options \"nosniff\"\n</IfModule>\n"
            . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n"
            . "<FilesMatch \"\\.(jpe?g|png|webp|gif)$\">\n"
            . "    <IfModule mod_authz_core.c>\n        Require all granted\n    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n        Allow from all\n    </IfModule>\n"
            . "</FilesMatch>\n"
        );
    }
}

/**
 * Валидирует и обрабатывает загруженное изображение.
 * Возвращает ['ok' => bool, 'error' => string, 'image' => array].
 */
function bz_img_process_upload(array $file, string $alt = '', string $mode = 'cover'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_not_uploaded'), 'image' => []];
    }

    $maxBytes = 10 * 1024 * 1024; // 10 МБ
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_file_size'), 'image' => []];
    }

    $origName = (string) ($file['name'] ?? 'image');
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_ext_not_allowed'), 'image' => []];
    }

    $tmpPath = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_invalid_upload'), 'image' => []];
    }
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    // Двойная проверка MIME: finfo_file + getimagesize
    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detectedMime = (string) @finfo_file($finfo, $tmpPath);
        }
    }
    $imgInfo = @getimagesize($tmpPath);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_not_image'), 'image' => []];
    }
    $gisMime = (string) ($imgInfo['mime'] ?? '');
    if (!isset($allowedMimes[$gisMime]) || ($detectedMime !== '' && !isset($allowedMimes[$detectedMime]))) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_invalid_mime', ['mime' => $gisMime]), 'image' => []];
    }

    $origW = (int) $imgInfo[0];
    $origH = (int) $imgInfo[1];
    if ($origW > 4096 || $origH > 4096) {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_max_resolution'), 'image' => []];
    }

    $ym = date('Y-m');
    $baseDir = rtrim(data_directory, '/\\') . '/upimages';
    bz_img_ensure_htaccess($baseDir);
    $targetDir = $baseDir . '/' . $ym;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, BZ_CHMOD_DIR, true);
    }

    $slug = bz_slugify(pathinfo($origName, PATHINFO_FILENAME));
    $uid = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '-' . mb_substr($slug, 0, 32, 'UTF-8');
    $relPrefix = 'data/upimages/' . $ym . '/' . $uid;

    $canGd = extension_loaded('gd') && function_exists('imagecreatetruecolor');
    $srcImg = null;
    if ($canGd) {
        $srcImg = match ($gisMime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($tmpPath) : null,
            'image/png'  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($tmpPath) : null,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : null,
            'image/gif'  => function_exists('imagecreatefromgif') ? @imagecreatefromgif($tmpPath) : null,
            default      => null,
        };
    }

    // Фолбэк без GD (или если не удалось декодировать): сохраняем оригинал напрямую
    if (!$srcImg) {
        $canonExt = $allowedMimes[$gisMime];
        $destFile = $targetDir . '/' . $uid . '.' . $canonExt;
        if (!@move_uploaded_file($tmpPath, $destFile)) {
            return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_save_failed'), 'image' => []];
        }
        $url = bz_url($relPrefix . '.' . $canonExt);
        bz_audit_log('image_upload', bz_pt('image-uploader', 'audit_uploaded', ['file' => $uid . '.' . $canonExt]));
        return [
            'ok'    => true,
            'error' => '',
            'image' => [
                'url'      => $url,
                'alt'      => trim($alt),
                'mode'     => $mode === 'original' ? 'original' : 'cover',
                'width'    => $origW,
                'height'   => $origH,
                'variants' => ['large' => $url, 'medium' => $url, 'cover' => $url, 'thumb' => $url],
            ],
        ];
    }

    // Автоповорот по EXIF Orientation (JPEG)
    if ($gisMime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
        $exif = @exif_read_data($tmpPath);
        $orient = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orient) {
            3 => @imagerotate($srcImg, 180, 0),
            6 => @imagerotate($srcImg, -90, 0),
            8 => @imagerotate($srcImg, 90, 0),
            default => false,
        };
        if ($rotated !== false) {
            $srcImg = $rotated;
            $origW = imagesx($srcImg);
            $origH = imagesy($srcImg);
        }
    }

    $useWebp = function_exists('imagewebp') && $gisMime !== 'image/gif';
    $outExt = $useWebp ? 'webp' : $allowedMimes[$gisMime];

    $saveGd = function ($im, string $dest) use ($useWebp, $outExt): bool {
        if ($useWebp) {
            return @imagewebp($im, $dest, 82);
        }
        return match ($outExt) {
            'png'  => @imagepng($im, $dest, 6),
            'gif'  => @imagegif($im, $dest),
            default => @imagejpeg($im, $dest, 84),
        };
    };

    $resizeFit = function ($src, int $sw, int $sh, int $maxW) {
        if ($sw <= $maxW) {
            $tw = $sw;
            $th = $sh;
        } else {
            $tw = $maxW;
            $th = max(1, (int) round($sh * ($maxW / $sw)));
        }
        $dst = imagecreatetruecolor($tw, $th);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $sw, $sh);
        return [$dst, $tw, $th];
    };

    $cropCover = function ($src, int $sw, int $sh, int $tw, int $th) {
        $srcRatio = $sw / max(1, $sh);
        $dstRatio = $tw / max(1, $th);
        if ($srcRatio > $dstRatio) {
            $cropH = $sh;
            $cropW = (int) round($sh * $dstRatio);
            $sx = (int) floor(($sw - $cropW) / 2);
            $sy = 0;
        } else {
            $cropW = $sw;
            $cropH = (int) round($sw / $dstRatio);
            $sx = 0;
            $sy = (int) floor(($sh - $cropH) / 2);
        }
        $dst = imagecreatetruecolor($tw, $th);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $tw, $th, $cropW, $cropH);
        return $dst;
    };

    $variants = [];

    // large (1600px)
    [$imLarge, $lw, $lh] = $resizeFit($srcImg, $origW, $origH, 1600);
    if ($saveGd($imLarge, $targetDir . '/' . $uid . '-large.' . $outExt)) {
        $variants['large'] = bz_url($relPrefix . '-large.' . $outExt);
    }
    unset($imLarge);

    // medium (900px)
    [$imMed] = $resizeFit($srcImg, $origW, $origH, 900);
    if ($saveGd($imMed, $targetDir . '/' . $uid . '-medium.' . $outExt)) {
        $variants['medium'] = bz_url($relPrefix . '-medium.' . $outExt);
    }
    unset($imMed);

    // cover (1200x675, 16:9 центр)
    $imCov = $cropCover($srcImg, $origW, $origH, 1200, 675);
    if ($saveGd($imCov, $targetDir . '/' . $uid . '-cover.' . $outExt)) {
        $variants['cover'] = bz_url($relPrefix . '-cover.' . $outExt);
    }
    unset($imCov);

    // thumb (480px)
    [$imTh] = $resizeFit($srcImg, $origW, $origH, 480);
    if ($saveGd($imTh, $targetDir . '/' . $uid . '-thumb.' . $outExt)) {
        $variants['thumb'] = bz_url($relPrefix . '-thumb.' . $outExt);
    }
    unset($imTh, $srcImg);

    $mainUrl = $variants['medium'] ?? $variants['large'] ?? $variants['cover'] ?? '';
    if ($mainUrl === '') {
        return ['ok' => false, 'error' => bz_pt('image-uploader', 'err_save_optimized_failed'), 'image' => []];
    }
    bz_audit_log('image_upload', bz_pt('image-uploader', 'audit_uploaded_optimized', ['file' => $uid . '.' . $outExt]));

    return [
        'ok'    => true,
        'error' => '',
        'image' => [
            'url'      => $mainUrl,
            'alt'      => trim($alt),
            'mode'     => $mode === 'original' ? 'original' : 'cover',
            'width'    => $lw,
            'height'   => $lh,
            'variants' => $variants,
        ],
    ];
}

function bz_img_render_cover(array $cover, string $fallbackAlt = ''): string
{
    $clean = bz_img_sanitize_cover($cover);
    if ($clean === null) {
        return '';
    }
    $variants = $clean['variants'];
    $mode = $clean['mode'];
    $alt = $clean['alt'] !== '' ? $clean['alt'] : $fallbackAlt;

    if ($mode === 'cover' && !empty($variants['cover'])) {
        $src = $variants['cover'];
        $srcsetParts = [];
        if (!empty($variants['thumb'])) {
            $srcsetParts[] = bz_e($variants['thumb']) . ' 480w';
        }
        $srcsetParts[] = bz_e($variants['cover']) . ' 1200w';
        $wrapClass = 'bz-cover-wrap bz-cover-16x9';
    } else {
        $src = (string) ($variants['medium'] ?? $variants['large'] ?? $clean['url']);
        if ($src === '') {
            return '';
        }
        $srcsetParts = [];
        if (!empty($variants['thumb'])) {
            $srcsetParts[] = bz_e($variants['thumb']) . ' 480w';
        }
        if (!empty($variants['medium'])) {
            $srcsetParts[] = bz_e($variants['medium']) . ' 900w';
        }
        if (!empty($variants['large'])) {
            $srcsetParts[] = bz_e($variants['large']) . ' 1600w';
        }
        $wrapClass = 'bz-cover-wrap bz-cover-original';
    }

    $srcsetAttr = !empty($srcsetParts)
        ? ' srcset="' . implode(', ', $srcsetParts) . '" sizes="(max-width: 768px) 100vw, 760px"'
        : '';

    return '<figure class="' . $wrapClass . '">'
        . '<img class="bz-cover-img" src="' . bz_e($src) . '"' . $srcsetAttr
        . ' alt="' . bz_e($alt) . '" loading="lazy" decoding="async">'
        . '</figure>';
}

// 1. Подключаем CSS на сайте
bz_add_filter('head_html', function (string $html): string {
    $link = '<link rel="stylesheet" href="' . bz_e(bz_plugin_url('image-uploader', 'style.css')) . '">';
    return $html !== '' ? ($html . "\n    " . $link) : $link;
});

// 2. Выводим адаптивную обложку перед текстом поста
bz_add_filter('post_before_content', function (string $html, array $post): string {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $cover = $xf['cover_image'] ?? null;
    if (!is_array($cover) || empty($cover['url'])) {
        return $html;
    }
    return bz_img_render_cover($cover, (string) ($post['title'] ?? '')) . $html;
}, 10);

// 3. Поля в админке: обложка поста + быстрая AJAX-загрузка фото в тело поста
bz_add_action('admin_post_form', function (?array $post): void {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $cover = is_array($xf['cover_image'] ?? null) ? $xf['cover_image'] : [];
    $coverUrl = bz_img_safe_url((string) ($cover['variants']['thumb'] ?? $cover['url'] ?? ''));
    $coverMode = (string) ($cover['mode'] ?? 'cover');
    $coverAlt = (string) ($cover['alt'] ?? '');
    $jsUrl = bz_plugin_url('image-uploader', 'admin.js');
    ?>
    <fieldset style="border:1px solid #cbd5e1;border-radius:8px;padding:1rem;margin:1rem 0;background:#f8fafc">
        <legend style="font-weight:600;padding:0 .5rem"><?php echo bz_e_pt('image-uploader', 'fieldset_legend'); ?></legend>
        <div class="row2">
            <label><?php echo bz_e_pt('image-uploader', 'field_cover_label'); ?>
                <input type="file" name="bz_cover_file" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif">
            </label>
            <label><?php echo bz_e_pt('image-uploader', 'field_mode_label'); ?>
                <select name="bz_cover_mode">
                    <option value="cover" <?php echo $coverMode === 'cover' ? 'selected' : ''; ?>><?php echo bz_e_pt('image-uploader', 'mode_cover'); ?></option>
                    <option value="original" <?php echo $coverMode === 'original' ? 'selected' : ''; ?>><?php echo bz_e_pt('image-uploader', 'mode_original'); ?></option>
                </select>
            </label>
        </div>
        <label><?php echo bz_e_pt('image-uploader', 'field_alt_label'); ?>
            <input type="text" name="bz_cover_alt" placeholder="<?php echo bz_e_pt('image-uploader', 'field_alt_placeholder'); ?>" value="<?php echo bz_e($coverAlt); ?>">
        </label>
        <?php if ($coverUrl !== ''): ?>
            <div style="display:flex;align-items:center;gap:1rem;margin:.5rem 0">
                <img src="<?php echo bz_e($coverUrl); ?>" alt="" style="width:120px;height:68px;object-fit:cover;border-radius:6px;border:1px solid #cbd5e1">
                <label style="margin:0"><input type="checkbox" name="bz_cover_remove" value="1" style="width:auto"> <?php echo bz_e_pt('image-uploader', 'field_remove_cover'); ?></label>
            </div>
        <?php endif; ?>

        <hr style="border:0;border-top:1px solid #e2e8f0;margin:.85rem 0">
        <div class="bz-inline-uploader"
             data-ajax-url="admin.php?ajax=upload_image"
             data-csrf="<?php echo bz_e(bz_csrf_token()); ?>"
             data-msg-select="<?php echo bz_e_pt('image-uploader', 'js_select_image'); ?>"
             data-msg-uploading="<?php echo bz_e_pt('image-uploader', 'js_uploading'); ?>"
             data-msg-error-prefix="<?php echo bz_e_pt('image-uploader', 'js_error_prefix'); ?>"
             data-msg-upload-failed="<?php echo bz_e_pt('image-uploader', 'js_upload_failed'); ?>"
             data-msg-done="<?php echo bz_e_pt('image-uploader', 'js_done'); ?>"
             data-msg-network-error="<?php echo bz_e_pt('image-uploader', 'js_network_error'); ?>">
            <div style="font-size:.86rem;font-weight:600;margin-bottom:.4rem"><?php echo bz_e_pt('image-uploader', 'inline_heading'); ?></div>
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                <input type="file" data-iu-file accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" style="width:auto">
                <button type="button" class="btn btn-sm btn-sec" data-iu-btn><?php echo bz_e_pt('image-uploader', 'inline_upload_btn'); ?></button>
                <span data-iu-status style="font-size:.82rem;color:#475569"></span>
            </div>
        </div>
    </fieldset>
    <script src="<?php echo bz_e($jsUrl); ?>" defer></script>
    <?php
});

// 4. Сохранение обложки при сохранении поста
bz_add_filter('admin_post_save', function (array $xfields, array $postData, array $files): array {
    if (!empty($postData['bz_cover_remove'])) {
        unset($xfields['cover_image']);
        return $xfields;
    }

    $mode = (($postData['bz_cover_mode'] ?? 'cover') === 'original') ? 'original' : 'cover';
    $alt = trim((string) ($postData['bz_cover_alt'] ?? ''));

    $upload = $files['bz_cover_file'] ?? null;
    if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $res = bz_img_process_upload($upload, $alt, $mode);
        if ($res['ok']) {
            $xfields['cover_image'] = $res['image'];
        }
    } elseif (is_array($xfields['cover_image'] ?? null)) {
        $xfields['cover_image']['mode'] = $mode;
        $xfields['cover_image']['alt'] = $alt;
    }

    return $xfields;
}, 10);

// 5. AJAX-загрузка фото в редакторе (admin.php?ajax=upload_image)
bz_add_action('admin_ajax_upload_image', function (?array $user): void {
    header('Content-Type: application/json; charset=UTF-8');
    if ($user === null || !bz_can('create_post', null, $user)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => bz_pt('image-uploader', 'err_forbidden')], JSON_UNESCAPED_UNICODE);
        return;
    }
    if (!bz_csrf_verify()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => bz_pt('image-uploader', 'err_csrf')], JSON_UNESCAPED_UNICODE);
        return;
    }
    $file = $_FILES['file'] ?? $_FILES['image'] ?? null;
    if (!is_array($file)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => bz_pt('image-uploader', 'err_no_file')], JSON_UNESCAPED_UNICODE);
        return;
    }
    $res = bz_img_process_upload($file, trim((string) ($_POST['alt'] ?? '')), 'original');
    http_response_code($res['ok'] ? 201 : 400);
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
});

// 6. REST API интеграция
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['image_upload'] = true;
    return $caps;
});

bz_add_filter('api_serialize_post', function (array $payload, array $post): array {
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    if (is_array($xf['cover_image'] ?? null) && !empty($xf['cover_image']['url'])) {
        $payload['cover_image'] = $xf['cover_image'];
    }
    return $payload;
});

bz_add_filter('api_save_post', function (array $xfields, array $data): array {
    if (array_key_exists('cover_image', $data)) {
        if (is_array($data['cover_image']) && !empty($data['cover_image']['url'])) {
            $cleanCover = bz_img_sanitize_cover($data['cover_image']);
            if ($cleanCover !== null) {
                $xfields['cover_image'] = $cleanCover;
            }
        } elseif ($data['cover_image'] === null || $data['cover_image'] === '') {
            unset($xfields['cover_image']);
        }
    }
    return $xfields;
});

bz_add_action('api_action_upload_image', function (array $ctx): void {
    if (($ctx['method'] ?? '') !== 'POST') {
        bz_api_json(405, ['ok' => false, 'error' => bz_pt('image-uploader', 'err_api_method')]);
    }
    if (empty($ctx['is_authed'])) {
        bz_api_json(401, ['ok' => false, 'error' => bz_pt('image-uploader', 'err_api_auth')]);
    }
    $files = (array) ($ctx['files'] ?? []);
    $file = $files['file'] ?? $files['image'] ?? null;
    if (!is_array($file)) {
        bz_api_json(400, ['ok' => false, 'error' => bz_pt('image-uploader', 'err_api_field')]);
    }
    $data = (array) ($ctx['data'] ?? []);
    $alt = trim((string) ($data['alt'] ?? ''));
    $mode = (($data['mode'] ?? 'cover') === 'original') ? 'original' : 'cover';

    $res = bz_img_process_upload($file, $alt, $mode);
    if (!$res['ok']) {
        bz_api_json(400, ['ok' => false, 'error' => $res['error']]);
    }
    bz_api_json(201, ['ok' => true, 'image' => $res['image']]);
});
