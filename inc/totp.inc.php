<?php
/**
 * Foxberry — 2FA TOTP (RFC 6238 / RFC 4226) + Recovery Codes + 100% локальный SVG QR-код.
 *
 * Никаких внешних зависимостей и НИКАКИХ сторонних QR API:
 * секрет otpauth:// никогда не покидает сервер.
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

// ------------------------------------------------------------------
// Base32 (RFC 4648) & TOTP (RFC 6238 / RFC 4226)
// ------------------------------------------------------------------

function bz_base32_encode(string $binary): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    $len = strlen($binary);
    for ($i = 0; $i < $len; $i++) {
        $bits .= str_pad(decbin(ord($binary[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    $bitLen = strlen($bits);
    for ($i = 0; $i < $bitLen; $i += 5) {
        $chunk = substr($bits, $i, 5);
        if (strlen($chunk) < 5) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        }
        $out .= $alphabet[bindec($chunk)];
    }
    return $out;
}

function bz_base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean = strtoupper((string) preg_replace('/[^A-Z2-7]/i', '', $b32));
    $bits = '';
    $len = strlen($clean);
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos($alphabet, $clean[$i]);
        if ($pos === false) {
            continue;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    $bitLen = strlen($bits);
    for ($i = 0; $i + 8 <= $bitLen; $i += 8) {
        $out .= chr(bindec(substr($bits, $i, 8)));
    }
    return $out;
}

function bz_totp_generate_secret(int $bytes = 20): string
{
    return bz_base32_encode(random_bytes(max(16, $bytes)));
}

/**
 * Вычисляет 6-значный HOTP/TOTP код для заданного шага (counter).
 */
function bz_totp_code_for_step(string $secretBase32, int $step, int $digits = 6): string
{
    $key = bz_base32_decode($secretBase32);
    // 64-bit big-endian counter (RFC 4226)
    $high = intdiv($step, 4294967296);
    $low = $step % 4294967296;
    $counter = pack('NN', $high, $low);

    $hash = hash_hmac('sha1', $counter, $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $truncated = (
        ((ord($hash[$offset]) & 0x7F) << 24) |
        ((ord($hash[$offset + 1]) & 0xFF) << 16) |
        ((ord($hash[$offset + 2]) & 0xFF) << 8) |
        (ord($hash[$offset + 3]) & 0xFF)
    );
    $mod = 10 ** $digits;
    return str_pad((string) ($truncated % $mod), $digits, '0', STR_PAD_LEFT);
}

/**
 * Проверяет 6-значный TOTP код с допуском ±$window шагов и защитой от replay ($lastStep).
 * Возвращает номер совпавшего шага (int > 0) при успехе или null при неудаче.
 */
function bz_totp_verify(
    string $secretBase32,
    string $code,
    int $lastStep = 0,
    int $window = 1,
    int $period = 30,
    ?int $now = null
): ?int {
    $clean = (string) preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $clean) || trim($secretBase32) === '') {
        return null;
    }

    $currentStep = intdiv($now ?? time(), $period);
    for ($delta = -$window; $delta <= $window; $delta++) {
        $step = $currentStep + $delta;
        if ($step <= $lastStep) {
            continue; // Защита от повторного использования кода (replay attack)
        }
        $expected = bz_totp_code_for_step($secretBase32, $step, 6);
        if (hash_equals($expected, $clean)) {
            return $step;
        }
    }
    return null;
}

function bz_totp_otpauth_uri(string $issuer, string $account, string $secretBase32): string
{
    // Ограничиваем длину issuer до 24 символов, чтобы даже кириллица гарантированно влезала в QR v10 (<= 271 байт)
    $safeIssuer = trim($issuer) !== '' ? mb_substr(trim($issuer), 0, 24, 'UTF-8') : 'Foxberry';
    $safeAccount = mb_substr(trim($account) !== '' ? trim($account) : 'admin', 0, 40, 'UTF-8');
    return 'otpauth://totp/' . rawurlencode($safeAccount)
        . '?secret=' . rawurlencode($secretBase32)
        . '&issuer=' . rawurlencode($safeIssuer)
        . '&digits=6&period=30';
}

/**
 * Генерирует $count одноразовых recovery-кодов формата XXXX-XXXX.
 *
 * @return array{plain: string[], hashes: string[]}
 */
