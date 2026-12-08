<p>
  <strong>🌐 English</strong> &middot; <a href="CHANGELOG.ru.md">Русский</a>
</p>

<p>
  <a href="README.md">&larr; Foxberry Overview</a> &middot;
  <a href="docs/THEMES.md">Themes Guide</a> &middot;
  <a href="docs/PLUGINS.md">Plugins Guide</a> &middot;
  <a href="docs/TRANSLATING.md">Translating (i18n)</a> &middot;
  <strong>Changelog</strong>
</p>

# Changelog

All notable changes to **Foxberry** are documented in this file.
Format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versioning follows [Semantic Versioning](https://semver.org/) (`0.x.y` prior to the public `1.0.0` release).

## [Unreleased]

### Backlog (Future Plugins)
- **`webmention` plugin (W3C / IndieWeb):** modern, secure replacement for classic Trackback — receiving and sending cross-blog mentions with source verification and anti-spam/SSRF protection.

---

## [1.2.0] — 2026-12-08 (Built-in Catalog, Standalone Pages & Site Menu Builder)

### Added
- **Built-in Themes & Plugins Catalog in Admin (`inc/catalog.inc.php`, `inc/mod/themes.mdu`, `inc/mod/plugins.mdu`):**
  - Browse official `themes` and `plugins` branches on GitHub via `catalog.json` (6-hour cache in `cache/` + manual refresh button).
  - One-click install with strict GitHub HTTPS allowlist, deterministic `tree_sha256` verification (`hash_equals`), Zip Slip / symlink protection, size/file limits, and atomic directory replacement with rollback on failure.
  - Automatic update detection comparing local `theme.json`/`plugin.json` against `catalog.json`, update badges, and 1-click updates preserving user data (`data/config.php` and `data/db/`).
  - CLI tool `tools/build_catalog.php` (`--check`) integrated into GitHub Actions CI.
- **Standalone Pages outside the Blog Feed (`inc/mod/pages.mdu`, `index.php?p=<slug>`):**
  - New record type `post_type = 'page'` with `show_in_nav`, `nav_order`, and `allow_comments` (automatic schema migration in `FlatFileDB`, 100% backward compatible).
  - New admin module **Pages (`admin.php?mod=pages`, capability `manage_pages`)**: Markdown editor toolbar, auto-generated unique slugs, menu visibility & order, optional comments, and admin preview for hidden pages.
  - Standalone pages are excluded from the main blog feed, RSS, sidebar counters/tags/archive/sources, and dashboard post stats.
  - Template tags `{pages-nav}`, `{pages-nav:<class>}`, `{pages-nav-li}` and optional `page.tpl` support across all built-in and official themes.
  - REST JSON API support (`api.php?action=posts&type=post|page|all`, `post_type`, `slug`, `show_in_nav`, `nav_order`, `allow_comments`).
- **Site Navigation Menu Builder & Service Links Separation (`inc/menu.inc.php`, `inc/mod/menu.mdu`):**
  - New admin module **Site Menu (`admin.php?mod=menu`, capability `manage_pages`)**: manage Home/Feed, standalone pages, and custom external/internal links — reordering (`↑`/`↓` and numeric `order`), visibility toggle, custom labels, `target="_blank"` (`rel="noopener noreferrer"`), strict URL sanitization (blocks `javascript:`/`data:`/`//`), and reset to defaults.
  - Stored in `$config['site_menu']` (`data/config.php`) with 100% backward compatibility (auto-falls back to Home + `show_in_nav = 1` pages when unset; synced with `mod=pages` and `api.php`).
  - Unified template tags `{site-nav}`, `{site-nav:<class>}`, `{site-nav-li}` with automatic active state (`is-active`, `aria-current="page"`); `{pages-nav*}` remains compatible for third-party themes.
  - All 5 official themes (`default`, `simple-modern`, `retro-portal`, `retro-ikigai`, `foxy-blogfeed`) migrated to `{site-nav*}` with `RSS` and `Admin` cleanly separated from main navigation.
- **Translations (`lang/{ru,en,es,ja}.json`):** added 116 new keys (`647` keys total) covering Pages, Site Menu, Pretty URLs, and Built-in Catalog across Russian, English, Spanish, and Japanese.
- **Pretty URLs & Custom Post Slugs (`pretty_urls` setting, `.htaccess`, `router.php`):**
  - Optional clean URLs (`/about` for standalone pages, `/post/<slug>` or `/post/<id>` for blog posts, `/` for home) toggleable in **Admin → Settings (`admin.php?mod=syscon`)** with Apache `mod_rewrite` (`.htaccess`), Nginx `try_files`, and local `php -S localhost:8080 router.php` support.
  - Custom URL slug field in **Add Post** (`addnews.mdu`), **Edit Post** (`editnews.mdu`), and REST API (`api.php`) with automatic unique slug generation, reserved root slug protection, and numeric-slug conflict prevention.
  - Root-relative asset URLs (`bz_url()`, `bz_theme_url()`, `bz_plugin_url()`) so CSS/JS/images and comment forms work at any URL depth, with 100% backward compatibility for `?id=` and `?p=` links.
- **Bilingual Documentation (`EN` + `.ru.md`):** standardized `docs/THEMES`, `docs/PLUGINS`, `docs/TRANSLATING`, and `CHANGELOG` with English as primary and Russian `.ru.md` companions with top language switchers.

---

## [1.1.0] — 2026-12-03 (i18n & Localization)

### Added
- **Zero-dependency UTF-8 JSON i18n System (`inc/i18n.inc.php`, `lang/*.json`):**
  - Unified translation API for core, themes, and plugins: `bz_locale()`, `bz_locale_meta()`, `bz_available_locales()`, `bz_t()`, `bz_e_t()`, `bz_pt()`, `bz_e_pt()`, `bz_plural()` (CLDR pluralization `one`/`few`/`many`/`other`), `bz_load_textdomain()`, and browser language detection `bz_detect_browser_locale()`.
  - Complete core dictionaries (`531` keys) for **Russian (`ru`)**, **English (`en`)**, **Spanish (`es`)**, and **Japanese (`ja`)** + `lang/.htaccess`.
  - Template tags `{lang}`, `{dir}`, `{t:key}` in `.tpl` files and localized `name_i18n` / `description_i18n` in `theme.json` and `plugin.json`.
  - Language switcher in `install.php` with `Accept-Language` detection, localized demo posts, and **Interface Language** setting in **Admin → Settings (`inc/mod/syscon.mdu`)**.
  - CLI validator and scaffolding tool **`tools/i18n_check.php`** integrated into GitHub Actions CI + **[`docs/TRANSLATING.md`](docs/TRANSLATING.md)**.
- **Official Modules Localization:** full `ru`/`en`/`es`/`ja` support in `default` & `simple-modern`; `ru`/`en`/`ja` in `retro-ikigai`; `ru`/`en` across all 7 official plugins.

### Changed
- **International Docs & License:** updated `LICENSE` across `main`, `themes`, and `plugins` to verbatim FSF GNU GPLv2 text; translated primary `README.md` files to English with `README.ru.md` companions; updated `inc/updater.inc.php` whitelist and locale-aware `rss.php` caching.

### Fixed (QA Pre-Release Hardening)
- Added `bz_js_str()` for safe inline `confirm(...)` dialogs across 6 admin modules.
- Cleaned Russian `site_lock_*` defaults in `config.example.php`, escaped `print.php` 404 output, validated `quick_status`, added `Accept-Language` `q=` weight parsing, removed PHP 8.5 deprecated `curl_close()`, fixed `bz_lock_logout` backslash edge case, localized `retro-ikigai` JS strings, and fixed `bz_session_start()` headers-sent warning in `print.php`.

---

## [1.0.0] — 2026-12-01 (First Public Release)

### Highlights
- **First stable public release of Foxberry CMS** — pure flat-file PHP 8.2–8.4 engine with zero database and zero Composer, verified by 4 security QA sprints and live browser E2E testing.
- **Official project site:** [https://mitya.su/en/foxberry/](https://mitya.su/en/foxberry/) (Russian: [https://mitya.su/foxberry/](https://mitya.su/foxberry/)).
- Added 5 live screenshots in `docs/screenshots/`, automatic `/` → `/install.php` redirect on fresh installs, and redesigned admin dashboard (`inc/mod/main.mdu`).

---

## [0.9.7] — 2026-12-01

### Security & Hardening (QA Sprint 4 — Pre-v1.0.0)
- **Markdown XSS R1 (`inc/markdown.inc.php`, `.github/workflows/ci.yml`):** closed Stored XSS bypass via HTML slot expansion in `alt`/`title` attributes; added CI regression tests.
- **Account Security & RBAC:** password change requires current password (+ 2FA code if enabled); disabling 2FA requires both password and TOTP; hid others' scheduled posts and `PHP_VERSION` from `Author` role; added Open Redirect checks in `bz_enforce_site_lock()` and `bz_safe_http_url()` in `api.php`.
- **Data Integrity & Reliability:** wrapped `FlatFileDB::altertable()` in `withTableLock()`; hardened `bz_backup_restore()` with ZIP limits (128 MB / 200 files) and schema validation; added `SHA-256` verification and staged rollback in `bz_updater_apply()`.
- **Admin, CLI & Plugins:** added `Content-Type: application/json` + `nosniff` on `admin_ajax_*`, fixed pagination/filtering in `editnews.mdu` & `comments.mdu`, added `finfo_open()` MIME validation in `audio-player`.

---

## [0.9.6] — 2026-12-01

### Security & Stability (QA Hardening Sprints 1–3)
- Hardened `inc/markdown.inc.php` (random nonce placeholders, strict URL scheme allowlist), `FlatFileDB` (persistent `.lock` file, fail-closed `WHERE`, no silent overwrite on corrupt JSON), `install.php` (`flock` lock + re-install guard), `inc/updater.inc.php` (GitHub HTTPS allowlist + semver + `opcache_reset()`), RBAC/auth (server-side login/2FA rate-limit, strict session cookies, IDOR fix, `CR/LF` redirect guard), `.htaccess` isolation, and plugin security (`sharing-is-caring`, `audio-player`, `blog-importer`, `foxberry-stats`).

---

## [0.9.5] — 2026-11-29 (Release Candidate)

### Added
- **Plugin Admin Pages (`bz_register_admin_page()`):** plugins can register sidebar sections in `admin.php` with `bz_can()` capability checks and SVG icons.
- **GitHub Update Checker, Critical Updates & Auto-Updater (`inc/updater.inc.php`, `inc/mod/updates.mdu`):** release checks via GitHub API, `[CRITICAL]`/`[SECURITY]` banners, and 1-click core updates with automatic `pre-update` backup.
- **Official Plugins (`plugins` branch):** `analytics` (GA4, Yandex.Metrika, Plausible/Umami) and `blog-importer` (WordPress WXR, LiveJournal, RSS/Atom, Telegraph, Markdown/ZIP, Foxberry JSON).

---

## [0.9.0] — 2026-11-29

### Added
- **REST API Hooks & Dynamic `capabilities` (`api.php`):** added `api_capabilities`, `api_serialize_post`, `api_save_post`, and `api_action_<name>`, plus `post_before_content` and `admin_ajax_<name>`.
- **Official Plugins (`plugins` branch):** `image-uploader` (secure JPEG/PNG/WebP/GIF upload with GD WebP optimization & responsive `srcset`), `author-note`, and updated `audio-player`.

### Changed
- Extracted `author_note` from core post forms into the optional `author-note` plugin while preserving template and importer backward compatibility.

---

## [0.8.0] — 2026-11-29

### Added
- **Browser Setup Wizard (`install.php`):** 4-step installer with environment checks, Creator account setup, optional 2FA (TOTP) with local SVG QR + recovery codes, and 1-click self-deletion.
- **Plugin & Hooks System (`inc/plugins.inc.php`, `inc/mod/plugins.mdu`):** actions/filters API and **Admin → Plugins**.
- **First Official Plugin (`audio-player`):** HTML5 audio player, `[audio]` shortcode, and RSS `<enclosure>` podcast support.

---

## [0.7.0] — 2026-11-29

### Added
- **File Cache (`inc/cache.inc.php`, `cache/`):** atomic SHA-1 cache with TTL for sidebar aggregates and RSS 2.0, with automatic invalidation.
- **Cron-free Scheduled Publishing:** future-dated posts stay hidden from guests until publish time and auto-expire cache at the exact timestamp.
- **Backups & Restore (`inc/backup.inc.php`, `inc/mod/backup.mdu`, `backup/`):** ZIP/JSON backups, safe restore with `pre-restore` snapshot, and auto-rotation.

---

## [0.6.1] — 2026-11-29

### Changed
- Replaced fixed source `<select>` with optional free-text Source label + URL (`[source]...[/source]`, `{source-link}`) and removed personal archive domains from defaults.

---

## [0.6.0] — 2026-11-29

### Added
- **Multi-user RBAC (`inc/auth.inc.php`):** 4 roles — `Creator`, `Admin`, `Editor`, `Author` — enforced via `bz_can()`.
- **Users Management (`inc/mod/users.mdu`), Logged-in Commenting (`{author-badge}`), and Audit Log (`audit_log`, `inc/mod/audit.mdu`).**

---

## [0.5.2] — 2026-11-29

### Added
- Foxberry minimalist logo (`assets/foxberry-logo.svg`) and redesigned admin UI (`assets/admin.css`).

---

## [0.5.1] — 2026-11-27

### Changed
- Rebranded the project to **Foxberry** (successor to Strawberry CMS).

---

## [0.5.0] — 2026-11-27

### Added
- **Gravatar for comments**, **Hybrid Captcha** (builtin / Cloudflare Turnstile / hCaptcha / none), and **Admin 2FA TOTP (RFC 6238)** with 100% local PHP SVG QR generator.

---

## [0.4.1] — 2026-11-27

### Changed
- Kept `default` and `simple-modern` in `main`; moved `retro-ikigai`, `retro-portal`, and `foxy-blogfeed` to the orphan `themes` branch.

---

## [0.4.0] — 2026-11-27

### Added
- **Native Markdown (`inc/markdown.inc.php`)** with toolbar, **REST JSON API (`api.php`)** with Bearer token auth, and `CHANGELOG.md`.

---

## [0.3.0] — 2026-11-27

### Added
- **Site Lock / Maintenance Mode (`site_lock_enabled`)** and **Noindex protection (`noindex_enabled`)**.

---

## [0.2.0] — 2026-11-27

### Added
- Themes **`Retro Ikigai`**, **`Foxy Blogfeed`**, and **`Simple Modern`**.

---

## [0.1.0] — 2026-11-26

### Added
- First clean fork of **Strawberry 1.1.3 (CuteNews.RU)** for **PHP 8.x + UTF-8** under **GNU GPLv2**.
- New safe **`FlatFileDB`** JSON driver (`inc/db/flatfile.class.php`), modular `themes/` engine (`Default` & `Retro Portal`), native archive fields, CLI tools, and `.htaccess` hardening.
