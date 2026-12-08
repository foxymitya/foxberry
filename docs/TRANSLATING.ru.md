<p>
  <a href="TRANSLATING.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p>
  <a href="../README.ru.md">&larr; Обзор Foxberry</a> &middot;
  <a href="THEMES.ru.md">Создание тем</a> &middot;
  <a href="PLUGINS.ru.md">Разработка плагинов</a> &middot;
  <strong>Локализация (i18n)</strong> &middot;
  <a href="../CHANGELOG.ru.md">Changelog</a>
</p>

# Локализация Foxberry (Руководство по i18n)

В Foxberry `v1.1.0+` встроена система локализации на UTF-8 JSON без внешних зависимостей (`inc/i18n.inc.php`), охватывающая ядро, темы оформления и плагины.

## Встроенные языки

| Область | Доступные локали |
| :--- | :--- |
| **Ядро и базовые темы (`default`, `simple-modern`)** | `ru`, `en`, `es`, `ja` |
| **Официальные плагины (ветка `plugins`)** | `ru`, `en` |
| **Тема `retro-ikigai` (ветка `themes`)** | `ru`, `en`, `ja` |

---

## 1. Добавление нового языка в ядро

1. Сгенерируйте готовый шаблон перевода на базе `en.json` с помощью встроенной CLI-утилиты:
   ```bash
   php tools/i18n_check.php --scaffold=de
   ```
   Будет создан файл `lang/de.json`.

2. Обновите блок `_meta` в начале `lang/de.json`:
   ```json
   {
     "_meta": {
       "code": "de",
       "name": "German",
       "native_name": "Deutsch",
       "html_lang": "de",
       "dir": "ltr",
       "date_format": "d.m.Y H:i"
     },
     ...
   }
   ```
   *(Для языков с письмом справа налево, например арабского или иврита, укажите `"dir": "rtl"`.)*

3. Переведите значения всех строк, сохраняя плейсхолдеры вида `{id}`, `{count}`, `{name}`, `{version}` без изменений.

4. Проверьте перевод валидатором:
   ```bash
   php tools/i18n_check.php
   ```
   Утилита проверяет синтаксис JSON, пропущенные и лишние ключи, пустые значения и совпадение всех `{placeholders}` между локалями в `lang/`.

5. Выберите новый язык в **Админка → Настройки (`admin.php?mod=syscon`)** — Foxberry автоматически подхватывает любой `.json` файл из папки `lang/`.

---

## 2. Локализация тем оформления

Любая тема в `themes/<slug>/` может использовать ключи ядра **и** собственные словари темы:

1. Используйте `{lang}` и `{dir}` в `layout.tpl`:
   ```html
   <html lang="{lang}" dir="{dir}">
   ```
2. Используйте теги `{t:key}` в любых `.tpl`-файлах (`layout.tpl`, `active.tpl`, `full.tpl`, `comment.tpl`, `sidebar.tpl`, `page.tpl`, `404.tpl`):
   ```html
   <nav class="my-nav" aria-label="{t:nav.main_sections}">{site-nav}</nav>
   <button>{t:mytheme.read_more}</button>
   ```
   Foxberry сначала ищет ключ в `themes/<slug>/lang/<locale>.json` (с фолбэком `en.json` → `ru.json`), а если его нет — автоматически обращается к словарю ядра `lang/<locale>.json`.
3. При желании добавьте локализованные описания в `theme.json`:
   ```json
   {
     "name": "My Theme",
     "slug": "my-theme",
     "version": "1.2.0",
     "description": "English description",
     "description_i18n": {
       "ru": "Описание на русском",
       "en": "English description",
       "ja": "日本語の説明"
     }
   }
   ```
4. Проверьте словари темы:
   ```bash
   php tools/i18n_check.php --dir=themes/my-theme/lang --base=en
   ```

---

## 3. Локализация плагинов

При загрузке активного плагина `plugins/<slug>/` Foxberry автоматически регистрирует `plugins/<slug>/lang/` как текстовый домен `plugin:<slug>`.

1. Создайте `plugins/<slug>/lang/en.json` и `plugins/<slug>/lang/ru.json` (и любые другие языки).
2. Используйте `bz_pt()` и `bz_e_pt()` внутри `plugin.php`:
   ```php
   // Обычная строка перевода (с плейсхолдерами)
   $msg = bz_pt('my-plugin', 'saved_count', ['count' => 5]);

   // HTML-экранированный перевод (безопасно для echo)
   echo '<h2>' . bz_e_pt('my-plugin', 'page_title') . '</h2>';
   ```
3. Добавьте `description_i18n` в `plugin.json` для переведённых карточек в **Админка → Плагины**.
4. Проверьте словари командой:
   ```bash
   php tools/i18n_check.php --dir=plugins/my-plugin/lang --base=en
   ```

---

## 4. Справочник PHP API локализации

| Функция | Назначение |
| :--- | :--- |
| `bz_locale(): string` | Активный код локали (`ru`, `en`, `es`, `ja`, …) |
| `bz_locale_meta(?string $locale): array` | Метаданные (`code`, `name`, `native_name`, `html_lang`, `dir`, `date_format`) |
| `bz_available_locales(): array` | Все найденные локали в `lang/*.json` |
| `bz_t(string $key, array $params = [], ?string $domain = null): string` | Перевод строки с подстановкой `{placeholder}` и цепочкой фолбэков |
| `bz_e_t(string $key, array $params = [], ?string $domain = null): string` | HTML-экранированный перевод `bz_e(bz_t(...))` |
| `bz_pt(string $slug, string $key, array $params = []): string` | Перевод строки плагина (`domain = "plugin:<slug>"`) |
| `bz_e_pt(string $slug, string $key, array $params = []): string` | HTML-экранированный перевод плагина |
| `bz_plural(string $key, int $count, array $params = [], ?string $domain = null): string` | CLDR-плюрализация (`one` / `few` / `many` / `other`) |
| `bz_load_textdomain(string $domain, string $dir): void` | Регистрация пользовательской папки словарей |
