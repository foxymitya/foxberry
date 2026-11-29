# Официальные плагины Foxberry (ветка `plugins`)

Эта ветка содержит дополнительные плагины для flat-file PHP 8.x движка **[Foxberry](https://github.com/foxymitya/foxberry)** (лицензия **GPLv2**).

## Доступные плагины

* **`audio-player`** (`v1.0.0`) — **Audio Player & Podcasting**: встроенный HTML5-аудиоплеер, загрузка аудио на сервер (`data/attach/audio/`) или подключение со стороннего CDN, шорткод `[audio url="..."]` и автоматический тег `<enclosure .../>` в `rss.php` для подкастов.

## Как установить плагин

1. Скачайте нужную папку плагина (например, `audio-player/`) из ветки `plugins` и скопируйте её в `plugins/audio-player/` вашего сайта на Foxberry.
2. Откройте админку **Плагины (`admin.php?mod=plugins`)** и нажмите **«Включить»** (или добавьте `'audio-player'` в `'active_plugins'` в `data/config.php`).

Документация по созданию собственных плагинов и список хуков ядра — в `plugins/README.md` основной ветки `main`.
