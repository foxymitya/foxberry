# Blogzilla

**Blogzilla** — модернизированный легковесный **flat-file PHP 8.x** движок для блогов и цифровых архивов без требования к MySQL/СУБД.

Форк и переосмысление классической русскоязычной CMS **Strawberry 1.1.3 (CuteNews.RU)** с сохранением простоты плоских файлов, классической системы тем и шаблонных тегов, но на чистом современном PHP 8.x, в UTF-8 и без legacy-уязвимостей.

## Лицензия и атрибуция

* **Лицензия:** [GNU General Public License v2.0 (GPLv2)](LICENSE).
* **Происхождение:** основан на исходном коде **Strawberry 1.1.3** (`sourceforge.net/projects/cutenewsru/`, проект CuteNews.RU, лицензия GPLv2).
* Все сторонние legacy-плагины с несовместимыми/устаревшими копирайтами (`wacko`, `kavychker`, старый `xfields`) и небезопасный `txtSQL` (содержавший `eval()`) удалены и заменены на чистую реализацию под GPLv2.

## Ключевые особенности

* **Никакой СУБД:** все данные хранятся в человекочитаемых JSON-файлах (`data/db/base/*.json`) с файловой блокировкой `flock()` и атомарной записью.
* **PHP 8.0 – 8.4 / UTF-8:** без `short_open_tag`, `ereg*`, `mysql_*`, `preg_replace /e`, `eval()`, `windows-1251`.
* **Удобная система тем (`themes/`):** как в старом добром CuteNews — любая тема живёт в своей самодостаточной папке `themes/<theme-name>/`. Чтобы установить тему, достаточно скопировать папку в `themes/` и выбрать её в `data/config.php` или в админке (`admin.php?mod=themes`). Подробнее — в [themes/README.md](themes/README.md).
* **Нативная поддержка архивов:** встроенные поля `source` (источник поста), `source_url`, `tags`, `moderation_status`, `author_note` (комментарий автора из настоящего времени) и произвольные `xfields`.
* **Безопасность:** `password_hash()` / `password_verify()`, CSRF-токены в формах админки и комментариев, экранирование вывода, `.htaccess` защита директорий `data/` и `inc/`.
* **Чистое разделение кода и контента:** в `.gitignore` вынесены `data/db/base/*`, `data/config.php`, загруженные медиа и кеш — репозиторий движка на GitHub остаётся чистым от личных постов.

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
