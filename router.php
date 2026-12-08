<?php
/**
 * Foxberry — локальный роутер для встроенного PHP-сервера (php -S localhost:8080 router.php).
 * Обеспечивает работу ЧПУ (/about, /post/<slug>) и защиту служебных директорий/dotfiles аналогично .htaccess.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    exit('CLI built-in server only.');
}

$isBlockedRelPath = static function (string $relPath): bool {
    return (bool) (
        preg_match('#(^|/)\.#', $relPath)
        || preg_match('#^(inc|data/db|data/demo|tools|cache|backup|lang)(/|$)#i', $relPath)
        || preg_match('#^data/config(\.example)?\.php$#i', $relPath)
        || preg_match('#^router\.php$#i', $relPath)
        || preg_match('#\.(json|ini|log|tpl|mdu)$#i', $relPath)
    );
};

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$rawPath = (string) parse_url($uri, PHP_URL_PATH);
$decodedPath = rawurldecode($rawPath);

// Блокируем NUL-байты, обратные слэши, path traversal (..) и любые dotfiles (/.git, /.env и т.п.)
if (
    str_contains($decodedPath, "\0")
    || str_contains($decodedPath, '\\')
    || preg_match('#(^|/)\.\.(/|$)#', $decodedPath)
    || preg_match('#(^|/)\.#', $decodedPath)
) {
    http_response_code(403);
    exit('Forbidden');
}

$rel = ltrim($decodedPath, '/');
if ($rel !== '' && $isBlockedRelPath($rel)) {
    http_response_code(403);
    exit('Forbidden');
}

// Существующий файл (статика или PHP-скрипт вроде admin.php, rss.php, api.php) — проверяем realpath перед отдачей
if ($rel !== '') {
    $rootReal = realpath(__DIR__);
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . $rel;
    if (is_file($fullPath)) {
        $targetReal = realpath($fullPath);
        if ($rootReal === false || $targetReal === false || !str_starts_with($targetReal, $rootReal . DIRECTORY_SEPARATOR)) {
            http_response_code(403);
            exit('Forbidden');
        }
        $normRel = str_replace('\\', '/', substr($targetReal, strlen($rootReal) + 1));
        if ($isBlockedRelPath($normRel)) {
            http_response_code(403);
            exit('Forbidden');
        }
        return false;
    }
}

// Всё остальное маршрутизируем через index.php (ЧПУ /about, /post/<slug> или 404)
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
return true;
