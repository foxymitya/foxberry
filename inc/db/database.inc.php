<?php
/**
 * Foxberry — схема flat-file таблиц.
 * Портировано и расширено на базе inc/db/database.inc.php из Strawberry 1.1.3 (GPLv2).
 * Добавлены нативные архивные поля: source, source_url, tags, moderation_status, author_note, xfields.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

return [
    'users' => [
        'id'           => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'date'         => ['type' => 'int', 'default' => 0],
        'usergroup'    => ['type' => 'int', 'default' => 4], // 1=creator, 2=admin, 3=editor, 4=author
        'username'     => ['type' => 'string', 'default' => ''],
        'password'     => ['type' => 'string', 'default' => ''], // password_hash()
        'name'         => ['type' => 'string', 'default' => ''],
        'mail'         => ['type' => 'string', 'default' => ''],
        'publications' => ['type' => 'int', 'default' => 0],
        'hide_mail'    => ['type' => 'bool', 'default' => 1],
        'avatar'       => ['type' => 'string', 'default' => ''],
        'last_visit'   => ['type' => 'int', 'default' => 0],
        'homepage'     => ['type' => 'string', 'default' => ''],
        'location'             => ['type' => 'string', 'default' => ''],
        'about'                => ['type' => 'text', 'default' => ''],
        'deleted'              => ['type' => 'bool', 'default' => 0],
        // 2FA (TOTP RFC 6238)
        'totp_enabled'         => ['type' => 'bool', 'default' => 0],
        'totp_secret'          => ['type' => 'string', 'default' => ''],
        'totp_recovery_hashes' => ['type' => 'array', 'default' => []],
        'totp_last_step'       => ['type' => 'int', 'default' => 0],
    ],

    'categories' => [
        'id'          => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'name'        => ['type' => 'string', 'default' => ''],
        'icon'        => ['type' => 'string', 'default' => ''],
        'url'         => ['type' => 'string', 'default' => ''],
        'parent'      => ['type' => 'int', 'default' => 0],
        'level'       => ['type' => 'int', 'default' => 0],
        'template'    => ['type' => 'string', 'default' => ''],
        'description' => ['type' => 'text', 'default' => ''],
    ],

    'comments' => [
        'id'       => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'date'     => ['type' => 'int', 'default' => 0],
        'author'   => ['type' => 'string', 'default' => ''],
        'mail'     => ['type' => 'string', 'default' => ''],
        'homepage' => ['type' => 'string', 'default' => ''],
        'ip'       => ['type' => 'string', 'default' => ''],
        'comment'  => ['type' => 'text', 'default' => ''],
        'reply'    => ['type' => 'text', 'default' => ''],
        'post_id'   => ['type' => 'int', 'default' => 0],
        'user_id'   => ['type' => 'int', 'default' => 0],
        'user_role' => ['type' => 'int', 'default' => 0],
        'parent'    => ['type' => 'int', 'default' => 0],
        'approved'  => ['type' => 'bool', 'default' => 1],
    ],

    'news' => [
        'id'                => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'date'              => ['type' => 'int', 'default' => 0],
        'author'            => ['type' => 'string', 'default' => ''],
        'author_id'         => ['type' => 'int', 'default' => 0],
        'title'             => ['type' => 'string', 'default' => ''],
        'short'             => ['type' => 'int', 'default' => 0],
        'full'              => ['type' => 'int', 'default' => 0],
        'avatar'            => ['type' => 'string', 'default' => ''],
        'category'          => ['type' => 'string', 'default' => ''],
        'url'               => ['type' => 'string', 'default' => ''],
        'views'             => ['type' => 'int', 'default' => 0],
        'comments'          => ['type' => 'int', 'default' => 0],
        'hidden'            => ['type' => 'bool', 'default' => 0],
        'sticky'            => ['type' => 'bool', 'default' => 0],
        // Нативные поля архива Foxberry:
        'source'            => ['type' => 'string', 'default' => 'manual'],
        'source_url'        => ['type' => 'string', 'default' => ''],
        'external_id'       => ['type' => 'string', 'default' => ''],
        'tags'              => ['type' => 'array', 'default' => []],
        'moderation_status' => ['type' => 'string', 'default' => 'approved'], // approved|pending|hidden|edited
        'author_note'       => ['type' => 'text', 'default' => ''],
        'format'            => ['type' => 'string', 'default' => 'html'], // html|markdown
        'xfields'           => ['type' => 'array', 'default' => []],
        // Статические страницы / разделы сайта (вне ленты блога):
        'post_type'         => ['type' => 'string', 'default' => 'post'], // post|page
        'show_in_nav'       => ['type' => 'bool', 'default' => 0],
        'nav_order'         => ['type' => 'int', 'default' => 0],
        'allow_comments'    => ['type' => 'bool', 'default' => 1],
    ],

    'story' => [
        'post_id' => ['type' => 'int', 'primary' => 1],
        'short'   => ['type' => 'text', 'default' => ''],
        'full'    => ['type' => 'text', 'default' => ''],
    ],

    'usergroups' => [
        'id'          => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'name'        => ['type' => 'string', 'default' => ''],
        'access'      => ['type' => 'string', 'default' => ''],
        'permissions' => ['type' => 'array', 'default' => []],
    ],

    'ipban' => [
        'ip'    => ['type' => 'string', 'default' => ''],
        'count' => ['type' => 'int', 'default' => 0],
    ],

    'flood' => [
        'date'    => ['type' => 'int', 'default' => 0],
        'ip'      => ['type' => 'string', 'default' => ''],
        'post_id' => ['type' => 'int', 'default' => 0],
    ],

    'audit_log' => [
        'id'       => ['type' => 'int', 'auto_increment' => 1, 'primary' => 1],
        'date'     => ['type' => 'int', 'default' => 0],
        'user_id'  => ['type' => 'int', 'default' => 0],
        'username' => ['type' => 'string', 'default' => ''],
        'role'     => ['type' => 'int', 'default' => 0],
        'action'   => ['type' => 'string', 'default' => ''],
        'details'  => ['type' => 'text', 'default' => ''],
        'ip'       => ['type' => 'string', 'default' => ''],
    ],
];
