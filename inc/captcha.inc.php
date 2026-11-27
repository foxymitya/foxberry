<?php
/**
 * Blogzilla — гибридная капча для комментариев без внешних зависимостей.
 *
 * Режимы (config['captcha_mode']):
 *   - 'none'      — отключено (работает только скрытый honeypot)
 *   - 'builtin'   — 100% локальная арифметическая задача в сессии + honeypot + таймер (>= 2 сек)
 *   - 'turnstile' — Cloudflare Turnstile (siteverify)
 *   - 'hcaptcha'  — hCaptcha (siteverify)
 *
 * @package Blogzilla
 * @license GPL-2.0-or-later
 */

function bz_captcha_mode(): string
{
    $mode = strtolower(trim((string) bz_config('captcha_mode', 'builtin')));
    return in_array($mode, ['none', 'builtin', 'turnstile', 'hcaptcha'], true) ? $mode : 'builtin';
}

/**
 * Рендерит HTML-блок капчи для формы комментариев.
 * Авторизованные админы видят пустую строку (обходят капчу).
 */
function bz_captcha_render_html(): string
{
    if (bz_is_logged_in()) {
        return '';
    }

    bz_session_start();
    $mode = bz_captcha_mode();

    // Фиксируем время рендера формы (используется в builtin для проверки >= 2 сек)
    $_SESSION['bz_captcha_ts'] = time();

    if ($mode === 'none') {
        return '';
    }

    if ($mode === 'builtin') {
        $a = random_int(2, 15);
        $b = random_int(1, 12);
        $_SESSION['bz_captcha_answer'] = $a + $b;
        return '<div class="bz-form-row bz-captcha-box">'
            . '<label>Проверка от спама: сколько будет <strong>' . $a . ' + ' . $b . '</strong>? *'
            . '<input type="text" name="bz_captcha_answer" inputmode="numeric" pattern="[0-9]+" required autocomplete="off" style="max-width:160px">'
            . '</label>'
            . '</div>';
    }

    $siteKey = trim((string) bz_config('captcha_site_key', ''));
    if ($siteKey === '') {
        return '<div class="bz-alert bz-alert-error">Капча (' . bz_e($mode) . ') включена, но не задан Site Key в настройках.</div>';
    }

    if ($mode === 'turnstile') {
        return '<div class="bz-form-row bz-captcha-box">'
            . '<div class="cf-turnstile" data-sitekey="' . bz_e($siteKey) . '"></div>'
            . '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'
            . '</div>';
    }

    if ($mode === 'hcaptcha') {
        return '<div class="bz-form-row bz-captcha-box">'
            . '<div class="h-captcha" data-sitekey="' . bz_e($siteKey) . '"></div>'
            . '<script src="https://js.hcaptcha.com/1/api.js" async defer></script>'
            . '</div>';
    }

    return '';
}

/**
 * Выполняет POST-запрос к внешнему siteverify API (cURL с фолбэком на file_get_contents, таймаут 8с).
 */
function bz_captcha_http_post(string $url, array $fields): ?array
{
    $body = http_build_query($fields);
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $raw = curl_exec($ch);
            curl_close($ch);
        }
    }

    if ($raw === false) {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $body,
                'timeout' => 8,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
    }

    if (!is_string($raw) || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Проверяет капчу при отправке комментария.
 * Возвращает null при успехе или строку с описанием ошибки.
 */
function bz_captcha_verify(): ?string
{
    // Авторизованные админы обходят капчу
    if (bz_is_logged_in()) {
        return null;
    }

    bz_session_start();
    $mode = bz_captcha_mode();

    // Всегда проверяем honeypot
    if (trim((string) ($_POST['website_hp'] ?? '')) !== '') {
        return 'Сработала защита от спама.';
    }

    if ($mode === 'none') {
        return null;
    }

    if ($mode === 'builtin') {
        $ts = (int) ($_SESSION['bz_captcha_ts'] ?? 0);
        if ($ts <= 0 || (time() - $ts) < 2) {
            return 'Форма отправлена слишком быстро. Подождите пару секунд и попробуйте снова.';
        }

        $expected = $_SESSION['bz_captcha_answer'] ?? null;
        unset($_SESSION['bz_captcha_answer'], $_SESSION['bz_captcha_ts']);

        $provided = trim((string) ($_POST['bz_captcha_answer'] ?? ''));
        if ($expected === null || $provided === '' || !ctype_digit($provided) || (int) $provided !== (int) $expected) {
            return 'Неверный ответ на проверочный вопрос.';
        }
        return null;
    }

    $secret = trim((string) bz_config('captcha_secret_key', ''));
    if ($secret === '') {
        return 'Не настроен Secret Key капчи в админке.';
    }

    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    if ($mode === 'turnstile') {
        $token = trim((string) ($_POST['cf-turnstile-response'] ?? ''));
        if ($token === '') {
            return 'Пройдите проверку Cloudflare Turnstile.';
        }
        $resp = bz_captcha_http_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);
        if (empty($resp['success'])) {
            return 'Проверка Cloudflare Turnstile не пройдена. Попробуйте ещё раз.';
        }
        return null;
    }

    if ($mode === 'hcaptcha') {
        $token = trim((string) ($_POST['h-captcha-response'] ?? ''));
        if ($token === '') {
            return 'Пройдите проверку hCaptcha.';
        }
        $resp = bz_captcha_http_post('https://api.hcaptcha.com/siteverify', [
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);
        if (empty($resp['success'])) {
            return 'Проверка hCaptcha не пройдена. Попробуйте ещё раз.';
        }
        return null;
    }

    return null;
}
