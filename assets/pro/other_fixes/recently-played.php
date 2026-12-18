<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

function gps_other_fixes_recent_item(array $game, int $plays = 1, string $kind = 'recent'): array
{
    return [
        'id'=>(int)($game['game_id'] ?? 0),
        'title'=>(string)($game['name'] ?? $game['game_name'] ?? 'Game'),
        'url'=>rtrim(siteUrl(), '/') . '/game/' . rawurlencode((string)($game['game_name'] ?? '')),
        'image'=>function_exists('gps_crazy_pro_game_image') ? gps_crazy_pro_game_image($game) : gameImageUrl((string)($game['image'] ?? ''), (int)($game['import'] ?? 0)),
        'video'=>function_exists('gps_crazy_pro_game_video') ? gps_crazy_pro_game_video($game) : (string)($game['wt_video'] ?? ''),
        'plays'=>max(1, $plays),
        'kind'=>in_array($kind, ['recommended', 'new'], true) ? $kind : 'recent',
    ];
}

function gps_other_fixes_recently_played_runtime(): string
{
    global $config, $userData, $GameMonetizeConnect;
    if (!gps_other_fixes_is_pro_public_request()) { return ''; }
    $page = (string)($_GET['p'] ?? 'home');
    $isPokiHeaderPage = ($config['site_theme'] ?? '') === 'poki-pro' && $page !== 'admin';
    if (!in_array($page, ['home','play'], true) && !$isPokiHeaderPage) { return ''; }
    $games = [];
    $current = null;
    if ($page === 'play' && !empty($_GET['id']) && is_string($_GET['id'])) {
        $slug = $GameMonetizeConnect->real_escape_string($_GET['id']);
        $rows = gps_other_fixes_player_hub_rows('SELECT * FROM ' . GAMES . " WHERE published='1' AND game_name='{$slug}' LIMIT 1");
        if (!empty($rows[0]['game_id'])) { $current = gps_other_fixes_recent_item($rows[0]); }
    }
    if ($page === 'home' || $isPokiHeaderPage) {
        $userId = function_exists('is_logged') && is_logged() ? (int)($userData['id'] ?? 0) : 0;
        if ($isPokiHeaderPage && $userId === 0) {
            $newRows = function_exists('gps_showcase_games')
                ? gps_showcase_games('new', 12)
                : gps_other_fixes_player_hub_rows('SELECT * FROM ' . GAMES . " WHERE published='1' ORDER BY date_added DESC,game_id DESC LIMIT 12");
            $games = array_map(static fn(array $row): array => gps_other_fixes_recent_item($row, 1, 'new'), $newRows);
        } else {
            $ids = [];
            $playCounts = [];
            foreach (['gps_pro_recent_ids', 'playedgames'] as $key) {
                preg_match_all('/[0-9]+/', rawurldecode(substr((string)($_COOKIE[$key] ?? ''), 0, 4096)), $matches);
                $ids = array_merge($ids, array_map('intval', $matches[0] ?? []));
            }
            if ($userId > 0 && gps_other_fixes_player_hub_table_exists('gm_crazy_pro_activity')) {
                $rows = gps_other_fixes_player_hub_rows('SELECT game_id,SUM(plays_count) plays FROM gm_crazy_pro_activity WHERE user_id=' . $userId . ' GROUP BY game_id ORDER BY MAX(last_played_at) DESC LIMIT 20');
                $ids = array_merge($ids, array_column($rows, 'game_id'));
                foreach ($rows as $row) {
                    $gameId = (int)($row['game_id'] ?? 0);
                    if ($gameId > 0) { $playCounts[$gameId] = max(1, (int)($row['plays'] ?? 1)); }
                }
            }
            $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0))), 0, 30);
            if ($ids !== []) {
                $list = implode(',', $ids);
                $rows = gps_other_fixes_player_hub_rows('SELECT * FROM ' . GAMES . " WHERE published='1' AND game_id IN ({$list}) ORDER BY FIELD(game_id,{$list})");
                $games = array_map(static fn(array $row): array => gps_other_fixes_recent_item($row, $playCounts[(int)($row['game_id'] ?? 0)] ?? 1), $rows);
                if (($config['site_theme'] ?? '') === 'poki-pro' && count($games) < 12 && !empty($rows[0]['category'])) {
                    $needed = 12 - count($games);
                    $category = (int)$rows[0]['category'];
                    $excluded = implode(',', array_map('intval', array_column($rows, 'game_id')));
                    $recommendationRows = gps_other_fixes_player_hub_rows(
                        'SELECT * FROM ' . GAMES . " WHERE published='1' AND category={$category} AND game_id NOT IN ({$excluded}) ORDER BY plays DESC,featured DESC,game_id DESC LIMIT {$needed}"
                    );
                    foreach ($recommendationRows as $row) { $games[] = gps_other_fixes_recent_item($row, 1, 'recommended'); }
                }
            }
        }
    }
    $guestAdaptive = $isPokiHeaderPage && (!function_exists('is_logged') || !is_logged());
    $mountHeader = $page === 'home' || $isPokiHeaderPage;
    $siteBase = rtrim(siteUrl(), '/');
    $data = json_encode(['theme'=>$config['site_theme'],'home'=>$page==='home','mount'=>$mountHeader,'mode'=>$guestAdaptive?'guest':'recent','games'=>$games,'current'=>$current,'all'=>$siteBase . '/played-games','allNew'=>$siteBase . '/new-games','allRecent'=>$siteBase . '/played-games'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES);
    $base = rtrim(siteUrl(), '/') . '/assets/pro/other_fixes/';
    return '<link rel="stylesheet" href="' . $base . 'recently-played.css?v=' . filemtime(__DIR__ . '/recently-played.css') . '">'
        . '<script id="gps-recent-first-paint" type="text/javascript">window.gpsProRecentConfig=' . $data . ';if(window.gpsProRecentConfig.mount||window.gpsProRecentConfig.home)document.documentElement.classList.add("gps-of-recent-active");</script>'
        . '<script defer src="' . $base . 'recently-played.js?v=' . filemtime(__DIR__ . '/recently-played.js') . '"></script>';
}
