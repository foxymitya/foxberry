<?php
/**
 * Foxberry — локальный роутер для встроенного PHP-сервера (php -S localhost:8080 router.php).
 * Обеспечивает работу ЧПУ (/about, /post/<slug>) и защиту служебных директорий аналогично .htaccess.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    exit('CLI built-in server only.');
}

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = (string) parse_url($uri, PHP_URL_PATH);
$rel = ltrim($path, '/');

// Блокируем доступ к внутренним каталогам и служебным файлам
if (
    preg_match('#^(inc|data/db|data/demo|tools|cache|backup|lang)(/|$)#i', $rel)
    || preg_match('#^data/config(\.example)?\.php$#i', $rel)
    || preg_match('#\.(json|ini|log|tpl|mdu)$#i', $rel)
) {
    http_response_code(403);
    exit('Forbidden');
}

// Существующий файл (статика или PHP-скрипт вроде admin.php, rss.php, api.php) — отдаём напрямую
$fullPath = __DIR__ . '/' . $rel;
if ($rel !== '' && is_file($fullPath)) {
    return false;
}

// Всё остальное маршрутизируем через index.php (ЧПУ /about, /post/<slug> или 404)
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
return true;
