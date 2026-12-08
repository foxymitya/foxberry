<p align="center">
  <img src="assets/foxberry-logo.svg" alt="Foxberry CMS Logo" width="128" />
</p>

<h1 align="center">Foxberry</h1>

<p align="center">
  <a href="README.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p align="center">
  <a href="https://mitya.su/foxberry/">Сайт проекта</a> &middot;
  <a href="#скриншоты">Скриншоты</a> &middot;
  <a href="#быстрый-старт-на-хостинге-через-браузер">Быстрый старт</a> &middot;
  <a href="#ключевые-особенности">Возможности</a> &middot;
  <a href="#локализация-i18n">Локализация</a> &middot;
  <a href="#rest-json-api-apiphp">REST API</a> &middot;
  <a href="docs/THEMES.ru.md">Создание тем</a> &middot;
  <a href="docs/PLUGINS.ru.md">Разработка плагинов</a> &middot;
  <a href="docs/TRANSLATING.ru.md">Переводы</a> &middot;
  <a href="CHANGELOG.ru.md">Changelog</a>
</p>

**Foxberry** — модернизированный легковесный **flat-file PHP 8.x** движок для блогов и цифровых архивов без требования к MySQL/СУБД и Composer.

Форк и переосмысление классической русскоязычной CMS **Strawberry 1.1.3 (CuteNews.RU)** с сохранением простоты плоских файлов, классической системы тем и шаблонных тегов, но на чистом современном PHP 8.x, в UTF-8 и без legacy-уязвимостей.

## Содержание

