<?php
/**
 * Foxberry Plugin: Author Note & Spoiler Banner (v1.1.0)
 *
 * - Добавляет в админку поле «Плашка-комментарий автора» и чекбокс «Скрыть оригинал под спойлер»
 * - На фронте: включает нативный тег [author-note] (обычный режим) или оборачивает тело поста в раскрываемый спойлер
 * - В REST API: регистрирует capability author_note, сериализацию и сохранение author_note / author_note_spoiler
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_an_get_note(array $post): string
{
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    $fromXf = trim((string) ($xf['author_note'] ?? ''));
    return $fromXf !== '' ? $fromXf : trim((string) ($post['author_note'] ?? ''));
}

function bz_an_is_spoiler(array $post): bool
{
    $xf = is_array($post['xfields'] ?? null) ? $post['xfields'] : [];
    return !empty($xf['author_note_spoiler']);
}

// 1. Подключаем CSS и JS в <head>
bz_add_filter('head_html', function (string $html): string {
    $css = '<link rel="stylesheet" href="' . bz_e(bz_plugin_url('author-note', 'style.css')) . '">';
    $js  = '<script src="' . bz_e(bz_plugin_url('author-note', 'script.js')) . '" defer></script>';
    $chunk = $css . "\n    " . $js;
    return $html !== '' ? ($html . "\n    " . $chunk) : $chunk;
});

// 2. Включаем нативный блок [author-note] в шаблонах тем (если не включён спойлер-обёртка плагина)
bz_add_filter('post_author_note_enabled', function (bool $enabled, array $post): bool {
    return bz_an_get_note($post) !== '' && !bz_an_is_spoiler($post);
}, 10);

// 3. В режиме спойлера оборачиваем тело поста в интерактивный спойлер с плашкой
bz_add_filter('post_content', function (string $content, array $post, string $field): string {
    $note = bz_an_get_note($post);
    if ($note === '' || !bz_an_is_spoiler($post) || trim($content) === '') {
        return $content;
    }
    $format = (string) ($post['format'] ?? 'html');
    $noteHtml = $format === 'markdown' ? bz_render_markdown($note) : nl2br(bz_e($note));

    $stateHidden = bz_e_pt('author-note', 'state_hidden');
    $stateShown  = bz_e_pt('author-note', 'state_shown');
    $labelShow   = bz_e_pt('author-note', 'btn_show_original');
    $labelHide   = bz_e_pt('author-note', 'btn_hide_original');

    return '<div class="bz-an-spoiler" data-an-spoiler>'
        . '<div class="bz-an-banner">'
        . '<div class="bz-an-head"><strong>' . bz_e_pt('author-note', 'banner_title') . '</strong>'
        . '<span class="bz-an-pill" data-an-state data-state-hidden="' . $stateHidden . '" data-state-shown="' . $stateShown . '">' . $stateHidden . '</span></div>'
        . '<div class="bz-an-body">' . $noteHtml . '</div>'
        . '<button type="button" class="bz-an-toggle" data-an-toggle data-label-show="' . $labelShow . '" data-label-hide="' . $labelHide . '" aria-expanded="false">' . $labelShow . '</button>'
        . '</div>'
        . '<div class="bz-an-content is-collapsed" data-an-content>' . $content . '</div>'
        . '</div>';
}, 20);

// 4. Поля в админке (addnews / editnews)
bz_add_action('admin_post_form', function (?array $post): void {
    $note = $post ? bz_an_get_note($post) : '';
    $spoiler = $post ? bz_an_is_spoiler($post) : false;
    ?>
    <fieldset style="border:1px solid #fde68a;border-radius:8px;padding:1rem;margin:1rem 0;background:#fefce8">
        <legend style="font-weight:600;padding:0 .5rem;color:#92400e"><?php echo bz_e_pt('author-note', 'admin_legend'); ?></legend>
        <label><?php echo bz_e_pt('author-note', 'admin_note_label'); ?>
            <textarea name="bz_author_note" placeholder="<?php echo bz_e_pt('author-note', 'admin_note_placeholder'); ?>"><?php echo bz_e($note); ?></textarea>
        </label>
        <label style="margin-bottom:0">
            <input type="checkbox" name="bz_author_note_spoiler" value="1" style="width:auto" <?php echo $spoiler ? 'checked' : ''; ?>>
            <?php echo bz_e_pt('author-note', 'admin_spoiler_label'); ?>
        </label>
    </fieldset>
    <?php
});

// 5. Сохранение в xfields (и ядро синхронизирует author_note в news)
bz_add_filter('admin_post_save', function (array $xfields, array $postData): array {
    $note = trim((string) ($postData['bz_author_note'] ?? ''));
    $spoiler = !empty($postData['bz_author_note_spoiler']);
    $xfields['author_note'] = $note;
    $xfields['author_note_spoiler'] = $spoiler;
    return $xfields;
}, 10);

// 6. REST API интеграция (только пока плагин включён)
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['author_note'] = true;
    return $caps;
});

bz_add_filter('api_serialize_post', function (array $payload, array $post): array {
    $payload['author_note'] = bz_an_get_note($post);
    $payload['author_note_spoiler'] = bz_an_is_spoiler($post);
    return $payload;
});

bz_add_filter('api_save_post', function (array $xfields, array $data): array {
    if (array_key_exists('author_note', $data)) {
        $xfields['author_note'] = trim((string) $data['author_note']);
    }
    if (array_key_exists('author_note_spoiler', $data)) {
        $xfields['author_note_spoiler'] = !empty($data['author_note_spoiler']);
    }
    return $xfields;
});
