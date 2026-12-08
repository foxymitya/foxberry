<p>
  <strong>🌐 English</strong> &middot; <a href="THEMES.ru.md">Русский</a>
</p>

<p>
  <a href="../README.md">&larr; Foxberry Overview</a> &middot;
  <strong>Themes Guide</strong> &middot;
  <a href="PLUGINS.md">Plugins Guide</a> &middot;
  <a href="TRANSLATING.md">Translating (i18n)</a> &middot;
  <a href="../CHANGELOG.md">Changelog</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/themes">Themes Catalog &nearr;</a>
</p>

# Foxberry Theme Development Guide

## Table of Contents

1. [Theme Folder Structure](#1-theme-folder-structure)
2. [`theme.json` Manifest](#2-themejson-manifest)
3. [Templates & Tags Reference](#3-templates--tags-reference)
   * [Main Layout (`layout.tpl`)](#31-main-layout-layouttpl)
   * [Post Card (`active.tpl`) & Full Post (`full.tpl`)](#32-post-card-activetpl--full-post-fulltpl)
   * [Comment Template (`comment.tpl`)](#33-comment-template-commenttpl)
   * [Sidebar (`sidebar.tpl`)](#34-sidebar-sidebartpl)
   * [Custom 404 Page (`404.tpl`)](#35-custom-404-page-404tpl-optional)
4. [Built-in Engine CSS Classes](#4-built-in-engine-css-classes)
5. [Build Your Own Theme in 5 Minutes](#5-build-your-own-theme-in-5-minutes)

Themes in **Foxberry** follow the classic flat-file CMS tradition (CuteNews / Strawberry): plain HTML templates with intuitive `{...}` tags and `[...]...[/...]` conditional blocks — no Twig, no Blade, no build step.

Every theme lives in its own self-contained folder `themes/<slug>/`. Install a theme by copying its folder into `themes/` or installing it directly from the built-in catalog in **Admin → Themes**.

---

## 1. Theme Folder Structure

```text
themes/
└── my-theme/
    ├── theme.json      # Theme metadata (required)
    ├── layout.tpl      # Global HTML shell (required)
    ├── active.tpl      # Post card in the feed (required)
    ├── full.tpl        # Full post page + comments (required)
    ├── comment.tpl     # Single comment template (required)
    ├── sidebar.tpl     # Sidebar widgets (optional)
    ├── page.tpl        # Standalone page ?p=<slug> (optional; falls back to built-in layout)
    ├── 404.tpl         # Custom 404 page (optional; falls back to built-in 404)
    ├── style.css       # Theme stylesheet
    └── assets/         # Images, fonts, theme JS (optional)
```

---

## 2. `theme.json` Manifest

```json
{
  "name": "My Awesome Theme",
  "slug": "my-theme",
  "version": "1.0.0",
  "author": "your-nickname",
  "description": "Short theme description shown in Admin → Themes.",
  "license": "GPL-2.0-or-later"
}
```

- `slug` must match the directory name (`themes/my-theme/`) and contain only `a-z`, `0-9`, `-`, `_`.

---

## 3. Templates & Tags Reference

### 3.1. Main Layout (`layout.tpl`)

Wraps every public page (feed, full post, standalone page, search, 404).

| Tag | Description |
| :--- | :--- |
| `{lang}` | Active HTML language code from `lang/<locale>.json` (for `<html lang="{lang}" dir="{dir}">`) |
| `{dir}` | Text direction (`ltr` or `rtl`) |
| `{t:key}` | Localized string from `themes/<slug>/lang/<locale>.json` with core fallback (see [TRANSLATING.md](TRANSLATING.md)) |
| `{site-title}` | Site title from settings |
| `{site-subtitle}` | Site subtitle |
| `{site-description}` | Site meta description |
| `{page-title}` | Current page title (for `<title>`) |
| `{head}` | System meta tags (`noindex` when enabled) + active plugins CSS/JS (`head_html`) |
| `{base-url}` | Home feed URL (`index.php`) |
| `{site-nav}` | Full navigation menu from **Admin → Site Menu** (Home, standalone pages, custom links) with automatic `is-active` and `aria-current="page"`. Variants: `{site-nav:my-class}` (custom link CSS class) and `{site-nav-li}` (`<li><a>...</a></li>`) |
| `{pages-nav}` | Backward-compatible tag for third-party themes with a hardcoded Home link: renders all enabled menu items **except** Home (`{pages-nav:my-class}`, `{pages-nav-li}`) |
| `{rss-url}` | RSS 2.0 feed URL (`rss.php`) — recommended in a service block or footer, separate from `<nav>` |
| `{admin-url}` | Admin panel URL (`admin.php`) — recommended in the footer or a subtle service block |
| `{theme-url}` | Base URL of the active theme directory (`{theme-url}/style.css`, `{theme-url}/assets/...`) |
| `{content}` | Main page content (feed `active.tpl` + pagination, `full.tpl`, `page.tpl`, or `404.tpl`) |
| `{sidebar}` | Rendered `sidebar.tpl` |
| `{footer}` | Site copyright string |
| `{powered-by}` | Foxberry attribution line |

> **Important:** Always keep `{head}` inside `<head>...</head>` so `<meta name="robots" content="noindex">` and active plugin assets (`audio-player`, `image-uploader`, `sharing-is-caring`, `analytics`) are injected properly.

---

### 3.2. Post Card (`active.tpl`) & Full Post (`full.tpl`)

#### Core Tags (CuteNews / Strawberry Compatible)

| Tag | Description |
| :--- | :--- |
| `{id}` | Numeric post ID |
| `{title}` | Post title (HTML-escaped) |
| `{short-story}` | Short post body (HTML or rendered Markdown) |
| `{full-story}` | Full post body (falls back to `{short-story}` if empty) |
| `{date}` | Formatted publication date |
| `{author}` | Post author name |
| `{category}` | Category name |
| `{category-id}` | Category ID |
| `{comments-num}` | Number of comments |
| `{views}` | View counter |
| `[full-link]...[/full-link]` | Link to the full post (`index.php?id=...`) |
| `[com-link]...[/com-link]` | Link to comments (`index.php?id=...#comments`) |
| `[print-link]...[/print-link]` | Link to print view (`print.php?id=...`) |

#### Extended Foxberry Tags (Sources, Tags, Plugins, Comments)

| Tag / Block | Description |
| :--- | :--- |
| `[source]...[/source]` | Conditional block shown **only** when the post has an external `source` or `source_url` |
| `{source}` | Human-readable source label (or clean domain from `source_url`) |
| `{source-key}` | Machine source key (useful for CSS classes like `src-{source-key}`) |
| `{source-url}` | Original source URL |
| `{source-link}` | Ready clickable `<a href="...">Label</a>` (or plain `{source}` if no URL) |
| `[source-url]...[/source-url]` | Conditional block shown only when `source_url` is set |
| `[tags]...[/tags]` | Conditional block shown only when the post has tags |
| `{tags}` | HTML list of clickable tag links (`.bz-tag`) |
| `[author-note]...[/author-note]` | Conditional block shown when the `author-note` plugin is active and a note exists |
| `{author-note}` | Author note text |
| `{moderation-status}` | Post status (`approved`, `edited`, `pending`, `hidden`) |
| `{xfield:<key>}` | Custom field value from `xfields` |
| `{comments}` | *(in `full.tpl` only)* Rendered comments list (`comment.tpl`) |
| `{comment-form}` | *(in `full.tpl` only)* Comment submission form (CSRF, captcha, logged-in autofill) |

---

### 3.3. Comment Template (`comment.tpl`)

| Tag / Block | Description |
| :--- | :--- |
| `{comment-id}` | Comment ID |
| `{author}` | Commenter name |
| `{author-badge}` | Role badge for logged-in authors/editors/admins (`.bz-role-badge`, empty for guests) |
| `{avatar}` | Gravatar URL (empty if Gravatar is disabled) |
| `{avatar-img}` | Ready `<img class="bz-avatar" ... loading="lazy">` tag |
| `{date}` | Comment date |
| `{comment}` | Comment text |
| `[reply]...[/reply]` | Conditional block shown when an admin reply exists |
| `{reply}` | Admin reply text |

---

### 3.4. Sidebar (`sidebar.tpl`)

| Tag | Description |
| :--- | :--- |
| `{search-form}` | Built-in site search form |
| `{categories-list}` | Categories list with post counts |
| `{tags-cloud}` | Tag cloud with `?tag=...` links |
| `{years-archive}` | Yearly archive with counts (`?year=2026`) |
| `{sources-list}` | External sources list (if used) |
| `{stats-posts}` | Total published posts count |
| `{stats-comments}` | Total comments count |

---

### 3.5. Custom 404 Page (`404.tpl`, Optional)

If your theme includes `404.tpl`, Foxberry renders it on 404 errors; otherwise the built-in 404 page with the Foxberry illustration is used.

| Tag | Description |
| :--- | :--- |
| `{home-url}` | Link back to the home feed |
| `{search-form}` | Search form |
| `{404-image}` | URL to the default illustration `assets/foxberry-404.jpg` |
| `{request-uri}` | Requested missing path |

---

## 4. Built-in Engine CSS Classes

Style these engine-generated classes in your `style.css`:

- `.bz-nav-item`, `.bz-nav-home`, `.bz-nav-page`, `.bz-nav-custom`, `.is-active` — `{site-nav}` menu items
- `.bz-pagination` — pagination container (`.bz-page-link`, `.bz-page-current`)
- `.bz-filter-bar` — active filter banner (tag, year, category, search)
- `.bz-tag` — tag pill link
- `.bz-list` — sidebar widget lists
- `.bz-comment-form` — comment form, `.bz-captcha` — captcha block
- `.bz-avatar` — Gravatar avatar image in comments
- `.bz-role-badge` — commenter role badge (Creator / Admin / Editor / Author)
- `.bz-alert`, `.bz-alert-success`, `.bz-alert-error` — status notifications

### Print Styles Tip (`Cmd+P`)
Add a `@media print` block at the bottom of `style.css` hiding header, sidebar, pagination, and comment forms so any article prints cleanly to PDF.

---

## 5. Build Your Own Theme in 5 Minutes

1. Copy `themes/default/` to `themes/my-theme/`.
2. Edit `themes/my-theme/theme.json` (`name`, `slug`, `author`, `description`).
3. Preview without switching the live site:
   `https://your-site/index.php?theme=my-theme` (when `'allow_theme_preview' => true`).
4. Customize `layout.tpl`, `active.tpl`, `full.tpl`, `comment.tpl`, and `style.css`.
5. Activate your theme in **Admin → Themes**.
