# Foxberry — Официальные плагины (Official Plugins)

Каталог официальных плагинов для движка **[Foxberry](https://github.com/foxymitya/foxberry)**.

В базовом пакете ветки `main` плагины не предустановлены, чтобы ядро оставалось максимально лёгким. Вы можете подключить любые нужные плагины из этой ветки.

## Доступные плагины (7)

1. **`image-uploader`** — загрузка обложек и фото в посты (JPEG/PNG/WebP/GIF, запрет SVG, лимит 10 МБ / 6000×6000, автоповорот и удаление EXIF, GD-оптимизация в WebP с `srcset`/кропом 16:9, AJAX-вставка в редактор и `POST api.php?action=upload_image`).
2. **`audio-player`** — HTML5-плеер для подкастов (загрузка MP3/M4A/OGG/WAV/OPUS на сервер или внешняя ссылка, шорткод `[audio]`, RSS `<enclosure>`, `POST api.php?action=upload_audio`).
3. **`author-note`** — плашка-комментарий автора поверх поста + опциональный спойлер оригинала + поля `author_note` в REST API.
4. **`analytics`** — пункт меню «Аналитика» в админке: подключение Google Analytics 4 (`G-...`), Яндекс.Метрики (+ Вебвизор), Plausible / Umami в 1 клик.
5. **`blog-importer`** — пункт меню «Перенос блога» прямо в браузере: WordPress WXR (`.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom (Teletype, Дзен, Tumblr, Medium, Substack), Telegraph (`telegra.ph` по URL), Markdown / ZIP (Obsidian, Hugo, Jekyll) и Foxberry JSON.
6. **`foxberry-stats`** — встроенная privacy-friendly статистика без кук: топ-10 самых просматриваемых и комментируемых постов, источники захода (referrers), график за 14 дней и отдельная таблица роботов (`Googlebot`, `YandexBot`, `GPTBot` и др.).
7. **`sharing-is-caring`** — кнопки «Поделиться» (Telegram, VK, X, WhatsApp, Копировать ссылку) под постами с живым счётчиком репостов (защита от накрутки в сессии) и полем `shares_count` в REST API.

## Установка плагина

1. Скачайте эту ветку (`Code → Download ZIP` на ветке `plugins`) или склонируйте только её:
   ```bash
   git clone --branch plugins --single-branch https://github.com/foxymitya/foxberry.git foxberry-plugins
   ```
2. Скопируйте папку нужного плагина (например, `foxberry-stats/`) в каталог `plugins/` вашего установленного **Foxberry**.
3. Включите плагин в админ-панели (**Админка → Плагины**).
