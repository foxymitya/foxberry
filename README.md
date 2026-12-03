# Foxberry — Official Extra Themes

<p>
  <strong>🌐 English</strong> &middot; <a href="README.ru.md">Русский</a>
</p>

<p>
  <a href="https://mitya.su/en/foxberry/">Project Site</a> &middot;
  <a href="https://github.com/foxymitya/foxberry">Foxberry Core (main)</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/plugins">Official Plugins</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/THEMES.md">Themes Guide</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md">Translating Guide</a>
</p>

Official catalog of extra themes for the flat-file **[Foxberry](https://mitya.su/en/foxberry/)** CMS (PHP 8.x, GPLv2).

The `main` branch ships with two universal themes (`default` and `simple-modern`). This branch collects stylized, editorial, and retro themes fully compatible with **Foxberry `v1.1.0+`** (supporting `{lang}`, `{dir}`, `{t:...}`, `{avatar-img}`, `{author-badge}`, `[source]...[/source]`, `author-note`, `noindex`, print view, and all official plugins).

## Theme Catalog (3)

| Theme | Version | Locales | Style & Features | Author | License |
| :--- | :---: | :---: | :--- | :---: | :---: |
| **`retro-ikigai`** | `1.1.0` | `ru`, `en`, `ja` | Cozy Web 2.0 / Lagom: sage-and-cream palette, sakura & bamboo SVG art, `88×31` pixel buttons, sticky reader utility rail, interactive author postcard spoiler. | `foxymitya` | `GPL-2.0-or-later` |
| **`retro-portal`** | `1.0.0` | `ru` | Classic 2000s standalone geek-portal aesthetic: high-contrast graphite header with orange accent, compact typography, `88×31` buttons, dialog-style author spoiler. | `foxymitya` | `GPL-2.0-or-later` |
| **`foxy-blogfeed`** | `1.0.0` | `ru` | 2007 editorial journal homage: centered `800px` column, compact alternating post feed, Georgia/Times serif headings, classic `#c00` links, and editorial sidebar. | `foxymitya` | `GPL-2.0-or-later` |

## Installing a Theme

### Option 1 — Download ZIP from GitHub
1. Click **`<> Code → Download ZIP`** on this branch (`themes`) and extract the archive.
2. Copy the theme folder (e.g. `retro-ikigai/`) into your Foxberry `themes/` directory.
3. Open **Admin → Themes** (`admin.php?mod=themes`) and click **Activate**.

### Option 2 — Via Git
```bash
git clone --branch themes --single-branch https://github.com/foxymitya/foxberry.git foxberry-themes
cp -r foxberry-themes/retro-ikigai /path/to/foxberry/themes/
```

## Building Your Own Theme

Read the [Themes Guide (`docs/THEMES.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/THEMES.md) and [Translating Guide (`docs/TRANSLATING.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md) in the `main` branch.

## License

All themes in this branch are licensed under **GNU GPLv2** (see [LICENSE](LICENSE)).
Copyright (C) 2026 foxymitya.
