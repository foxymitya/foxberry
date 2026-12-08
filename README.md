<p align="center">
  <img src="assets/foxberry-logo.svg" alt="Foxberry CMS Logo" width="128" />
</p>

<h1 align="center">Foxberry</h1>

<p align="center">
  <strong>🌐 English</strong> &middot; <a href="README.ru.md">Русский</a>
</p>

<p align="center">
  <a href="https://mitya.su/en/foxberry/">Project Site</a> &middot;
  <a href="#screenshots">Screenshots</a> &middot;
  <a href="#quick-start-browser-installer">Quick Start</a> &middot;
  <a href="#key-features">Features</a> &middot;
  <a href="#localization-i18n">Localization</a> &middot;
  <a href="#rest-json-api-apiphp">REST API</a> &middot;
  <a href="docs/THEMES.md">Themes Guide</a> &middot;
  <a href="docs/PLUGINS.md">Plugins Guide</a> &middot;
  <a href="docs/TRANSLATING.md">Translating</a> &middot;
  <a href="CHANGELOG.md">Changelog</a>
</p>

**Foxberry** is a modern, lightweight **flat-file PHP 8.x** CMS for personal blogs and digital archives — with **zero database (no MySQL)** and **zero Composer dependencies**.

Forked and reimagined from the classic **Strawberry 1.1.3 (CuteNews.RU)** engine, Foxberry keeps the simplicity of flat files, classic `.tpl` themes, and template tags while rebuilding the core on clean PHP 8.x, UTF-8, and modern security practices.

## Table of Contents

