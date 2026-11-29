<p align="center">
  <img src="assets/foxberry-logo.svg" alt="Foxberry CMS Logo" width="128" />
</p>

# Foxberry

**Foxberry** — модернизированный легковесный **flat-file PHP 8.x** движок для блогов и цифровых архивов без требования к MySQL/СУБД.

Форк и переосмысление классической русскоязычной CMS **Strawberry 1.1.3 (CuteNews.RU)** с сохранением простоты плоских файлов, классической системы тем и шаблонных тегов, но на чистом современном PHP 8.x, в UTF-8 и без legacy-уязвимостей.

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
  -d '{"author_note": "Обновлено в 2026 году", "moderation_status": "edited"}'
```

**Удалить пост:**
```bash
curl -X DELETE "https://example.com/api.php?action=delete_post&id=42" \
  -H "Authorization: Bearer bz_YOUR_TOKEN"
```

## Быстрый старт

1. Скопируйте `data/config.example.php` в `data/config.php`.
2. Инициализируйте пустую/демо-базу и создайте администратора:
   ```bash
   php tools/init_demo.php --admin=admin --password=changeme --with-demo
   ```
3. Запустите локально (PHP 8.x):
   ```bash
   php -S localhost:8080
   ```
4. Откройте `http://localhost:8080/` (сайт) и `http://localhost:8080/admin.php` (админка).

## Импорт нормализованного архива

```bash
php tools/import_archive.php /path/to/normalized_posts.json --author=admin
```

Поддерживаются опции `--dry-run`, `--reset` (очистить существующие посты перед импортом), `--default-status=approved|pending`.

## Структура проекта

* `index.php` — публичный фронт-контроллер (лента, пост, фильтры по источнику/тегу/категории/году, поиск)
* `show_news.php` — классическая точка входа в стиле CuteNews/Strawberry для встраивания
* `admin.php` — панель управления (посты, модерация, категории, комментарии, менеджер тем, настройки, пользователи)
* `inc/db/flatfile.class.php` — PHP 8.x Flat-File драйвер `FlatFileDB` (совместим с интерфейсом `$sql` Strawberry)
* `inc/theme.inc.php` — движок тем и шаблонизатор
* `themes/` — темы оформления (`themes/default/` идёт в комплекте)
* `tools/` — CLI-утилиты инициализации и импорта архива
