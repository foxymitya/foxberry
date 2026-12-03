# Foxberry — Official Plugins

<p>
  <strong>🌐 English</strong> &middot; <a href="README.ru.md">Русский</a>
</p>

<p>
  <a href="https://mitya.su/en/foxberry/">Project Site</a> &middot;
  <a href="https://github.com/foxymitya/foxberry">Foxberry Core (main)</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/themes">Official Themes</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md">Plugins Guide</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md">Translating Guide</a>
</p>

Official plugin catalog for the flat-file **[Foxberry](https://mitya.su/en/foxberry/)** CMS (PHP 8.x, GPLv2).

The `main` branch ships with zero pre-installed plugins to keep the core ultra-light. Install only the modules you need. All official plugins (`v1.1.0+`) include **Russian (`ru`)** and **English (`en`)** localizations via `lang/*.json`.

## Plugin Catalog (7)

| Plugin | Version | Locales | Admin UI | REST API | Features |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **`image-uploader`** | `1.1.0` | `ru`, `en` | Post editor (AJAX) | `upload_image` | Safe image uploads (JPEG/PNG/WebP/GIF, SVG blocked, 10 MB / 6000×6000), EXIF auto-rotate & strip, GD WebP optimization, responsive `srcset`, 16:9 cover crop. |
| **`audio-player`** | `1.1.0` | `ru`, `en` | Post editor | `upload_audio` | HTML5 podcast player (MP3/M4A/OGG/WAV/OPUS with `finfo` MIME check or external CDN URL), `[audio]` shortcode, RSS `<enclosure>`. |
| **`author-note`** | `1.1.0` | `ru`, `en` | Post editor | `author_note` | Author commentary banner above the post + optional click-to-reveal spoiler overlay. |
| **`analytics`** | `1.1.0` | `ru`, `en` | Analytics page | `capabilities.analytics` | Google Analytics 4 (`G-...`), Yandex Metrika (+ Webvisor), Plausible, and Umami with option to exclude signed-in authors. |
| **`blog-importer`** | `1.1.0` | `ru`, `en` | Blog Importer page | — | Browser-based migration from 6 sources: WordPress WXR (`.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom, Telegraph (`telegra.ph`), Markdown / ZIP (Obsidian, Hugo, Jekyll), and Foxberry JSON (SSRF protection & deduplication). |
| **`foxberry-stats`** | `1.1.0` | `ru`, `en` | Statistics page | — | Cookie-free privacy-friendly analytics (`flock()`): top 10 viewed & commented posts, referrers, 14-day chart, and bot table. |
| **`sharing-is-caring`** | `1.1.0` | `ru`, `en` | Frontend | `share_hit`, `shares_count` | Share buttons (Telegram, VK, X, WhatsApp, Copy link) under full posts with a live session-deduplicated counter. |

## Installing a Plugin

### Option 1 — Download ZIP from GitHub
1. Click **`<> Code → Download ZIP`** on this branch (`plugins`) and extract the archive.
2. Copy the plugin folder (e.g. `foxberry-stats/`) into your Foxberry `plugins/` directory.
3. Open **Admin → Plugins** (`admin.php?mod=plugins`) and click **Enable**.

### Option 2 — Via Git
```bash
git clone --branch plugins --single-branch https://github.com/foxymitya/foxberry.git foxberry-plugins
cp -r foxberry-plugins/foxberry-stats /path/to/foxberry/plugins/
```

## Developing Your Own Plugin

Read the [Plugins Guide (`docs/PLUGINS.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md) and [Translating Guide (`docs/TRANSLATING.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md) in the `main` branch.

## License

All plugins in this branch are licensed under **GNU GPLv2** (see [LICENSE](LICENSE)).
Copyright (C) 2026 foxymitya.
