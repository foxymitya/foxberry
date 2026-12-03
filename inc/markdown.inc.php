<?php
/**
 * Foxberry — лёгкий и безопасный PHP 8.x Markdown-парсер без внешних зависимостей.
 *
 * Поддерживает:
 * - Заголовки # .. ######
 * - Жирный (**text**, __text__), курсив (*text*, _text_), зачёркнутый (~~text~~)
 * - Инлайн-код (`code`) и fenced code blocks (```lang ... ```)
 * - Цитаты (> ...)
 * - Маркированные (-, *, +) и нумерованные (1.) списки
 * - Ссылки [text](url), картинки ![alt](url), автоссылки <https://...>
 * - Горизонтальные линии (---, ***, ___)
 * - Параграфы и переносы строк
 * - Защиту от XSS (экранирование сырого HTML и фильтрация javascript:/vbscript: в URL)
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_markdown_safe_url(string $url): string
{
    $decoded = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($decoded === '') {
        return '#';
    }
    // Запрещаем любые управляющие и пробельные символы после декодирования сущностей (защита от вырыва из атрибутов)
    if (preg_match('/[\x00-\x20\x7f<>"]/', $decoded)) {
        return '#';
    }
    // Строгий allowlist безопасных схем и относительных путей
    if (
        preg_match('/^https?:\/\/[^\s<>"]+$/i', $decoded)
        || preg_match('/^mailto:[^\s<>"]+$/i', $decoded)
        || preg_match('/^(\/|\.\/|\.\.\/|#)/', $decoded)
        || preg_match('/^data:image\/(png|jpe?g|gif|webp);base64,[A-Za-z0-9+\/=]+$/i', $decoded)
    ) {
        return bz_e($decoded);
    }
    return '#';
}

function bz_markdown_inline(string $text): string
{
    // Удаляем NUL-байты и генерируем непредсказуемый nonce для плейсхолдеров на каждый вызов
    $text = str_replace("\x00", '', $text);
    $nonce = bin2hex(random_bytes(8));
    $slots = [];
    $slotPlain = [];
    $putSlot = static function (string $html, string $plain = '') use (&$slots, &$slotPlain, $nonce): string {
        $key = 'BZSLOT' . $nonce . '_' . count($slots) . 'X';
        $slots[$key] = $html;
        $slotPlain[$key] = $plain;
        return $key;
    };
    $attrPlain = static function (string $val) use (&$slotPlain): string {
        if (!empty($slotPlain)) {
            $val = strtr($val, $slotPlain);
            $val = strtr($val, $slotPlain);
        }
        return $val;
    };

    // 1. Вырезаем инлайн-код `...` до экранирования
    $text = (string) preg_replace_callback('/`([^`\n]+)`/', function (array $m) use ($putSlot): string {
        $escaped = bz_e($m[1]);
        return $putSlot('<code>' . $escaped . '</code>', $escaped);
    }, $text);

    // 2. Автоссылки <https://...> сохраняем до экранирования угловых скобок
    $text = (string) preg_replace_callback('/<(https?:\/\/[^\s<>]+)>/i', function (array $m) use ($putSlot): string {
        $safe = bz_markdown_safe_url($m[1]);
        $escaped = bz_e($m[1]);
        return $putSlot('<a href="' . $safe . '" rel="noopener noreferrer">' . $escaped . '</a>', $escaped);
    }, $text);

    // 3. Экранируем сырой HTML
    $text = bz_e($text);

    // 4. Картинки ![alt](url) — убираем в слоты, в атрибутах alt/title раскрываем только экранированный текст
    $text = (string) preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+&quot;([^&]*)&quot;)?\)/', function (array $m) use ($putSlot, $attrPlain): string {
        $alt = $attrPlain($m[1]);
        $src = bz_markdown_safe_url($m[2]);
        $titleVal = isset($m[3]) && $m[3] !== '' ? $attrPlain($m[3]) : '';
        $titleAttr = $titleVal !== '' ? ' title="' . $titleVal . '"' : '';
        return $putSlot('<img src="' . $src . '" alt="' . $alt . '"' . $titleAttr . ' loading="lazy">', $alt);
    }, $text);

    // 5. Ссылки [text](url) — убираем в слоты, в атрибуте title раскрываем только экранированный текст
    $text = (string) preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+&quot;([^&]*)&quot;)?\)/', function (array $m) use ($putSlot, $attrPlain): string {
        $label = $m[1];
        $href = bz_markdown_safe_url($m[2]);
        $titleVal = isset($m[3]) && $m[3] !== '' ? $attrPlain($m[3]) : '';
        $titleAttr = $titleVal !== '' ? ' title="' . $titleVal . '"' : '';
        return $putSlot('<a href="' . $href . '"' . $titleAttr . ' rel="noopener noreferrer">' . $label . '</a>', $attrPlain($label));
    }, $text);

    // 6. Жирный **text** и __text__
    $text = (string) preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $text);
    $text = (string) preg_replace('/(?<!\w)__(?=\S)(.+?)(?<=\S)__(?!\w)/s', '<strong>$1</strong>', $text);

    // 7. Зачёркнутый ~~text~~
    $text = (string) preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/s', '<del>$1</del>', $text);

    // 8. Курсив *text* и _text_
    $text = (string) preg_replace('/(?<!\*)\*(?=\S)([^*\n]+?)(?<=\S)\*(?!\*)/', '<em>$1</em>', $text);
    $text = (string) preg_replace('/(?<!\w)_(?=\S)([^_\n]+?)(?<=\S)_(?!\w)/', '<em>$1</em>', $text);

    // 9. Возвращаем слоты в обратном порядке (на случай вложенного кода в тексте ссылки)
    if (!empty($slots)) {
        $text = strtr($text, $slots);
        $text = strtr($text, $slots);
    }

    return $text;
}

function bz_render_markdown(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", trim($markdown));
    if ($markdown === '') {
        return '';
    }

    $lines = explode("\n", $markdown);
    $count = count($lines);
    $out = [];
    $i = 0;

    while ($i < $count) {
        $line = $lines[$i];

        // Пустая строка
        if (trim($line) === '') {
            $i++;
            continue;
        }

        // Fenced code block ```lang
        if (preg_match('/^```([a-zA-Z0-9_\-\+#]*)\s*$/', trim($line), $m)) {
            $lang = preg_replace('/[^a-zA-Z0-9_\-]/', '', $m[1]);
            $codeLines = [];
            $i++;
            while ($i < $count && !preg_match('/^```\s*$/', trim($lines[$i]))) {
                $codeLines[] = $lines[$i];
                $i++;
            }
            if ($i < $count) {
                $i++; // пропускаем закрывающий ```
            }
            $cls = $lang !== '' ? ' class="language-' . bz_e($lang) . '"' : '';
            $out[] = '<pre><code' . $cls . '>' . bz_e(implode("\n", $codeLines)) . '</code></pre>';
            continue;
        }

        // Горизонтальная линия --- / *** / ___
        if (preg_match('/^\s*([-*_])(?:\s*\1){2,}\s*$/', $line)) {
            $out[] = '<hr>';
            $i++;
            continue;
        }

        // Заголовки # .. ######
        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*$/', $line, $m)) {
            $lvl = strlen($m[1]);
            $out[] = '<h' . $lvl . '>' . bz_markdown_inline($m[2]) . '</h' . $lvl . '>';
            $i++;
            continue;
        }

        // Цитата > ...
        if (preg_match('/^\s*>\s?(.*)$/', $line)) {
            $quoteLines = [];
            while ($i < $count && preg_match('/^\s*>\s?(.*)$/', $lines[$i], $qm)) {
                $quoteLines[] = $qm[1];
                $i++;
            }
            $inner = bz_render_markdown(implode("\n", $quoteLines));
            $out[] = '<blockquote>' . $inner . '</blockquote>';
            continue;
        }

        // Маркированный список (-, *, +)
        if (preg_match('/^\s*[-*+]\s+(.+)$/', $line)) {
            $items = [];
            while ($i < $count && preg_match('/^\s*[-*+]\s+(.+)$/', $lines[$i], $lm)) {
                $items[] = '<li>' . bz_markdown_inline($lm[1]) . '</li>';
                $i++;
            }
            $out[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }

        // Нумерованный список (1. ...)
        if (preg_match('/^\s*\d+\.\s+(.+)$/', $line)) {
            $items = [];
            while ($i < $count && preg_match('/^\s*\d+\.\s+(.+)$/', $lines[$i], $lm)) {
                $items[] = '<li>' . bz_markdown_inline($lm[1]) . '</li>';
                $i++;
            }
            $out[] = '<ol>' . implode('', $items) . '</ol>';
            continue;
        }

        // Обычный параграф (до пустой строки или начала другого блока)
        $paraLines = [];
        while ($i < $count) {
            $cur = $lines[$i];
            if (
                trim($cur) === ''
                || preg_match('/^```/', trim($cur))
                || preg_match('/^#{1,6}\s+/', $cur)
                || preg_match('/^\s*([-*_])(?:\s*\1){2,}\s*$/', $cur)
                || preg_match('/^\s*>\s?/', $cur)
                || preg_match('/^\s*[-*+]\s+/', $cur)
                || preg_match('/^\s*\d+\.\s+/', $cur)
            ) {
                break;
            }
            $paraLines[] = bz_markdown_inline($cur);
            $i++;
        }
        if (!empty($paraLines)) {
            $out[] = '<p>' . implode("<br>\n", $paraLines) . '</p>';
        }
    }

    return implode("\n", $out);
}

/**
 * Рендерит текст поста с учётом формата (markdown | html).
 */
