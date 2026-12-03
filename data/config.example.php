<?php
/**
 * Foxberry — пример конфигурации.
 * Скопируйте этот файл в data/config.php и настройте под свой блог.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

return [
    // Основные настройки сайта
    'site_title'       => 'Foxberry',
    'site_subtitle'    => 'Олдскульный flat-file блог на PHP 8',
    'site_description' => 'Архивный блог и дневник без СУБД',
    'site_url'         => '', // Например: https://example.com (без завершающего слэша)
    'language'         => 'ru', // Язык интерфейса из lang/<locale>.json (ru, en, es, ja и др.)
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

    // Кэширование и резервное копирование
    'cache_enabled'           => true,
    'cache_ttl'               => 600, // Секунд (10 минут)
    'backup_keep_last'        => 15,  // Сколько последних бэкапов хранить (0 = без автоочистки)

    // Активные плагины из папки plugins/<slug>/ и их настройки
    'active_plugins'          => [],
    'plugins_settings'        => [],

    // Проверка и установка обновлений с GitHub Releases
    'update_check_enabled'    => true,
    'update_repo'             => 'foxymitya/foxberry',

    // Опциональная карта подписей для машинных ключей источников (обратная совместимость с архивами/API)
    'sources_map' => [
        'manual' => 'Блог',
        'api'    => 'API',
    ],
];
