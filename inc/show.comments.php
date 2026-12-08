<?php
/**
 * Foxberry — рендер и добавление комментариев.
 * Переосмыслено на базе inc/show.comments.php и inc/show.add-comment.php из Strawberry 1.1.3 (GPLv2).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_handle_comment_submit(int $postId): array
{
    global $sql;

    if (!bz_config('comments_enabled', true)) {
        return ['error' => bz_t('comments.disabled')];
    }
    if (!bz_csrf_verify()) {
        return ['error' => bz_t('error.csrf')];
    }

    // Проверяем, что целевая запись публично доступна и на ней разрешены комментарии
    if (function_exists('bz_query_posts')) {
        $targetRes = bz_query_posts(['id' => $postId, 'post_type' => 'any', 'per_page' => 1]);
        $targetRow = $targetRes['posts'][0] ?? null;
        if ($targetRow === null || (bz_is_page($targetRow) && empty($targetRow['allow_comments']))) {
            return ['error' => bz_t('comments.disabled')];
        }
    }

    $loggedUser = bz_current_user();

    if ($loggedUser !== null) {
        $author = bz_user_display_name($loggedUser);
        $mail = trim((string) ($loggedUser['mail'] ?? ''));
        $homepage = trim((string) ($loggedUser['homepage'] ?? ''));
    } else {
        $author = trim((string) ($_POST['author'] ?? ''));
        $mail = trim((string) ($_POST['mail'] ?? ''));
        $homepage = trim((string) ($_POST['homepage'] ?? ''));
    }
    $comment = trim((string) ($_POST['comment'] ?? ''));

    // Проверка гибридной капчи (honeypot + builtin/turnstile/hcaptcha; авторизованные пользователи обходят)
    $captchaErr = bz_captcha_verify();
    if ($captchaErr !== null) {
        return ['error' => $captchaErr];
    }
    if ($author === '' || $comment === '') {
        return ['error' => bz_t('comments.required_fields')];
    }

    // Проверка флуда (для гостей)
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $floodTime = (int) bz_config('flood_time', 30);
    if ($loggedUser === null && $floodTime > 0) {
        $recent = $sql->select(['table' => 'flood', 'where' => ['ip' => $ip]]);
        foreach ($recent as $f) {
            if (time() - (int) ($f['date'] ?? 0) < $floodTime) {
                return ['error' => bz_t('comments.flood_error')];
            }
        }
    }

    $approved = ($loggedUser !== null || !bz_config('comments_moderate', false)) ? 1 : 0;
    $userId = (int) ($loggedUser['id'] ?? 0);
    $userRole = $loggedUser !== null ? bz_user_role($loggedUser) : 0;

    $newCommentId = $sql->insert([
        'table'  => 'comments',
        'values' => [
            'date'      => time(),
            'author'    => mb_substr($author, 0, 80, 'UTF-8'),
            'mail'      => mb_substr($mail, 0, 120, 'UTF-8'),
            'homepage'  => mb_substr($homepage, 0, 200, 'UTF-8'),
            'ip'        => $ip,
            'comment'   => mb_substr($comment, 0, 4000, 'UTF-8'),
            'reply'     => '',
            'post_id'   => $postId,
            'user_id'   => $userId,
            'user_role' => $userRole,
            'parent'    => 0,
            'approved'  => $approved,
        ],
    ]);

    bz_audit_log(
        'comment_add',
        'Комментарий #' . (int) $newCommentId . ' к посту #' . $postId . ' от ' . $author,
        $loggedUser ?? ['id' => 0, 'username' => $author, 'usergroup' => 0]
    );

    $sql->delete(['table' => 'flood', 'where' => ['ip' => $ip]]);
    $sql->insert([
        'table'  => 'flood',
        'values' => ['date' => time(), 'ip' => $ip, 'post_id' => $postId],
    ]);

    // Пересчитываем счётчик комментариев поста
    $cnt = $sql->count(['table' => 'comments', 'where' => ['post_id' => $postId, 'approved' => 1]]);
    $sql->update([
        'table'  => 'news',
        'where'  => ['id' => $postId],
        'values' => ['comments' => $cnt],
    ]);
    bz_cache_clear();

    return [
        'success' => $approved
            ? bz_t('comments.added')
            : bz_t('comments.pending_moderation'),
    ];
}

function bz_render_comments(string $theme, int $postId): string
{
    global $sql;

    $comments = $sql->select([
        'table'   => 'comments',
        'where'   => ['post_id' => $postId, 'approved' => 1],
        'orderby' => ['date', 'ASC'],
    ]);

    $tpl = bz_tpl_translate(bz_load_tpl($theme, 'comment.tpl'), $theme);
    if (empty($comments)) {
        return '<p class="bz-muted">' . bz_e_t('comments.empty') . '</p>';
    }

    $gravatarEnabled = (bool) bz_config('gravatar_enabled', true);
    $gravatarSize = max(16, min(256, (int) bz_config('gravatar_size', 48)));
    $gravatarDefault = (string) bz_config('gravatar_default', 'retro');

    $out = '';
    foreach ($comments as $c) {
        $reply = trim((string) ($c['reply'] ?? ''));
        $authorName = (string) ($c['author'] ?? bz_t('role.guest'));
        $avatarUrl = '';
        $avatarImg = '';
        if ($gravatarEnabled) {
            $avatarUrl = bz_gravatar_url((string) ($c['mail'] ?? ''), $gravatarSize, $gravatarDefault);
            $avatarImg = '<img class="bz-avatar" src="' . bz_e($avatarUrl) . '" alt="' . bz_e($authorName) . '" width="' . $gravatarSize . '" height="' . $gravatarSize . '" loading="lazy">';
        }
        $userRole = (int) ($c['user_role'] ?? 0);
        $authorBadge = $userRole > 0
            ? '<span class="bz-role-badge bz-role-' . $userRole . '">' . bz_e(bz_role_label($userRole)) . '</span>'
            : '';
        $item = bz_tpl_block($tpl, 'reply', $reply !== '');
        $out .= strtr($item, [
            '{id}'           => (string) ((int) ($c['id'] ?? 0)),
            '{author}'       => bz_e($authorName),
            '{author-badge}' => $authorBadge,
            '{date}'         => bz_e(bz_format_date($c['date'] ?? 0)),
            '{comment}'      => nl2br(bz_e($c['comment'] ?? '')),
            '{reply}'        => nl2br(bz_e($reply)),
            '{avatar}'       => bz_e($avatarUrl),
            '{avatar-img}'   => $avatarImg,
        ]);
    }
    return $out;
}

function bz_render_comment_form(int $postId, array $flash = [], ?string $actionUrl = null): string
{
    if (!bz_config('comments_enabled', true)) {
        return '';
    }

    $msg = '';
    if (!empty($flash['error'])) {
        $msg = '<div class="bz-alert bz-alert-error">' . bz_e($flash['error']) . '</div>';
    } elseif (!empty($flash['success'])) {
        $msg = '<div class="bz-alert bz-alert-success">' . bz_e($flash['success']) . '</div>';
    }

    $action = bz_e($actionUrl !== null && $actionUrl !== '' ? $actionUrl : (bz_url('index.php', ['id' => $postId]) . '#comments'));
    $loggedUser = bz_current_user();

    $identityHtml = '';
    if ($loggedUser !== null) {
        $uName = bz_user_display_name($loggedUser);
        $uRole = bz_role_label(bz_user_role($loggedUser));
        $identityHtml = '<div class="bz-form-row bz-logged-as">' . bz_e_t('comments.logged_as') . ' <strong>' . bz_e($uName) . '</strong> '
            . '<span class="bz-role-badge bz-role-' . bz_user_role($loggedUser) . '">' . bz_e($uRole) . '</span></div>';
    } else {
        $identityHtml = '<div class="bz-form-row"><label>' . bz_e_t('comments.field_name') . '<input type="text" name="author" required maxlength="80"></label></div>'
            . '<div class="bz-form-row"><label>' . bz_e_t('comments.field_email') . '<input type="email" name="mail" maxlength="120"></label></div>';
    }

    return $msg
        . '<form class="bz-comment-form" method="post" action="' . $action . '">'
        . bz_csrf_field()
        . '<input type="hidden" name="action" value="add_comment">'
        . '<div style="display:none"><input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off"></div>'
        . $identityHtml
        . '<div class="bz-form-row"><label>' . bz_e_t('comments.field_text') . '<textarea name="comment" rows="4" required maxlength="4000"></textarea></label></div>'
        . bz_captcha_render_html()
        . '<button type="submit" class="bz-btn">' . bz_e_t('comments.submit') . '</button>'
        . '</form>';
}