function bz_format_post_content(string $raw, string $format = 'html'): string
{
    if ($format === 'markdown') {
        return bz_render_markdown($raw);
    }
    return $raw;
}

/**
 * Компактная панель быстрых кнопок Markdown для админки (vanilla JS, без зависимостей).
 */
function bz_markdown_toolbar_html(string $targetId): string
{
    $id = bz_e($targetId);
    return '<div class="bz-md-bar" data-md-target="' . $id . '" style="display:flex;gap:.3rem;flex-wrap:wrap;margin:.3rem 0 .25rem">'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="bold" title="' . bz_e_t('md.bold') . '" data-ph="' . bz_e_t('md.ph_bold') . '"><strong>B</strong></button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="italic" title="' . bz_e_t('md.italic') . '" data-ph="' . bz_e_t('md.ph_italic') . '"><em>I</em></button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="h2" title="' . bz_e_t('md.h2') . '" data-ph="' . bz_e_t('md.ph_h2') . '">H2</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="link" title="' . bz_e_t('md.link') . '" data-ph="' . bz_e_t('md.ph_link') . '">Link</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="img" title="' . bz_e_t('md.img') . '" data-ph="' . bz_e_t('md.ph_img') . '">Img</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="quote" title="' . bz_e_t('md.quote') . '" data-ph="' . bz_e_t('md.ph_quote') . '">Quote</button>'
        . '<button type="button" class="btn btn-sm btn-sec" data-md="code" title="' . bz_e_t('md.code') . '" data-ph="' . bz_e_t('md.ph_code') . '">Code</button>'
        . '</div>';
}

