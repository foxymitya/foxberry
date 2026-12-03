<?php
/**
 * Foxberry Plugin: Foxberry Stats (v1.1.0)
 * Privacy-friendly встроенная аналитика: топ постов, комментариев, рефереры и роботы.
 *
 * @package Foxberry
 * @copyright Copyright (C) 2026 foxymitya
 * @license GPL-2.0-or-later
 */

function bz_stats_file(): string
{
    return data_directory . '/db/base/foxberry_stats.json';
}

function bz_stats_load(): array
{
    $default = [
        'daily'     => [],
        'referrers' => [],
        'bots'      => [],
        'total_human' => 0,
        'total_bots'  => 0,
    ];
    $path = bz_stats_file();
    if (!is_file($path)) {
        return $default;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? array_merge($default, $data) : $default;
}

function bz_stats_save(array $data): void
{
    $path = bz_stats_file();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    // Ограничиваем размеры словарей, чтобы JSON оставался компактным
    if (count($data['daily']) > 60) {
        ksort($data['daily']);
        $data['daily'] = array_slice($data['daily'], -60, null, true);
    }
    if (count($data['referrers']) > 100) {
        arsort($data['referrers']);
        $data['referrers'] = array_slice($data['referrers'], 0, 100, true);
    }
    $tmp = $path . '.tmp.' . getmypid();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json !== false && @file_put_contents($tmp, $json, LOCK_EX) !== false) {
        @rename($tmp, $path);
    }
}

function bz_stats_detect_bot(string $ua): ?string
{
    if ($ua === '') {
        return 'Empty UA / Bot';
    }
    $known = [
        'Googlebot'    => '/googlebot|google-inspectiontool|adsbot-google/i',
        'YandexBot'    => '/yandexbot|yandeximages|yandexmetrika|yandexmobilebot/i',
        'Bingbot'      => '/bingbot|msnbot/i',
        'TelegramBot'  => '/telegrambot/i',
        'DuckDuckBot'  => '/duckduckbot/i',
        'GPTBot'       => '/gptbot|oai-searchbot|chatgpt-user/i',
        'ClaudeBot'    => '/claudebot|anthropic-ai/i',
        'AhrefsBot'    => '/ahrefsbot/i',
        'SemrushBot'   => '/semrushbot/i',
        'Applebot'     => '/applebot/i',
        'Twitterbot'   => '/twitterbot/i',
        'VK / MailRu'  => '/vkshare|mail\.ru_bot/i',
    ];
    foreach ($known as $label => $re) {
        if (preg_match($re, $ua)) {
            return $label;
        }
    }
    if (preg_match('/bot|spider|crawler|slurp|curl\/|wget\/|python-requests|go-http-client|headless/i', $ua)) {
        return 'Other bots';
    }
    return null;
}

