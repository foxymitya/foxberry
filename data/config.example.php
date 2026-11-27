<?php
/**
 * Blogzilla — пример конфигурации.
 * Скопируйте этот файл в data/config.php и настройте под свой блог.
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

return [
    // Основные настройки сайта
    'site_title'       => 'Blogzilla',
    'site_subtitle'    => 'Олдскульный flat-file блог на PHP 8',
    'site_description' => 'Архивный блог и дневник без СУБД',
    'site_url'         => '', // Например: https://example.com (без завершающего слэша)
    'charset'          => 'UTF-8',
    'timezone'         => 'Europe/Moscow',

    // Активная тема из папки themes/<theme>/
    // Чтобы установить новую тему — просто скопируйте её папку в themes/ и укажите имя здесь или в админке.
    'theme'            => 'default',
    'allow_theme_preview' => true, // Разрешить предпросмотр темы через ?theme=<name>

    // Пагинация и отображение
    'posts_per_page'   => 10,
    'date_format'      => 'd.m.Y H:i',
    'show_hidden'      => false, // Показывать ли скрытые/неотмодерированные посты на фронте

    // Комментарии
    'comments_enabled' => true,
    'comments_moderate'=> false,
    'flood_time'       => 30, // Секунд между комментариями с одного IP

    // Gravatar для комментариев
    'gravatar_enabled' => true,
    'gravatar_default' => 'retro', // retro | identicon | mp | wavatar | monsterid
    'gravatar_size'    => 48,

    // Гибридная капча для комментариев
    'captcha_mode'       => 'builtin', // none | builtin | turnstile | hcaptcha
    'captcha_site_key'   => '',
    'captcha_secret_key' => '',

    // Приватный режим, техработы и защита от индексации
    'noindex_enabled'         => false,
    'site_lock_enabled'       => false,
    'site_lock_password_hash' => '', // Хэш пароля (password_hash), задаётся в админке
    'site_lock_title'         => 'Доступ ограничен',
    'site_lock_message'       => 'Сайт закрыт на технические работы или доступен только по паролю.',

    // REST JSON API (api.php)
    'api_enabled'             => false,
    'api_token_hash'          => '', // SHA-256 хэш токена, генерируется в админке

    // Отображение источников (подписи для бейджей в шаблонах)
    'sources' => [
        'livejournal'    => 'LiveJournal',
        'foxhaund_org'   => 'foxhaund.org',
        'mitya_cutenews' => 'CuteNews Archive',
        'tumblr'         => 'Tumblr',
        'twitter'        => 'Twitter',
        'api'            => 'API',
        'manual'         => 'Блог',
    ],
];