* [Screenshots](#screenshots)
* [License & Credits](#license--credits)
* [Key Features](#key-features)
* [Localization (i18n)](#localization-i18n)
* [Privacy, Maintenance & `noindex`](#privacy-maintenance--noindex)
* [Markdown](#markdown)
* [REST JSON API (`api.php`)](#rest-json-api-apiphp)
* [Quick Start (Browser Installer)](#quick-start-browser-installer)
* [Official Themes & Plugins](#official-themes--plugins)
* [Updates & Critical Updates](#updates--critical-updates)
* [CLI Archive Import](#cli-archive-import)
* [Project Structure](#project-structure)
* **Developer Docs:** [Themes (`docs/THEMES.md`)](docs/THEMES.md) · [Plugins (`docs/PLUGINS.md`)](docs/PLUGINS.md) · [Translating (`docs/TRANSLATING.md`)](docs/TRANSLATING.md) · [Changelog (`CHANGELOG.md`)](CHANGELOG.md)

## Screenshots

| Default Theme (`default`) | Modern Theme (`simple-modern`) |
| :---: | :---: |
| ![Default theme homepage](docs/screenshots/home-default.png) | ![Simple Modern theme homepage](docs/screenshots/home-modern.png) |

| Admin Dashboard | Markdown Post Editor |
| :---: | :---: |
| ![Foxberry Admin Dashboard](docs/screenshots/admin-dashboard.png) | ![Markdown editor toolbar](docs/screenshots/admin-editor.png) |

<details>
<summary>More screenshots (Installer, i18n, 2FA, Plugins, Retro Ikigai JA, 404)</summary>

| 4-Step Browser Installer (4 languages) | Language & Site Settings |
| :---: | :---: |
| ![Installer Wizard](docs/screenshots/install-wizard.png) | ![Admin Settings](docs/screenshots/admin-settings.png) |

| Retro Ikigai Theme (Japanese `ja`) | Official Plugins & Stats |
| :---: | :---: |
| ![Retro Ikigai in Japanese](docs/screenshots/theme-retro-ikigai-ja.png) | ![Foxberry Stats Plugin](docs/screenshots/plugin-stats.png) |

| Local SVG 2FA Setup | Custom 404 Page |
| :---: | :---: |
| ![Local 2FA QR Setup](docs/screenshots/admin-2fa.png) | ![Foxberry 404 Page](docs/screenshots/page-404.png) |

</details>

## License & Credits

* **License:** [GNU General Public License v2.0 (GPLv2)](LICENSE).
* **Original Engine:** **Strawberry 1.1.3** (`strawberry.goodgirl.ru` / `sourceforge.net/projects/cutenewsru/`, GPLv2) — created by **GoodGirl** and the **CuteNews.RU** community (based on **AJ-Fork**).
* **Foxberry Author & Maintainer:** **Mitya (`foxymitya`)** — [github.com/foxymitya](https://github.com/foxymitya) · [mitya.su](https://mitya.su)
* **Development Tools:** PHP 8.x modernization, `FlatFileDB`, 2FA TOTP, Markdown parser, REST API, i18n, and themes were built with assistance from **Antigravity (Gemini)**.
* Legacy third-party plugins with incompatible copyrights and the unsafe `txtSQL` (`eval()`) layer were removed and replaced with a clean GPLv2 implementation.

## Key Features

* **No Database Required:** all data is stored in human-readable JSON files (`data/db/base/*.json`) with `flock()` file locking and atomic writes.
* **Pure PHP 8.0 – 8.4 / UTF-8:** zero external dependencies, no Composer, no legacy PHP functions.
* **Built-in Localization (`v1.1.0`):** native JSON-based i18n (`lang/*.json`) with **Russian (`ru`)**, **English (`en`)**, **Spanish (`es`)**, and **Japanese (`ja`)** out of the box, theme `{t:key}` tags, plugin textdomains, and a CLI validator/scaffold tool (`tools/i18n_check.php`).
* **Built-in Theme & Plugin Catalog (`v1.2.0`):** browse, install, and update official themes and plugins directly inside **Admin → Themes / Plugins** with SHA-256 verification and automatic settings preservation.
* **Standalone Pages (`v1.2.0`):** create static site sections outside the blog feed (`index.php?p=about`, portfolio, contacts) in **Admin → Pages** with optional navigation menu links (`{pages-nav}`), custom ordering, and per-page comments toggle.
* **Self-Contained Themes (`themes/`):** drop any theme folder into `themes/<slug>/` and activate it in `admin.php?mod=themes`. Ships with `default` and `simple-modern`; extra themes live in the **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)** branch.
* **Archive-Native Data Model:** built-in fields for `source`, `source_url`, `tags`, `moderation_status`, `author_note`, and arbitrary `xfields`.
* **Security First:** `password_hash()` / `password_verify()`, **2FA TOTP (RFC 6238)** with one-time recovery codes and 100% local SVG QR codes (no external QR APIs), CSRF tokens, strict `.htaccess` isolation, and server-side login/2FA rate limiting.
* **Multi-User RBAC & Audit Log:** 4 roles (`Creator`, `Admin`, `Editor`, `Author`), `bz_can()` capability checks across every module, role badges in comments (`{author-badge}`), and a 2,000-entry Audit Log (`admin.php?mod=audit`).
* **File Cache & Database Backups:** sidebar & RSS 2.0 file caching (`cache/`) with automatic invalidation (including exact expiry for scheduled posts) + one-click ZIP/JSON backups and safe restore with automatic `pre-restore` snapshots (`admin.php?mod=backup`).
* **Cron-Free Scheduled Posts:** set a future publish date and the post automatically goes live at the exact second — with private preview for signed-in authors beforehand.
* **4-Step Browser Installer (`install.php`):** environment check, language switcher, Creator setup, optional 2FA with local QR code, and one-click self-deletion.
* **Lightweight Plugin System (`plugins/`):** filters/actions (`head_html`, `post_before_content`, `post_content`, `post_after_content`, `rss_item`, `admin_post_form`, `admin_post_save`, `admin_ajax_*`, REST API hooks `api_*`), custom admin pages (`bz_register_admin_page`), and official plugins in the **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)** branch.
* **GitHub Releases Auto-Updater (`admin.php?mod=updates`):** 6-hour cached update checks, red alerts for `[CRITICAL]`/`[SECURITY]` releases, SHA-256 verification, automatic `pre-update` backup, and rollback on failure.
* **Comments with Gravatar & Hybrid Captcha:** SHA-256 Gravatar avatars + `builtin` (math + honeypot + timer), Cloudflare Turnstile, hCaptcha, or `none`.
* **Built-in Markdown & REST JSON API (`api.php`):** XSS-safe Markdown parser + Bearer-token REST API for Telegram bots, iOS Shortcuts, Obsidian, and scripts.

## Localization (i18n)

Foxberry `v1.1.0+` includes a zero-dependency JSON localization engine (`inc/i18n.inc.php`):

* **Core & Built-in Themes (`default`, `simple-modern`):** Russian (`ru`), English (`en`), Spanish (`es`), Japanese (`ja`).
* **Official Plugins (`plugins` branch):** Russian (`ru`) and English (`en`).
* **Retro Ikigai Theme (`themes` branch):** Russian (`ru`), English (`en`), and Japanese (`ja`).

Switch the site & admin language anytime in **Admin → Settings (`admin.php?mod=syscon`)** or during installation in `install.php`.

Want to translate Foxberry into your own language? Read **[docs/TRANSLATING.md](docs/TRANSLATING.md)** and use `php tools/i18n_check.php --scaffold=<code>` to generate a ready-to-translate template.

## Privacy, Maintenance & `noindex`

Available in **Admin → Settings (`admin.php?mod=syscon`)** or `data/config.php`:

* **`noindex_enabled`:** sends `X-Robots-Tag: noindex, nofollow, noarchive` and injects `<meta name="robots" content="noindex, nofollow">` in all themes.
* **`site_lock_enabled`:** password-protects the entire site (for private journals or maintenance), automatically enables `noindex`, returns `403 Forbidden` on RSS/JSON search feeds, and lets signed-in admins pass transparently. Sign out of a guest session via `?bz_lock_logout=1`.

## Markdown

New posts default to **`markdown`** format (archived HTML posts remain 100% compatible). The built-in parser (`inc/markdown.inc.php`) supports headings `#`..`######`, `**bold**`, `*italic*`, `~~strike~~`, `` `code` ``, fenced code blocks ```` ```lang ````, blockquotes, lists, links, images, `---`, and strips unsafe `javascript:` URLs and raw HTML.

## REST JSON API (`api.php`)

Enable the API and generate a Bearer token in **Admin → Settings → REST JSON API (`api.php`)**. Tokens are stored as SHA-256 hashes and shown once upon generation.

Pass the token in `Authorization: Bearer <TOKEN>` (or `X-API-Key: <TOKEN>`).

```bash
# Check status & active plugin capabilities
curl -H "Authorization: Bearer bz_YOUR_TOKEN" \
  "https://example.com/api.php?action=ping"

# Create a Markdown post
curl -X POST "https://example.com/api.php?action=create_post" \
  -H "Authorization: Bearer bz_YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Quick note from phone",
    "content": "Hello from **iOS Shortcuts**!\n\n- item 1\n- item 2",
    "format": "markdown",
    "tags": ["notes", "mobile"],
    "source": "api"
  }'
```

## Quick Start (Browser Installer)

1. Download a release or clone `main` and upload the files to any PHP 8.x hosting (no MySQL required).
2. Ensure `data/`, `data/db/base/`, `data/upimages/`, `data/attach/`, `cache/`, and `backup/` are writable (`chmod 755` or `775`).
3. Open **`https://your-domain/install.php`** in your browser (or visit `/` — Foxberry redirects automatically on fresh installs) and follow the 4-step wizard.

### Local Development Server

```bash
php -S localhost:8080
```

Open `http://localhost:8080/install.php` (or initialize via CLI: `cp data/config.example.php data/config.php && php tools/init_demo.php --admin=admin --password=changeme --with-demo`).

## Official Themes & Plugins

The `main` branch ships lean with 2 universal themes (`default`, `simple-modern`) and zero pre-installed plugins.

* **Extra Themes** — **[`themes`](https://github.com/foxymitya/foxberry/tree/themes)** branch: `retro-ikigai` (`ru`, `en`, `ja`), `retro-portal`, `foxy-blogfeed`. See **[docs/THEMES.md](docs/THEMES.md)**.
* **Official Plugins** — **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)** branch (`ru` + `en`):
  * `image-uploader` — WebP optimization, responsive `srcset`, 16:9 crop, EXIF strip, SVG block, API `upload_image`;
  * `audio-player` — HTML5 podcast player, `[audio]` shortcode, RSS `<enclosure>`, API `upload_audio`;
  * `author-note` — author commentary banner + optional spoiler blur;
  * `analytics` — GA4, Yandex Metrika, Plausible, Umami;
  * `blog-importer` — browser import from WordPress (WXR), LiveJournal, RSS/Atom, Telegraph, Markdown/ZIP, Foxberry JSON;
  * `foxberry-stats` — cookie-free privacy-friendly analytics (top posts, referrers, 14-day chart, bots);
  * `sharing-is-caring` — share buttons (Telegram, VK, X, WhatsApp, Copy link) + live share counter.

## Updates & Critical Updates

**Admin → Updates (`admin.php?mod=updates`)** checks GitHub Releases (6-hour cache) and provides a one-click **Auto-Updater** with SHA-256 verification and automatic `pre-update` database backups.

Mark critical security releases on GitHub with `[CRITICAL]`, `[SECURITY]`, or `Severity: critical` to trigger a red alert banner in the admin dashboard.

## CLI Archive Import

```bash
php tools/import_archive.php /path/to/normalized_posts.json --author=admin
```

Supports `--dry-run`, `--reset`, and `--default-status=approved|pending`.

## Project Structure

* `install.php` — 4-step browser installer (self-deletes after setup)
* `index.php` — public front controller (feed, post, filters, search)
* `show_news.php` — classic CuteNews/Strawberry embed entry point
* `admin.php` + `inc/mod/*.mdu` — admin panel modules
* `api.php` — REST JSON API with Bearer tokens and dynamic `capabilities`
* `rss.php`, `print.php`, `show_search.php`, `404.php` — RSS 2.0, print view, search, 404
* `inc/i18n.inc.php` + `lang/*.json` — core localization engine and dictionaries (`ru`, `en`, `es`, `ja`)
* `inc/db/flatfile.class.php` — PHP 8.x `FlatFileDB` (JSON + `flock()`)
* `themes/` — built-in themes (`default`, `simple-modern`)
* `plugins/` — plugins directory
* `tools/` — CLI utilities (`init_demo.php`, `import_archive.php`, `i18n_check.php`)