// 1. Сбор визитов, рефереров и роботов на публичных запросах
bz_add_action('public_request', function (array $get, array $server): void {
    if (($server['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    if (!empty($get['bz_plugin_action'])) {
        return;
    }

    $ua = (string) ($server['HTTP_USER_AGENT'] ?? '');
    $botName = bz_stats_detect_bot($ua);

    if ($botName === null && bz_is_logged_in()) {
        return; // Не накручиваем визиты залогиненными админами/авторами
    }

    $statsDir = dirname(bz_stats_file());
    if (!is_dir($statsDir)) {
        @mkdir($statsDir, BZ_CHMOD_DIR, true);
    }
    $lockFp = @fopen(bz_stats_file() . '.lock', 'c+b');
    if ($lockFp === false || !flock($lockFp, LOCK_EX)) {
        if ($lockFp !== false) {
            fclose($lockFp);
        }
        return;
    }
    try {
        $stats = bz_stats_load();
        $today = date('Y-m-d');

        if ($botName !== null) {
            $stats['total_bots'] = (int) ($stats['total_bots'] ?? 0) + 1;
            $b = is_array($stats['bots'][$botName] ?? null) ? $stats['bots'][$botName] : ['hits' => 0, 'last_seen' => ''];
            $b['hits'] = (int) $b['hits'] + 1;
            $b['last_seen'] = date('Y-m-d H:i');
            $stats['bots'][$botName] = $b;
        } else {
            $stats['total_human'] = (int) ($stats['total_human'] ?? 0) + 1;
            $stats['daily'][$today] = (int) ($stats['daily'][$today] ?? 0) + 1;

            $ref = trim((string) ($server['HTTP_REFERER'] ?? ''));
            $selfHost = strtolower((string) preg_replace('/:\d+$/', '', (string) ($server['HTTP_HOST'] ?? '')));
            $refKey = 'direct';
            if ($ref !== '') {
                $refHost = strtolower((string) (parse_url($ref, PHP_URL_HOST) ?? ''));
                $refHost = (string) preg_replace('/^www\./', '', $refHost);
                $selfClean = (string) preg_replace('/^www\./', '', $selfHost);
                if ($refHost !== '' && $refHost !== $selfClean) {
                    $refKey = $refHost;
                }
            }
            $stats['referrers'][$refKey] = (int) ($stats['referrers'][$refKey] ?? 0) + 1;
        }

        bz_stats_save($stats);
    } finally {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
    }
}, 20);

// 2. Страница «Статистика» в левом меню админки
bz_register_admin_page(
    'foxberry-stats',
    bz_pt('foxberry-stats', 'menu_title'),
    function (?array $currentUser): void {
        global $sql;
        $flashOk = '';
        $flashErr = '';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'reset_stats') {
            if (!bz_csrf_verify()) {
                $flashErr = bz_pt('foxberry-stats', 'err_csrf');
            } else {
                $statsDir = dirname(bz_stats_file());
                if (!is_dir($statsDir)) {
                    @mkdir($statsDir, BZ_CHMOD_DIR, true);
                }
                $lockFp = @fopen(bz_stats_file() . '.lock', 'c+b');
                if ($lockFp !== false && flock($lockFp, LOCK_EX)) {
                    try {
                        bz_stats_save(['daily' => [], 'referrers' => [], 'bots' => [], 'total_human' => 0, 'total_bots' => 0]);
                    } finally {
                        flock($lockFp, LOCK_UN);
                        fclose($lockFp);
                    }
                    bz_audit_log('stats_reset', bz_pt('foxberry-stats', 'audit_reset'), $currentUser);
                    $flashOk = bz_pt('foxberry-stats', 'msg_reset_ok');
                } else {
                    if ($lockFp !== false) {
                        fclose($lockFp);
                    }
                    $flashErr = bz_pt('foxberry-stats', 'err_lock');
                }
            }
        }

        $stats = bz_stats_load();
        $allNews = $sql->select(['table' => 'news']);
        $allComments = $sql->select(['table' => 'comments']);

        // Топ-10 самых просматриваемых постов
        $topViews = $allNews;
        usort($topViews, static fn(array $a, array $b): int => ((int) ($b['views'] ?? 0)) <=> ((int) ($a['views'] ?? 0)));
        $topViews = array_slice($topViews, 0, 10);

        // Топ-10 самых комментируемых постов
        $commentsByPost = [];
        foreach ($allComments as $c) {
            $pid = (int) ($c['post_id'] ?? 0);
            if ($pid > 0) {
                $commentsByPost[$pid] = ($commentsByPost[$pid] ?? 0) + 1;
            }
        }
        arsort($commentsByPost);
        $newsById = [];
        foreach ($allNews as $n) {
            $newsById[(int) ($n['id'] ?? 0)] = $n;
        }
        $topCommented = [];
        foreach (array_slice($commentsByPost, 0, 10, true) as $pid => $cnt) {
            if (isset($newsById[$pid])) {
                $topCommented[] = ['post' => $newsById[$pid], 'count' => $cnt];
            }
        }

        // Визиты за 7 и 30 дней + 14-дневный график
        $daily = (array) ($stats['daily'] ?? []);
        $last7 = 0;
        $last30 = 0;
        $chartDays = [];
        $maxDay = 1;
        for ($i = 29; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $v = (int) ($daily[$d] ?? 0);
            $last30 += $v;
            if ($i < 7) {
                $last7 += $v;
            }
            if ($i < 14) {
                $chartDays[$d] = $v;
                if ($v > $maxDay) {
                    $maxDay = $v;
                }
            }
        }

        $referrers = (array) ($stats['referrers'] ?? []);
        arsort($referrers);
        $refTotal = max(1, array_sum($referrers));

        $bots = (array) ($stats['bots'] ?? []);
        uasort($bots, static fn($a, $b): int => ((int) ($b['hits'] ?? 0)) <=> ((int) ($a['hits'] ?? 0)));
        ?>
        <h2><?php echo bz_e_pt('foxberry-stats', 'page_heading'); ?></h2>
        <?php if ($flashOk !== ''): ?><div class="alert alert-ok"><?php echo bz_e($flashOk); ?></div><?php endif; ?>
        <?php if ($flashErr !== ''): ?><div class="alert alert-err"><?php echo bz_e($flashErr); ?></div><?php endif; ?>

        <div class="grid">
            <div class="stat"><div><?php echo bz_e_pt('foxberry-stats', 'stat_visits_7d'); ?></div><div class="num"><?php echo $last7; ?></div></div>
            <div class="stat"><div><?php echo bz_e_pt('foxberry-stats', 'stat_visits_30d'); ?></div><div class="num"><?php echo $last30; ?></div></div>
            <div class="stat"><div><?php echo bz_e_pt('foxberry-stats', 'stat_total_human'); ?></div><div class="num"><?php echo (int) ($stats['total_human'] ?? 0); ?></div></div>
            <div class="stat"><div><?php echo bz_e_pt('foxberry-stats', 'stat_total_bots'); ?></div><div class="num"><?php echo (int) ($stats['total_bots'] ?? 0); ?></div></div>
        </div>

        <div class="card">
            <h3><?php echo bz_e_pt('foxberry-stats', 'chart_daily_heading'); ?></h3>
            <div style="display:flex;align-items:flex-end;gap:6px;height:120px;padding-top:10px;">
                <?php foreach ($chartDays as $d => $v):
                    $pct = (int) round(($v / $maxDay) * 100);
                    $h = max(4, $pct);
                ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;" title="<?php echo bz_e($d . ': ' . $v); ?>">
                        <small style="font-size:10px;color:#6c655c;"><?php echo $v > 0 ? $v : ''; ?></small>
                        <div style="width:100%;height:<?php echo $h; ?>px;background:#c84b31;border-radius:3px 3px 0 0;opacity:<?php echo $v > 0 ? '0.9' : '0.18'; ?>;"></div>
                        <small style="font-size:9px;color:#8a8278;"><?php echo bz_e(substr($d, 5)); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="row2">
            <div class="card">
                <h3><?php echo bz_e_pt('foxberry-stats', 'top_views_heading'); ?></h3>
                <?php if (empty($topViews)): ?><p><?php echo bz_e_pt('foxberry-stats', 'no_posts'); ?></p><?php else: ?>
                <table>
                    <thead><tr><th><?php echo bz_e_pt('foxberry-stats', 'col_post'); ?></th><th style="width:90px"><?php echo bz_e_pt('foxberry-stats', 'col_views'); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($topViews as $p): ?>
                        <tr>
                            <td><a href="<?php echo bz_e(bz_url('index.php?id=' . (int) ($p['id'] ?? 0))); ?>" target="_blank"><?php echo bz_e((string) ($p['title'] ?? bz_pt('foxberry-stats', 'untitled'))); ?></a></td>
                            <td><strong><?php echo (int) ($p['views'] ?? 0); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3><?php echo bz_e_pt('foxberry-stats', 'top_commented_heading'); ?></h3>
                <?php if (empty($topCommented)): ?><p><?php echo bz_e_pt('foxberry-stats', 'no_comments'); ?></p><?php else: ?>
                <table>
                    <thead><tr><th><?php echo bz_e_pt('foxberry-stats', 'col_post'); ?></th><th style="width:100px"><?php echo bz_e_pt('foxberry-stats', 'col_comments'); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($topCommented as $item): $p = $item['post']; ?>
                        <tr>
                            <td><a href="<?php echo bz_e(bz_url('index.php?id=' . (int) ($p['id'] ?? 0))); ?>" target="_blank"><?php echo bz_e((string) ($p['title'] ?? bz_pt('foxberry-stats', 'untitled'))); ?></a></td>
                            <td><strong><?php echo (int) $item['count']; ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="row2">
            <div class="card">
                <h3><?php echo bz_e_pt('foxberry-stats', 'referrers_heading'); ?></h3>
                <?php if (empty($referrers)): ?><p><?php echo bz_e_pt('foxberry-stats', 'no_data'); ?></p><?php else: ?>
                <table>
                    <thead><tr><th><?php echo bz_e_pt('foxberry-stats', 'col_source'); ?></th><th style="width:80px"><?php echo bz_e_pt('foxberry-stats', 'col_visits'); ?></th><th style="width:65px">%</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($referrers, 0, 15, true) as $dom => $cnt):
                        $displayDom = ($dom === 'direct' || $dom === 'Прямые заходы')
                            ? bz_pt('foxberry-stats', 'ref_direct')
                            : (string) $dom;
                    ?>
                        <tr>
                            <td><code><?php echo bz_e($displayDom); ?></code></td>
                            <td><strong><?php echo (int) $cnt; ?></strong></td>
                            <td><?php echo round(($cnt / $refTotal) * 100, 1); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3><?php echo bz_e_pt('foxberry-stats', 'bots_heading'); ?></h3>
                <?php if (empty($bots)): ?><p><?php echo bz_e_pt('foxberry-stats', 'no_bots'); ?></p><?php else: ?>
                <table>
                    <thead><tr><th><?php echo bz_e_pt('foxberry-stats', 'col_bot'); ?></th><th style="width:75px"><?php echo bz_e_pt('foxberry-stats', 'col_hits'); ?></th><th style="width:120px"><?php echo bz_e_pt('foxberry-stats', 'col_last_seen'); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($bots as $bName => $bInfo): ?>
                        <tr>
                            <td><strong><?php echo bz_e((string) $bName); ?></strong></td>
                            <td><?php echo (int) ($bInfo['hits'] ?? 0); ?></td>
                            <td><small><?php echo bz_e((string) ($bInfo['last_seen'] ?? '')); ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

        <form method="post" onsubmit="return confirm(<?php echo bz_e((string) json_encode(bz_pt('foxberry-stats', 'confirm_reset'), JSON_UNESCAPED_UNICODE)); ?>);">
            <?php echo bz_csrf_field(); ?>
            <input type="hidden" name="action" value="reset_stats">
            <button type="submit" class="btn btn-sec btn-sm"><?php echo bz_e_pt('foxberry-stats', 'btn_reset'); ?></button>
        </form>
        <?php
    },
    'manage_settings',
    '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 13.5h11"/><path d="M4.5 13.5V8.5M8 13.5V4.5M11.5 13.5V2.5"/></svg>'
);

// 3. REST API capability
bz_add_filter('api_capabilities', function (array $caps): array {
    $caps['stats'] = true;
    return $caps;
});
