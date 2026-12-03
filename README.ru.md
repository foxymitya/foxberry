# Foxberry — Официальные плагины (Official Plugins)

<p>
  <a href="README.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p>
  <a href="https://mitya.su/foxberry/">Сайт проекта</a> &middot;
  <a href="https://github.com/foxymitya/foxberry">Ядро Foxberry (main)</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/themes">Каталог тем</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md">Гайд по разработке плагинов</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md">Гайд по локализации</a>
</p>

Официальный каталог плагинов для flat-file движка **[Foxberry](https://mitya.su/foxberry/)** (PHP 8.x, GPLv2).

В базовом пакете ветки `main` плагины не предустановлены, чтобы ядро оставалось максимально лёгким. Вы можете подключить только те модули, которые реально нужны вашему блогу. Все официальные плагины (`v1.1.0+`) поддерживают локализацию **Русский (`ru`)** и **Английский (`en`)** через `lang/*.json`.

## Каталог плагинов (7)

| Плагин | Версия | Языки | Раздел в админке | REST API | Возможности |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **`image-uploader`** | `1.1.0` | `ru`, `en` | Редактор поста (AJAX) | `upload_image` | Загрузка обложек и фото (JPEG/PNG/WebP/GIF, запрет SVG, лимит 10 МБ / 6000×6000), автоповорот и удаление EXIF, GD-оптимизация в WebP, `srcset` и кроп 16:9. |
| **`audio-player`** | `1.1.0` | `ru`, `en` | Редактор поста | `upload_audio` | HTML5-плеер для подкастов (MP3/M4A/OGG/WAV/OPUS с MIME-валидацией `finfo` или внешняя ссылка CDN), шорткод `[audio]`, RSS `<enclosure>`. |
| **`author-note`** | `1.1.0` | `ru`, `en` | Редактор поста | `author_note` | Плашка-комментарий автора поверх поста + опциональный спойлер оригинала до клика. |
| **`analytics`** | `1.1.0` | `ru`, `en` | «Аналитика» | `capabilities.analytics` | Подключение Google Analytics 4 (`G-...`), Яндекс.Метрики (+ Вебвизор), Plausible и Umami с исключением визитов авторов. |
| **`blog-importer`** | `1.1.0` | `ru`, `en` | «Перенос блога» | — | Импорт из браузера для 6 источников: WordPress WXR (`.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom (Teletype, Дзен, Tumblr, Medium, Substack), Telegraph (`telegra.ph`), Markdown / ZIP (Obsidian, Hugo, Jekyll) и Foxberry JSON (с защитой от SSRF и дедупликацией). |
| **`foxberry-stats`** | `1.1.0` | `ru`, `en` | «Статистика» | — | Privacy-friendly статистика без кук (с `flock()`): топ-10 просматриваемых и комментируемых постов, referrers, график за 14 дней и таблица роботов (`Googlebot`, `YandexBot`, `GPTBot` и др.). |
| **`sharing-is-caring`** | `1.1.0` | `ru`, `en` | Фронтенд | `share_hit`, `shares_count` | Кнопки «Поделиться» (Telegram, VK, X, WhatsApp, Копировать ссылку) под полными постами с живым счётчиком репостов (защита от накрутки в сессии). |

## Установка плагина

### Способ 1 — Скачать ZIP с GitHub
1. Нажмите **`<> Code → Download ZIP`** на этой ветке (`plugins`) и распакуйте архив.
2. Скопируйте папку нужного плагина (например, `foxberry-stats/`) в каталог `plugins/` вашего установленного **Foxberry**.
3. Откройте **Админка → Плагины** (`admin.php?mod=plugins`) и нажмите **Включить**.

### Способ 2 — Через Git
```bash
git clone --branch plugins --single-branch https://github.com/foxymitya/foxberry.git foxberry-plugins
cp -r foxberry-plugins/foxberry-stats /path/to/foxberry/plugins/
```

## Разработка собственных плагинов

Хотите написать свой плагин для Foxberry? Прочитайте [руководство по разработке плагинов (`docs/PLUGINS.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md) и [гайд по локализации (`docs/TRANSLATING.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md) в ветке `main`.

## Лицензия

Все плагины в этой ветке распространяются под лицензией **GNU GPLv2** (см. [LICENSE](LICENSE)).
Copyright (C) 2026 foxymitya.
