<?php
function gm_deferred_walkthrough(array $game): string
{
    foreach ([$game['file'] ?? '', $game['image'] ?? ''] as $source) {
        $host = strtolower((string)parse_url($source, PHP_URL_HOST));
        if (!in_array($host, ['html5.gamemonetize.co', 'html5.gamemonetize.com', 'img.gamemonetize.com'], true)
            || !preg_match('~^/([a-z0-9]{28,40})(?:/|$)~i', (string)parse_url($source, PHP_URL_PATH), $ids)) {
            continue;
        }

        $publisher = (string)parse_url(siteUrl(), PHP_URL_HOST);
        $query = http_build_query([
            'domain' => preg_replace('/^www\./i', '', $publisher),
            'gameid' => $ids[1],
            'game' => $game['name'],
            'getads' => 'true',
            'color' => '#3f007e',
        ], '', '&', PHP_QUERY_RFC3986);
        $escape = static fn($value) => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<div id="gamemonetize-video"><iframe id="gamemonetize-walkthrough"'
            . ' title="'.$escape($game['name'].' walkthrough by GameMonetize').'"'
            . ' data-gm-walkthrough="'.$escape('https://gamemonetize.video/index.php?'.$query).'"'
            . ' loading="lazy" allow="autoplay; fullscreen" allowfullscreen></iframe></div>';
    }
    return '';
}

function gm_deferred_game_media_assets(): string
{
    $base = htmlspecialchars(rtrim(siteUrl(), '/').'/static/demo-experience/game-media', ENT_QUOTES, 'UTF-8');
    return '<link rel="stylesheet" href="'.$base.'.css?v=20261120"><script defer src="'.$base.'.js?v=20261120"></script>';
}
