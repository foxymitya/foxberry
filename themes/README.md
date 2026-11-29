# Система тем Foxberry (`themes/`)

Темы в **Foxberry** устроены максимально просто — в духе классического CuteNews / Strawberry:
каждая тема живёт в своей самодостаточной папке `themes/<theme-slug>/`.

Чтобы установить новую тему, достаточно скопировать её папку в `themes/` и либо:
- указать `'theme' => '<theme-slug>'` в `data/config.php`,
- либо выбрать тему в 1 клик в админке (`admin.php?mod=themes`),
- либо передать `?theme=<theme-slug>` в URL (если `allow_theme_preview => true`),
- либо задать `$theme = '<theme-slug>';` перед `include 'show_news.php';`.

---

## Обязательная структура папки темы

```text
themes/<theme-slug>/
├── theme.json      # Метаданные темы
├── layout.tpl      # Общая HTML-обёртка страницы
├── active.tpl      # Карточка поста в ленте
├── full.tpl        # Полная страница поста (с комментариями)
├── comment.tpl     # Шаблон одного комментария
├── sidebar.tpl     # Боковая колонка
├── style.css       # Стили темы (подключается через {theme-url}/style.css)
└── assets/         # Картинки, иконки, шрифты, JS (через {theme-url}/assets/...)
```

Если какого-то `.tpl`-файла в теме нет, движок автоматически подхватит фолбэк из `themes/default/`.

---

## Формат `theme.json`

```json
{
  "name": "Retro Portal",
  "slug": "retro-portal",
  "version": "1.0.0",
  "author": "Foxberry Community",
  "description": "Классический ретро-портал середины 2000-х",
  "license": "GPL-2.0-or-later"
}
```

---

## Справочник шаблонных тегов

### 1. `layout.tpl` (общая обёртка)
| Тег | Значение |
| :--- | :--- |
| `{site-title}` | Название сайта из конфига |
| `{site-subtitle}` | Подзаголовок сайта |
| `{site-description}` | Описание сайта (для `<meta name="description">`) |
| `{page-title}` | Заголовок текущей страницы (`<title>`) |
| `{theme-name}` | Slug активной темы |
| `{theme-url}` | Базовый URL папки темы (например `themes/retro-portal`) |
| `{base-url}` | Ссылка на главную (`index.php`) |
| `{rss-url}` | Ссылка на RSS (`rss.php`) |
| `{admin-url}` | Ссылка на админку (`admin.php`) |
| `{head}` | Дополнительные теги для `<head>` |
| `{content}` | Основной контент (лента постов или полный пост) |
| `{sidebar}` | Отрендеренный `sidebar.tpl` |
| `{footer}` | Подвал сайта |
| `{powered-by}` | Строка атрибуции Foxberry / Strawberry (GPLv2) |

### 2. `active.tpl` и `full.tpl` (карточка и страница поста)

**Классические теги CuteNews / Strawberry:**
* `{id}`, `{title}`, `{short-story}`, `{full-story}`
* `{date}` (формат из конфига), `{date-iso}` (`YYYY-MM-DD`), `{year}`
* `{author}`, `{category}`, `{category-id}`, `{category-url}`
* `{comments-num}`, `{views}`, `{url}`, `{avatar}`
* `[full-link]Читать далее[/full-link]` — оборачивает текст в `<a href="{url}">...</a>`
* `[com-link]Комментарии ({comments-num})[/com-link]` — ссылка на `#comments`
* `[print-link]Версия для печати[/print-link]` — ссылка на `print.php`
* `[has-full]...[/has-full]` — показывается только если у поста есть отдельный `full_story`
* `[category]...[/category]` — показывается только если задана категория

**Теги источника и архивных метаданных Foxberry:**
* `{source}` — человекочитаемое имя источника (свободный текст вроде `Habr`, подпись из `sources_map`, либо автоматически извлечённый домен из `source_url`; пустая строка, если источник не задан)
* `{source-link}` — готовая ссылка `<a href="{source-url}" target="_blank" rel="noopener nofollow">{source}</a>` (если задан `source_url`), иначе просто текст `{source}`
* `[source]...[/source]` — условный блок, показывается только если у записи указан `source` или `source_url`
* `{source-key}` — исходное значение поля `source` (удобно для CSS-модификаторов вроде `class="source-badge source-{source-key}"`)
* `{source-url}` — оригинальная ссылка на пост; условный блок `[source-url]...[/source-url]`
* `{tags}` — готовые HTML-ссылки `<a class="bz-tag" href="index.php?tag=...">#tag</a>`
* `{tags-raw}` — теги через запятую; условный блок `[tags]...[/tags]`
* `{author-note}` — текст комментария автора из 2026 года; условный блок `[author-note]...[/author-note]`
* `{moderation-status}` — статус модерации (`approved`, `edited`, `pending`, `hidden`)
* `{xfield:<key>}` — любое произвольное поле из `xfields` (например `{xfield:mood}`)

**Дополнительно только в `full.tpl`:**
* `{comments}` — отрендеренный список комментариев (`comment.tpl`)
* `{comment-form}` — HTML-форма добавления комментария

### 3. `comment.tpl`
* `{id}`, `{author}`, `{date}`, `{comment}`, `{reply}`
* `{author-badge}` — HTML-бейдж роли (`Создатель` / `Админ` / `Редактор` / `Автор`), если комментарий оставлен залогиненным пользователем Foxberry (пустая строка для гостей)
* `{avatar}` — URL аватара Gravatar (SHA-256, пустая строка если `gravatar_enabled = false`)
* `{avatar-img}` — готовый `<img class="bz-avatar" ...>` (пустая строка если Gravatar отключён)
* `[reply]...[/reply]` — условный блок ответа автора на комментарий

### 4. `sidebar.tpl`
* `{search-form}` — форма поиска (`GET index.php?q=...`)
* `{sources-list}` — список источников с количеством постов
* `{tags-cloud}` — облако популярных тегов
* `{years-archive}` — архив по годам
* `{categories-list}` — список категорий
* `{stats-posts}`, `{stats-comments}` — счётчики постов и комментариев
* `{base-url}`, `{rss-url}`, `{admin-url}`
