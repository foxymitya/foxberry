#!/usr/bin/env php
<?php
/**
 * Foxberry CLI: Инициализация чистой или демо-базы и создание администратора.
 *
 * Использование:
 *   php tools/init_demo.php --admin=admin --password=changeme --with-demo
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

require_once dirname(__DIR__) . '/inc/bootstrap.inc.php';

$opts = getopt('', ['admin:', 'password:', 'with-demo']);
$adminUser = trim((string) ($opts['admin'] ?? 'admin'));
$adminPass = (string) ($opts['password'] ?? 'changeme');
$withDemo = array_key_exists('with-demo', $opts);

if (!preg_match('/^[a-zA-Z0-9_\-\.]{2,40}$/', $adminUser)) {
    fwrite(STDERR, "[ERROR] Некорректный логин администратора (допустимы 2–40 латинских символов, цифр и _-.).\n");
    exit(1);
}
if (mb_strlen($adminPass) < 6) {
    fwrite(STDERR, "[ERROR] Пароль администратора должен быть не короче 6 символов.\n");
    exit(1);
}

// Создаём data/config.php, если ещё нет
if (!is_file(config_file)) {
    copy(config_example_file, config_file);
    echo "[OK] Создан data/config.php из config.example.php\n";
}

// Создаём администратора, если таблица users пуста
if ($sql->table_count('users') === 0) {
    $sql->insert([
        'table'  => 'users',
        'values' => [
            'date'      => time(),
            'usergroup' => BZ_ROLE_CREATOR,
            'username'  => $adminUser,
            'password'  => password_hash($adminPass, PASSWORD_DEFAULT),
            'name'      => $adminUser,
        ],
    ]);
    echo "[OK] Создан администратор: {$adminUser}\n";
} else {
    echo "[SKIP] Пользователи уже существуют.\n";
}

// Базовая категория
if ($sql->table_count('categories') === 0) {
    $sql->insert([
        'table'  => 'categories',
        'values' => [
            'name'        => 'Архив',
            'url'         => 'archive',
            'description' => 'Архивные записи',
        ],
    ]);
    echo "[OK] Создана базовая категория «Архив».\n";
}

if ($withDemo) {
    $curLang = function_exists('bz_locale') ? bz_locale() : 'ru';
    $demoCandidates = $curLang === 'ru'
        ? [data_directory . '/demo/sample_posts.json']
        : [
            data_directory . '/demo/sample_posts.' . $curLang . '.json',
            data_directory . '/demo/sample_posts.en.json',
            data_directory . '/demo/sample_posts.json',
        ];
    $demoFile = '';
    foreach ($demoCandidates as $cand) {
        if (is_file($cand)) {
            $demoFile = $cand;
            break;
        }
    }
    if ($demoFile !== '') {
        $items = json_decode((string) file_get_contents($demoFile), true);
        if (is_array($items)) {
            $imported = 0;
            foreach ($items as $item) {
                $ts = isset($item['date']) ? (is_numeric($item['date']) ? (int) $item['date'] : (strtotime((string) $item['date']) ?: time())) : time();
                $short = (string) ($item['short_story'] ?? '');
                $full = (string) ($item['full_story'] ?? '');
                $id = $sql->insert([
                    'table'  => 'news',
                    'values' => [
                        'date'              => $ts,
                        'author'            => (string) ($item['author'] ?? $adminUser),
                        'title'             => (string) ($item['title'] ?? 'Без заголовка'),
                        'short'             => mb_strlen($short, 'UTF-8'),
                        'full'              => mb_strlen($full, 'UTF-8'),
                        'category'          => '1',
                        'url'               => bz_slugify((string) ($item['title'] ?? 'post')),
                        'hidden'            => 0,
                        'source'            => (string) ($item['source'] ?? 'manual'),
                        'source_url'        => (string) ($item['source_url'] ?? ''),
                        'external_id'       => (string) ($item['external_id'] ?? ''),
                        'tags'              => bz_parse_tags($item['tags'] ?? []),
                        'moderation_status' => (string) ($item['moderation_status'] ?? 'approved'),
                        'author_note'       => (string) ($item['author_note'] ?? ''),
                        'xfields'           => is_array($item['xfields'] ?? null) ? $item['xfields'] : [],
                    ],
                ]);
                if ($id) {
                    $sql->insert([
                        'table'  => 'story',
                        'values' => ['post_id' => (int) $id, 'short' => $short, 'full' => $full],
                    ]);
                    $imported++;
                }
            }
            echo "[OK] Импортировано демо-записей: {$imported}\n";
        }
    }
}

echo "Готово! Запустите: php -S localhost:8080\n";