function bz_totp_generate_recovery_codes(int $count = 8): array
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Без похожих 0/O, 1/I
    $maxIdx = strlen($chars) - 1;
    $plain = [];
    $hashes = [];

    for ($i = 0; $i < $count; $i++) {
        $part1 = '';
        $part2 = '';
        for ($j = 0; $j < 4; $j++) {
            $part1 .= $chars[random_int(0, $maxIdx)];
            $part2 .= $chars[random_int(0, $maxIdx)];
        }
        $code = $part1 . '-' . $part2;
        $plain[] = $code;
        $hashes[] = password_hash($code, PASSWORD_DEFAULT);
    }

    return ['plain' => $plain, 'hashes' => $hashes];
}

/**
 * Проверяет recovery-код против массива хэшей.
 * При совпадении возвращает обновлённый массив хэшей (без использованного кода), иначе null.
 */
function bz_totp_consume_recovery_code(string $inputCode, array $hashes): ?array
{
    $normalized = strtoupper(trim($inputCode));
    if (!preg_match('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $normalized)) {
        return null;
    }
    foreach ($hashes as $idx => $hash) {
        if (is_string($hash) && $hash !== '' && password_verify($normalized, $hash)) {
            unset($hashes[$idx]);
            return array_values($hashes);
        }
    }
    return null;
}

// ------------------------------------------------------------------
// 100% локальный QR-генератор (Byte mode, ECC Level L, Versions 1..10) -> SVG
// ------------------------------------------------------------------

/**
 * Генерирует локальный SVG QR-код (ISO/IEC 18004, ECC Level L, Versions 1..10, до 271 байта).
 * Полностью автономен: данные никогда не отправляются на внешние серверы.
 */
function bz_qr_render_svg(string $data, int $pixelSize = 200): string
{
    $matrix = bz_qr_encode_matrix($data);
    if ($matrix === null) {
        $errMsg = function_exists('bz_e_t') ? bz_e_t('totp.qr_too_long') : 'QR code unavailable — use the secret key below.';
        return '<div class="bz-muted">' . $errMsg . '</div>';
    }

    $n = count($matrix);
    $quiet = 4;
    $dim = $n + $quiet * 2;
    $rects = '';

    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            if (!empty($matrix[$y][$x])) {
                $rx = $x + $quiet;
                $ry = $y + $quiet;
                $rects .= '<rect x="' . $rx . '" y="' . $ry . '" width="1" height="1"/>';
            }
        }
    }

    $ariaLabel = function_exists('bz_e_t') ? bz_e_t('totp.qr_aria') : '2FA QR code';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim . '"'
        . ' width="' . $pixelSize . '" height="' . $pixelSize . '" shape-rendering="crispEdges"'
        . ' role="img" aria-label="' . $ariaLabel . '">'
        . '<rect width="' . $dim . '" height="' . $dim . '" fill="#ffffff"/>'
        . '<g fill="#0f172a">' . $rects . '</g>'
        . '</svg>';
}

/**
 * Строит булеву матрицу QR-кода (ECC Level L, Versions 1..10).
 *
 * @return array<int, array<int, int>>|null
 */