* [Скриншоты](#скриншоты)
* [Лицензия, авторы и благодарности](#лицензия-авторы-и-благодарности)
* [Ключевые особенности](#ключевые-особенности)
* [Локализация (i18n)](#локализация-i18n)
* [Приватный режим, техработы и `noindex`](#приватный-режим-техработы-и-noindex)
* [Markdown](#markdown)
* [REST JSON API (`api.php`)](#rest-json-api-apiphp)
* [Быстрый старт (на хостинге через браузер)](#быстрый-старт-на-хостинге-через-браузер)
* [Дополнительные темы и плагины](#дополнительные-темы-и-плагины)
* [Обновления и Critical Updates](#обновления-и-critical-updates)
* [Импорт архива через CLI](#импорт-архива-через-cli)
* [Структура проекта](#структура-проекта)
* **Документация разработчика:** [Создание тем (`docs/THEMES.ru.md`)](docs/THEMES.ru.md) · [Разработка плагинов (`docs/PLUGINS.ru.md`)](docs/PLUGINS.ru.md) · [Переводы (`docs/TRANSLATING.ru.md`)](docs/TRANSLATING.ru.md) · [История изменений (`CHANGELOG.ru.md`)](CHANGELOG.ru.md)

## Скриншоты

| Базовая тема (`default`) | Современная тема (`simple-modern`) |
| :---: | :---: |
| ![Главная в теме default](docs/screenshots/ru/home-default.png) | ![Главная в теме simple-modern](docs/screenshots/ru/home-modern.png) |

| Дашборд админки | Редактор постов (Markdown) |
| :---: | :---: |
| ![Дашборд Foxberry](docs/screenshots/ru/admin-dashboard.png) | ![Редактор с Markdown-панелью](docs/screenshots/ru/admin-editor.png) |

<details>
<summary>Ещё скриншоты (Установщик, Локализация, Плагины, Retro Ikigai JA, 404)</summary>

| Мастер установки (4 языка) | Настройки и выбор языка |
| :---: | :---: |
| ![Мастер установки](docs/screenshots/ru/install-wizard.png) | ![Настройки Foxberry](docs/screenshots/ru/admin-settings.png) |

| Тема Retro Ikigai (Японский `ja`) | Плагин статистики (`foxberry-stats`) |
| :---: | :---: |
| ![Retro Ikigai на японском](docs/screenshots/theme-retro-ikigai-ja.png) | ![Статистика Foxberry](docs/screenshots/ru/plugin-stats.png) |

| Менеджер плагинов | Фирменная страница 404 |
| :---: | :---: |
| ![Плагины Foxberry](docs/screenshots/ru/admin-plugins.png) | ![Страница 404 Foxberry](docs/screenshots/ru/page-404.png) |

</details>

## Лицензия, авторы и благодарности

* **Лицензия:** [GNU General Public License v2.0 (GPLv2)](LICENSE).
* **Оригинальный движок:** **Strawberry 1.1.3** (`strawberry.goodgirl.ru` / `sourceforge.net/projects/cutenewsru/`, лицензия GPLv2) — автор **GoodGirl** и сообщество **CuteNews.RU** (на базе ветки **AJ-Fork**).
* **Автор и мейнтейнер форка Foxberry:** **Митя (`foxymitya`)** — [github.com/foxymitya](https://github.com/foxymitya) · [mitya.su](https://mitya.su)
* **Инструменты разработки:** модернизация кодовой базы под PHP 8.x, `FlatFileDB`, 2FA TOTP, Markdown, REST API, i18n и темы созданы при участии AI-ассистента **Antigravity (Gemini)**.
* Все сторонние legacy-плагины с несовместимыми/устаревшими копирайтами (`wacko`, `kavychker`, старый `xfields`) и небезопасный `txtSQL` (содержавший `eval()`) удалены и заменены на чистую реализацию под GPLv2.

## Ключевые особенности

* **Никакой СУБД:** все данные хранятся в человекочитаемых JSON-файлах (`data/db/base/*.json`) с файловой блокировкой `flock()` и атомарной записью.
* **PHP 8.0 – 8.4 / UTF-8:** без `short_open_tag`, `ereg*`, `mysql_*`, `preg_replace /e`, `eval()`, `windows-1251`.
* **Встроенная локализация (`v1.1.0`):** система переводов на JSON-словарях (`lang/*.json`) без внешних зависимостей — из коробки доступны **Русский (`ru`)**, **Английский (`en`)**, **Испанский (`es`)** и **Японский (`ja`)**, шаблонные теги `{t:key}`, домены плагинов и CLI-валидатор `tools/i18n_check.php`.
* **Встроенный каталог тем и плагинов (`v1.2.0`):** просмотр, установка с нуля и обновление официальных тем и плагинов прямо из **Админка → Темы / Плагины** в 1 клик с проверкой SHA-256 и сохранением пользовательских настроек.
* **Отдельные страницы вне ленты блога (`v1.2.0`):** создание статических разделов сайта («О сайте», «Портфолио», «Контакты» по адресу `index.php?p=<slug>`) в **Админка → Страницы** с выводом в меню сайта (`{pages-nav}`), сортировкой и настройкой комментариев.
* **Удобная система тем (`themes/`):** любая тема живёт в своей самодостаточной папке `themes/<theme-name>/`. В базовом пакете идут 2 темы (`default` и `simple-modern`), а дополнительные ретро-темы (`retro-ikigai`, `retro-portal`, `foxy-blogfeed`) доступны в ветке **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)**.
* **Нативная поддержка архивов:** встроенные поля `source`, `source_url`, `tags`, `moderation_status`, `author_note` и произвольные `xfields`.
* **Безопасность:** `password_hash()` / `password_verify()`, **2FA TOTP (RFC 6238)** с одноразовыми recovery-кодами и 100% локальным SVG QR-кодом, CSRF-токены, `.htaccess` защита `data/`, `inc/` и `lang/`.
* **Мультиаккаунты, RBAC-роли и Audit Log:** 4 роли (`Создатель`, `Админ`, `Редактор`, `Автор`), проверка прав `bz_can()`, комментарии с бейджем `{author-badge}` и журнал аудита `admin.php?mod=audit`.
* **Файловый кэш (`cache/`) и бэкапы БД (`backup/`):** кэширование сайдбара и RSS 2.0 с автоинвалидацией, ZIP/JSON бэкапы с автобэкапом `pre-restore` и авторотацией.
* **Отложенная публикация по таймеру (без cron):** достаточно указать дату в будущем — пост появится на сайте и в RSS ровно в назначенную секунду.
* **Браузерный установщик (`install.php`):** 4 шага с переключателем языка, проверкой окружения, настройкой 2FA и удалением `install.php` в 1 клик.
* **Система плагинов (`plugins/`):** лёгкие хуки (`head_html`, `post_*`, `rss_item`, `admin_post_*`, `admin_ajax_*`, REST API `api_*`), собственные страницы админки (`bz_register_admin_page`) и официальные плагины в ветке **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)**.
* **Обновления с GitHub и Auto-Updater (`admin.php?mod=updates`):** проверка релизов, красные плашки для `[CRITICAL]`/`[SECURITY]`, проверка SHA-256 и обновление ядра в 1 клик с автобэкапом.
* **Комментарии с Gravatar и гибридной капчей:** Gravatar (SHA-256) + `builtin`, Cloudflare Turnstile, hCaptcha или `none`.
* **Markdown и REST JSON API (`api.php`):** XSS-безопасный Markdown-парсер + REST API по Bearer-токену.

## Локализация (i18n)

Начиная с `v1.1.0`, в Foxberry встроена система локализаций (`inc/i18n.inc.php`):

* **Ядро и базовые темы (`default`, `simple-modern`):** Русский (`ru`), Английский (`en`), Испанский (`es`), Японский (`ja`).
* **Официальные плагины (ветка `plugins`):** Русский (`ru`) и Английский (`en`).
* **Тема `retro-ikigai` (ветка `themes`):** Русский (`ru`), Английский (`en`) и Японский (`ja`).

Переключить язык сайта и админки можно в **Админка → Настройки (`admin.php?mod=syscon`)** или прямо на первом экране установщика `install.php`.

Хотите добавить свой язык? См. руководство **[docs/TRANSLATING.ru.md](docs/TRANSLATING.ru.md)** и CLI-инструмент `php tools/i18n_check.php --scaffold=<code>`.

## Приватный режим, техработы и `noindex`

В разделе админки **Настройки (`admin.php?mod=syscon`)** доступны:

* **`noindex_enabled`:** отправляет HTTP-заголовок `X-Robots-Tag: noindex, nofollow, noarchive` и `<meta name="robots" content="noindex, nofollow">` во всех темах.
* **`site_lock_enabled`:** закрывает сайт паролем (личный дневник / техработы), автоматически включает `noindex` и закрывает RSS/JSON-поиск (`403`). Выход из гостевой сессии: `?bz_lock_logout=1`.

## Markdown

Новые посты по умолчанию создаются в формате **`markdown`** (архивные HTML-посты полностью совместимы). Встроенный парсер `inc/markdown.inc.php` поддерживает заголовки, форматирование, код, цитаты, списки, ссылки, картинки и фильтрует опасный HTML / `javascript:`.

## REST JSON API (`api.php`)

Включите API и сгенерируйте токен в админке: **Настройки → REST JSON API (`api.php`)**. Передавайте токен в `Authorization: Bearer <TOKEN>` (или `X-API-Key: <TOKEN>`).

```bash
curl -H "Authorization: Bearer bz_YOUR_TOKEN" \
  "https://example.com/api.php?action=ping"
```

## Быстрый старт (на хостинге через браузер)

1. Скачайте релиз или склонируйте ветку `main` и загрузите файлы на любой PHP 8.x хостинг (MySQL не требуется).
2. Убедитесь, что у папок `data/`, `data/db/base/`, `data/upimages/`, `data/attach/`, `cache/` и `backup/` есть права на запись (`chmod 755` или `775`).
3. Откройте **`https://ваш-домен/install.php`** и пройдите 4 шага мастера установки.

### Локальный запуск для разработчиков

```bash
php -S localhost:8080
```

## Дополнительные темы и плагины

* **Дополнительные темы** — ветка **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)**: `retro-ikigai` (`ru`, `en`, `ja`), `retro-portal`, `foxy-blogfeed`. См. **[docs/THEMES.ru.md](docs/THEMES.ru.md)**.
* **Официальные плагины** — ветка **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)** (`ru` + `en`): `image-uploader`, `audio-player`, `author-note`, `analytics`, `blog-importer`, `foxberry-stats`, `sharing-is-caring`. См. **[docs/PLUGINS.ru.md](docs/PLUGINS.ru.md)**.

## Обновления и Critical Updates

В разделе **Админка → Обновления (`admin.php?mod=updates`)** встроен чекер GitHub Releases и **Auto-Updater по кнопке** с проверкой SHA-256 и страховочным бэкапом БД `pre-update`.

## Импорт архива через CLI

```bash
php tools/import_archive.php /path/to/normalized_posts.json --author=admin
```

## Структура проекта

* `install.php` — 4-шаговый браузерный установщик
* `index.php`, `show_news.php`, `show_search.php`, `rss.php`, `print.php`, `404.php` — публичная часть
* `admin.php` + `inc/mod/*.mdu` — панель управления
* `api.php` — REST JSON API
* `inc/i18n.inc.php` + `lang/*.json` — система локализаций (`ru`, `en`, `es`, `ja`)
* `inc/db/flatfile.class.php` — Flat-File драйвер `FlatFileDB` (JSON + `flock()`)
* `themes/`, `plugins/`, `tools/` — темы, плагины и CLI-инструменты (`init_demo.php`, `import_archive.php`, `i18n_check.php`)
