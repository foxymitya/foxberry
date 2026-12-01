# Foxberry — Официальные плагины (Official Plugins)

<p>
  <a href="https://mitya.su/foxberry/">Сайт проекта</a> &middot;
  <a href="https://github.com/foxymitya/foxberry">Ядро Foxberry (main)</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/themes">Каталог тем</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md">Гайд по разработке плагинов</a>
</p>

Официальный каталог плагинов для flat-file движка **[Foxberry](https://mitya.su/foxberry/)** (PHP 8.x, GPLv2).

В базовом пакете ветки `main` плагины не предустановлены, чтобы ядро оставалось максимально лёгким. Вы можете подключить только те модули, которые реально нужны вашему блогу. Все плагины совместимы с **Foxberry `v1.0.0+`**.

## Каталог плагинов (7)

| Плагин | Версия | Раздел в админке | REST API | Возможности |
| :--- | :---: | :---: | :---: | :--- |
| **`image-uploader`** | `1.0.0` | Редактор поста (AJAX) | `upload_image` | Загрузка обложек и фото (JPEG/PNG/WebP/GIF, запрет SVG, лимит 10 МБ / 6000×6000), автоповорот и удаление EXIF, GD-оптимизация в WebP, `srcset` и кроп 16:9. |
| **`audio-player`** | `1.0.0` | Редактор поста | `upload_audio` | HTML5-плеер для подкастов (MP3/M4A/OGG/WAV/OPUS с MIME-валидацией `finfo` или внешняя ссылка CDN), шорткод `[audio]`, RSS `<enclosure>`. |
| **`author-note`** | `1.0.0` | Редактор поста | `author_note` | Плашка-комментарий автора поверх поста + опциональный спойлер оригинала до клика. |
| **`analytics`** | `1.0.0` | «Аналитика» | `capabilities.analytics` | Подключение Google Analytics 4 (`G-...`), Яндекс.Метрики (+ Вебвизор), Plausible и Umami с исключением визитов авторов. |
| **`blog-importer`** | `1.0.0` | «Перенос блога» | — | Импорт из браузера для 6 источников: WordPress WXR (`.xml`), LiveJournal (`.xml`), RSS 2.0 / Atom (Teletype, Дзен, Tumblr, Medium, Substack), Telegraph (`telegra.ph`), Markdown / ZIP (Obsidian, Hugo, Jekyll) и Foxberry JSON (с защитой от SSRF и дедупликацией). |
| **`foxberry-stats`** | `1.0.0` | «Статистика» | — | Privacy-friendly статистика без кук (с `flock()`): топ-10 просматриваемых и комментируемых постов, referrers, график за 14 дней и таблица роботов (`Googlebot`, `YandexBot`, `GPTBot` и др.). |
| **`sharing-is-caring`** | `1.0.0` | Настройки в коде / фронтенд | `share_hit`, `shares_count` | Кнопки «Поделиться» (Telegram, VK, X, WhatsApp, Копировать ссылку) под полными постами с живым счётчиком репостов (защита от накрутки в сессии). |

> **Roadmap (`v1.1.0`):** добавление двуязычной локализации (`RU` + `EN`) для всех плагинов с текстовым интерфейсом.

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

Хотите написать свой плагин для Foxberry? Прочитайте [руководство по разработке плагинов (`docs/PLUGINS.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/PLUGINS.md) в ветке `main`.

## Лицензия

Все плагины в этой ветке распространяются под лицензией **GNU GPLv2** (см. [LICENSE](LICENSE)).
