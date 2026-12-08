<p>
  <strong>🌐 English</strong> &middot; <a href="TRANSLATING.ru.md">Русский</a>
</p>

<p>
  <a href="../README.md">&larr; Foxberry Overview</a> &middot;
  <a href="THEMES.md">Themes Guide</a> &middot;
  <a href="PLUGINS.md">Plugins Guide</a> &middot;
  <strong>Translating (i18n)</strong> &middot;
  <a href="../CHANGELOG.md">Changelog</a>
</p>

# Translating Foxberry (i18n Guide)

Foxberry `v1.1.0+` includes a zero-dependency UTF-8 JSON localization system (`inc/i18n.inc.php`) covering the core, themes, and plugins.

## Built-in Locales

| Scope | Included Locales |
| :--- | :--- |
| **Core & Built-in Themes (`default`, `simple-modern`)** | `ru`, `en`, `es`, `ja` |
| **Official Plugins (`plugins` branch)** | `ru`, `en` |
| **Theme `retro-ikigai` (`themes` branch)** | `ru`, `en`, `ja` |

---

## 1. Adding a New Language to Core

1. Generate a ready-to-translate template from `en.json` using the built-in CLI tool:
   ```bash
   php tools/i18n_check.php --scaffold=de
   ```
   This creates `lang/de.json`.

2. Update the `_meta` block at the top of `lang/de.json`:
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
   *(Set `"dir": "rtl"` for right-to-left languages such as Arabic or Hebrew.)*

3. Translate all string values, keeping every `{placeholder}` (such as `{id}`, `{count}`, `{name}`, `{version}`) intact.

4. Validate your translation:
   ```bash
   php tools/i18n_check.php
   ```
   The validator checks JSON syntax, missing keys, extra keys, empty values, and `{placeholder}` parity across every file in `lang/`.

5. Select your new language in **Admin → Settings (`admin.php?mod=syscon`)** — Foxberry automatically discovers any `.json` file placed in `lang/`.

---

## 2. Localizing Themes

Any theme in `themes/<slug>/` can use core translation keys **and** its own theme-specific dictionaries:

1. Use `{lang}` and `{dir}` in `layout.tpl`:
   ```html
   <html lang="{lang}" dir="{dir}">
   ```
2. Use `{t:key}` tags in any `.tpl` file (`layout.tpl`, `active.tpl`, `full.tpl`, `comment.tpl`, `sidebar.tpl`, `404.tpl`):
   ```html
   <a href="{base-url}">{t:nav.feed}</a>
   <button>{t:mytheme.read_more}</button>
   ```
   Foxberry looks up `key` in `themes/<slug>/lang/<locale>.json` first (falling back to `en.json` → `ru.json`), and if not found, automatically falls back to the core `lang/<locale>.json`!
3. Optionally add localized descriptions to `theme.json`:
   ```json
   {
     "name": "My Theme",
     "slug": "my-theme",
     "version": "1.1.0",
     "description": "English description",
     "description_i18n": {
       "ru": "Описание на русском",
       "en": "English description",
       "ja": "日本語の説明"
     }
   }
   ```
4. Validate your theme's `lang/` directory:
   ```bash
   php tools/i18n_check.php --dir=themes/my-theme/lang --base=en
   ```

---

## 3. Localizing Plugins

When Foxberry loads an active plugin `plugins/<slug>/`, it automatically registers `plugins/<slug>/lang/` as textdomain `plugin:<slug>`.

1. Create `plugins/<slug>/lang/en.json` and `plugins/<slug>/lang/ru.json` (plus any other languages).
2. Use `bz_pt()` and `bz_e_pt()` inside `plugin.php`:
   ```php
   // Plain translated string (with placeholders)
   $msg = bz_pt('my-plugin', 'saved_count', ['count' => 5]);

   // HTML-escaped translated string (safe for echo)
   echo '<h2>' . bz_e_pt('my-plugin', 'page_title') . '</h2>';
   ```
3. Add `description_i18n` to `plugin.json` for translated cards in **Admin → Plugins**.
4. Validate with:
   ```bash
   php tools/i18n_check.php --dir=plugins/my-plugin/lang --base=en
   ```

---

## 4. Core PHP i18n API Reference

| Function | Purpose |
| :--- | :--- |
| `bz_locale(): string` | Active locale code (e.g. `en`, `ru`, `es`, `ja`) |
| `bz_locale_meta(?string $locale): array` | Metadata (`code`, `name`, `native_name`, `html_lang`, `dir`, `date_format`) |
| `bz_available_locales(): array` | All discovered `lang/*.json` locales |
| `bz_t(string $key, array $params = [], ?string $domain = null): string` | Translate string with `{placeholder}` substitution and fallback chain |
| `bz_e_t(string $key, array $params = [], ?string $domain = null): string` | HTML-escaped `bz_e(bz_t(...))` |
| `bz_pt(string $slug, string $key, array $params = []): string` | Plugin translation helper (`domain = "plugin:<slug>"`) |
| `bz_e_pt(string $slug, string $key, array $params = []): string` | HTML-escaped plugin translation helper |
| `bz_plural(string $key, int $count, array $params = [], ?string $domain = null): string` | CLDR pluralization (`one` / `few` / `many` / `other`) |
| `bz_load_textdomain(string $domain, string $dir): void` | Register a custom dictionary directory |
