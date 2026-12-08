<?php
/**
 * Foxberry — единая точка инициализации ядра.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

require_once __DIR__ . '/defined.inc.php';

// Загрузка конфигурации (data/config.php или фолбэк на data/config.example.php)
$defaultConfig = require config_example_file;
if (is_file(config_file)) {
    $localConfig = require config_file;
    $config = is_array($localConfig) ? array_merge($defaultConfig, $localConfig) : $defaultConfig;
} else {
    $config = $defaultConfig;
}

date_default_timezone_set((string) ($config['timezone'] ?? 'Europe/Moscow'));
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

require_once includes_directory . '/functions.inc.php';
require_once includes_directory . '/i18n.inc.php';
require_once includes_directory . '/markdown.inc.php';
require_once includes_directory . '/cache.inc.php';
require_once databases_directory . '/flatfile.inc.php';
require_once includes_directory . '/backup.inc.php';
require_once includes_directory . '/updater.inc.php';
require_once includes_directory . '/catalog.inc.php';
require_once includes_directory . '/totp.inc.php';
require_once includes_directory . '/auth.inc.php';
require_once includes_directory . '/captcha.inc.php';
require_once includes_directory . '/plugins.inc.php';
require_once includes_directory . '/menu.inc.php';
require_once includes_directory . '/theme.inc.php';

bz_load_active_plugins();