function bz_qr_encode_matrix(string $data): ?array
{
    // Спецификация ISO/IEC 18004 для ECC Level L (Versions 1..10):
    // [version => [maxBytes, totalDataCodewords, ecPerBlock, numBlocksGroup1, dataPerBlock1, numBlocksGroup2, dataPerBlock2, alignPositions]]
    $specs = [
        1  => [17,  19,  7,  1, 19, 0, 0, []],
        2  => [32,  34,  10, 1, 34, 0, 0, [6, 18]],
        3  => [53,  55,  15, 1, 55, 0, 0, [6, 22]],
        4  => [78,  80,  20, 1, 80, 0, 0, [6, 26]],
        5  => [106, 108, 26, 1, 108, 0, 0, [6, 30]],
        6  => [134, 136, 18, 2, 68, 0, 0, [6, 34]],
        7  => [154, 156, 20, 2, 78, 0, 0, [6, 22, 38]],
        8  => [192, 194, 24, 2, 97, 0, 0, [6, 24, 42]],
        9  => [230, 232, 30, 2, 116, 0, 0, [6, 26, 46]],
        10 => [271, 274, 18, 2, 68, 2, 69, [6, 28, 50]],
    ];

    $len = strlen($data);
    $ver = null;
    foreach ($specs as $v => $s) {
        if ($len <= $s[0]) {
            $ver = $v;
            break;
        }
    }
    if ($ver === null) {
        return null;
    }

    [, $totalDataCw, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $alignPos] = $specs[$ver];

    // 1. Битовый поток: Byte mode (0100) + length (8 бит для v1..9, 16 бит для v10) + payload
    $bits = '0100';
    $lenBits = ($ver <= 9) ? 8 : 16;
    $bits .= str_pad(decbin($len), $lenBits, '0', STR_PAD_LEFT);
    for ($i = 0; $i < $len; $i++) {
        $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
    }

    $maxBits = $totalDataCw * 8;
    $termLen = min(4, $maxBits - strlen($bits));
    if ($termLen > 0) {
        $bits .= str_repeat('0', $termLen);
    }
    if (strlen($bits) % 8 !== 0) {
        $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
    }

    $codewords = [];
    for ($i = 0; $i < strlen($bits); $i += 8) {
        $codewords[] = bindec(substr($bits, $i, 8));
    }
    $padBytes = [0xEC, 0x11];
    $padIdx = 0;
    while (count($codewords) < $totalDataCw) {
        $codewords[] = $padBytes[$padIdx % 2];
        $padIdx++;
    }

    // 2. Разбиение на блоки и расчёт Reed-Solomon ECC (GF(256), полином 0x11D)
    $dataBlocks = [];
    $ecBlocks = [];
    $offset = 0;
    for ($b = 0; $b < $g1Blocks; $b++) {
        $blk = array_slice($codewords, $offset, $g1Data);
        $offset += $g1Data;
        $dataBlocks[] = $blk;
        $ecBlocks[] = bz_qr_rs_remainder($blk, $ecPerBlock);
    }
    for ($b = 0; $b < $g2Blocks; $b++) {
        $blk = array_slice($codewords, $offset, $g2Data);
        $offset += $g2Data;
        $dataBlocks[] = $blk;
        $ecBlocks[] = bz_qr_rs_remainder($blk, $ecPerBlock);
    }

    // 3. Интерливинг блоков данных и ECC
    $finalBytes = [];
    $maxDataLen = max($g1Data, $g2Data);
    for ($i = 0; $i < $maxDataLen; $i++) {
        foreach ($dataBlocks as $blk) {
            if (isset($blk[$i])) {
                $finalBytes[] = $blk[$i];
            }
        }
    }
    for ($i = 0; $i < $ecPerBlock; $i++) {
        foreach ($ecBlocks as $ec) {
            $finalBytes[] = $ec[$i];
        }
    }

    // 4. Построение матрицы
    $size = 17 + 4 * $ver;
    $grid = array_fill(0, $size, array_fill(0, $size, 0));
    $isFunc = array_fill(0, $size, array_fill(0, $size, false));

    $setFunc = function (int $x, int $y, int $val) use (&$grid, &$isFunc, $size): void {
        if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
            $grid[$y][$x] = $val;
            $isFunc[$y][$x] = true;
        }
    };

    // Finder patterns + separators
    $drawFinder = function (int $cx, int $cy) use ($setFunc): void {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $val = ($dist === 2 || $dist === 4) ? 0 : 1;
                $setFunc($cx + $dx, $cy + $dy, $val);
            }
        }
    };
    $drawFinder(3, 3);
    $drawFinder($size - 4, 3);
    $drawFinder(3, $size - 4);

    // Timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $bit = ($i % 2 === 0) ? 1 : 0;
        $setFunc($i, 6, $bit);
        $setFunc(6, $i, $bit);
    }

    // Alignment patterns
    $numAlign = count($alignPos);
    for ($i = 0; $i < $numAlign; $i++) {
        for ($j = 0; $j < $numAlign; $j++) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $numAlign - 1) || ($i === $numAlign - 1 && $j === 0)) {
                continue;
            }
            $cx = $alignPos[$i];
            $cy = $alignPos[$j];
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $setFunc($cx + $dx, $cy + $dy, $dist === 1 ? 0 : 1);
                }
            }
        }
    }

    // Резервируем format info (и dark module)
    for ($i = 0; $i <= 8; $i++) {
        if ($i !== 6) {
            $setFunc(8, $i, 0);
            $setFunc($i, 8, 0);
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $setFunc($size - 1 - $i, 8, 0);
        $setFunc(8, $size - 1 - $i, 0);
    }
    $setFunc(8, $size - 8, 1); // Dark module

    // Version info для версий 7..10
    if ($ver >= 7) {
        $vBits = bz_qr_version_bits($ver);
        for ($i = 0; $i < 18; $i++) {
            $bit = ($vBits >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $setFunc($a, $b, $bit);
            $setFunc($b, $a, $bit);
        }
    }

    // 5. Размещение данных зигзагом справа налево + применение маски 0 ((x + y) % 2 === 0)
    $bitStream = [];
    foreach ($finalBytes as $byte) {
        for ($b = 7; $b >= 0; $b--) {
            $bitStream[] = ($byte >> $b) & 1;
        }
    }
    $bitIdx = 0;
    $bitTotal = count($bitStream);
    $up = true;

    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($vert = 0; $vert < $size; $vert++) {
            $y = $up ? ($size - 1 - $vert) : $vert;
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                if (!$isFunc[$y][$x]) {
                    $bit = ($bitIdx < $bitTotal) ? $bitStream[$bitIdx++] : 0;
                    if (($x + $y) % 2 === 0) {
                        $bit ^= 1; // Маска 0
                    }
                    $grid[$y][$x] = $bit;
                }
            }
        }
        $up = !$up;
    }

    // 6. Записываем format info для ECC Level L (01) + Mask 0 (000) -> 0x77C4 (15 бит)
    // Расчёт: data=0b01000 (8), BCH остаток -> 0x23D6 ^ 0x5412 = 0x77C4
    $fmt = 0x77C4;
    for ($i = 0; $i <= 5; $i++) {
        $grid[$i][8] = ($fmt >> $i) & 1;
    }
    $grid[7][8] = ($fmt >> 6) & 1;
    $grid[8][8] = ($fmt >> 7) & 1;
    $grid[8][7] = ($fmt >> 8) & 1;
    for ($i = 9; $i < 15; $i++) {
        $grid[8][14 - $i] = ($fmt >> $i) & 1;
    }
    for ($i = 0; $i < 8; $i++) {
        $grid[8][$size - 1 - $i] = ($fmt >> $i) & 1;
    }
    for ($i = 8; $i < 15; $i++) {
        $grid[$size - 15 + $i][8] = ($fmt >> $i) & 1;
    }
    $grid[$size - 8][8] = 1;

    return $grid;
}

