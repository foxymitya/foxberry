# Foxberry — Официальные темы (Extra Themes)

<p>
  <a href="README.md">English</a> &middot; <strong>🌐 Русский</strong>
</p>

<p>
  <a href="https://mitya.su/foxberry/">Сайт проекта</a> &middot;
  <a href="https://github.com/foxymitya/foxberry">Ядро Foxberry (main)</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/tree/plugins">Каталог плагинов</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/THEMES.md">Гайд по созданию тем</a> &middot;
  <a href="https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md">Гайд по локализации</a>
</p>

Официальный каталог дополнительных тем оформления для flat-file движка **[Foxberry](https://mitya.su/foxberry/)** (PHP 8.x, GPLv2).

В базовом пакете ветки `main` поставляются две универсальные темы (`default` и `simple-modern`). В этой ветке собраны стилизованные, журнальные и ретро-темы, полностью совместимые с **Foxberry `v1.1.0+`** (поддерживают `{lang}`, `{dir}`, `{t:...}`, `{avatar-img}`, `{author-badge}`, `[source]...[/source]`, `author-note`, `noindex`, печать и все плагины).

## Каталог тем (3)

| Тема | Версия | Языки | Стиль и особенности | Автор | Лицензия |
| :--- | :---: | :---: | :--- | :---: | :---: |
| **`retro-ikigai`** | `1.1.0` | `ru`, `en`, `ja` | Уютный Web 2.0 / Lagom: шалфейно-пергаментная палитра, SVG-декор сакуры и бамбука, пиксельные кнопки `88×31`, липкая панель утилит читателя, интерактивная открытка-спойлер для комментария автора. | `foxymitya` | `GPL-2.0-or-later` |
| **`retro-portal`** | `1.0.0` | `ru` | Эстетика личных standalone-порталов и гик-блогов нулевых: контрастная графитовая шапка с оранжевым акцентом, компактная типографика, кнопки `88×31`, диалоговая плашка-спойлер. | `foxymitya` | `GPL-2.0-or-later` |
| **`foxy-blogfeed`** | `1.0.0` | `ru` | Журнальный оммаж 2007 года: центрированная полоса `800px`, компактный чередующийся фид заголовков и дат на главной, засечки Georgia/Times, красные ссылки `#c00` и редакционная врезка. | `foxymitya` | `GPL-2.0-or-later` |

## Установка темы

### Способ 1 — Скачать ZIP с GitHub
1. Нажмите **`<> Code → Download ZIP`** на этой ветке (`themes`) и распакуйте архив.
2. Скопируйте папку нужной темы (например, `retro-ikigai/`) в каталог `themes/` вашего установленного **Foxberry**.
3. Откройте **Админка → Темы** (`admin.php?mod=themes`) и нажмите **Активировать**.

### Способ 2 — Через Git
```bash
git clone --branch themes --single-branch https://github.com/foxymitya/foxberry.git foxberry-themes
cp -r foxberry-themes/retro-ikigai /path/to/foxberry/themes/
```

## Разработка собственных тем

Хотите создать свою тему для Foxberry? Прочитайте [руководство по созданию тем (`docs/THEMES.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/THEMES.md) и [гайд по локализации (`docs/TRANSLATING.md`)](https://github.com/foxymitya/foxberry/blob/main/docs/TRANSLATING.md) в ветке `main`.

## Лицензия

Все темы в этой ветке распространяются под лицензией **GNU GPLv2** (см. [LICENSE](LICENSE)).
Copyright (C) 2026 foxymitya.
