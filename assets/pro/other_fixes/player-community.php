<?php
declare(strict_types=1);

if (!function_exists('gps_other_fixes_player_hub_runtime')) {
    function gps_other_fixes_player_hub_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    function gps_other_fixes_player_hub_table_exists(string $table): bool
    {
        global $GameMonetizeConnect;
        static $known = [];
        if (array_key_exists($table, $known)) {
            return $known[$table];
        }
        if (!($GameMonetizeConnect instanceof mysqli)) {
            return $known[$table] = false;
        }
        $safe = $GameMonetizeConnect->real_escape_string($table);
        $result = $GameMonetizeConnect->query("SHOW TABLES LIKE '{$safe}'");
        return $known[$table] = $result instanceof mysqli_result && $result->num_rows > 0;
    }

    function gps_other_fixes_player_hub_column_exists(string $table, string $column): bool
    {
        global $GameMonetizeConnect;
        static $known = [];
        $key = $table . '.' . $column;
        if (array_key_exists($key, $known)) {
            return $known[$key];
        }
        if (!($GameMonetizeConnect instanceof mysqli)) {
            return $known[$key] = false;
        }
        $safeTable = $GameMonetizeConnect->real_escape_string($table);
        $safeColumn = $GameMonetizeConnect->real_escape_string($column);
        $result = $GameMonetizeConnect->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
        return $known[$key] = $result instanceof mysqli_result && $result->num_rows > 0;
    }

    function gps_other_fixes_player_hub_rows(string $sql): array
    {
        global $GameMonetizeConnect;
        if (!($GameMonetizeConnect instanceof mysqli)) {
            return [];
        }
        try {
            $result = $GameMonetizeConnect->query($sql);
            if (!($result instanceof mysqli_result)) {
                return [];
            }
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
            return $rows;
        } catch (Throwable $exception) {
            return [];
        }
    }

    function gps_other_fixes_player_hub_user_id(): int
    {
        global $userData;
        return function_exists('is_logged') && is_logged() ? max(0, (int)($userData['id'] ?? 0)) : 0;
    }

    function gps_other_fixes_player_hub_google_user(int $userId): bool
    {
        if ($userId < 1 || !defined('ACCOUNTS') || !gps_other_fixes_player_hub_column_exists(ACCOUNTS, 'google_sub')) {
            return false;
        }
        $rows = gps_other_fixes_player_hub_rows(
            'SELECT google_sub FROM ' . ACCOUNTS . ' WHERE id=' . $userId . " AND google_sub IS NOT NULL AND google_sub<>'' LIMIT 1"
        );
        return trim((string)($rows[0]['google_sub'] ?? '')) !== '';
    }

    function gps_other_fixes_player_hub_is_public_route(): bool
    {
		if (defined('GPS_OTHER_FIXES_RENDER_DEFERRED')) {
			return empty($_SESSION['admin_login']);
		}
        $path = strtolower((string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));
        if ($path === '/login' || str_starts_with($path, '/admin') || str_starts_with($path, '/assets/requests/')) {
            return false;
        }
        return empty($_SESSION['admin_login']);
    }

    function gps_other_fixes_player_hub_periods(): array
    {
        return [
            'today' => ['Today', 'played_on=UTC_DATE()', 'event_on=UTC_DATE()'],
            'week' => ['Week', 'played_on>=DATE_SUB(UTC_DATE(),INTERVAL WEEKDAY(UTC_DATE()) DAY)', 'event_on>=DATE_SUB(UTC_DATE(),INTERVAL WEEKDAY(UTC_DATE()) DAY)'],
            'month' => ['Month', "played_on>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01')", "event_on>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01')"],
            'year' => ['Year', 'played_on>=MAKEDATE(YEAR(UTC_DATE()),1)', 'event_on>=MAKEDATE(YEAR(UTC_DATE()),1)'],
            'all' => ['Top', '1=1', '1=1'],
        ];
    }

    function gps_other_fixes_player_hub_snapshot_build(int $userId): array
    {
		global $config;
        $metrics = ['plays', 'likes', 'favorites', 'shares'];
        $periods = gps_other_fixes_player_hub_periods();
		$isCrazy = strtolower(trim((string)($config['site_theme'] ?? ''))) === 'crazygames-pro';
        $snapshot = [
            'today_unique' => 0, 'week_unique' => 0, 'month_unique' => 0, 'year_unique' => 0,
            'unique_games' => 0, 'total_points' => 0, 'achievements' => [], 'leaderboards' => [],
            'community' => ['likes' => 0, 'dislikes' => 0, 'votes' => 0, 'rating' => 0.0, 'active_players' => 0],
        ];
        foreach ($metrics as $metric) {
            $snapshot['leaderboards'][$metric] = [];
        }
        if (!$isCrazy && defined('GAMES')) {
            $ratings = gps_other_fixes_player_hub_rows(
                'SELECT COALESCE(SUM(like_count),0) likes,COALESCE(SUM(dislike_count),0) dislikes FROM ' . GAMES . ' WHERE published=1'
            );
            $likes = max(0, (int)($ratings[0]['likes'] ?? 0));
            $dislikes = max(0, (int)($ratings[0]['dislikes'] ?? 0));
            $votes = $likes + $dislikes;
            $snapshot['community'] = [
                'likes' => $likes, 'dislikes' => $dislikes, 'votes' => $votes,
                'rating' => $votes > 0 ? round(($likes / $votes) * 5, 1) : 0.0, 'active_players' => 0,
            ];
        }
        $hasActivity = gps_other_fixes_player_hub_table_exists('gm_crazy_pro_activity');
        $hasEvents = gps_other_fixes_player_hub_table_exists('gm_pro_player_events');
        if (!$hasActivity) {
            return $snapshot;
        }
        $active = gps_other_fixes_player_hub_rows('SELECT COUNT(DISTINCT user_id) active_players FROM gm_crazy_pro_activity');
        $snapshot['community']['active_players'] = max(0, (int)($active[0]['active_players'] ?? 0));
        if ($userId > 0) {
            $personal = gps_other_fixes_player_hub_rows(
                'SELECT COUNT(DISTINCT CASE WHEN played_on=UTC_DATE() THEN game_id END) today_unique,'
                . 'COUNT(DISTINCT CASE WHEN played_on>=DATE_SUB(UTC_DATE(),INTERVAL WEEKDAY(UTC_DATE()) DAY) THEN game_id END) week_unique,'
                . "COUNT(DISTINCT CASE WHEN played_on>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01') THEN game_id END) month_unique,"
                . 'COUNT(DISTINCT CASE WHEN played_on>=MAKEDATE(YEAR(UTC_DATE()),1) THEN game_id END) year_unique,'
                . 'COUNT(DISTINCT game_id) unique_games,COALESCE(SUM(points),0) total_points FROM gm_crazy_pro_activity WHERE user_id=' . $userId
            );
            foreach (['today_unique', 'week_unique', 'month_unique', 'year_unique', 'unique_games', 'total_points'] as $metric) {
                $snapshot[$metric] = (int)($personal[0][$metric] ?? 0);
            }
            if (gps_other_fixes_player_hub_table_exists('gm_crazy_pro_profiles')) {
                $profile = gps_other_fixes_player_hub_rows('SELECT total_points,unique_games FROM gm_crazy_pro_profiles WHERE user_id=' . $userId . ' LIMIT 1');
                $snapshot['unique_games'] = max($snapshot['unique_games'], (int)($profile[0]['unique_games'] ?? 0));
                $snapshot['total_points'] = max($snapshot['total_points'], (int)($profile[0]['total_points'] ?? 0));
            }
            if (gps_other_fixes_player_hub_table_exists('gm_crazy_pro_achievements')) {
                $snapshot['achievements'] = array_column(
                    gps_other_fixes_player_hub_rows('SELECT achievement_key FROM gm_crazy_pro_achievements WHERE user_id=' . $userId),
                    'achievement_key'
                );
            }
        }
		if ($isCrazy) {
			return $snapshot;
		}
        if (!defined('ACCOUNTS') || !defined('USERS')) {
            return $snapshot;
        }
        $googlePicture = gps_other_fixes_player_hub_column_exists(ACCOUNTS, 'google_picture') ? 'ac.google_picture' : "''";
        $customPicture = gps_other_fixes_player_hub_column_exists(ACCOUNTS, 'pro_profile_picture') ? 'ac.pro_profile_picture' : "''";
        $pictureSelect = 'COALESCE(NULLIF(' . $customPicture . ",'')," . $googlePicture . ')';
        $identity = "COALESCE(NULLIF(ac.name,''),NULLIF(ac.username,''),CONCAT('Player ',src.user_id)) player_name,ac.avatar_id,COALESCE(u.gender,1) gender," . $pictureSelect . ' google_picture';
        foreach ($periods as $period => $periodConfig) {
            $playCondition = $periodConfig[1];
            $snapshot['leaderboards']['plays'][$period] = gps_other_fixes_player_hub_rows(
                'SELECT src.user_id,' . $identity . ',src.score FROM (SELECT user_id,SUM(plays_count) score FROM gm_crazy_pro_activity WHERE '
                . $playCondition . ' GROUP BY user_id) src LEFT JOIN ' . ACCOUNTS . ' ac ON ac.id=src.user_id LEFT JOIN ' . USERS
                . ' u ON u.user_id=src.user_id ORDER BY src.score DESC,src.user_id ASC LIMIT 25'
            );
            foreach (['likes' => 'like', 'favorites' => 'favorite', 'shares' => 'share'] as $metric => $eventType) {
                $rows = [];
                if ($hasEvents) {
                    $eventCondition = $periodConfig[2];
                    $rows = gps_other_fixes_player_hub_rows(
                        'SELECT src.user_id,' . $identity . ',src.score FROM (SELECT user_id,SUM(event_count) score FROM gm_pro_player_events WHERE '
                        . $eventCondition . " AND event_type='" . $eventType . "' GROUP BY user_id) src LEFT JOIN " . ACCOUNTS
                        . ' ac ON ac.id=src.user_id LEFT JOIN ' . USERS . ' u ON u.user_id=src.user_id ORDER BY src.score DESC,src.user_id ASC LIMIT 25'
                    );
                }
                $snapshot['leaderboards'][$metric][$period] = $rows;
            }
        }
        return $snapshot;
    }

    function gps_other_fixes_player_hub_snapshot(int $userId): array
    {
        static $requestCache = [];
        if (isset($requestCache[$userId])) {
            return $requestCache[$userId];
        }
        return $requestCache[$userId] = gps_other_fixes_player_hub_snapshot_build($userId);
    }

    function gps_other_fixes_player_hub_site_url(): string
    {
        $configured = '';
        if (function_exists('siteUrl')) {
            try {
                $configured = trim((string)siteUrl());
            } catch (Throwable $exception) {
                $configured = '';
            }
        }
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
        if ($host === '' || preg_match('~^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$~', $host) !== 1) {
            return '';
        }
        $secure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        return ($secure ? 'https://' : 'http://') . $host;
    }

    function gps_other_fixes_player_hub_google_picture(string $picture): string
    {
        $picture = trim($picture);
        if (preg_match('~^data-photo/profiles/player-[1-9][0-9]*\.webp$~', $picture) === 1) {
            $path = defined('ABSPATH') ? rtrim(ABSPATH, '/\\') . '/' . $picture : '';
            $version = $path !== '' && is_file($path) ? '?v=' . (int)filemtime($path) : '';
            $base = gps_other_fixes_player_hub_site_url();
            return $base !== '' ? $base . '/' . $picture . $version : '';
        }
        if ($picture === '' || filter_var($picture, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        $parts = parse_url($picture);
        $host = strtolower((string)($parts['host'] ?? ''));
        return ($parts['scheme'] ?? '') === 'https' && ($host === 'googleusercontent.com' || str_ends_with($host, '.googleusercontent.com'))
            ? $picture
            : '';
    }

    function gps_other_fixes_player_hub_player_rows(array $rows, string $metric, int $userId, int $limit = 10): string
    {
        if ($userId < 1) {
            return '<li class="gps-of-empty">Sign in to view your private position.</li>';
        }

        $output = '';
        foreach (array_slice($rows, 0, max(1, $limit)) as $index => $player) {
            if ((int)($player['user_id'] ?? 0) !== $userId) {
                continue;
            }
            $avatar = gps_other_fixes_player_hub_google_picture((string)($player['google_picture'] ?? ''));
            if ($avatar === '') {
                $avatar = function_exists('getAvatar') ? getAvatar((int)($player['avatar_id'] ?? 0), (int)($player['gender'] ?? 1), 'small') : '';
            }
            $output .= '<li><em>' . ($index + 1) . '</em>'
                . ($avatar !== '' ? '<img src="' . gps_other_fixes_player_hub_escape($avatar) . '" alt="" width="28" height="28" loading="lazy">' : '<i class="fa fa-user-circle"></i>')
                . '<span>' . gps_other_fixes_player_hub_escape((string)($player['player_name'] ?? 'Player')) . '</span><b>'
                . number_format((int)($player['score'] ?? 0)) . ' <small>' . gps_other_fixes_player_hub_escape($metric) . '</small></b></li>';
        }
        return $output !== '' ? $output : '<li class="gps-of-empty">Your activity is not ranked yet.</li>';
    }

    function gps_other_fixes_player_hub_markup(string $theme): string
    {
        // Request-local reuse only: never share personalized HTML between visitors.
        static $rendered = [];
        if (isset($rendered[$theme])) {
            return $rendered[$theme];
        }
        global $userData;
        $siteConfig = is_array($GLOBALS['config'] ?? null) ? $GLOBALS['config'] : [];
        $userId = gps_other_fixes_player_hub_user_id();
        $isGoogleUser = gps_other_fixes_player_hub_google_user($userId);
        $snapshot = gps_other_fixes_player_hub_snapshot($userId);
        // Every licensed PRO template exposes the same complete engagement
        // feature set; only its colors and placement remain theme-specific.
        $isCrazy = in_array($theme, ['crazygames-pro', 'y8-pro', 'kizi-pro', 'poki-pro'], true);
        $goalData = $isCrazy ? [
            ['all', 'Different games', 'Play 3 different games', 'unique_games', 3, 'fa-gift', 100],
            ['week', 'This week', 'Play 3 games this week', 'week_unique', 3, 'fa-trophy', 150],
            ['points', 'Player score', 'Score 5000 points', 'total_points', 5000, 'fa-star', 120],
            ['today', 'Today', 'Play 1 game today', 'today_unique', 1, 'fa-play', 50],
            ['month', 'This month', 'Play 10 games this month', 'month_unique', 10, 'fa-calendar', 200],
            ['year', 'This year', 'Play 25 games this year', 'year_unique', 25, 'fa-flag-checkered', 300],
        ] : [
            ['today', 'Today', 'Play 1 game today', 'today_unique', 1, 'fa-sun-o', 50],
            ['week', 'Week', 'Play 3 games this week', 'week_unique', 3, 'fa-calendar-check-o', 100],
            ['month', 'Month', 'Play 10 games this month', 'month_unique', 10, 'fa-calendar', 200],
            ['year', 'Year', 'Play 25 games this year', 'year_unique', 25, 'fa-star', 300],
            ['all', 'All Time', 'Play 50 different games', 'unique_games', 50, 'fa-trophy', 500],
        ];
        $goals = '';
        foreach ($goalData as $goalIndex => [$period, $short, $label, $metric, $goal, $icon, $reward]) {
            $value = (int)($snapshot[$metric] ?? 0);
            $percent = min(100, (int)round(($value / max(1, $goal)) * 100));
            $goals .= '<li' . ($isCrazy && $goalIndex >= 3 ? ' class="gps-of-challenge-extra"' : '') . ' data-of-goal="' . $period . '" data-value="' . $value . '" data-goal="' . $goal . '"><i class="fa ' . $icon . '"></i><span><b>'
                . gps_other_fixes_player_hub_escape($label) . '</b><small><strong>' . gps_other_fixes_player_hub_escape($short) . '</strong> <em data-of-value>'
                . number_format(min($value, $goal)) . '</em>/' . number_format($goal) . '</small><u style="--progress:' . $percent . '%"></u></span>'
                . ($isCrazy ? '<mark>XP ' . $reward . '</mark>' : '') . '</li>';
        }
        $achievementGoals = $isCrazy ? [
            ['first_game','fa-flag-checkered','unique_games',1,'First Steps','Play 1 different game','🎮'],
            ['three_games','fa-rocket','unique_games',3,'Rising Player','Play 3 different games','🚀'],
            ['five_games','fa-compass','unique_games',5,'Game Scout','Play 5 different games','🧭'],
            ['ten_games','fa-map','unique_games',10,'Arcade Adventurer','Play 10 different games','🗺️'],
            ['fifteen_games','fa-gamepad','unique_games',15,'Game Collector','Play 15 different games','🎲'],
            ['twenty_five_games','fa-star','unique_games',25,'Badge Hunter','Play 25 different games','⭐'],
            ['forty_games','fa-random','unique_games',40,'Genre Jumper','Play 40 different games','🔀'],
            ['fifty_games','fa-trophy','unique_games',50,'Half Century','Play 50 different games','🏆'],
            ['seventy_five_games','fa-certificate','unique_games',75,'Elite Explorer','Play 75 different games','🥇'],
            ['hundred_games','fa-globe','unique_games',100,'Century Club','Play 100 different games','🌍'],
            ['hundred_fifty_games', 'fa-space-shuttle', 'unique_games', 150, 'Arcade Veteran', 'Play 150 different games', '🛸'],
            ['two_fifty_games', 'fa-diamond', 'unique_games', 250, 'Game Legend', 'Play 250 different games', '💎'],
            ['xp_100', 'fa-bolt', 'total_points', 100, 'XP Spark', 'Earn 100 XP', '⚡'],
            ['xp_250', 'fa-sun-o', 'total_points', 250, 'XP Rookie', 'Earn 250 XP', '☀️'],
            ['xp_500', 'fa-fire', 'total_points', 500, 'Power Player', 'Earn 500 XP', '🔥'],
            ['xp_1000', 'fa-magic', 'total_points', 1000, 'XP Champion', 'Earn 1,000 XP', '✨'],
            ['xp_2500', 'fa-shield', 'total_points', 2500, 'Purple Guardian', 'Earn 2,500 XP', '🛡️'],
            ['xp_5000', 'fa-crosshairs', 'total_points', 5000, 'Score Master', 'Earn 5,000 XP', '🎯'],
            ['xp_7500', 'fa-paper-plane', 'total_points', 7500, 'Star Commander', 'Earn 7,500 XP', '🌠'],
            ['xp_10000', 'fa-heartbeat', 'total_points', 10000, '10K Hero', 'Earn 10,000 XP', '❤️'],
            ['xp_15000', 'fa-superpowers', 'total_points', 15000, 'Neon Ace', 'Earn 15,000 XP', '🌟'],
            ['xp_25000', 'fa-university', 'total_points', 25000, 'Super Player', 'Earn 25,000 XP', '🏛️'],
            ['xp_50000', 'fa-key', 'total_points', 50000, 'Arcade Royalty', 'Earn 50,000 XP', '👑'],
            ['xp_100000', 'fa-cubes', 'total_points', 100000, 'XP Legend', 'Earn 100,000 XP', '💠'],
        ] : [
            ['first_game', 'fa-shield', 'unique_games', 1, 'First Steps', 'Play 1 different game', '🎮'],
            ['five_games', 'fa-diamond', 'unique_games', 5, 'Game Scout', 'Play 5 different games', '🧭'],
            ['twenty_five_games', 'fa-star', 'unique_games', 25, 'Badge Hunter', 'Play 25 different games', '⭐'],
            ['hundred_games', 'fa-trophy', 'unique_games', 100, 'Century Club', 'Play 100 different games', '🏆'],
        ];
        $achievements = '';
        $unlocked = 0;
        foreach ($achievementGoals as $achievementIndex => [$key, $icon, $metric, $goal, $name, $condition, $symbol]) {
            $current = max(0, (int)($snapshot[$metric] ?? 0));
            $isUnlocked = in_array($key, (array)$snapshot['achievements'], true) || $current >= $goal;
            $unlocked += $isUnlocked ? 1 : 0;
            $tag = $isCrazy ? 'button type="button"' : 'span';
            $closeTag = $isCrazy ? 'button' : 'span';
            $achievements .= '<' . $tag . ' data-of-achievement="' . $key . '" data-goal="' . $goal . '" data-current="' . $current
                . '" data-name="' . gps_other_fixes_player_hub_escape($name) . '" data-condition="' . gps_other_fixes_player_hub_escape($condition)
                . '" data-symbol="' . gps_other_fixes_player_hub_escape($symbol) . '" class="' . ($isUnlocked ? 'is-unlocked' : '')
                . ($isCrazy && $achievementIndex >= 4 ? ' gps-of-achievement-extra' : '') . '" title="' . gps_other_fixes_player_hub_escape($name . ' — ' . $condition) . '" aria-label="'
                . gps_other_fixes_player_hub_escape($name . ': ' . $condition . ($isUnlocked ? ', unlocked' : ', locked')) . '"><i class="fa ' . $icon . '"></i></' . $closeTag . '>';
        }
        $metricLabels = ['plays' => 'Plays', 'likes' => 'Likes', 'favorites' => 'Favorites', 'shares' => 'Shares'];
        $periods = gps_other_fixes_player_hub_periods();
        $metricTabs = '';
        $periodTabs = '';
        $boards = '';
        $hasLeaderboard = false;
        foreach ($metricLabels as $metric => $label) {
            $metricTabs .= '<button type="button" data-of-metric="' . $metric . '"' . ($metric === 'plays' ? ' class="is-active"' : '') . '>' . $label . '</button>';
        }
        foreach ($periods as $period => $periodConfig) {
            if ($isCrazy && $period === 'all') {
                continue;
            }
            $periodTabs .= '<button type="button" data-of-period="' . $period . '"' . ($period === 'week' ? ' class="is-active"' : '') . '>' . gps_other_fixes_player_hub_escape($periodConfig[0]) . '</button>';
        }
        foreach ($metricLabels as $metric => $label) {
            foreach ($periods as $period => $periodConfig) {
                $rows = (array)($snapshot['leaderboards'][$metric][$period] ?? []);
                $hasLeaderboard = $hasLeaderboard || $rows !== [];
                $boards .= '<ol class="gps-of-leaderboard' . ($metric === 'plays' && $period === 'week' ? ' is-active' : '') . '" data-of-board="' . $metric . '-' . $period . '">'
                    . gps_other_fixes_player_hub_player_rows($rows, strtolower($label), $userId, $isCrazy ? 25 : 10) . '</ol>';
            }
        }
        $community = (array)($snapshot['community'] ?? []);
        $communityVotes = max(0, (int)($community['votes'] ?? 0));
        $activePlayers = max(0, (int)($community['active_players'] ?? 0));
        $communityRating = max(0.0, min(5.0, (float)($community['rating'] ?? 0.0)));
        $hasCommunity = $communityVotes > 0 || $activePlayers > 0;
        $communityStars = '';
        if ($communityVotes > 0) {
            for ($star = 1; $star <= 5; $star++) {
                $icon = $communityRating >= $star ? 'fa-star' : ($communityRating >= ($star - 0.5) ? 'fa-star-half-o' : 'fa-star-o');
                $communityStars .= '<i class="fa ' . $icon . '" aria-hidden="true"></i>';
            }
        }
        $communityAvatars = '';
        foreach (array_slice((array)($snapshot['leaderboards']['plays']['all'] ?? []), 0, 6) as $player) {
            $avatar = gps_other_fixes_player_hub_google_picture((string)($player['google_picture'] ?? ''));
            if ($avatar === '') {
                $avatar = function_exists('getAvatar') ? getAvatar((int)($player['avatar_id'] ?? 0), (int)($player['gender'] ?? 1), 'small') : '';
            }
            if ($avatar !== '') {
                $communityAvatars .= '<img src="' . gps_other_fixes_player_hub_escape($avatar) . '" alt="" width="30" height="30" loading="lazy">';
            }
        }
        $summary = [];
        if ($communityVotes > 0) {
            $summary[] = number_format($communityVotes) . ' game ' . ($communityVotes === 1 ? 'vote' : 'votes');
        }
        if ($activePlayers > 0) {
            $summary[] = number_format($activePlayers) . ' active ' . ($activePlayers === 1 ? 'player' : 'players');
        }
        $communityMarkup = '<section class="gps-of-community-box"' . ($hasCommunity ? '' : ' hidden') . '><h2><span><i class="fa fa-heart"></i> Community Love</span></h2>'
            . ($communityVotes > 0 ? '<div class="gps-of-rating-stars" aria-label="' . number_format($communityRating, 1) . ' out of 5 stars">' . $communityStars . '</div><p><strong>' . number_format($communityRating, 1) . ' / 5</strong></p>' : '')
            . ($summary !== [] ? '<p>' . gps_other_fixes_player_hub_escape(implode(' / ', $summary)) . '</p>' : '')
            . ($communityAvatars !== '' ? '<div class="gps-of-community-avatars">' . $communityAvatars . '</div>' : '') . '</section>';
        $siteUrl = gps_other_fixes_player_hub_site_url();
        $loginUrl = $siteUrl !== '' ? $siteUrl . '/login' : '/login';
        $loginPrompt = $userId === 0 ? '<a class="gps-of-sign-in" href="' . gps_other_fixes_player_hub_escape($loginUrl) . '">Sign in with Google to save progress</a>' : '';
        $chat = $isGoogleUser
            ? '<div class="gps-of-chat" data-of-chat><div class="gps-of-chat-messages" data-of-chat-messages aria-live="polite"></div><form data-of-chat-form><label>Player chat<input name="message" maxlength="280" autocomplete="off" placeholder="Write a friendly message..." required></label><button type="submit">Send</button></form></div>'
            : '<p class="gps-of-chat-prompt"><a href="' . gps_other_fixes_player_hub_escape($loginUrl) . '">Sign in with Google</a> to join player chat.</p>';
        $challengeTitle = ($theme === 'poki-pro' || $isCrazy) ? 'Daily Challenges' : 'Daily &amp; Long-Term Challenges';
        $challengeTimer = $isCrazy ? '<time data-of-daily-timer aria-label="Time remaining today">--:--:--</time>' : '';
        $challengeButton = '';
        $achievementPercent = min(100, (int)round(($unlocked / max(1, count($achievementGoals))) * 100));
        $achievementHeader = $isCrazy
            ? '<button type="button" data-of-view-achievements aria-expanded="false">View all</button>'
            : '<small data-of-achievement-count>' . $unlocked . ' / ' . count($achievementGoals) . '</small>';
        $achievementSummary = $isCrazy
            ? '<p><strong data-of-achievement-count>' . $unlocked . ' / ' . count($achievementGoals) . ' Unlocked</strong></p>'
            : '<p><span data-of-unique>' . number_format((int)$snapshot['unique_games']) . '</span> different games &middot; <span data-of-xp>' . number_format((int)$snapshot['total_points']) . '</span> XP</p>';
        $leaderboardHeader = $isCrazy
            ? '<h2><span>My Leaderboard</span><label><span class="screen-reader-text">Leaderboard period</span><select data-of-period-select><option value="today">Today</option><option value="week" selected>This Week</option><option value="month">This Month</option><option value="year">This Year</option></select></label></h2>'
            : '<h2>My Leaderboard <small>Private activity</small></h2>';
        $leaderboardControls = $isCrazy
            ? '<button type="button" class="gps-of-board-close" data-of-close-leaderboard aria-label="Close leaderboard">&times;</button>'
            : '<div class="gps-of-tabs gps-of-metric-tabs">' . $metricTabs . '</div>';
        $leaderboardFooter = $isCrazy
            ? '<button type="button" class="gps-of-view-leaderboard" data-of-view-leaderboard aria-haspopup="dialog">View My Position</button>'
            : '';
        $leaderboardBackdrop = $isCrazy ? '<button type="button" class="gps-of-board-backdrop" data-of-close-leaderboard aria-label="Close leaderboard"></button>' : '';
        $achievementGuide=$isCrazy
            ? '<p class="gps-of-achievement-tip"><i class="fa fa-hand-pointer-o"></i> Tap a badge to see how to earn it.</p><article class="gps-of-achievement-detail" data-of-achievement-detail hidden><span data-of-achievement-detail-badge><i class="fa fa-star"></i></span><div><b data-of-achievement-name>Achievement</b><small data-of-achievement-condition></small><u data-of-achievement-detail-progress style="--progress:0%"></u><em data-of-achievement-status></em></div><button type="button" data-of-share-achievement hidden><i class="fa fa-share-alt"></i> Share achievement</button><output data-of-achievement-share-status aria-live="polite"></output></article>'
            : '';
        $playerName=trim((string)($userData['name']??$userData['username']??'Player'))?:'Player';
        $siteName=trim((string)($siteConfig['site_name']??$siteConfig['site_title']??'Arcade Games'))?:'Arcade Games';
        return $rendered[$theme] = '<aside class="gps-of-player-hub gps-of-' . gps_other_fixes_player_hub_escape($theme) . '" data-of-logged="' . ($userId > 0 ? '1' : '0')
            . '" data-of-google="' . ($isGoogleUser ? '1' : '0') . '" data-of-player="' . gps_other_fixes_player_hub_escape($playerName) . '" data-of-site="' . gps_other_fixes_player_hub_escape($siteName) . '" data-of-personal="1" data-of-leaderboard="' . ($hasLeaderboard ? '1' : '0') . '" aria-label="Player progress">'
            . '<section class="gps-of-goals"><h2><span>' . $challengeTitle . '</span>' . $challengeTimer . '</h2><ul class="gps-of-challenges">' . $goals . '</ul>' . $challengeButton . $loginPrompt . '</section>'
            . '<section class="gps-of-achievement-box"><h2><span>Achievements</span>' . $achievementHeader . '</h2><div class="gps-of-achievements">' . $achievements . '</div>' . $achievementGuide . '<u class="gps-of-achievement-progress" style="--progress:' . $achievementPercent . '%"></u>' . $achievementSummary . '</section>'
            . '</aside>';
    }

    function gps_other_fixes_guest_challenge_runtime(): string
    {
        global $config;
        $theme = (string)($config['site_theme'] ?? '');
        if (!gps_other_fixes_player_hub_is_public_route()
            || !in_array($theme, ['crazygames-pro', 'y8-pro', 'kizi-pro', 'poki-pro'], true)) {
            return '';
        }
        $gameId = 0;
        if (($_GET['p'] ?? '') === 'play' && !empty($_GET['id']) && function_exists('getGame2')) {
            $game = getGame2((string)$_GET['id']);
            $gameId = (int)($game['game_id'] ?? 0);
        }
        $runtime = <<<'HTML'
<script id="gps-other-fixes-guest-challenges">(function(){
if(window.gpsGuestChallengesV1){return;}window.gpsGuestChallengesV1=true;
var gameId=__GAME_ID__,logged=__LOGGED__,endpoint="/assets/requests/crazygames-professional-event.php",storageKey="gps_pro_guest_plays_v1";
function dayKey(value){var d=new Date(value);return d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0");}
function readGuest(){if(logged){return [];}try{var parsed=JSON.parse(localStorage.getItem(storageKey)||"[]");return Array.isArray(parsed)?parsed.filter(function(row){return row&&Number(row.g)>0&&Number(row.t)>0;}).map(function(row){return{g:Number(row.g),t:Number(row.t),c:Math.max(1,Number(row.c)||1)};}).slice(-2000):[];}catch(e){return [];}}
function saveGuest(rows){try{localStorage.setItem(storageKey,JSON.stringify(rows.slice(-2000)));}catch(e){}}
function uniqueSince(rows,since){var games=new Set();rows.forEach(function(row){if(row.t>=since){games.add(row.g);}});return games.size;}
function guestValues(rows){var now=new Date(),today=new Date(now),week=new Date(now),month=new Date(now.getFullYear(),now.getMonth(),1),year=new Date(now.getFullYear(),0,1),all=new Set(),days=new Set();today.setHours(0,0,0,0);week.setHours(0,0,0,0);week.setDate(week.getDate()-((week.getDay()+6)%7));rows.forEach(function(row){all.add(row.g);days.add(dayKey(row.t)+":"+row.g);});return{all:all.size,week:uniqueSince(rows,week.getTime()),today:uniqueSince(rows,today.getTime()),month:uniqueSince(rows,month.getTime()),year:uniqueSince(rows,year.getTime()),points:days.size*10};}
function renderGuest(){if(logged){return true;}var hub=document.querySelector('.gps-of-player-hub[data-of-logged="0"]');if(!hub){return false;}var values=guestValues(readGuest());Object.keys(values).forEach(function(period){var item=hub.querySelector('[data-of-goal="'+period+'"]');if(!item){return;}var goal=Math.max(1,Number(item.dataset.goal)||1),value=Math.max(0,values[period]||0),label=item.querySelector("[data-of-value]"),bar=item.querySelector("u");item.dataset.value=String(value);if(label){label.textContent=String(Math.min(value,goal));}if(bar){bar.style.setProperty("--progress",Math.min(100,Math.round(value/goal*100))+"%");}});hub.dataset.ofGuestProgress="1";return true;}
function recordGuest(){var rows=readGuest(),now=Date.now(),today=dayKey(now),existing=rows.find(function(row){return row.g===gameId&&dayKey(row.t)===today;});if(existing){existing.c+=1;existing.t=now;}else{rows.push({g:gameId,t:now,c:1});}saveGuest(rows);renderGuest();document.dispatchEvent(new CustomEvent("gps:guest-progress",{detail:{gameId:gameId}}));}
function send(type){if(gameId<1){return;}if(!logged){if(type==="play"){recordGuest();}return;}var data=new FormData();data.append("event_type",type);data.append("game_id",String(gameId));fetch(endpoint,{method:"POST",credentials:"same-origin",body:data,keepalive:true}).catch(function(){});}
if(gameId>0){var played=false,selector=".play-now-button,.gamePlay-button,.gamePlay-icon,#gamePlay-content";document.addEventListener("click",function(event){var target=event.target&&event.target.closest?event.target.closest(selector):null;if(target&&!played){played=true;send("play");}var like=event.target&&event.target.closest?event.target.closest(".vote-btn[data-type=like]"):null;if(like){setTimeout(function(){send("like");},300);}var share=event.target&&event.target.closest?event.target.closest("[data-share],.share-button"):null,link=event.target&&event.target.closest?event.target.closest("a"):null;if(share||(link&&/(facebook\.com\/sharer|twitter\.com\/intent|x\.com\/intent|wa\.me|whatsapp)/i.test(link.href||""))){send("share");}},true);document.addEventListener("gps:player-action",function(event){if(event.detail&&Number(event.detail.gameId)===gameId){send(String(event.detail.action||""));}});}
if(!logged){function startGuest(){if(renderGuest()){return;}var observer=new MutationObserver(function(){if(renderGuest()){observer.disconnect();}});observer.observe(document.documentElement,{childList:true,subtree:true});setTimeout(function(){observer.disconnect();renderGuest();},10000);}window.addEventListener("storage",function(event){if(event.key===storageKey){renderGuest();}});if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",startGuest,{once:true});}else{startGuest();}}
})();</script>
HTML;
        return str_replace(
            ['__GAME_ID__', '__LOGGED__'],
            [(string)$gameId, gps_other_fixes_player_hub_user_id() > 0 ? 'true' : 'false'],
            $runtime
        );
    }

    function gps_other_fixes_player_hub_runtime(): string
    {
        global $config;
        if (!gps_other_fixes_player_hub_is_public_route()) {
            return '';
        }
        $theme = (string)($config['site_theme'] ?? '');
        if (!in_array($theme, ['crazygames-pro', 'y8-pro', 'kizi-pro', 'poki-pro'], true)) {
            return '';
        }
        $tracker = gps_other_fixes_guest_challenge_runtime();
        if (($_GET['p'] ?? 'home') !== 'home' && !defined('GPS_OTHER_FIXES_RENDER_DEFERRED')) {
            return $tracker;
        }
        // Visible panels belong to the initial response, not the window.load/idle queue.
        $markup = gps_other_fixes_player_hub_markup($theme);
        if ($markup === '') {
            return $tracker;
        }
        $json = json_encode($markup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $pokiRelocate = $theme === 'poki-pro'
            ? '<script>(function(){var root=document.querySelector(".gamemonetize-page-tree.gps-of-poki-page-hub-layout"),proxy=null;if(root&&!document.querySelector(".gps-sp-poki-main")){proxy=document.createElement("div");proxy.className="gps-sp-poki-main gps-of-poki-deferred-proxy";proxy.hidden=true;document.body.appendChild(proxy);}function move(){var hub=document.querySelector(".gps-of-poki-pro"),main=document.querySelector(".gamemonetize-page-tree.gps-of-poki-page-hub-layout,.gps-sp-poki-main");if(!hub||!main){return;}var first=main.querySelector(".gps-sp-poki-band");if(first){first.insertAdjacentElement("beforebegin",hub);}else{main.prepend(hub);}main.classList.add("gps-of-poki-hub-layout");document.documentElement.classList.add("gps-of-poki-player-hub");if(proxy)proxy.remove();}function queue(){setTimeout(move,0);}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",queue,{once:true});}else{queue();}})();</script>'
            : '';
        $challengeRuntime = '<script>(function(){function updateTimer(){var timer=document.querySelector(".gps-of-player-hub [data-of-daily-timer]");if(!timer){return;}var now=new Date(),end=new Date(now);end.setHours(24,0,0,0);var seconds=Math.max(0,Math.floor((end-now)/1000)),hours=Math.floor(seconds/3600),minutes=Math.floor((seconds%3600)/60);timer.textContent=String(hours).padStart(2,"0")+":"+String(minutes).padStart(2,"0")+":"+String(seconds%60).padStart(2,"0");}function setLeaderboard(hub,open){if(!hub){return;}var card=hub.querySelector(".gps-of-board-box"),backdrop=hub.querySelector(".gps-of-board-backdrop"),trigger=hub.querySelector("[data-of-view-leaderboard]");if(!card){return;}card.classList.toggle("is-full",open);backdrop&&backdrop.classList.toggle("is-open",open);document.documentElement.classList.toggle("gps-of-leaderboard-open",open);if(open){card.setAttribute("role","dialog");card.setAttribute("aria-modal","true");card.querySelector("[data-of-close-leaderboard]")?.focus();}else{card.removeAttribute("role");card.removeAttribute("aria-modal");trigger&&trigger.focus();}}document.addEventListener("change",function(event){var select=event.target.closest&&event.target.closest("[data-of-period-select]");if(!select){return;}var hub=select.closest(".gps-of-player-hub"),period=hub&&hub.querySelector("[data-of-period=\""+select.value+"\"]");period&&period.click();});document.addEventListener("keydown",function(event){if(event.key==="Escape"){setLeaderboard(document.querySelector(".gps-of-player-hub"),false);}});document.addEventListener("click",function(event){var openBoard=event.target.closest&&event.target.closest("[data-of-view-leaderboard]");if(openBoard){setLeaderboard(openBoard.closest(".gps-of-player-hub"),true);return;}var closeBoard=event.target.closest&&event.target.closest("[data-of-close-leaderboard]");if(closeBoard){setLeaderboard(closeBoard.closest(".gps-of-player-hub"),false);return;}var achievementButton=event.target.closest&&event.target.closest("[data-of-view-achievements]");if(achievementButton){var achievementCard=achievementButton.closest(".gps-of-achievement-box"),achievementsExpanded=!achievementCard.classList.contains("is-expanded");achievementCard.classList.toggle("is-expanded",achievementsExpanded);achievementButton.setAttribute("aria-expanded",achievementsExpanded?"true":"false");achievementButton.textContent=achievementsExpanded?"Show less":"View all";return;}var button=event.target.closest&&event.target.closest("[data-of-view-challenges]");if(!button){return;}var card=button.closest(".gps-of-goals"),expanded=!card.classList.contains("is-expanded");card.classList.toggle("is-expanded",expanded);button.setAttribute("aria-expanded",expanded?"true":"false");button.textContent=expanded?"Show Less":"View All Challenges";});function start(){setTimeout(updateTimer,0);setInterval(updateTimer,1000);}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",start,{once:true});}else{start();}})();</script>';
        $achievementRuntime = function_exists('gps_other_fixes_achievement_share_runtime')
            ? gps_other_fixes_achievement_share_runtime()
            : '';
        return $tracker . $pokiRelocate . $challengeRuntime . $achievementRuntime . <<<'HTML'
<style id="gps-other-fixes-player-hub">
.gps-cp-widget[data-cp-source="challenges"],.gps-cp-widget[data-cp-source="achievements"],.gps-cp-widget[data-cp-source="leaderboard"]{display:none!important}.gps-of-player-hub{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;box-sizing:border-box;width:100%;margin:18px 0;padding:14px;border:1px solid rgba(110,93,220,.24);border-radius:16px;background:#111735;color:#eef2ff;font:500 13px/1.35 Arial,sans-serif;box-shadow:0 10px 28px rgba(14,20,54,.15)}.gps-of-player-hub section{min-width:0;padding:14px;border:1px solid rgba(159,137,255,.2);border-radius:12px;background:rgba(23,29,66,.92)}.gps-of-player-hub section[hidden]{display:none!important}.gps-of-player-hub h2{display:flex;justify-content:space-between;gap:8px;margin:0 0 12px;color:#fff;font-size:15px}.gps-of-player-hub h2 small{color:#bac4ea;font-size:11px}.gps-of-challenges,.gps-of-leaderboard{display:grid;gap:8px;margin:0;padding:0;list-style:none}.gps-of-challenges li{display:flex;gap:9px;align-items:center}.gps-of-challenges li>i{display:grid;width:30px;height:30px;place-items:center;border-radius:9px;background:#7139d8;color:#fff}.gps-of-challenges li span{display:grid;flex:1;gap:2px}.gps-of-challenges b{font-size:11px}.gps-of-challenges small{color:#aeb9dc;font-size:10px}.gps-of-challenges em{color:#fff;font-style:normal}.gps-of-challenges u{position:relative;height:4px;overflow:hidden;border-radius:5px;background:#2c345f;text-decoration:none}.gps-of-challenges u:after{position:absolute;inset:0 auto 0 0;width:var(--progress);content:"";background:linear-gradient(90deg,#8645ef,#ef5ac4)}.gps-of-achievements{display:flex;gap:10px}.gps-of-achievements span{display:grid;width:42px;height:42px;place-items:center;border-radius:12px;background:#30385f;color:#737b9f;font-size:18px}.gps-of-achievements .is-unlocked{background:linear-gradient(145deg,#7840e8,#aa5bf0);color:#fff}.gps-of-tabs{display:flex;gap:4px;overflow-x:auto;margin:-4px 0 9px}.gps-of-tabs button{border:0;border-radius:7px;padding:5px 7px;background:#2b335d;color:#bdc6e5;font:700 10px Arial;white-space:nowrap;cursor:pointer}.gps-of-tabs button.is-active{background:#7a3fea;color:#fff}.gps-of-period-tabs{padding-top:1px;border-top:1px solid rgba(159,137,255,.14)}.gps-of-leaderboard{display:none}.gps-of-leaderboard.is-active{display:grid}.gps-of-leaderboard li{display:grid;grid-template-columns:20px 28px minmax(0,1fr) auto;gap:7px;align-items:center}.gps-of-leaderboard em{color:#f7ca47;font-style:normal;font-weight:800;text-align:center}.gps-of-leaderboard img,.gps-of-leaderboard>li>i{width:28px;height:28px;border-radius:50%}.gps-of-leaderboard>li>i{display:grid;place-items:center;color:#a99ad8;font-size:24px}.gps-of-leaderboard span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.gps-of-leaderboard b{font-size:11px}.gps-of-leaderboard b small{color:#929dc7;font-size:9px}.gps-of-empty{display:block!important;color:#aeb9dc}.gps-of-chat{margin-top:12px;padding-top:10px;border-top:1px solid rgba(159,137,255,.2)}.gps-of-chat-messages{display:grid;gap:6px;max-height:160px;overflow:auto;margin-bottom:8px}.gps-of-chat-message{display:grid;grid-template-columns:auto 1fr;gap:2px 7px;padding:7px;border-radius:8px;background:rgba(255,255,255,.05)}.gps-of-chat-message b{font-size:10px}.gps-of-chat-message time{color:#94a0ca;font-size:9px}.gps-of-chat-message p{grid-column:1/-1;margin:0;color:inherit;font-size:11px;overflow-wrap:anywhere}.gps-of-chat form{display:flex;gap:6px}.gps-of-chat label{display:flex;flex:1;align-items:center;font-size:0}.gps-of-chat input{box-sizing:border-box;width:100%;border:1px solid #3d477a;border-radius:8px;padding:8px;background:#0f1532;color:#fff}.gps-of-chat button{border:0;border-radius:8px;padding:8px 11px;background:#7a3fea;color:#fff;font-weight:800}.gps-of-chat-prompt a{color:inherit;font-weight:800}.gps-of-sign-in{display:block;margin-top:12px;border-radius:8px;padding:9px;background:#793ee8;color:#fff!important;text-align:center;text-decoration:none;font-weight:800}.gps-of-community-box h2 span{display:flex;gap:7px;align-items:center}.gps-of-rating-stars{display:flex;gap:4px;color:#ffc928;font-size:20px}.gps-of-community-box p strong{font-size:17px}.gps-of-community-avatars{display:flex;margin-top:13px;padding-left:5px}.gps-of-community-avatars img{width:30px;height:30px;margin-left:-5px;border:2px solid #1b214a;border-radius:50%;object-fit:cover}.gps-of-crazygames-pro{grid-template-columns:1fr;margin:0 0 14px}.gps-of-y8-pro{border-color:#eceef2;background:#fff;color:#24262b}.gps-of-y8-pro section{border-color:#eceef2;background:#fafafa}.gps-of-y8-pro h2,.gps-of-poki-pro h2{color:#1d1f23}.gps-of-y8-pro .gps-of-tabs button{background:#eee;color:#555}.gps-of-y8-pro .gps-of-tabs button.is-active{background:#ef3838;color:#fff}.gps-of-kizi-pro{border-color:#5dd8ff;background:linear-gradient(180deg,#078eea,#0366c8)}.gps-of-kizi-pro section{border-color:rgba(255,255,255,.38);background:rgba(0,63,154,.55)}.gps-of-poki-pro{border-color:#fff;background:rgba(255,255,255,.94);color:#143555}.gps-of-poki-pro section{border-color:#d5eef0;background:#f8ffff}.gps-of-poki-pro .gps-of-tabs button{background:#e5f7fa;color:#315c70}.gps-of-poki-pro .gps-of-tabs button.is-active{background:#079cf4;color:#fff}.gps-of-y8-pro .gps-of-chat input,.gps-of-poki-pro .gps-of-chat input{background:#fff;color:#222;border-color:#ddd}@media(max-width:1150px){.gps-of-player-hub{grid-template-columns:1fr 1fr}}@media(max-width:620px){.gps-of-player-hub{grid-template-columns:1fr;margin:14px 0;padding:10px}}
.gps-sp-poki-main.gps-of-poki-hub-layout{grid-template-columns:minmax(0,1fr) 248px;align-items:start;column-gap:13px}.gps-sp-poki-main.gps-of-poki-hub-layout>:not(.gps-of-poki-pro){grid-column:1}.gps-sp-poki-main.gps-of-poki-hub-layout>.gps-of-poki-pro{grid-column:2;grid-row:1/span 999;position:sticky;top:12px}.gps-of-poki-pro{display:flex;flex-direction:column;gap:9px;width:248px;margin:0;padding:0;border:0;border-radius:0;background:transparent;color:#183c5c;box-shadow:none;font-family:Arial,sans-serif}.gps-of-poki-pro section{padding:11px;border:1px solid rgba(48,171,191,.18);border-radius:13px;background:#fff;box-shadow:0 5px 13px rgba(25,126,140,.18)}.gps-of-poki-pro .gps-of-goals{order:1}.gps-of-poki-pro .gps-of-community-box{order:2}.gps-of-poki-pro .gps-of-achievement-box{order:3}.gps-of-poki-pro .gps-of-board-box{order:4}.gps-of-poki-pro h2{margin-bottom:9px;color:#078fe8;font-size:13px}.gps-of-poki-pro h2 small{color:#527288;font-size:9px}.gps-of-poki-pro .gps-of-challenges{gap:6px}.gps-of-poki-pro .gps-of-challenges li{gap:8px;padding:7px;border-radius:10px;background:#f3f9fb}.gps-of-poki-pro .gps-of-challenges li>i{width:29px;height:29px;border-radius:8px;background:#eef8ff;color:#0b98ef;font-size:15px}.gps-of-poki-pro .gps-of-challenges li:nth-child(2)>i{color:#eca800}.gps-of-poki-pro .gps-of-challenges li:nth-child(3)>i,.gps-of-poki-pro .gps-of-challenges li:nth-child(4)>i{color:#8c4ee5}.gps-of-poki-pro .gps-of-challenges li:nth-child(5)>i{color:#e8a500}.gps-of-poki-pro .gps-of-challenges b{color:#183c5c;font-size:10px}.gps-of-poki-pro .gps-of-challenges small{color:#567386;font-size:9px}.gps-of-poki-pro .gps-of-challenges em{color:#183c5c}.gps-of-poki-pro .gps-of-challenges u{height:4px;background:#e5eef3}.gps-of-poki-pro .gps-of-challenges u:after{background:#0b98ef}.gps-of-poki-pro .gps-of-sign-in{margin-top:9px;background:#079cf4;font-size:10px}.gps-of-poki-pro .gps-of-achievements{justify-content:space-between;gap:5px}.gps-of-poki-pro .gps-of-achievements span{width:42px;height:42px;border:2px solid #dbe9ee;border-radius:13px;background:#eef4f6;color:#a8b8bf;transform:rotate(45deg)}.gps-of-poki-pro .gps-of-achievements span i{transform:rotate(-45deg)}.gps-of-poki-pro .gps-of-achievements .is-unlocked:nth-child(1){border-color:#f1ae18;background:linear-gradient(145deg,#ffe777,#e4a408);color:#8a5800}.gps-of-poki-pro .gps-of-achievements .is-unlocked:nth-child(2){border-color:#8c58dc;background:linear-gradient(145deg,#d0a7ff,#8050d4);color:#fff}.gps-of-poki-pro .gps-of-achievements .is-unlocked:nth-child(3){border-color:#36aadd;background:linear-gradient(145deg,#a8edff,#35a6d8);color:#fff}.gps-of-poki-pro .gps-of-achievements .is-unlocked:nth-child(4){border-color:#42a54e;background:linear-gradient(145deg,#b8f47f,#3ca84c);color:#fff}.gps-of-achievement-progress{display:none}.gps-of-poki-pro .gps-of-achievement-progress{position:relative;display:block;height:5px;overflow:hidden;margin:14px 0 7px;border-radius:5px;background:#e0eaee;text-decoration:none}.gps-of-poki-pro .gps-of-achievement-progress:after{position:absolute;inset:0 auto 0 0;width:var(--progress);border-radius:inherit;background:#49bd57;content:""}.gps-of-poki-pro .gps-of-achievement-box p{margin:0;color:#567386;font-size:9px;text-align:center}.gps-of-poki-pro .gps-of-tabs{gap:3px;margin-bottom:7px}.gps-of-poki-pro .gps-of-tabs button{padding:4px 6px;border-radius:6px;background:#eef7fa;color:#45677b;font-size:8px}.gps-of-poki-pro .gps-of-tabs button.is-active{background:#079cf4;color:#fff}.gps-of-poki-pro .gps-of-leaderboard{gap:5px}.gps-of-poki-pro .gps-of-leaderboard li{grid-template-columns:16px 23px minmax(0,1fr) auto;gap:5px;font-size:9px}.gps-of-poki-pro .gps-of-leaderboard img,.gps-of-poki-pro .gps-of-leaderboard>li>i{width:23px;height:23px}.gps-of-poki-pro .gps-of-leaderboard b{font-size:9px}.gps-of-poki-pro .gps-of-chat{margin-top:8px;padding-top:8px}.gps-of-poki-pro .gps-of-chat-message{padding:5px}.gps-of-poki-pro .gps-of-chat input{padding:6px;font-size:9px}.gps-of-poki-pro .gps-of-chat button{padding:6px 8px;background:#079cf4;font-size:9px}.gps-of-poki-pro .gps-of-community-box p{margin:5px 0;color:#527288;font-size:9px}.gps-of-poki-pro .gps-of-community-box p strong{color:#183c5c;font-size:13px}.gps-of-poki-pro .gps-of-rating-stars{gap:2px;color:#ffc51b;font-size:17px}.gps-of-poki-pro .gps-of-community-avatars{margin-top:8px}.gps-of-poki-pro .gps-of-community-avatars img{width:25px;height:25px;border-color:#fff}.gps-of-poki-pro .gps-of-empty{color:#6d8797;font-size:9px}@media(min-width:1101px){html.gps-of-poki-player-hub .gps-sp-poki-shell{width:min(1360px,100%)}}@media(max-width:1100px){.gps-sp-poki-main.gps-of-poki-hub-layout{display:grid;grid-template-columns:1fr}.gps-sp-poki-main.gps-of-poki-hub-layout>:not(.gps-of-poki-pro),.gps-sp-poki-main.gps-of-poki-hub-layout>.gps-of-poki-pro{grid-column:1;grid-row:auto}.gps-sp-poki-main.gps-of-poki-hub-layout>.gps-of-poki-pro{position:static;display:grid;grid-template-columns:1fr 1fr;width:100%;margin-top:8px}.gps-of-poki-pro .gps-of-community-box{order:3}.gps-of-poki-pro .gps-of-achievement-box{order:2}.gps-of-poki-pro .gps-of-board-box{order:4}}@media(max-width:620px){.gps-sp-poki-main.gps-of-poki-hub-layout>.gps-of-poki-pro{display:flex;width:100%;padding:0}.gps-of-poki-pro .gps-of-community-box{order:2}.gps-of-poki-pro .gps-of-achievement-box{order:3}}
.gps-sp-poki-shell.gps-of-poki-hub-layout{grid-template-columns:112px minmax(0,1fr) 248px;width:min(1360px,100%);align-items:start;column-gap:13px}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro{grid-column:3;position:sticky;top:12px;align-self:start}@media(max-width:1100px){.gps-sp-poki-shell.gps-of-poki-hub-layout{grid-template-columns:102px minmax(0,1fr);width:min(1080px,100%)}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro{grid-column:2;position:static;display:grid;grid-template-columns:1fr 1fr;width:100%;margin-top:8px}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro .gps-of-community-box{order:3}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro .gps-of-achievement-box{order:2}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro .gps-of-board-box{order:4}}@media(max-width:720px){.gps-sp-poki-shell.gps-of-poki-hub-layout{display:block;width:100%}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro{display:flex;width:auto;margin:10px 8px 0}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro .gps-of-community-box{order:2}.gps-sp-poki-shell.gps-of-poki-hub-layout>.gps-of-poki-pro .gps-of-achievement-box{order:3}}
.gps-of-crazygames-pro .gps-of-goals{padding:12px 10px 10px;border-color:rgba(129,83,245,.2);border-radius:9px;background:linear-gradient(155deg,#17163a 0%,#151333 58%,#10152f 100%);box-shadow:0 8px 22px rgba(2,4,22,.38),inset 0 1px 0 rgba(255,255,255,.025)}.gps-of-crazygames-pro .gps-of-goals h2{align-items:center;margin:0 0 9px;padding:0 1px;color:#fff;font-size:11px;line-height:1.2}.gps-of-crazygames-pro .gps-of-goals h2 time{color:#fff;font-size:10px;font-weight:800;letter-spacing:.1px}.gps-of-crazygames-pro .gps-of-challenges{gap:7px}.gps-of-crazygames-pro .gps-of-challenges li{position:relative;min-height:48px;gap:8px;padding:7px 6px;border:1px solid rgba(126,80,220,.13);border-radius:6px;background:rgba(40,28,83,.52)}.gps-of-crazygames-pro .gps-of-challenges li>i{width:27px;height:27px;flex:0 0 27px;border-radius:7px;background:linear-gradient(145deg,#7b28ed,#5821bc);color:#ff922d;font-size:16px;text-shadow:0 2px 6px rgba(0,0,0,.35)}.gps-of-crazygames-pro .gps-of-challenges li:nth-child(2)>i{color:#ffc326}.gps-of-crazygames-pro .gps-of-challenges li:nth-child(3)>i{color:#d8a4ff}.gps-of-crazygames-pro .gps-of-challenges li span{padding-right:36px}.gps-of-crazygames-pro .gps-of-challenges b{overflow:hidden;color:#fff;font-size:9px;line-height:1.2;text-overflow:ellipsis;white-space:nowrap}.gps-of-crazygames-pro .gps-of-challenges small{display:flex;gap:4px;align-items:center;color:#c3c1dc;font-size:8px}.gps-of-crazygames-pro .gps-of-challenges small strong{color:#ffc52a;font-size:0}.gps-of-crazygames-pro .gps-of-challenges small strong:after{content:"Progress";font-size:8px}.gps-of-crazygames-pro .gps-of-challenges em{color:#fff}.gps-of-crazygames-pro .gps-of-challenges u{height:4px;background:#34335b}.gps-of-crazygames-pro .gps-of-challenges u:after{border-radius:inherit;background:linear-gradient(90deg,#ffbf25,#ff4fd2)}.gps-of-crazygames-pro .gps-of-challenges li:nth-child(2) u:after{background:#ffc51f}.gps-of-crazygames-pro .gps-of-challenges li:nth-child(3) u:after{background:#9f90ed}.gps-of-crazygames-pro .gps-of-challenges mark{position:absolute;top:22px;right:6px;border-radius:3px;padding:2px 3px;background:#432b80;color:#efe9ff;font-size:7px;font-weight:800;line-height:1}.gps-of-crazygames-pro .gps-of-challenge-extra{display:none}.gps-of-crazygames-pro .gps-of-goals.is-expanded .gps-of-challenge-extra{display:flex}.gps-of-crazygames-pro .gps-of-view-challenges{width:100%;margin-top:8px;border:0;border-radius:5px;padding:8px 7px;background:linear-gradient(90deg,#7830ef,#7423db);color:#fff;font:800 9px Arial,sans-serif;box-shadow:0 3px 9px rgba(78,25,190,.34);cursor:pointer}.gps-of-crazygames-pro .gps-of-view-challenges:hover,.gps-of-crazygames-pro .gps-of-view-challenges:focus-visible{background:linear-gradient(90deg,#8b42ff,#8535ee);outline:2px solid rgba(194,164,255,.65);outline-offset:1px}.gps-of-crazygames-pro .gps-of-sign-in{margin-top:7px;padding:7px;font-size:9px}
.gps-of-crazygames-pro .gps-of-achievement-box{padding:12px 10px 9px;border-color:rgba(129,83,245,.18);border-radius:9px;background:linear-gradient(155deg,#18173b,#10152f);box-shadow:0 8px 22px rgba(2,4,22,.34),inset 0 1px 0 rgba(255,255,255,.025)}.gps-of-crazygames-pro .gps-of-achievement-box h2{align-items:center;margin:0 0 12px;padding:0 1px;color:#fff;font-size:11px}.gps-of-crazygames-pro .gps-of-achievement-box h2 button{border:0;border-radius:5px;padding:5px 7px;background:rgba(46,38,91,.78);color:#fff;font:700 8px Arial,sans-serif;cursor:pointer}.gps-of-crazygames-pro .gps-of-achievement-box h2 button:hover,.gps-of-crazygames-pro .gps-of-achievement-box h2 button:focus-visible{background:#6032c5;outline:1px solid #a68af0}.gps-of-crazygames-pro .gps-of-achievements{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;justify-items:center}.gps-of-crazygames-pro .gps-of-achievements span{position:relative;width:35px;height:39px;border-radius:0;background:linear-gradient(145deg,#654184,#30264d);clip-path:polygon(50% 0,92% 23%,92% 76%,50% 100%,8% 76%,8% 23%);color:#8c7ca6;font-size:14px}.gps-of-crazygames-pro .gps-of-achievements span:before{position:absolute;inset:4px;clip-path:inherit;background:rgba(255,255,255,.12);content:""}.gps-of-crazygames-pro .gps-of-achievements span i{position:relative;z-index:1}.gps-of-crazygames-pro .gps-of-achievements .is-unlocked{color:#fff;text-shadow:0 1px 3px rgba(0,0,0,.4)}.gps-of-crazygames-pro .gps-of-achievements .is-unlocked:nth-child(4n+1){background:linear-gradient(145deg,#ffc649,#d98208)}.gps-of-crazygames-pro .gps-of-achievements .is-unlocked:nth-child(4n+2){background:linear-gradient(145deg,#bb7cff,#5e2bd3)}.gps-of-crazygames-pro .gps-of-achievements .is-unlocked:nth-child(4n+3){background:linear-gradient(145deg,#4ed9ff,#0874c8)}.gps-of-crazygames-pro .gps-of-achievements .is-unlocked:nth-child(4n){background:linear-gradient(145deg,#8fe94b,#399e18)}.gps-of-crazygames-pro .gps-of-achievement-extra{display:none}.gps-of-crazygames-pro .gps-of-achievement-box.is-expanded .gps-of-achievement-extra{display:grid}.gps-of-crazygames-pro .gps-of-achievement-progress{position:relative;display:block;height:7px;overflow:hidden;margin:14px 0 5px;border-radius:8px;background:#2e2c55;text-decoration:none}.gps-of-crazygames-pro .gps-of-achievement-progress:after{position:absolute;inset:0 auto 0 0;width:var(--progress);border-radius:inherit;background:linear-gradient(90deg,#35dd31,#56d536);box-shadow:0 0 8px rgba(69,218,51,.38);content:""}.gps-of-crazygames-pro .gps-of-achievement-box p{margin:0;color:#fff;font-size:8px;text-align:center}.gps-of-crazygames-pro .gps-of-achievement-box p strong{font-weight:700}
.gps-of-crazygames-pro .gps-of-board-box{position:relative;padding:12px 10px 10px;border-color:rgba(129,83,245,.18);border-radius:9px;background:linear-gradient(155deg,#18173b,#10152f);box-shadow:0 8px 22px rgba(2,4,22,.34),inset 0 1px 0 rgba(255,255,255,.025)}.gps-of-crazygames-pro .gps-of-board-box h2{align-items:center;margin:0 0 9px;color:#fff;font-size:11px}.gps-of-crazygames-pro .gps-of-board-box h2 label{display:block}.gps-of-crazygames-pro .gps-of-board-box h2 select{max-width:78px;border:0;border-radius:5px;padding:5px 17px 5px 6px;background:#211c49;color:#fff;font:700 8px Arial,sans-serif;cursor:pointer}.gps-of-crazygames-pro .gps-of-metric-tabs,.gps-of-crazygames-pro .gps-of-period-tabs,.gps-of-crazygames-pro .gps-of-chat,.gps-of-crazygames-pro .gps-of-chat-prompt{display:none}.gps-of-crazygames-pro .gps-of-leaderboard{gap:5px}.gps-of-crazygames-pro .gps-of-leaderboard li{grid-template-columns:19px 23px minmax(0,1fr) auto;gap:6px;min-height:25px;color:#fff;font-size:8px}.gps-of-crazygames-pro .gps-of-leaderboard li:nth-child(n+6){display:none}.gps-of-crazygames-pro .gps-of-leaderboard em{display:grid;width:15px;height:15px;place-items:center;border-radius:50%;background:#3a3b69;color:#d9dcff;font-size:8px}.gps-of-crazygames-pro .gps-of-leaderboard li:nth-child(1) em{background:#f5bd27;color:#452a00}.gps-of-crazygames-pro .gps-of-leaderboard li:nth-child(2) em{background:#aeb6d2;color:#242b4a}.gps-of-crazygames-pro .gps-of-leaderboard li:nth-child(3) em{background:#db782d;color:#fff}.gps-of-crazygames-pro .gps-of-leaderboard img,.gps-of-crazygames-pro .gps-of-leaderboard>li>i{width:23px;height:23px;border:2px solid #6456a2;border-radius:50%;object-fit:cover}.gps-of-crazygames-pro .gps-of-leaderboard>li>i{box-sizing:border-box;font-size:17px}.gps-of-crazygames-pro .gps-of-leaderboard span{font-weight:700}.gps-of-crazygames-pro .gps-of-leaderboard b{color:#fff;font-size:8px}.gps-of-crazygames-pro .gps-of-leaderboard b small{display:none}.gps-of-crazygames-pro .gps-of-view-leaderboard{width:100%;margin-top:9px;border:0;border-radius:5px;padding:8px 6px;background:linear-gradient(90deg,#7830ef,#7423db);color:#fff;font:800 9px Arial,sans-serif;box-shadow:0 3px 9px rgba(78,25,190,.34);cursor:pointer}.gps-of-crazygames-pro .gps-of-view-leaderboard:hover,.gps-of-crazygames-pro .gps-of-view-leaderboard:focus-visible{background:linear-gradient(90deg,#8b42ff,#8535ee);outline:2px solid rgba(194,164,255,.65);outline-offset:1px}.gps-of-board-close{display:none}.gps-of-board-backdrop{display:none}.gps-of-board-backdrop.is-open{position:fixed;z-index:10000;inset:0;display:block;width:100%;height:100%;border:0;background:rgba(4,5,20,.78);backdrop-filter:blur(5px);cursor:default}.gps-of-crazygames-pro .gps-of-board-box.is-full{position:fixed;z-index:10001;top:50%;left:50%;width:min(460px,calc(100vw - 28px));max-height:min(680px,calc(100vh - 28px));padding:20px 18px 16px;overflow:hidden;transform:translate(-50%,-50%);border-color:rgba(150,104,255,.48);border-radius:16px;box-shadow:0 28px 80px rgba(0,0,0,.62)}.gps-of-crazygames-pro .gps-of-board-box.is-full h2{margin-bottom:14px;font-size:17px}.gps-of-crazygames-pro .gps-of-board-box.is-full h2 select{max-width:120px;padding:7px 24px 7px 9px;font-size:11px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-board-close{position:absolute;z-index:2;top:2px;right:3px;display:grid;width:28px;height:28px;border:0;border-radius:50%;place-items:center;background:#31265d;color:#fff;font-size:19px;cursor:pointer}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard.is-active{gap:7px;max-height:510px;overflow:auto;padding-right:5px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard li{display:grid;grid-template-columns:27px 34px minmax(0,1fr) auto;min-height:38px;padding:5px 7px;border-radius:9px;background:rgba(48,37,91,.48);font-size:11px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard em{width:21px;height:21px;font-size:10px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard img,.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard>li>i{width:34px;height:34px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-leaderboard b{font-size:11px}.gps-of-crazygames-pro .gps-of-board-box.is-full .gps-of-view-leaderboard{display:none}html.gps-of-leaderboard-open{overflow:hidden}
.gps-of-y8-pro{--gps-of-accent:#ef3038;--gps-of-soft:#fff0f1}.gps-of-y8-pro h2{color:#202124}.gps-of-y8-pro .gps-of-challenges li>i{background:var(--gps-of-soft);color:var(--gps-of-accent)}.gps-of-y8-pro .gps-of-challenges u{background:#e8e8e8}.gps-of-y8-pro .gps-of-challenges u:after{background:var(--gps-of-accent)}.gps-of-y8-pro .gps-of-achievements .is-unlocked,.gps-of-y8-pro .gps-of-tabs button.is-active,.gps-of-y8-pro .gps-of-chat button,.gps-of-y8-pro .gps-of-sign-in{background:var(--gps-of-accent);color:#fff}.gps-of-y8-pro .gps-of-achievements span:hover,.gps-of-y8-pro .gps-of-challenges li>i:hover{background:var(--gps-of-accent);color:#fff;box-shadow:0 4px 12px rgba(239,48,56,.28);transform:translateY(-2px)}.gps-of-kizi-pro{--gps-of-accent:#11b6ff;--gps-of-soft:rgba(255,255,255,.14)}.gps-of-kizi-pro .gps-of-challenges li>i{background:var(--gps-of-soft);color:#fff;border:1px solid rgba(255,255,255,.28)}.gps-of-kizi-pro .gps-of-challenges u{background:rgba(0,35,110,.55)}.gps-of-kizi-pro .gps-of-challenges u:after{background:linear-gradient(90deg,#35d4ff,#f4dc34)}.gps-of-kizi-pro .gps-of-tabs button{background:rgba(0,45,130,.66);color:#dff8ff}.gps-of-kizi-pro .gps-of-tabs button.is-active,.gps-of-kizi-pro .gps-of-chat button,.gps-of-kizi-pro .gps-of-sign-in{background:var(--gps-of-accent);color:#003d78}.gps-of-kizi-pro .gps-of-achievements .is-unlocked{background:linear-gradient(145deg,#49d7ff,#0784e7);color:#fff}.gps-of-kizi-pro .gps-of-achievements span:hover,.gps-of-kizi-pro .gps-of-challenges li>i:hover{background:#26c7ff;color:#fff;box-shadow:0 0 0 2px rgba(255,255,255,.55),0 5px 14px rgba(0,42,120,.36);transform:translateY(-2px)}.gps-of-poki-pro{--gps-of-accent:#079cf4}.gps-of-poki-pro .gps-of-achievements span,.gps-of-poki-pro .gps-of-challenges li>i,.gps-of-y8-pro .gps-of-achievements span,.gps-of-y8-pro .gps-of-challenges li>i,.gps-of-kizi-pro .gps-of-achievements span,.gps-of-kizi-pro .gps-of-challenges li>i{transition:background-color .18s ease,color .18s ease,box-shadow .18s ease,transform .18s ease}.gps-of-poki-pro .gps-of-challenges li>i:hover{background:var(--gps-of-accent)!important;color:#fff!important;box-shadow:0 4px 12px rgba(7,156,244,.28);transform:translateY(-2px)}.gps-of-poki-pro .gps-of-achievements span:hover{border-color:var(--gps-of-accent);box-shadow:0 4px 13px rgba(7,156,244,.26)}
html.gps-of-leaderboard-open .gps-cp-sidebar{z-index:10002!important}.gps-of-crazygames-pro .gps-of-board-box.is-full{background:linear-gradient(155deg,#18173b,#10152f)!important;color:#fff!important}.gps-of-crazygames-pro .gps-of-board-box .screen-reader-text{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}
.gps-of-crazygames-pro .gps-of-challenge-extra{display:flex}.gps-of-view-challenges{display:none!important}
</style>
HTML
            . '<script id="gps-other-fixes-player-first-paint" type="text/javascript">(function(){var html=' . $json . ',theme=' . json_encode($theme) . ',endpoint="/assets/requests/crazygames-professional-event.php";function post(data){var d=new FormData();Object.keys(data).forEach(function(k){d.append(k,data[k]);});return fetch(endpoint,{method:"POST",credentials:"same-origin",body:d}).then(function(r){return r.json();});}function renderChat(hub,rows){var box=hub.querySelector("[data-of-chat-messages]");if(!box){return;}box.textContent="";(rows||[]).forEach(function(row){var item=document.createElement("div"),name=document.createElement("b"),time=document.createElement("time"),message=document.createElement("p");item.className="gps-of-chat-message";name.textContent=row.player_name||"Player";time.textContent=row.created||"";message.textContent=row.message||"";item.append(name,time,message);box.appendChild(item);});box.scrollTop=box.scrollHeight;}function mount(){var holder=document.createElement("div");holder.innerHTML=html;var hub=document.querySelector(".gps-of-player-hub")||holder.firstElementChild,target=null,anchor=null;if(!hub||hub.dataset.ofMounted==="1"){return;}if(theme==="crazygames-pro"){document.querySelectorAll(".gps-cp-widget[data-cp-source=challenges],.gps-cp-widget[data-cp-source=achievements],.gps-cp-widget[data-cp-source=leaderboard]").forEach(function(n){n.remove();});target=document.querySelector(".gps-cp-sidebar");anchor=target&&target.firstElementChild;}else if(theme==="y8-pro"){target=document.querySelector(".gps-md-home");anchor=target&&target.querySelector(".gps-md-discover");}else if(theme==="kizi-pro"){target=document.querySelector(".gps-sp-kizi-main");anchor=target&&target.querySelector(".gps-sp-kizi-row");}else{target=document.querySelector(".gps-sp-poki-main");anchor=target&&target.querySelector(".gps-sp-poki-band");}if(!target){return;}if(!hub.isConnected){if(anchor&&anchor.parentNode===target){anchor.insertAdjacentElement("beforebegin",hub);}else{target.appendChild(hub);}}hub.dataset.ofMounted="1";var metric="plays",period="week";function show(){hub.querySelectorAll("[data-of-board]").forEach(function(n){n.classList.toggle("is-active",n.dataset.ofBoard===metric+"-"+period);});}hub.querySelectorAll("[data-of-metric]").forEach(function(button){button.addEventListener("click",function(){metric=button.dataset.ofMetric;hub.querySelectorAll("[data-of-metric]").forEach(function(n){n.classList.toggle("is-active",n===button);});show();});});hub.querySelectorAll("[data-of-period]").forEach(function(button){button.addEventListener("click",function(){period=button.dataset.ofPeriod;hub.querySelectorAll("[data-of-period]").forEach(function(n){n.classList.toggle("is-active",n===button);});show();});});if(hub.dataset.ofGoogle==="1"&&hub.querySelector("[data-of-chat-messages]")){post({event_type:"chat_list"}).then(function(r){if(r.ok){renderChat(hub,r.messages);}}).catch(function(){});var form=hub.querySelector("[data-of-chat-form]");if(form){form.addEventListener("submit",function(e){e.preventDefault();var input=form.elements.message,value=input.value.trim();if(!value){return;}input.disabled=true;post({event_type:"chat_send",message:value}).then(function(r){if(r.ok){input.value="";renderChat(hub,r.messages);}}).finally(function(){input.disabled=false;input.focus();});});}}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",mount,{once:true});}else{mount();}})();</script>';
    }
}
