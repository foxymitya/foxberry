<?php
/**
 * Foxberry — файловое кэширование (cache/) без внешних зависимостей.
 *
 * Безопасные ключи (sha1), атомарная запись (tmp -> rename), поддержка TTL.
 * Уважает настройки config['cache_enabled'] и config['cache_ttl'].
 *
 * @package Foxberry
 * @license GPL-2.0-or-later
 */

function bz_cache_enabled(): bool
{
    return (bool) bz_config('cache_enabled', true);
}

function bz_cache_ttl(): int
{
    return max(10, (int) bz_config('cache_ttl', 600));
}

function bz_cache_path(string $key): string
{
    return rtrim(cache_directory, '/\\') . '/' . sha1($key) . '.cache.json';
}

function bz_cache_get(string $key, ?int $ttl = null): mixed
{
    if (!bz_cache_enabled()) {
        return null;
    }

    $path = bz_cache_path($key);
    if (!is_file($path)) {
        return null;
    }

    $maxAge = $ttl ?? bz_cache_ttl();
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || !array_key_exists('created', $decoded) || !array_key_exists('value', $decoded)) {
        @unlink($path);
        return null;
    }

    $now = time();
    if (isset($decoded['expires_at']) && $now >= (int) $decoded['expires_at']) {
        @unlink($path);
        return null;
    }
    if ($now - (int) $decoded['created'] > $maxAge) {
        @unlink($path);
        return null;
    }

    return $decoded['value'];
}

function bz_cache_set(string $key, mixed $value, ?int $expiresAt = null): bool
{
    if (!bz_cache_enabled()) {
        return false;
    }

    if (!is_dir(cache_directory)) {
        @mkdir(cache_directory, BZ_CHMOD_DIR, true);
    }

    $now = time();
    $defaultExp = $now + bz_cache_ttl();
    $finalExp = ($expiresAt !== null && $expiresAt > $now)
        ? min($defaultExp, $expiresAt)
        : $defaultExp;

    $payload = json_encode([
        'created'    => $now,
        'expires_at' => $finalExp,
        'key_len'    => strlen($key),
        'value'      => $value,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        return false;
    }

    $path = bz_cache_path($key);
    $tmp = $path . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
    if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }

    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }

    return true;
}

function bz_cache_remember(string $key, ?int $ttl, callable $callback, ?int $expiresAt = null): mixed
{
    if (!bz_cache_enabled()) {
        return $callback();
    }

    $cached = bz_cache_get($key, $ttl);
    if ($cached !== null) {
        return $cached;
    }

    $value = $callback();
    $now = time();
    $ttlExp = $now + ($ttl ?? bz_cache_ttl());
    $effectiveExp = ($expiresAt !== null && $expiresAt > $now) ? min($ttlExp, $expiresAt) : $ttlExp;
    bz_cache_set($key, $value, $effectiveExp);
    return $value;
}

function bz_cache_clear(): int
{
    if (!is_dir(cache_directory)) {
        return 0;
    }

    $removed = 0;
    foreach (glob(rtrim(cache_directory, '/\\') . '/*.cache.json') ?: [] as $file) {
        if (is_file($file) && @unlink($file)) {
            $removed++;
        }
    }
    return $removed;
}

/**
 * @return array{files: int, bytes: int}
 */
function bz_cache_stats(): array
{
    $files = 0;
    $bytes = 0;
    if (is_dir(cache_directory)) {
        foreach (glob(rtrim(cache_directory, '/\\') . '/*.cache.json') ?: [] as $file) {
            if (is_file($file)) {
                $files++;
                $bytes += (int) (@filesize($file) ?: 0);
            }
        }
    }
    return ['files' => $files, 'bytes' => $bytes];
}
