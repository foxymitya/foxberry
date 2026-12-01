<p align="center">
  <img src="assets/foxberry-logo.svg" alt="Foxberry CMS Logo" width="128" />
</p>

<h1 align="center">Foxberry</h1>

<p align="center">
  <a href="https://mitya.su/foxberry/">Сайт проекта</a> &middot;
  <a href="#скриншоты">Скриншоты</a> &middot;
  <a href="#быстрый-старт-на-хостинге-через-браузер">Быстрый старт</a> &middot;
  <a href="#ключевые-особенности">Возможности</a> &middot;
  <a href="#rest-json-api-apiphp">REST API</a> &middot;
  <a href="docs/THEMES.md">Создание тем</a> &middot;
  <a href="docs/PLUGINS.md">Разработка плагинов</a> &middot;
  <a href="CHANGELOG.md">Changelog</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/themes">Каталог тем</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/plugins">Каталог плагинов</a>
</p>

**Foxberry** — модернизированный легковесный **flat-file PHP 8.x** движок для блогов и цифровых архивов без требования к MySQL/СУБД.

Форк и переосмысление классической русскоязычной CMS **Strawberry 1.1.3 (CuteNews.RU)** с сохранением простоты плоских файлов, классической системы тем и шаблонных тегов, но на чистом современном PHP 8.x, в UTF-8 и без legacy-уязвимостей.

## Содержание

