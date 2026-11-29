# Официальные плагины Foxberry (ветка `plugins`)

Эта ветка содержит дополнительные плагины для flat-file PHP 8.x движка **[Foxberry](https://github.com/foxymitya/foxberry)** (лицензия **GPLv2**).

## Доступные плагины

1. **`audio-player`** (`v1.0.0`) — **Audio Player & Podcasting**: встроенный HTML5-аудиоплеер, загрузка аудио в `data/attach/audio/` или ссылка с CDN, шорткод `[audio url="..."]`, подкаст-тег `<enclosure .../>` в `rss.php` и REST API (`capabilities.audio_podcast`, `POST api.php?action=upload_audio`).
2. **`image-uploader`** (`v1.0.0`) — **Image Uploader & Responsive Crop**: безопасная загрузка изображений (JPEG/PNG/WebP/GIF, строгий запрет SVG, `finfo`/`getimagesize`, 10 МБ, 6000×6000), GD-оптимизация в WebP с EXIF-автоповоротом и удалением метаданных, генерация адаптивных размеров (`large` 1600px, `medium` 900px, `cover` 1200×675 16:9, `thumb` 480px), адаптивные обложки с `srcset`/`object-fit: cover`, AJAX-загрузка фото в редактор и REST API (`capabilities.image_upload`, `POST api.php?action=upload_image`).
3. **`author-note`** (`v1.0.0`) — **Author Note & Spoiler Banner**: плашка-комментарий автора (ремарки из настоящего времени) с опциональным сворачиванием оригинала поста под спойлер до клика и поддержкой в REST API (`capabilities.author_note`).
4. **`analytics`** (`v1.0.0`) — **Analytics (GA4, Yandex Metrika, Plausible/Umami)**: страница «Аналитика» в админке, подключение GA4, Яндекс.Метрики (с Вебвизором) и Plausible/Umami, опция исключения визитов залогиненных авторов и `capabilities.analytics`.
5. **`blog-importer`** (`v1.0.0`) — **Blog Importer**: страница «Перенос блога» в админке — перенос прямо из браузера из WordPress (WXR `.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom (URL или `.xml` — Teletype, Дзен, Tumblr, Medium, Substack, Blogger), Telegraph (`telegra.ph` URL), Markdown (`.md`/`.zip` с YAML frontmatter — Obsidian, Hugo, Jekyll) и Foxberry JSON с дедупликацией.

## Как установить плагин

1. Скачайте нужную папку плагина из ветки `plugins` и скопируйте её в `plugins/<slug>/` вашего сайта на Foxberry.
2. Откройте админку **Плагины (`admin.php?mod=plugins`)** и нажмите **«Включить»** (или добавьте slug в `'active_plugins'` в `data/config.php`).

Документация по созданию собственных плагинов и список хуков ядра — в `plugins/README.md` основной ветки `main`.
