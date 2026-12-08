<p>
  <a href="PLUGINS.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p>
  <a href="../README.ru.md">&larr; Обзор Foxberry</a> &middot;
  <a href="THEMES.ru.md">Создание тем</a> &middot;
  <strong>Разработка плагинов</strong> &middot;
  <a href="TRANSLATING.ru.md">Локализация (i18n)</a> &middot;
  <a href="../CHANGELOG.ru.md">Changelog</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/plugins">Каталог плагинов &nearr;</a>
</p>

# Руководство по разработке плагинов для Foxberry

## Содержание

1. [Структура плагина](#1-структура-плагина)
2. [Базовые функции API плагинов](#2-базовые-функции-api-плагинов)
3. [Полный справочник хуков ядра](#3-полный-справочник-хуков-ядра)
4. [Хранение данных и безопасность](#4-хранение-данных-и-безопасность)
5. [Минимальный пример `plugin.php`](#5-минимальный-пример-pluginphp)

Система плагинов **Foxberry** построена на простом, понятном и сверхлёгком реестре хуков (actions & filters) без Composer и внешних зависимостей.

Каждый плагин живёт в своей самодостаточной папке `plugins/<slug>/`, включается и отключается в **Админка → Плагины** (`admin.php?mod=plugins`) и автоматически интегрируется с фронтом, админкой, RSS и REST JSON API.

---

## 1. Структура плагина

```text
plugins/
└── my-plugin/
    ├── plugin.json   # Манифест плагина (обязательно)
    ├── plugin.php    # Точка входа, подключается когда плагин активен (обязательно)
    ├── style.css     # Стили плагина (опционально)
    └── script.js     # Скрипты плагина (опционально)
```

### Пример `plugin.json`
```json
{
  "name": "My Plugin",
  "slug": "my-plugin",
  "version": "1.0.0",
  "description": "Краткое описание возможностей плагина.",
  "author": "your-nickname",
  "license": "GPL-2.0-or-later"
}
```

---

## 2. Базовые функции API плагинов

| Функция | Описание |
| :--- | :--- |
| `bz_add_filter(string $hook, callable $cb, int $priority = 10)` | Подписаться на фильтр (должен вернуть изменённое значение) |
| `bz_apply_filters(string $hook, mixed $value, mixed ...$args)` | Вызвать цепочку фильтров |
| `bz_add_action(string $hook, callable $cb, int $priority = 10)` | Подписаться на действие (событие) |
| `bz_do_action(string $hook, mixed ...$args)` | Вызвать действие |
| `bz_plugin_url(string $slug, string $relPath = '')` | Получить публичный URL ресурса внутри `plugins/<slug>/` |
| `bz_is_plugin_active(string $slug): bool` | Проверить, активен ли плагин |
| `bz_register_admin_page(string $slug, string $title, callable $renderer, string $capability = 'manage_settings', string $iconSvg = '')` | Добавить собственный раздел в левое меню админки |
| `bz_pt(string $slug, string $key, array $params = []): string` | Получить переведённую строку из `plugins/<slug>/lang/<locale>.json` с фолбэком на ядро (см. [TRANSLATING.ru.md](TRANSLATING.ru.md)) |
| `bz_e_pt(string $slug, string $key, array $params = []): string` | HTML-экранированный перевод `bz_e(bz_pt(...))` |

---

## 3. Полный справочник хуков ядра

### Публичный сайт и рендер
- **`public_request` (action)** — `($get, $server)`. Вызывается в `index.php` до рендера HTML (после `Site Lock`). Подходит для счётчиков статистики и публичных AJAX-эндпоинтов (`?bz_plugin_action=...`).
- **`head_html` (filter)** — `(string $html)`. Вставка `<link>`, `<script>`, `<meta>` в `<head>` всех тем.
- **`site_nav_html` / `site_nav_li_html` (filter)** — `(string $html, array $items)`. Модификация HTML навигационного меню `{site-nav}` / `{site-nav-li}`.
- **`post_before_content` (filter)** — `(string $html, array $post, string $mode)`. Вставка блока перед текстом поста (например, обложка или плашка-спойлер). `$mode` — `'short'` (лента) или `'full'` (страница записи).
- **`post_content` (filter)** — `(string $html, array $post)`. Преобразование тела записи (например, шорткоды `[audio ...]`).
- **`post_after_content` (filter)** — `(string $html, array $post, string $mode)`. Вставка блока после тела поста (например, аудиоплеер или кнопки «Поделиться»).
- **`post_author_note_enabled` (filter)** — `(bool $enabled, array $post)`. Управляет отображением блока `[author-note]` в шаблонах.
- **`rss_item` (filter)** — `(string $xml, array $post)`. Добавление XML-тегов внутрь `<item>` в `rss.php` (например, `<enclosure>` для подкастов).

### Админ-панель
- **`admin_post_form` (action)** — `(?array $post, string $mode)`. Вывод дополнительных полей в форме создания/редактирования поста (`addnews.mdu` / `editnews.mdu`). Форма поддерживает `enctype="multipart/form-data"`.
- **`admin_post_save` (filter)** — `(array $xfields, array $postData, array $files, ?array $existingPost)`. Валидация и сохранение полей плагина в `xfields` записи.
- **`admin_ajax_<name>` (action)** — `(?array $currentUser)`. Защищённый AJAX-эндпоинт в админке (`admin.php?ajax=<name>`, вызывается только для залогиненных пользователей — проверяйте `bz_can()` и `bz_csrf_verify()`!).

### REST JSON API (`api.php`)
- **`api_capabilities` (filter)** — `(array $caps)`. Регистрация флага возможности плагина в `GET api.php?action=ping` и `action=capabilities`.
- **`api_serialize_post` (filter)** — `(array $out, array $post)`. Добавление полей плагина в JSON-ответ поста.
- **`api_save_post` (filter)** — `(array $xfields, array $input, ?array $existingPost)`. Сохранение полей плагина при `create_post` / `update_post`.
- **`api_action_<name>` (action)** — `(array $ctx)`. Регистрация собственного эндпоинта `api.php?action=<name>` (`$ctx`: `method`, `is_authed`, `data`, `files` — обязательно проверяйте `$ctx['is_authed']`!).

---

## 4. Хранение данных и безопасность

1. **Настройки плагина:** храните в `$config['plugins_settings']['<slug>']` и сохраняйте через `bz_save_config($config)` + `bz_cache_clear()`.
2. **Поля поста:** сохраняйте в `$post['xfields']` (автоматически хранится в JSON-таблице `news`).
3. **Собственные данные:** можно сохранять в `data/db/base/<slug>.json` через атомарную запись (`tmp` → `rename`) с `LOCK_EX` или через `$sql` (`FlatFileDB`).
4. **Безопасность (обязательно):**
   - Любой вывод в HTML экранируйте через `bz_e(...)`.
   - Любые POST-формы в админке защищайте через `bz_csrf_field()` и `bz_csrf_verify()`.
   - Проверяйте права пользователя через `bz_can('manage_settings')` / `bz_can('create_post')`.
   - Логируйте значимые действия в журнал через `bz_audit_log('my_event', 'Описание')`.

---

## 5. Минимальный пример `plugin.php`

```php
<?php
/**
 * Foxberry Plugin: Hello Banner (v1.0.0)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

// Добавляем блок после каждой полной записи
bz_add_filter('post_after_content', function (string $html, array $post, string $mode = 'full'): string {
    if ($mode !== 'full') {
        return $html;
    }
    return $html . '<p class="hello-banner">Спасибо за чтение! Подписывайтесь на RSS.</p>';
});

// Регистрируем флаг в REST API
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['hello_banner'] = true;
    return $caps;
});
```

Официальные примеры (7 готовых плагинов) можно изучить в ветке **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)**.
