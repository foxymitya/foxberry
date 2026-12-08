<p>
  <a href="CHANGELOG.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p>
  <a href="README.ru.md">&larr; Обзор Foxberry</a> &middot;
  <a href="docs/THEMES.ru.md">Создание тем</a> &middot;
  <a href="docs/PLUGINS.ru.md">Разработка плагинов</a> &middot;
  <a href="docs/TRANSLATING.ru.md">Локализация (i18n)</a> &middot;
  <strong>Changelog</strong>
</p>

# Changelog

Все заметные изменения в **Foxberry** фиксируются в этом файле.
Формат основан на [Keep a Changelog](https://keepachangelog.com/ru/1.1.0/), нумерация версий соответствует [Semantic Versioning](https://semver.org/) (`0.x.y` до публичного релиза `1.0.0`).

## [Unreleased]

### Backlog (Будущие плагины)
- **Плагин `webmention` (W3C / IndieWeb):** современная и безопасная замена классического Trackback — приём и отправка кросс-ссылок между независимыми блогами с обязательной проверкой обратной ссылки и защитой от спама/SSRF.

---

## [1.2.0] — 2026-12-08 (Built-in Catalog & Standalone Pages)

### Added
- **Встроенный каталог тем и плагинов прямо в админке (`inc/catalog.inc.php`, `inc/mod/themes.mdu`, `inc/mod/plugins.mdu`):**
  - Просмотр официального каталога из веток `themes` и `plugins` на GitHub по `catalog.json` (с 6-часовым кэшированием в `cache/` и кнопкой принудительного обновления).
  - Установка новых тем и плагинов с нуля в 1 клик с жёстким HTTPS-allowlist GitHub, детерминированной проверкой целостности `tree_sha256` (`hash_equals`), защитой от Zip Slip / симлинков, лимитами размера/файлов и атомарной заменой директории с откатом при сбое.
  - Автоматическая проверка обновлений установленных тем и плагинов (сравнение локальных `theme.json`/`plugin.json` с `catalog.json`), бейдж «Доступна vX.Y.Z» и обновление в 1 клик с сохранением пользовательских настроек (`data/config.php` и `data/db/`).
  - CLI-утилита `tools/build_catalog.php` для генерации и валидации `catalog.json` (`--check`), встроенная в GitHub Actions CI.
- **Отдельные страницы вне ленты блога (`inc/mod/pages.mdu`, `index.php?p=<slug>`):**
  - Новый тип записей `post_type = 'page'` с полями `show_in_nav`, `nav_order` и `allow_comments` (автоматическая миграция схемы `news` в `FlatFileDB`, полная обратная совместимость).
  - Новый модуль админки **Страницы (`admin.php?mod=pages`, право `manage_pages`)**: создание/редактирование с Markdown-панелью, автогенерацией и проверкой уникальности `slug`, управлением показом и порядком в меню сайта, включением/отключением комментариев и предпросмотром скрытых страниц для администраторов.
  - Отдельные страницы автоматически исключены из ленты блога, RSS, сайдбара (счётчики/теги/архив/источники) и статистики постов дашборда.
  - Новые шаблонные теги `{pages-nav}`, `{pages-nav:<class>}`, `{pages-nav-li}` и поддержка опционального шаблона `page.tpl` во всех базовых и официальных темах (`default`, `simple-modern`, `retro-ikigai`, `retro-portal`, `foxy-blogfeed`).
  - Поддержка отдельных страниц в REST JSON API (`api.php?action=posts&type=post|page|all`, `post_type`, `slug`, `show_in_nav`, `nav_order`, `allow_comments`).
- **Конструктор навигационного меню сайта и разделение служебных ссылок (`inc/menu.inc.php`, `inc/mod/menu.mdu`):**
  - Новый модуль админки **Меню сайта (`admin.php?mod=menu`, право `manage_pages`)**: управление пунктами «Главная / Лента», отдельными страницами и произвольными внешними/внутренними ссылками — порядок сортировки (`↑`/`↓` и числовой `order`), видимость, произвольные подписи, опция `target="_blank"` (`rel="noopener noreferrer"`), строгая валидация URL (запрет `javascript:`/`data:`/`//`) и сброс к настройкам по умолчанию.
  - Хранение в `$config['site_menu']` (`data/config.php`) со 100% обратной совместимостью: при отсутствии `site_menu` меню автоматически строится из Главной и страниц с `show_in_nav = 1`, а изменения в `mod=pages` и `api.php` синхронизируются с меню.
  - Единые шаблонные теги `{site-nav}`, `{site-nav:<class>}` и `{site-nav-li}` с автоматической подсветкой активной страницы/главной (`is-active`, `aria-current="page"`); прежние теги `{pages-nav*}` сохраняют совместимость со сторонними темами.
  - Во всех 5 официальных темах (`default`, `simple-modern`, `retro-portal`, `retro-ikigai`, `foxy-blogfeed`) основное меню `<nav>` полностью переведено на `{site-nav*}`, а служебные ссылки (`RSS`, `Admin`) аккуратно отделены от навигации (в футер / служебные панели тем).
- **Переводы (`lang/{ru,en,es,ja}.json`):** добавлены 116 новых ключей (итого `647` ключей) для разделов «Страницы», «Меню сайта», ЧПУ и встроенного каталога на русском, английском, испанском и японском языках.
- **ЧПУ (Pretty URLs) и кастомные slug для постов (`pretty_urls`, `.htaccess`, `router.php`):**
  - Опциональные ЧПУ (`/about` для отдельных страниц, `/post/<slug>` или `/post/<id>` для постов, `/` для главной), включаемые в **Админка → Настройки (`admin.php?mod=syscon`)** с поддержкой Apache `mod_rewrite` (`.htaccess`), Nginx `try_files` и локального `php -S localhost:8080 router.php`.
  - Поле кастомного `slug` в создании и редактировании поста (`addnews.mdu`, `editnews.mdu`) и REST API (`api.php`) с автогенерацией уникальных slug, защитой зарезервированных корневых путей (`admin`, `post`, `api`, `rss` и т.д.) и исключением коллизий числовых slug с ID постов.
  - Корневые пути ассетов (`bz_url()`, `bz_theme_url()`, `bz_plugin_url()`) для корректной работы стилей/скриптов/форм комментариев на любой глубине URL при 100% обратной совместимости со старыми ссылками `?id=` и `?p=`.
- **Двуязычная документация (`EN` + `.ru.md`):** `docs/THEMES`, `docs/PLUGINS`, `docs/TRANSLATING` и `CHANGELOG` приведены к единому стандарту (основные файлы на английском + русскоязычные `.ru.md` с переключателем языка в шапке).

---

## [1.1.0] — 2026-12-03 (i18n & Localization)

### Added
- **Система локализаций без внешних зависимостей (`inc/i18n.inc.php`, `lang/*.json`):**
  - Единое API переводов для ядра, тем и плагинов: `bz_locale()`, `bz_locale_meta()`, `bz_available_locales()`, `bz_t()`, `bz_e_t()`, `bz_pt()`, `bz_e_pt()`, `bz_plural()` (CLDR-плюрализация `one`/`few`/`many`/`other`), `bz_load_textdomain()` и автоопределение языка браузера `bz_detect_browser_locale()`.
  - Полные словари ядра (`531` ключ) для **Русского (`ru`)**, **Английского (`en`)**, **Испанского (`es`)** и **Японского (`ja`)** языков + защита `lang/.htaccess` (включая панель Markdown-редактора, 2FA QR, сообщения бэкапов и автообновления).
  - Поддержка шаблонных тегов `{lang}`, `{dir}` и `{t:key}` в `.tpl` (с автоматическим поиском в `themes/<slug>/lang/<locale>.json` и фолбэком на ядро), а также локализованных описаний `name_i18n` / `description_i18n` в `theme.json` и `plugin.json`.
  - Переключатель языка на всех шагах браузерного установщика (`install.php`) с автоопределением `Accept-Language`, локализованными демо-постами (`data/demo/sample_posts.{en,es,ja}.json` + `sample_posts.json`) и настройкой **Язык интерфейса** в **Админка → Настройки (`inc/mod/syscon.mdu`)**.
  - CLI-валидатор и генератор шаблонов переводов **`tools/i18n_check.php`** (`--dir`, `--base`, `--scaffold=<code>`), встроенный в GitHub Actions CI (`.github/workflows/ci.yml`) вместе с i18n smoke-тестами.
  - Руководство по локализации ядра, тем и плагинов **[`docs/TRANSLATING.ru.md`](docs/TRANSLATING.ru.md)**.
- **Локализация официальных модулей:**
  - **Базовые темы (`themes/default`, `themes/simple-modern`):** полная поддержка `ru`, `en`, `es`, `ja` (включая локализацию JS-спойлера `simple-modern` через `data-*` атрибуты).
  - **Тема `retro-ikigai` (ветка `themes`):** добавлены словари `lang/ru.json`, `lang/en.json` и `lang/ja.json` (`v1.1.0`).
  - **Все 7 официальных плагинов (ветка `plugins`):** добавлены словари `lang/ru.json` и `lang/en.json` и `description_i18n` (`v1.1.0`).

### Changed
- **Международная документация и лицензия:**
  - `LICENSE` в `main`, `themes` и `plugins` переведён на официальный английский текст **GNU GPLv2** (FSF) с сохранением шапки копирайтов (`© 2006 GoodGirl` + `© 2026 foxymitya` в ядре; `© 2026 foxymitya` в темах и плагинах) для корректного распознавания лицензии на GitHub.
  - Основные `README.md` в ветках `main`, `themes` и `plugins` переведены на английский язык, русскоязычные версии вынесены в `README.ru.md` с переключателем `English · Русский` в шапке.
  - В `inc/updater.inc.php` добавлена директория `lang/` и корневые файлы `404.php`, `README.ru.md` в whitelist автообновления ядра; в `rss.php` добавлен динамический `<language>` и ключ кэша с учётом локали.

### Fixed (QA Pre-Release Hardening)
- **Безопасность JS-подтверждений (`inc/functions.inc.php`, `inc/mod/*.mdu`):** добавлен хелпер `bz_js_str()` (`json_encode` с `JSON_HEX_*` + `bz_e()`), переведены все 8 inline `confirm(...)` в 6 модулях админки (защита от поломки/инъекции апострофами в переводах и именах пользователей).
- **Чистая установка и i18n-полировка (`data/config.example.php`, `install.php`, `inc/i18n.inc.php`, `inc/mod/syscon.mdu`, `inc/mod/editnews.mdu`, `print.php`, `show_news.php`, `api.php`, `inc/totp.inc.php`, `inc/backup.inc.php`, `inc/auth.inc.php`):** очищены русские дефолты `site_lock_*` для корректного фолбэка на `en`/`es`/`ja`; экранирован 404-вывод в `print.php`; добавлена whitelist-валидация `moderation_status` в `quick_status`; добавлены `bz_pick_i18n_field()`, `bz_e_plural()`, учёт весов `q=` в `Accept-Language` и санитизация локали в `bz_i18n_get_dict()`; удалены устаревшие в PHP 8.5 вызовы `curl_close()`; закрыт edge-case с `\\` в `bz_lock_logout`.
- **Тема `retro-ikigai` (`themes` branch):** все строки в `assets/script.js` переведены на `data-*` атрибуты из `lang/{ru,en,ja}.json` и исправлен баг вывода `<strong>` в `textContent`.
- **Страница печати и переключение языка (`print.php`, `inc/auth.inc.php`, `inc/mod/syscon.mdu`):** `bz_head_meta()` в `print.php` вынесен до вывода HTML и добавлена защита `!headers_sent()` в `bz_session_start()` (устранён PHP Warning `session_set_cookie_params()` при активных плагинах); добавлен PRG-редирект в `syscon.mdu` при смене языка для мгновенного обновления пунктов меню плагинов.

---

## [1.0.0] — 2026-12-01 (First Public Release)

### Highlights
- **Первый стабильный публичный релиз Foxberry CMS** — чистый flat-file PHP 8.2–8.4 движок без СУБД и Composer, прошедший полный цикл QA (4 спринта аудита безопасности + живое E2E-тестирование в браузере, 0 PHP/JS-ошибок).
- **Официальная страница проекта:** [https://mitya.su/foxberry/](https://mitya.su/foxberry/) — обновлены ссылки в футерах тем (`{powered-by}`), админке (`admin.php`) и `README.md`.
- **Документация и визуальные материалы:** добавлены 5 живых скриншотов базовых тем, дашборда, Markdown-редактора и страницы 404 в `docs/screenshots/` и `README.md`.
- **UX-улучшения перед релизом:**
  - Автоматический редирект с `/` на `/install.php` при чистой установке (`index.php`).
  - Универсальный дашборд админки (`inc/mod/main.mdu`): быстрые действия (`+ Новая запись`, `Настройки`, `Открыть сайт`), блок «Требуют внимания» (посты `pending` и неодобренные комментарии), «Последние записи», «Последние комментарии» и свёрнутый блок «Источники импортированных записей» (только при > 1 источнике).

---

## [0.9.7] — 2026-12-01

### Security & Hardening (QA Sprint 4 — Pre-v1.0.0)
- **Markdown XSS R1 (`inc/markdown.inc.php`, `.github/workflows/ci.yml`):** закрыт обход Stored XSS через раскрытие HTML-слотов в атрибутах `alt` и `title` (пейлоад `![<https://x/onerror=alert(1)//>](x)`); для атрибутов используется отдельная карта экранированного текста `$slotPlain`; добавлены регрессионные тесты в CI.
- **Безопасность аккаунта и RBAC (`inc/mod/users.mdu`, `inc/mod/main.mdu`, `inc/auth.inc.php`, `api.php`):** смена пароля требует текущий пароль (+ 6-значный код 2FA при включённой 2FA); отключение 2FA требует **и** пароль, **и** код TOTP; скрыты чужие отложенные посты и `PHP_VERSION` от роли `Автор` на дашборде; добавлена проверка Open Redirect в `bz_enforce_site_lock()` (`POST site_unlock`) и `bz_safe_http_url()` в `api.php` (`update_post`).
- **Целостность данных и надёжность (`inc/db/flatfile.class.php`, `inc/backup.inc.php`, `inc/updater.inc.php`, `inc/mod/updates.mdu`):** `FlatFileDB::altertable()` обёрнут в `withTableLock()`; в `bz_backup_restore()` добавлены строгий префикс `tables/`, проверка структуры `schema`/`rows` и лимит распаковки ZIP (128 МБ / 200 файлов); в `bz_updater_apply()` добавлена проверка контрольной суммы `SHA-256` (из `.sha256` asset или описания релиза) и staging-обновление с автоматическим откатом при сбое.
- **Админка и CLI (`admin.php`, `inc/mod/editnews.mdu`, `inc/mod/comments.mdu`, `inc/mod/categories.mdu`, `print.php`, `tools/init_demo.php`):** обязательные заголовки `Content-Type: application/json` + `X-Content-Type-Options: nosniff` для `admin_ajax_*`; фильтрация по Автору/статусу до пагинации в `editnews.mdu`; получение `post_id` из БД, нормализация `approved` к `0/1` и пагинация в `comments.mdu`; очистка `news.category` при удалении категории в `categories.mdu`; передача `'full'` в фильтр `post_content` в `print.php`; исправлен `getopt()` (`:`) и минимальная длина пароля в `tools/init_demo.php`.
- **Плагины (`plugins` branch + `extra-plugins/`):** добавлена `finfo_open()` MIME-валидация в `bz_audio_process_upload()` (`audio-player/plugin.php`) и синхронизирована локальная папка `extra-plugins/`.

---

## [0.9.6] — 2026-12-01

### Security & Stability (QA Hardening Sprints 1–3)
- **Markdown (`inc/markdown.inc.php`):** закрыт Stored XSS через NUL-плейсхолдеры и `html_entity_decode()` — случайный `random_bytes(8)` nonce, строгий allowlist схем URL и слоты для ссылок/картинок.
- **FlatFileDB (`inc/db/flatfile.class.php`):** постоянный `.lock`-файл с `withTableLock()` для `insert`/`update`/`delete`, `RuntimeException` вместо затирания таблицы при битом JSON, fail-closed `return false` на невалидном `WHERE`, `clearMemoryCache()` после восстановления бэкапа.
- **Установщик (`install.php`):** защита от повторной установки (`||` вместо `&&`), `flock()` на `data/.install.lock`, PRG-редирект при удалении `install.php` из админки и проверка `action=save_settings` в `syscon.mdu`.
- **Auto-Updater (`inc/updater.inc.php`):** фиксированный официальный репозиторий `foxymitya/foxberry`, `HTTPS-only` + белый список хостов GitHub CDN + TLS-валидация, semver проверка, `opcache_reset()`.
- **Аутентификация и RBAC (`inc/auth.inc.php`, `admin.php`, `addnews.mdu`, `editnews.mdu`, `index.php`):** серверный файловый rate-limit логина и 2FA, `session.use_strict_mode` + `secure` cookie, защитные HTTP-заголовки в админке, запрет сырого `format=html` для роли `Автор`, закрыт IDOR в `bz_is_post_owner()`, защита от open redirect и CR/LF в `bz_redirect()`, права на предпросмотр чужих отложенных постов, дедупликация `views` по сессии, компактный `otpauth://` URI для кириллических названий сайтов.
- **Инфраструктура (`.htaccess`, `theme.inc.php`, `cache.inc.php`, `api.php`, `print.php`):** устранена двойная инъекция `<head>`, исправлен TTL кэша обновлений, добавлена строгая изоляция `.htaccess` (`data/db/`, `inc/`, `tools/`, запрет PHP/SVG в `upimages`/`attach`/`userpics`), `bz_safe_http_url()` для `source_url`, аудит и скрытие версии/плагинов в неавторизованном `api.php?action=ping`, проверка `post_author_note_enabled` в `print.php`, добавлен `{categories-list}` в `themes/default/sidebar.tpl`.
- **Плагины (`plugins` branch):** исправлен вывод `sharing-is-caring` (`'full.tpl'`) и скрытие неопубликованных постов, добавлена MIME-валидация (`finfo_file()`) в `audio-player`, SSRF-защита и проверка `img[src]` в `blog-importer`, файловая блокировка `flock()` в `foxberry-stats`.

---

## [0.9.5] — 2026-11-29 (Release Candidate)

### Added
- **Регистрация страниц админки из плагинов (`bz_register_admin_page()`, `bz_get_admin_pages()`):** плагины могут добавлять собственные пункты в левое меню `admin.php` (`mod=plugin_page&page=<slug>`) с проверкой прав `bz_can()` и SVG-иконками.
- **Проверка обновлений с GitHub, Critical Updates и Auto-Updater (`inc/updater.inc.php`, `inc/mod/updates.mdu`):** проверка релизов через GitHub Releases API (кэш 6 часов, `update_repo`, `update_check_enabled`), распознавание критических релизов безопасности (`[CRITICAL]`, `[SECURITY]`, `Severity: critical`) с красными плашками в админке и безопасное обновление ядра по кнопке (с автобэкапом `pre-update`, whitelist системных файлов, защитой `data/`, `backup/`, `cache/`, `plugins/`, сторонних тем и удалённого `install.php`, логированием `core_update`).
- **Новый официальный плагин `analytics` (ветка `plugins`):** страница «Аналитика» в админке, Google Analytics 4 (`G-...`), Яндекс.Метрика (+ Вебвизор), Plausible/Umami, опция `skip_logged_in` и `capabilities.analytics`.
- **Новый официальный плагин `blog-importer` (ветка `plugins`):** страница «Перенос блога» в админке — импорт из браузера для 6 источников: WordPress WXR (`.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom (файл или URL: Teletype, Дзен, Tumblr, Medium, Substack, Blogger), Telegraph (`telegra.ph` URL), Markdown (`.md`/`.zip` с YAML frontmatter: Obsidian, Hugo, Jekyll) и Foxberry JSON, с дедупликацией и логированием `blog_import`.

---

## [0.9.0] — 2026-11-29

### Added
- **REST API хуки и динамические `capabilities` (`api.php`):** добавлены хуки `api_capabilities` (`GET api.php?action=ping` и `action=capabilities` возвращают `active_plugins` и словарь `capabilities`), `api_serialize_post`, `api_save_post` и `api_action_<name>` для пользовательских эндпоинтов активных плагинов.
- Хук `post_before_content` в `inc/theme.inc.php`, защищённый хук `admin_ajax_<name>` в `admin.php`, хелперы `bz_has_action()` и `bz_is_plugin_active()` в `inc/plugins.inc.php`.
- **Новый официальный плагин `image-uploader` (ветка `plugins`):** безопасная загрузка JPEG/PNG/WebP/GIF (строгий запрет SVG, двойная проверка `finfo` + `getimagesize`, 10 МБ, 6000×6000, `data/upimages/.htaccess`), GD-оптимизация в WebP с EXIF-автоповоротом и удалением метаданных, адаптивные размеры (`large` 1600px, `medium` 900px, `cover` 1200×675 16:9, `thumb` 480px) с `srcset`/`sizes`/`object-fit: cover`, AJAX-вставка фото в редактор и `POST api.php?action=upload_image`.
- **Новый официальный плагин `author-note` (ветка `plugins`):** плашка-комментарий автора с опциональным спойлером до клика и поддержкой в REST API (`capabilities.author_note`).
- Плагин `audio-player` обновлён под новые API-хуки (`capabilities.audio_podcast`, сериализация `audio`, `POST api.php?action=upload_audio`).

### Changed
- Поле «Плашка-комментарий автора» (`author_note`) вынесено из базовых форм ядра (`addnews.mdu`, `editnews.mdu`, `api.php`) в опциональный плагин `author-note` (с сохранением обратной совместимости шаблонов и `tools/import_archive.php`).

---

## [0.8.0] — 2026-11-29

### Added
- **Браузерный мастер установки (`install.php`):** 4 шага в фирменном стиле Foxberry — проверка PHP >= 8.0 / расширений / прав записи, настройка сайта и аккаунта Создателя (`BZ_ROLE_CREATOR`), опциональная настройка 2FA (TOTP) с локальным SVG QR-кодом и recovery-кодами, самоуничтожение `install.php` после установки. Добавлена защита от повторного запуска и яркое напоминание с кнопкой удаления `install.php` в 1 клик в `admin.php`.
- **Система плагинов и хуков (`inc/plugins.inc.php`, `inc/mod/plugins.mdu`, `plugins/README.md`):** `bz_add_filter()`, `bz_apply_filters()`, `bz_add_action()`, `bz_do_action()`, `bz_discover_plugins()`, `bz_load_active_plugins()`. Встроены хуки `head_html`, `post_content`, `post_after_content`, `rss_item`, `admin_post_form`, `admin_post_save` (с `enctype="multipart/form-data"`). Добавлен раздел админки **«Плагины»** (`admin.php?mod=plugins`, capability `manage_plugins`) с логированием `plugin_toggle` в `audit_log`.
- **Первый официальный плагин `audio-player` (подкастинг, для ветки `plugins`):** HTML5-аудиоплеер, загрузка аудио в `data/attach/audio/` или ссылка с CDN, шорткод `[audio url="..."]` и автоматический подкаст-тег `<enclosure .../>` в `rss.php`.

---

## [0.7.0] — 2026-11-29

### Added
- **Подсистема файлового кэширования (`inc/cache.inc.php`, `cache/`):** `bz_cache_get()`, `bz_cache_set()`, `bz_cache_remember()`, `bz_cache_clear()`, `bz_cache_stats()` с SHA-1 ключами, атомарной записью и TTL (`cache_enabled`, `cache_ttl`). Кэшируются агрегация сайдбара (`inc/show.news.php`) и XML-выдача RSS 2.0 (`rss.php`); добавлена автоинвалидация во всех точках изменения данных (админка, комментарии, `api.php`, `tools/import_archive.php`).
- **Таймер отложенной публикации без cron (`bz_is_post_scheduled()`, `bz_is_post_publicly_visible()`, `bz_next_scheduled_timestamp()`):** записи с датой публикации в будущем (`date > time()`) автоматически скрыты от гостей в ленте, сайдбаре, поиске, RSS, печатной версии и публичном API, но доступны для предпросмотра авторизованным пользователям по прямой ссылке `?id=N`. Кэш сайдбара и RSS автоматически протухает ровно в секунду выхода ближайшего запланированного поста (`expires_at = min(now + ttl, next_scheduled_ts)`). В админке добавлены кнопки быстрого выбора даты (`Сейчас`, `+1 час`, `Завтра 10:00`), бейдж и фильтр «Запланированные (таймер)», карточка ближайшей публикации на дашборде и поле `scheduled` в ответах `api.php`.
- **Подсистема резервного копирования (`inc/backup.inc.php`, `inc/mod/backup.mdu`, `backup/`):** создание бэкапов всех таблиц БД (`data/db/base/*.json` + `manifest.json`) в ZIP через `ZipArchive` (с фолбэком в единый JSON-бандл), скачивание из админки, безопасное восстановление с автоматическим страховочным бэкапом `pre-restore` и защитой от path traversal, удаление и авторотация (`backup_keep_last`).
- Новый раздел админки **«Бэкапы и кэш»** (`admin.php?mod=backup`, capability `manage_backups` — только Создатель и Админ) с логированием событий `cache_clear`, `backup_create`, `backup_restore`, `backup_delete` в `audit_log`.
- Защита `cache/.htaccess` и `backup/.htaccess` от прямого HTTP-доступа.

---

## [0.6.1] — 2026-11-29

### Changed
- **Универсальное поле «Источник» (журналистский формат):** в `addnews.mdu` и `editnews.mdu` жёсткий `<select>` заменён на опциональную пару «Ссылка на источник» (`source_url`) + «Название источника» (`source`, свободный текст с `<datalist>` подсказками, пустые по умолчанию).
- `bz_source_label($source, $sourceUrl)` поддерживает `sources_map` (и старый ключ `sources`), свободный текст и автоматическое извлечение домена из `source_url` (например, `habr.com`).
- Добавлены условный блок `[source]...[/source]` и тег `{source-link}` в `inc/theme.inc.php`, обновлены `themes/default/`, `themes/simple-modern/` и `themes/README.md`.
- Из `data/config.example.php` и `themes/README.md` удалены личные архивные домены — базовый движок полностью нейтрален.

---

## [0.6.0] — 2026-11-29

### Added
- **Мультиаккаунты и RBAC-роли (`inc/auth.inc.php`, `inc/defined.inc.php`):** 4 роли — `Создатель` (`1`, защищён от удаления, блокировки и разжалования), `Админ` (`2`), `Редактор` (`3`), `Автор` (`4`, видит и редактирует только свои посты). Единый хелпер прав `bz_can()` проверяет доступ в каждом `.mdu`-модуле и POST-действии; меню `admin.php` скрывает недоступные пункты.
- **Управление пользователями (`inc/mod/users.mdu`):** создание пользователей с ролями `Админ`/`Редактор`/`Автор`, смена ролей, удаление (кроме Создателя и себя), редактирование собственного профиля (имя + e-mail для Gravatar) и 2FA для всех ролей.
- **Комментарии от имени залогиненного пользователя (`inc/show.comments.php`):** автоподстановка имени и e-mail, пропуск капчи, сохранение `user_id` и `user_role`, новый шаблонный тег `{author-badge}` (добавлен в `themes/default/`, `themes/simple-modern/` и `themes/README.md`).
- **Журнал действий пользователей (`audit_log`, `inc/mod/audit.mdu`):** автоматическое логирование входов, неудачных попыток, 2FA, CRUD постов/комментариев/пользователей, смены тем, настроек и ротации API-токена (с автоограничением до 2 000 записей и фильтрами по пользователю и действию).
- Поле `author_id` в таблице `news` для точной привязки авторства постов.

---

## [0.5.2] — 2026-11-29

### Added
- Фирменный минималистичный логотип **Foxberry** (лисичка с брусникой): векторный `assets/foxberry-logo.svg` (2.4 КБ, используется как логотип и SVG-фавиконка) и растровый `assets/foxberry-logo.jpg`.
- Фирменный редизайн панели управления (`assets/admin.css` + обновлённый `admin.php`): тёплая графитово-брусничная палитра, логотип в шапке и на экране входа/2FA, SVG-иконки для всех 8 разделов меню, адаптивность под мобильные и футер админки.

### Changed
- Уточнены авторы оригинала Strawberry 1.1.3 (`© 2006 GoodGirl`, CuteNews.RU / AJ-Fork) и копирайты в `LICENSE` и `README.md`.

---

## [0.5.1] — 2026-11-27

### Changed
- **Ребрендинг проекта в Foxberry** (преемник Strawberry CMS): обновлены название, константы `FOXBERRY_*`, документация, ссылки на репозиторий (`github.com/foxymitya/foxberry`) и базовые темы.

---

## [0.5.0] — 2026-11-27

### Added
- **Gravatar для комментариев:** генерация SHA-256 URL (`bz_gravatar_url()`), настройка стиля (`retro`, `identicon`, `mp`, `wavatar`, `monsterid`) и размера в админке (`admin.php?mod=syscon`), шаблонные теги `{avatar}` и `{avatar-img}` в `comment.tpl` (`themes/default/` и `themes/simple-modern/`).
- **Гибридная капча (`inc/captcha.inc.php`):** выбор режима в админке — `builtin` (100% локальная арифметика в сессии + `honeypot` + проверка времени заполнения `>= 2` сек), `turnstile` (Cloudflare Turnstile `siteverify`), `hcaptcha` (hCaptcha `siteverify`) или `none`. Авторизованные админы обходят капчу.
- **2FA для админки — TOTP (RFC 6238, `inc/totp.inc.php`):** 6-значные коды (период 30с, допуск `±1` шаг, защита от replay через `totp_last_step`), 8 одноразовых recovery-кодов (`XXXX-XXXX`, хранятся как `password_hash()`), 2-шаговый вход в `admin.php` с TTL 5 минут и лимитом попыток, UI настройки и отключения в `admin.php?mod=users`.
- **100% локальный SVG QR-код:** встроенный PHP QR-энкодер (Byte mode, ECC Level L, Versions 1..10) без отправки `otpauth://` секрета на сторонние серверы.

---

## [0.4.1] — 2026-11-27

### Changed
- Базовый пакет ветки `main` облегчён: в комплекте оставлены две универсальные темы (`default` и `simple-modern`).
- Дополнительные ретро-темы (`retro-ikigai`, `retro-portal`, `foxy-blogfeed`) вынесены в отдельную orphan-ветку `themes` этого же репозитория для выборочной установки.
- Почищены формулировки в `README.md` и `CHANGELOG.md`.

---

## [0.4.0] — 2026-11-27

### Added
- **Нативный Markdown (`inc/markdown.inc.php`):** самодостаточный PHP 8.x парсер без внешних зависимостей (заголовки, списки, цитаты, блоки кода, ссылки, картинки, защита от XSS).
- Поле `format` (`markdown` | `html`) у записей с полной обратной совместимостью для импортированных HTML-постов.
- Панель быстрых кнопок Markdown (`B`, `I`, `H2`, `Link`, `Img`, `Quote`, `Code`) в админке (`addnews.mdu`, `editnews.mdu`).
- **Лёгкий REST JSON API (`api.php`):** эндпоинты `ping`, `posts`, `post`, `create_post`, `update_post`, `delete_post` с авторизацией по Bearer-токену (`bz_...`, хранение SHA-256 хэша) и управлением токенами в `admin.php?mod=syscon`.
- Файл `CHANGELOG.md` и версионирование `0.x.y`.

---

## [0.3.0] — 2026-11-27

### Added
- **Приватный режим «Замок на сайт / техработы» (`site_lock_enabled`):** закрытие всех публичных точек входа (`index.php`, `show_news.php`, `print.php`, `rss.php`, `show_search.php`) гостевым паролем (`password_hash()`, CSRF-защита, защита от перебора, автоматический проход для залогиненного админа).
- **Защита от индексации (`noindex_enabled`):** автоматический HTTP-заголовок `X-Robots-Tag: noindex, nofollow, noarchive` и `<meta name="robots" content="noindex, nofollow">` во всех темах.
- Управление `Site Lock` и `noindex` в админ-панели (`admin.php?mod=syscon`).

---

## [0.2.0] — 2026-11-27

### Added
- Тема **`Retro Ikigai`** (`themes/retro-ikigai/`): Web 2.0 / Lagom эстетика, шалфейно-пергаментная палитра, SVG-декор, пиксельные кнопки `88×31` в сайдбаре, липкая (`sticky`) панель утилит читателя (избранное в `localStorage`, заметки автора, поиск, случайный пост, RSS, наверх).
- Тема **`Foxy Blogfeed`** (`themes/foxy-blogfeed/`): оммаж журнальной вёрстке 2007 года с компактным чередующимся фидом заголовков и дат на главной (`#d1daf9` / `#fff`) и полной статьёй по клику.
- Тема **`Simple Modern`** (`themes/simple-modern/`): лаконичный современный редакторский минимализм с левым сайдбаром и воздушными карточками.

---

## [0.1.0] — 2026-11-26

### Added
- Первый чистый форк **Strawberry 1.1.3 (CuteNews.RU)** под **GNU GPLv2** и **PHP 8.x + UTF-8**.
- Новый безопасный flat-file драйвер **`FlatFileDB`** (`inc/db/flatfile.class.php`) на JSON + `flock()` + атомарная запись без `eval()` и СУБД.
- Модульная система тем `themes/` с переключением в 1 клик из админки (`themes.mdu`) и спецификацией `themes/README.md`.
- Базовые темы **`Default`** и **`Retro Portal`**.
- Нативная поддержка архивных полей (`source`, `source_url`, `tags`, `moderation_status`, `author_note`, `xfields`) и условных плашек `[author-note]...[/author-note]`.
- CLI-инструменты `tools/init_demo.php` и `tools/import_archive.php`.
- Безопасная авторизация (`password_hash()`, CSRF-токены) и защита директорий `.htaccess`.
