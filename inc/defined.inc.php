<?php
/**
 * Foxberry — системные константы путей и версия движка.
 * Основано на inc/defined.inc.php из Strawberry 1.1.3 (GPLv2).
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (!defined('root_directory')) {
    define('root_directory', dirname(__DIR__));
}

define('FOXBERRY_NAME', 'Foxberry');
define('FOXBERRY_VERSION', '1.2.0');
define('FOXBERRY_BASED_ON', 'Strawberry 1.1.3 (CuteNews.RU)');

// Роли пользователей (RBAC)
define('BZ_ROLE_CREATOR', 1); // Создатель — полные права, защищён от удаления/разжалования
define('BZ_ROLE_ADMIN',   2); // Админ — полные права, кроме управления Создателем
define('BZ_ROLE_EDITOR',  3); // Редактор — все посты (редактирование), без настроек/тем/пользователей
define('BZ_ROLE_AUTHOR',  4); // Автор — только собственные посты и свой профиль/2FA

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
define('plugins_directory', root_directory . '/plugins');
define('lang_directory', root_directory . '/lang');

// Файлы конфигурации
define('config_file', data_directory . '/config.php');
define('config_example_file', data_directory . '/config.example.php');