function bz_markdown_toolbar_script(): string
{
    return <<<'HTML'
<script>
(function(){
  document.querySelectorAll('.bz-md-bar').forEach(function(bar){
    var target = document.getElementById(bar.getAttribute('data-md-target'));
    if (!target) return;
    bar.addEventListener('click', function(e){
      var btn = e.target.closest('button[data-md]');
      if (!btn) return;
      var cmd = btn.getAttribute('data-md');
      var ph = btn.getAttribute('data-ph') || 'text';
      var start = target.selectionStart || 0;
      var end = target.selectionEnd || 0;
      var sel = target.value.substring(start, end);
      var before = '', after = '', placeholder = ph;
      if (cmd === 'bold') { before = '**'; after = '**'; }
      else if (cmd === 'italic') { before = '*'; after = '*'; }
      else if (cmd === 'h2') { before = '## '; after = ''; }
      else if (cmd === 'link') { before = '['; after = '](https://example.com)'; }
      else if (cmd === 'img') { before = '!['; after = '](https://example.com/image.jpg)'; }
      else if (cmd === 'quote') { before = '> '; after = ''; }
      else if (cmd === 'code') {
        if (sel.indexOf('\n') !== -1) { before = "```\n"; after = "\n```"; }
        else { before = '`'; after = '`'; }
      }
      var inserted = before + (sel || placeholder) + after;
      target.value = target.value.substring(0, start) + inserted + target.value.substring(end);
      target.focus();
      var cursorPos = start + before.length + (sel || placeholder).length;
      target.setSelectionRange(start + before.length, cursorPos);
    });
  });
})();
</script>
HTML;
}