* [Скриншоты](#скриншоты)
* [Лицензия, авторы и благодарности](#лицензия-авторы-и-благодарности)
* [Ключевые особенности](#ключевые-особенности)
* [Приватный режим, техработы и `noindex`](#приватный-режим-техработы-и-noindex)
* [Markdown](#markdown)
* [REST JSON API (`api.php`)](#rest-json-api-apiphp)
* [Быстрый старт (на хостинге через браузер)](#быстрый-старт-на-хостинге-через-браузер)
* [Дополнительные темы и плагины](#дополнительные-темы-и-плагины)
* [Обновления и Critical Updates](#обновления-и-critical-updates)
* [Импорт архива через CLI](#импорт-архива-через-cli)
* [Структура проекта](#структура-проекта)
* **Документация разработчика:** [Создание тем (`docs/THEMES.md`)](docs/THEMES.md) · [Разработка плагинов (`docs/PLUGINS.md`)](docs/PLUGINS.md) · [История изменений (`CHANGELOG.md`)](CHANGELOG.md)

## Скриншоты

| Базовая тема (`default`) | Современная тема (`simple-modern`) |
| :---: | :---: |
| ![Главная в теме default](docs/screenshots/home-default.png) | ![Главная в теме simple-modern](docs/screenshots/home-modern.png) |

| Дашборд админки | Редактор постов (Markdown) |
| :---: | :---: |
| ![Дашборд Foxberry](docs/screenshots/admin-dashboard.png) | ![Редактор с Markdown-панелью](docs/screenshots/admin-editor.png) |

<details>
<summary>Фирменная страница 404</summary>

![Страница 404 Foxberry](docs/screenshots/page-404.png)

</details>

## Лицензия, авторы и благодарности

* **Лицензия:** [GNU General Public License v2.0 (GPLv2)](LICENSE).
* **Оригинальный движок:** **Strawberry 1.1.3** (`strawberry.goodgirl.ru` / `sourceforge.net/projects/cutenewsru/`, лицензия GPLv2) — автор **GoodGirl** и сообщество **CuteNews.RU** (на базе ветки **AJ-Fork**).
* **Автор и мейнтейнер форка Foxberry:** **Митя (`foxymitya`)** — [github.com/foxymitya](https://github.com/foxymitya) · [mitya.su](https://mitya.su)
* **Инструменты разработки:** модернизация кодовой базы под PHP 8.x, `FlatFileDB`, 2FA TOTP, Markdown, REST API и темы созданы при участии AI-ассистента **Antigravity (Gemini)**.
* Все сторонние legacy-плагины с несовместимыми/устаревшими копирайтами (`wacko`, `kavychker`, старый `xfields`) и небезопасный `txtSQL` (содержавший `eval()`) удалены и заменены на чистую реализацию под GPLv2.

## Ключевые особенности

* **Никакой СУБД:** все данные хранятся в человекочитаемых JSON-файлах (`data/db/base/*.json`) с файловой блокировкой `flock()` и атомарной записью.
* **PHP 8.0 – 8.4 / UTF-8:** без `short_open_tag`, `ereg*`, `mysql_*`, `preg_replace /e`, `eval()`, `windows-1251`.
* **Удобная система тем (`themes/`):** как в старом добром CuteNews — любая тема живёт в своей самодостаточной папке `themes/<theme-name>/`. В базовом пакете идут 2 темы (`default` и `simple-modern`), а дополнительные ретро-темы (`retro-ikigai`, `retro-portal`, `foxy-blogfeed`) доступны в отдельной ветке **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)**. Чтобы установить тему, достаточно скопировать её папку в `themes/` и выбрать в `data/config.php` или в админке (`admin.php?mod=themes`). Подробнее — в [themes/README.md](themes/README.md).
* **Нативная поддержка архивов:** встроенные поля `source` (источник поста), `source_url`, `tags`, `moderation_status`, `author_note` (комментарий автора из настоящего времени) и произвольные `xfields`.
* **Безопасность:** `password_hash()` / `password_verify()`, **2FA TOTP (RFC 6238)** с одноразовыми recovery-кодами и 100% локальным SVG QR-кодом (без сторонних QR API), CSRF-токены, экранирование вывода, `.htaccess` защита `data/` и `inc/`.
* **Мультиаккаунты, RBAC-роли и Audit Log:** 4 роли (`Создатель` с жёсткой защитой от удаления/разжалования, `Админ`, `Редактор`, `Автор`), проверка прав `bz_can()` в каждом модуле и POST-действии, комментарии от имени залогиненного пользователя с бейджем роли `{author-badge}` и журнал аудита `admin.php?mod=audit` (последние 2 000 событий).
* **Файловый кэш (`cache/`) и бэкапы БД (`backup/`):** кэширование сайдбара и RSS 2.0 с автоинвалидацией (включая протухание кэша точно по таймеру отложенной публикации), создание/скачивание/восстановление резервных копий БД в ZIP (или JSON-бандл при отсутствии `ZipArchive`) с автобэкапом `pre-restore` и авторотацией (`admin.php?mod=backup`).
* **Отложенная публикация по таймеру (без cron):** достаточно указать дату публикации в будущем — пост автоматически появится на сайте и в RSS точно в назначенную секунду, а до этого доступен авторизованным пользователям для предпросмотра.
* **Браузерный установщик (`install.php`):** 4-шаговый мастер (проверка окружения, создание сайта и Создателя, опциональная настройка 2FA с локальным QR-кодом и безопасное удаление `install.php` в 1 клик).
* **Система плагинов (`plugins/`):** лёгкие хуки (`head_html`, `post_before_content`, `post_content`, `post_after_content`, `rss_item`, `admin_post_form`, `admin_post_save`, `admin_ajax_*`, REST API хуки `api_*`) + регистрация собственных страниц админки (`bz_register_admin_page`) и менеджер плагинов (`admin.php?mod=plugins`). Официальные плагины (`audio-player`, `image-uploader`, `author-note`, `analytics`, `blog-importer`) доступны в ветке **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)**.
* **Обновления с GitHub и Auto-Updater (`admin.php?mod=updates`):** автоматическая проверка новых релизов (кэш 6 часов), красные уведомления для критических патчей безопасности (`[CRITICAL]` / `[SECURITY]`) и безопасное обновление ядра по кнопке с автоматическим бэкапом БД `pre-update` (не затрагивая `data/`, `plugins/` и сторонние темы).
* **Комментарии с Gravatar и гибридной капчей:** аватары Gravatar (SHA-256) + выбор антиспама (`builtin` арифметика + honeypot + таймер, Cloudflare Turnstile или hCaptcha).
* **Приватный режим и `noindex`:** встроенный замок на сайт по паролю (для личного дневника или техработ) и отключение индексации поисковиками в один клик из админки.
* **Markdown из коробки:** встроенный лёгкий и XSS-безопасный Markdown-парсер (`inc/markdown.inc.php`) без Composer + быстрая панель форматирования в админке (при полной обратной совместимости с HTML-постами из архива).
* **REST JSON API (`api.php`):** публикация, чтение, обновление и удаление постов из Telegram-ботов, iOS Shortcuts, Obsidian и скриптов по Bearer-токену.

## Приватный режим, техработы и `noindex`

В разделе админки **Настройки (`admin.php?mod=syscon`)** (или напрямую в `data/config.php`) доступны:

* **`noindex_enabled`:** запрещает индексацию поисковиками — автоматически отправляет HTTP-заголовок `X-Robots-Tag: noindex, nofollow, noarchive` и добавляет `<meta name="robots" content="noindex, nofollow">` в `<head>` во всех темах.
* **`site_lock_enabled`:** включает режим «Замок на сайт» (личный дневник или закрытие на редизайн/техработы):
  * гости видят аккуратную страницу ввода пароля (с CSRF-защитой, задержкой `usleep` и лимитом неудачных попыток в сессии);
  * авторизованные администраторы проходят автоматически без ввода гостевого пароля;
  * `rss.php` и JSON-поиск (`show_search.php?format=json`) возвращают `403 Forbidden`, чтобы не сливать закрытые записи;
  * автоматически активируется `noindex`;
  * для выхода из гостевой сессии достаточно перейти по `?bz_lock_logout=1`.

## Markdown

Новые посты в админке и через API по умолчанию создаются в формате **`markdown`** (архивные посты сохраняют формат `html` для обратной совместимости). Встроенный парсер `inc/markdown.inc.php` поддерживает заголовки `#`..`######`, `**bold**`, `*italic*`, `~~strike~~`, `` `code` ``, блоки кода ```` ```lang ````, цитаты `>`, списки, ссылки, картинки, `---` и автоматически фильтрует опасные `javascript:`-ссылки и сырой HTML.

## REST JSON API (`api.php`)

Включите API и сгенерируйте токен в админке: **Настройки → REST JSON API (`api.php`)**. Токен хранится в виде SHA-256 хэша и показывается один раз при генерации.

Передавайте токен в заголовке `Authorization: Bearer <TOKEN>` (или `X-API-Key: <TOKEN>`). При включённом `site_lock_enabled` токен обязателен и для `GET`-запросов.

### Примеры `curl` (подходит для Telegram-бота, iOS Shortcuts, Obsidian)

**Проверка статуса и токена:**
```bash
curl -H "Authorization: Bearer bz_YOUR_TOKEN" \
  "https://example.com/api.php?action=ping"
```

**Список последних постов:**
```bash
curl "https://example.com/api.php?action=posts&limit=10&offset=0&source=livejournal"
```

**Создать пост в Markdown (например, из Telegram-бота или iOS Shortcuts):**
```bash
curl -X POST "https://example.com/api.php?action=create_post" \
  -H "Authorization: Bearer bz_YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Заметка с телефона",
    "content": "Привет из **iOS Shortcuts**!\n\n- пункт 1\n- пункт 2",
    "format": "markdown",
    "tags": ["telegram", "заметки"],
    "source": "api"
  }'
```

**Обновить пост (частично):**
```bash
curl -X PATCH "https://example.com/api.php?action=update_post&id=42" \
  -H "Authorization: Bearer bz_YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title": "Обновлённый заголовок", "tags": ["foxberry", "php8"]}'
```

**Удалить пост:**
```bash
curl -X DELETE "https://example.com/api.php?action=delete_post&id=42" \
  -H "Authorization: Bearer bz_YOUR_TOKEN"
```

*(Поля и эндпоинты плагинов — например, `author_note`, `cover_image`, `audio`, `upload_image`, `upload_audio` — активируются в API динамически, когда соответствующий плагин включён. Актуальный список возможностей отдаёт `GET api.php?action=capabilities`.)*

## Быстрый старт (на хостинге через браузер)

1. Скачайте релиз или склонируйте ветку `main` и загрузите файлы на любой PHP 8.x хостинг (MySQL не требуется).
2. Убедитесь, что у папок `data/`, `data/db/base/`, `data/upimages/`, `data/attach/`, `cache/` и `backup/` есть права на запись (`chmod 755` или `775`).
3. Откройте в браузере **`https://ваш-домен/install.php`** и пройдите 4 шага мастера установки:
   - проверка PHP 8.x, расширений и прав записи;
   - настройка сайта и создание аккаунта **Создателя**;
   - опциональная настройка **2FA (TOTP)** с локальным SVG QR-кодом и 8 recovery-кодами;
   - удаление `install.php` одной кнопкой и переход в админку (`admin.php`).

### Локальный запуск для разработчиков

```bash
php -S localhost:8080
```
Откройте `http://localhost:8080/install.php` в браузере (либо инициализируйте БД из CLI: `cp data/config.example.php data/config.php && php tools/init_demo.php --admin=admin --password=changeme --with-demo`).

## Дополнительные темы и плагины

В базовом пакете (`main`) поставляются только 2 универсальные темы (`default`, `simple-modern`) и чистое ядро без лишних плагинов.

* **Дополнительные темы** — ветка **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)**: `retro-ikigai`, `retro-portal`, `foxy-blogfeed`. Установка: скопируйте папку темы в `themes/` и активируйте в **Админка → Темы оформления**. Полное руководство по созданию собственных тем — в **[docs/THEMES.md](docs/THEMES.md)**.
* **Официальные плагины** — ветка **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)** (руководство разработчика плагинов — **[docs/PLUGINS.md](docs/PLUGINS.md)**):
  * `image-uploader` — загрузка обложек и фото в посты (WebP, адаптивный `srcset`, кроп 16:9, удаление EXIF, запрет SVG, API `upload_image`);
  * `audio-player` — HTML5-плеер для подкастов (загрузка на сервер или внешняя ссылка, шорткод `[audio]`, RSS `<enclosure>`, API `upload_audio`);
  * `author-note` — плашка-комментарий автора поверх поста + опциональный спойлер оригинала;
  * `analytics` — подключение Google Analytics 4, Яндекс.Метрики, Plausible/Umami в 1 клик;
  * `blog-importer` — браузерный перенос блогов из WordPress (WXR), LiveJournal, RSS/Atom (Teletype, Дзен, Tumblr, Medium), Telegraph, Markdown/ZIP (Obsidian/Hugo) и JSON;
  * `foxberry-stats` — встроенная privacy-friendly статистика без кук (топ просматриваемых и комментируемых постов, рефереры, график за 14 дней, таблица роботов);
  * `sharing-is-caring` — кнопки «Поделиться» (Telegram, VK, X, WhatsApp, Копировать) + живой счётчик репостов.
  * Установка: скопируйте папку плагина в `plugins/` и включите в **Админка → Плагины**.

## Обновления и Critical Updates

В разделе **Админка → Обновления (`admin.php?mod=updates`)** встроен чекер GitHub Releases (кэш 6 ч) и **Auto-Updater по кнопке** (создаёт страховочный бэкап БД `pre-update` и обновляет только системные файлы ядра).

Чтобы пометить релиз на GitHub как критическое обновление безопасности (красная плашка на Дашборде админки), добавьте в заголовок или описание релиза маркер **`[CRITICAL]`**, **`[SECURITY]`** или `Severity: critical`.

## Импорт архива через CLI

```bash
php tools/import_archive.php /path/to/normalized_posts.json --author=admin
```

Поддерживаются опции `--dry-run`, `--reset` (очистить существующие посты перед импортом), `--default-status=approved|pending`.

## Структура проекта

* `install.php` — 4-шаговый браузерный установщик (удаляется после установки)
* `index.php` — публичный фронт-контроллер (лента, пост, фильтры по источнику/тегу/категории/году, поиск)
* `show_news.php` — классическая точка входа в стиле CuteNews/Strawberry для встраивания
* `admin.php` + `inc/mod/*.mdu` — панель управления (Дашборд, записи, таймер, категории, комментарии, темы, плагины, бэкапы/кэш, журнал действий, обновления, настройки, пользователи/RBAC/2FA)
* `api.php` — лёгкий REST JSON API с Bearer-токенами и динамическими `capabilities`
* `rss.php`, `print.php`, `show_search.php` — RSS 2.0, версия для печати и поиск
* `inc/db/flatfile.class.php` — PHP 8.x Flat-File драйвер `FlatFileDB` (JSON + `flock()`)
* `inc/plugins.inc.php`, `inc/cache.inc.php`, `inc/backup.inc.php`, `inc/updater.inc.php`, `inc/totp.inc.php`, `inc/markdown.inc.php`, `inc/captcha.inc.php` — модули ядра
* `themes/` — базовые темы (`default`, `simple-modern`) и спецификация `themes/README.md`
* `plugins/` — директория плагинов и спецификация хуков `plugins/README.md`
* `tools/` — CLI-утилиты инициализации и импорта архива