function bz_qr_gf_mul(int $a, int $b): int
{
    $p = 0;
    for ($i = 0; $i < 8; $i++) {
        if (($b & 1) !== 0) {
            $p ^= $a;
        }
        $hi = ($a & 0x80) !== 0;
        $a = ($a << 1) & 0xFF;
        if ($hi) {
            $a ^= 0x1D;
        }
        $b >>= 1;
    }
    return $p;
}

/**
 * Вычисляет $degree байт Reed-Solomon ECC для блока данных.
 */
function bz_qr_rs_remainder(array $data, int $degree): array
{
    // Строим генераторный полином степени $degree
    $gen = [1];
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        $next = array_fill(0, count($gen) + 1, 0);
        foreach ($gen as $j => $coef) {
            $next[$j] ^= $coef;
            $next[$j + 1] ^= bz_qr_gf_mul($coef, $root);
        }
        $gen = $next;
        $root = bz_qr_gf_mul($root, 2);
    }

    $rem = array_fill(0, $degree, 0);
    foreach ($data as $byte) {
        $factor = $byte ^ array_shift($rem);
        $rem[] = 0;
        for ($i = 0; $i < $degree; $i++) {
            $rem[$i] ^= bz_qr_gf_mul($gen[$i + 1], $factor);
        }
    }
    return $rem;
}

function bz_qr_version_bits(int $ver): int
{
    $rem = $ver;
    for ($i = 0; $i < 12; $i++) {
        $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
    }
    return ($ver << 12) | $rem;
}
