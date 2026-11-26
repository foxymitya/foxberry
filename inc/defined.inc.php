<?php
/**
 * Blogzilla — системные константы путей и версия движка.
 * Основано на inc/defined.inc.php из Strawberry 1.1.3 (GPLv2).
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

if (!defined('root_directory')) {
    define('root_directory', dirname(__DIR__));
}

define('BLOGZILLA_NAME', 'Blogzilla');
define('BLOGZILLA_VERSION', '1.0.0-alpha');
define('BLOGZILLA_BASED_ON', 'Strawberry 1.1.3 (CuteNews.RU)');

define('BZ_CHMOD_DIR', 0755);
define('BZ_CHMOD_FILE', 0644);

// Пользовательские и кэш-директории
define('data_directory', root_directory . '/data');
define('cache_directory', root_directory . '/cache');
define('backup_directory', root_directory . '/backup');

// Системные директории
define('includes_directory', root_directory . '/inc');
define('databases_directory', includes_directory . '/db');
define('modules_directory', includes_directory . '/mod');
define('themes_directory', root_directory . '/themes');

// Файлы конфигурации
define('config_file', data_directory . '/config.php');
define('config_example_file', data_directory . '/config.example.php');
