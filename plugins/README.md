# Плагины Foxberry (`plugins/`)

В ветке `main` папка `plugins/` намеренно оставлена пустой, чтобы базовый пакет **Foxberry** оставался максимально лёгким.
Официальные дополнительные плагины (например, **`audio-player`** для подкастинга) живут в отдельной ветке **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)**.

## Установка плагина

1. Скопируйте папку плагина в `plugins/<plugin-slug>/` (внутри должны быть `plugin.json` и `plugin.php`).
2. Откройте админку **Плагины (`admin.php?mod=plugins`)** и нажмите **«Включить»** (или добавьте slug в `'active_plugins' => ['audio-player']` в `data/config.php`).

## Структура плагина

```text
plugins/<plugin-slug>/
├── plugin.json   # Метаданные (name, slug, version, author, description, license)
├── plugin.php    # Точка входа (регистрация хуков bz_add_filter / bz_add_action)
└── style.css     # Опциональные стили (подключаются через bz_plugin_url($slug, 'style.css'))
```

## Справочник хуков ядра

### Фильтры (`bz_add_filter($hook, $callback, $priority = 10)`)
| Хук | Аргументы | Назначение |
| :--- | :--- | :--- |
| `head_html` | `(string $html)` | Добавление `<link rel="stylesheet">`, `<script>` и мета-тегов в `<head>` |
| `post_before_content` | `(string $html, array $post, string $tplFile)` | Вывод блока перед текстом поста (например, адаптивной обложки `image-uploader`) |
| `post_content` | `(string $html, array $post, string $field)` | Обработка текста поста (`short` / `full`), например шорткоды `[audio url="..."]` или спойлер |
| `post_after_content` | `(string $html, array $post, string $tplFile)` | Вывод дополнительного HTML-блока после тела поста (например, аудиоплеера) |
| `post_author_note_enabled` | `(bool $enabled, array $post)` | Включает рендер шаблонного блока `[author-note]...[/author-note]` |
| `rss_item` | `(string $extraXml, array $post)` | Добавление XML-тегов внутрь `<item>` в `rss.php` (например, `<enclosure .../>`) |
| `admin_post_save` | `(array $xfields, array $postData, array $files)` | Обработка полей/загрузок плагина при сохранении поста в админке и запись в `xfields` |
| `api_capabilities` | `(array $capabilities)` | Регистрация возможностей активного плагина в `GET api.php?action=ping` / `capabilities` |
| `api_serialize_post` | `(array $payload, array $post)` | Добавление структурированных полей плагина (`audio`, `cover_image`, `author_note`) в JSON ответа API |
| `api_save_post` | `(array $xfields, array $data, ?array $existingPost)` | Валидация и сохранение полей плагина при `create_post` / `update_post` через `api.php` |

### Действия (`bz_add_action($hook, $callback, $priority = 10)`)
| Хук | Аргументы | Назначение |
| :--- | :--- | :--- |
| `admin_post_form` | `(?array $post)` | Вывод дополнительных полей плагина внутри формы добавления/редактирования поста (`multipart/form-data`) |
| `admin_ajax_<name>` | `(?array $currentUser)` | Регистрация защищённого AJAX-эндпоинта `admin.php?ajax=<name>` |
| `api_action_<name>` | `(array $ctx)` | Регистрация собственного эндпоинта `api.php?action=<name>` (`method`, `is_authed`, `data`, `files`) |

### Собственные страницы в админке (`bz_register_admin_page`)
Плагин может добавить свой пункт в левое меню панели управления (`admin.php?mod=plugin_page&page=<slug>`):
```php
bz_register_admin_page(
    'my-plugin',
    'Мой плагин',
    function (?array $currentUser): void {
        echo '<h2>Настройки моего плагина</h2>';
    },
    'manage_settings', // capability из bz_can()
    '<svg viewBox="0 0 16 16" ...></svg>' // опциональная SVG-иконка 16x16
);
```
