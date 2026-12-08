<p>
  <strong>🌐 English</strong> &middot; <a href="PLUGINS.ru.md">Русский</a>
</p>

<p>
  <a href="../README.md">&larr; Foxberry Overview</a> &middot;
  <a href="THEMES.md">Themes Guide</a> &middot;
  <strong>Plugins Guide</strong> &middot;
  <a href="TRANSLATING.md">Translating (i18n)</a> &middot;
  <a href="../CHANGELOG.md">Changelog</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/plugins">Plugins Catalog &nearr;</a>
</p>

# Foxberry Plugin Development Guide

## Table of Contents

1. [Plugin Structure](#1-plugin-structure)
2. [Core Plugin API Functions](#2-core-plugin-api-functions)
3. [Complete Core Hooks Reference](#3-complete-core-hooks-reference)
4. [Data Storage & Security](#4-data-storage--security)
5. [Minimal `plugin.php` Example](#5-minimal-pluginphp-example)

The **Foxberry** plugin system is built on a clean, lightweight hooks registry (actions & filters) with zero Composer or external dependencies.

Each plugin lives in its own self-contained folder `plugins/<slug>/`, is enabled/disabled in **Admin → Plugins** (`admin.php?mod=plugins`), and integrates cleanly with the frontend, admin panel, RSS feed, and REST JSON API.

---

## 1. Plugin Structure

```text
plugins/
└── my-plugin/
    ├── plugin.json   # Plugin manifest (required)
    ├── plugin.php    # Entry point loaded when active (required)
    ├── style.css     # Stylesheet (optional)
    └── script.js     # Frontend/admin script (optional)
```

### Example `plugin.json`
```json
{
  "name": "My Plugin",
  "slug": "my-plugin",
  "version": "1.0.0",
  "description": "Short summary of what the plugin does.",
  "author": "your-nickname",
  "license": "GPL-2.0-or-later"
}
```

---

## 2. Core Plugin API Functions

| Function | Description |
| :--- | :--- |
| `bz_add_filter(string $hook, callable $cb, int $priority = 10)` | Register a filter callback (must return the modified value) |
| `bz_apply_filters(string $hook, mixed $value, mixed ...$args)` | Execute a filter chain |
| `bz_add_action(string $hook, callable $cb, int $priority = 10)` | Register an action (event) listener |
| `bz_do_action(string $hook, mixed ...$args)` | Trigger an action |
| `bz_plugin_url(string $slug, string $relPath = '')` | Public URL to an asset inside `plugins/<slug>/` |
| `bz_is_plugin_active(string $slug): bool` | Check whether a plugin is enabled |
| `bz_register_admin_page(string $slug, string $title, callable $renderer, string $capability = 'manage_settings', string $iconSvg = '')` | Add a custom page to the admin sidebar menu |
| `bz_pt(string $slug, string $key, array $params = []): string` | Fetch a translated string from `plugins/<slug>/lang/<locale>.json` with core fallback (see [TRANSLATING.md](TRANSLATING.md)) |
| `bz_e_pt(string $slug, string $key, array $params = []): string` | HTML-escaped translation `bz_e(bz_pt(...))` |

---

## 3. Complete Core Hooks Reference

### Public Frontend & Rendering
- **`public_request` (action)** — `($get, $server)`. Fires in `index.php` before HTML rendering (after `Site Lock`). Ideal for analytics counters or public AJAX endpoints (`?bz_plugin_action=...`).
- **`head_html` (filter)** — `(string $html)`. Inject `<link>`, `<script>`, or `<meta>` tags into `<head>` across all themes.
- **`site_nav_html` / `site_nav_li_html` (filter)** — `(string $html, array $items)`. Customize rendered `{site-nav}` / `{site-nav-li}` navigation HTML.
- **`post_before_content` (filter)** — `(string $html, array $post, string $mode)`. Insert HTML before the post body (`$mode` is `'short'` in feed or `'full'` on single post).
- **`post_content` (filter)** — `(string $html, array $post)`. Transform post body HTML (e.g., `[audio ...]` shortcodes).
- **`post_after_content` (filter)** — `(string $html, array $post, string $mode)`. Insert HTML after the post body (e.g., audio player or share buttons).
- **`post_author_note_enabled` (filter)** — `(bool $enabled, array $post)`. Controls visibility of the `[author-note]` template block.
- **`rss_item` (filter)** — `(string $xml, array $post)`. Append XML elements inside `<item>` in `rss.php` (e.g., `<enclosure>` for podcasts).

### Admin Panel
- **`admin_post_form` (action)** — `(?array $post, string $mode)`. Render extra fields inside post creation/editing forms (`addnews.mdu` / `editnews.mdu`). Forms support `enctype="multipart/form-data"`.
- **`admin_post_save` (filter)** — `(array $xfields, array $postData, array $files, ?array $existingPost)`. Validate and persist plugin fields into the post's `xfields`.
- **`admin_ajax_<name>` (action)** — `(?array $currentUser)`. Authenticated admin AJAX endpoint (`admin.php?ajax=<name>` — always verify `bz_can()` and `bz_csrf_verify()`!).

### REST JSON API (`api.php`)
- **`api_capabilities` (filter)** — `(array $caps)`. Advertise plugin capability flags in `GET api.php?action=ping` and `action=capabilities`.
- **`api_serialize_post` (filter)** — `(array $out, array $post)`. Append plugin fields to post JSON responses.
- **`api_save_post` (filter)** — `(array $xfields, array $input, ?array $existingPost)`. Persist plugin fields on `create_post` / `update_post`.
- **`api_action_<name>` (action)** — `(array $ctx)`. Register a custom endpoint `api.php?action=<name>` (`$ctx`: `method`, `is_authed`, `data`, `files` — always verify `$ctx['is_authed']`!).

---

## 4. Data Storage & Security

1. **Plugin settings:** Store in `$config['plugins_settings']['<slug>']` and save via `bz_save_config($config)` + `bz_cache_clear()`.
2. **Per-post fields:** Store in `$post['xfields']` (persisted automatically in the `news` JSON table).
3. **Custom data:** Save in `data/db/base/<slug>.json` using atomic writes (`tmp` → `rename`) with `LOCK_EX`, or via `$sql` (`FlatFileDB`).
4. **Security checklist (mandatory):**
   - Escape all HTML output with `bz_e(...)`.
   - Protect every admin POST form with `bz_csrf_field()` and `bz_csrf_verify()`.
   - Check permissions with `bz_can('manage_settings')` / `bz_can('create_post')`.
   - Record important actions via `bz_audit_log('my_event', 'Details')`.

---

## 5. Minimal `plugin.php` Example

```php
<?php
/**
 * Foxberry Plugin: Hello Banner (v1.0.0)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

// Append a banner after every full post
bz_add_filter('post_after_content', function (string $html, array $post, string $mode = 'full'): string {
    if ($mode !== 'full') {
        return $html;
    }
    return $html . '<p class="hello-banner">Thanks for reading! Subscribe via RSS.</p>';
});

// Advertise capability in REST API
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['hello_banner'] = true;
    return $caps;
});
```

Explore all 7 official plugins as real-world examples in the **[`plugins`](https://github.com/foxymitya/foxberry/tree/plugins)** branch.
