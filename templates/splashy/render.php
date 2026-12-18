<?php
/** Splashy storefront for GameMonetize CMS. */
if (!defined('ABSPATH') || !isset($GameMonetizeConnect)) { http_response_code(404); exit; }
require_once ABSPATH.'assets/includes/game-description.php';
require_once ABSPATH.'assets/includes/game-media.php';
require_once ABSPATH.'assets/includes/google-analytics.php';
require_once __DIR__.'/social.php';
$GameMonetizeConnect->set_charset('utf8mb4');
header('Content-Type: text/html; charset=UTF-8');
$cgPrefix = preg_match('~^/demo(?:/|$)~', $_SERVER['REQUEST_URI'] ?? '') ? '/demo' : '';
$cgHost = $_SERVER['HTTP_HOST'] ?? 'demo.arcadegames.com.es';
if (!preg_match('/^[a-zA-Z0-9.:-]+$/', $cgHost)) { http_response_code(400); exit; }
$cgBase = $cgPrefix;
$cgPath = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
if ($cgPrefix) { $cgPath = preg_replace('~^demo(?:/|$)~', '', $cgPath); }
$cgPath = preg_replace('~^index\.php/?~', '', $cgPath);
$cgParts = explode('/', $cgPath);
$cgRoute = $cgParts[0] ?: 'home';
$cgSlug = rawurldecode(implode('/', array_slice($cgParts, 1)));
$cgPage = max(1, min(250, (int)($_GET['page'] ?? 1)));
const SPLASHY_BATCH_SIZE = 162;
const SPLASHY_NEW_ORDER = 'g.date_added DESC, g.game_id DESC';
$cgBrand = trim((string)($config['site_name'] ?? '')) ?: 'Splashy';
$config['site_url'] = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $cgHost . $cgPrefix;
$config['theme_path'] = $cgBase . '/templates/splashy';
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

function cg_tag_image($slug) {
    if (!preg_match('/\A[a-z0-9-]+\z/', $slug)) return '';
    foreach (['webp', 'png', 'jpg', 'jpeg'] as $extension) {
        $path = 'tag-img/'.$slug.'.'.$extension;
        if (is_file(ABSPATH.$path)) return cg_url($path);
    }
    return '';
}
function cg_tag_art($slug, $fallback = '&#10022;') {
    $image = cg_tag_image($slug);
    return $image === '' ? $fallback : '<img src="'.cg_e($image).'" alt="" width="42" height="42" loading="lazy" decoding="async">';
}
function cg_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function cg_url($path = '') { global $cgBase; return $cgBase . '/' . ltrim($path, '/'); }
function cg_rows($sql, $types = '', $args = []) {
    global $GameMonetizeConnect;
    $st = $GameMonetizeConnect->prepare($sql);
    if (!$st) { return []; }
    if ($types !== '') { $st->bind_param($types, ...$args); }
    $st->execute(); $r = $st->get_result();
    $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
    $st->close(); return $rows;
}
function cg_games($where = '1', $types = '', $args = [], $limit = 120, $order = 'g.plays DESC, g.game_id DESC', $offset = 0) {
    $limit = max(1, min(300, (int)$limit));
    $offset = max(0, min(40000, (int)$offset));
    return cg_rows("SELECT g.* FROM gm_games g WHERE g.published='1' AND ($where) ORDER BY $order LIMIT $limit OFFSET $offset", $types, $args);
}
function cg_count($where = '1', $types = '', $args = []) {
    $rows = cg_rows("SELECT COUNT(*) AS total FROM gm_games g WHERE g.published='1' AND ($where)", $types, $args);
    return (int)($rows[0]['total'] ?? 0);
}
function cg_image($game) {
    $data = gameData($game);
    $image = (string)($data['image_url'] ?? $game['image'] ?? '');
    if (preg_match('~^https?://~i', $image)) { return $image; }
    return cg_url(ltrim($image, '/'));
}
function cg_game_url($g) { return cg_url('game/' . slugify($g['name'])); }
function splashy_spotlight() {
    static $game;
    $game ??= cg_games('1', '', [], 1, 'g.plays DESC, g.game_id DESC', ((int) gmdate('z')) % 30)[0] ?? false;
    return $game ?: null;
}
function splashy_new_games($page) {
    $spotlight = splashy_spotlight();
    return cg_games('g.game_id<>?', 'i', [(int)($spotlight['game_id'] ?? 0)],
        SPLASHY_BATCH_SIZE + 1, SPLASHY_NEW_ORDER, ($page - 1) * SPLASHY_BATCH_SIZE);
}
function splashy_group_cards($games, $lazy = false) {
    foreach (array_chunk($games, 6) as $groupIndex => $group) {
        echo '<div class="splashy-block">';
        foreach ($group as $i => $game) {
            echo cg_tile($game, $lazy ? 99 : $groupIndex * 6 + $i, false);
        }
        echo '</div>';
    }
}
function splashy_grid($games, $spotlight = null, $id = '') {
    echo '<div class="splashy-wall"><div class="splashy-grid"'.($id ? ' id="'.cg_e($id).'"' : '').'>';
    if ($spotlight) {
        echo '<a class="splashy-spotlight" href="'.cg_e(cg_game_url($spotlight)).'"><img src="'.cg_e(cg_image($spotlight)).'" alt="" width="512" height="512" fetchpriority="high"><span class="splashy-spotlight__label">Game of the day</span><strong>'.cg_e($spotlight['name']).'</strong></a>';
    }
    splashy_group_cards($games);
    echo '</div></div>';
}
function splashy_collection_banner($heading, $games, $total, $size, $mobileOnly, $filterable) {
    global $cgPage, $cgRoute, $cgPath, $cgSlug;
    $looks = [
        'new-games'=>['berry','bolt','Fresh releases, newest first.'],
        'best-games'=>['ink','ranking-star','The games players return to most.'],
        'most-liked'=>['berry','thumbs-up','Browse games ranked by likes.'],
        'mobile-games'=>['mint','mobile-screen-button','Games marked for mobile in our catalog.'],
        'featured-games'=>['violet','star','Featured games from our catalog.'],
    ];
    $topic = $cgRoute === 'category' ? preg_replace('/-games$/', '', $cgSlug) : $cgSlug;
    $topics = [
        'multiplayer'=>['ocean','globe','Play with friends or join a match.'],
        '2-player'=>['violet','user-group','Pick a game for two.'],
        'educational'=>['amber','graduation-cap','Practice a skill while you play.'],
        'racing'=>['amber','flag-checkered','Pick a race and go for a faster time.'],
        'puzzle'=>['violet','puzzle-piece','Find a puzzle to solve at your own pace.'],
    ];
    [$tone,$icon,$intro] = $looks[$cgRoute] ?? $topics[$topic] ??
        [['ocean','shapes','Explore games in this collection.'],['violet','shapes','Explore games in this collection.'],['amber','shapes','Explore games in this collection.']][crc32($topic)%3];
    $popularIndex = null;
    $mostPlays = -1;
    foreach ($games as $i => $game) {
        if ((int)$game['plays'] > $mostPlays) {
            $mostPlays = (int)$game['plays'];
            $popularIndex = $i;
        }
    }
    $popular = $popularIndex === null ? null : array_splice($games, $popularIndex, 1)[0];
    $picks = array_slice($games, 0, 3);
    if (!$picks && $popular) $picks = [$popular];
    ?>
    <div class="splashy-list-intro<?= $popular ? '' : ' splashy-list-intro--empty' ?>">
        <section class="splashy-list-banner splashy-list-banner--<?=cg_e($tone)?>" aria-labelledby="splashy-list-title">
            <div class="splashy-list-banner__copy">
                <i class="fa-solid fa-<?=cg_e($icon)?>" aria-hidden="true"></i>
                <h1 id="splashy-list-title"><?=cg_e($heading)?></h1>
                <p><?=cg_e($intro)?></p>
                <span class="splashy-list-meta"><?=number_format($total)?> <?=$total === 1 ? 'game' : 'games'?><?= $total ? ' · page '.min($cgPage, (int)ceil($total/$size)).' of '.(int)ceil($total/$size) : '' ?></span>
                <?php if ($filterable): ?>
                    <nav class="splashy-device-filter" aria-label="Filter by device">
                        <a href="<?=cg_e(cg_url($cgPath))?>"<?= $mobileOnly ? '' : ' aria-current="page"' ?>>All devices</a>
                        <a href="<?=cg_e(cg_url($cgPath).'?device=mobile')?>"<?= $mobileOnly ? ' aria-current="page"' : '' ?>>Mobile</a>
                    </nav>
                <?php endif; ?>
            </div>
            <?php if ($picks): ?>
                <div class="splashy-list-stack" aria-label="Quick picks">
                    <?php foreach ($picks as $pick): ?>
                        <a href="<?=cg_e(cg_game_url($pick))?>" aria-label="<?=cg_e($pick['name'])?>">
                            <img src="<?=cg_e(cg_image($pick))?>" alt="" decoding="async" width="144" height="144">
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php if ($popular): ?>
            <a class="splashy-list-feature" href="<?=cg_e(cg_game_url($popular))?>">
                <img src="<?=cg_e(cg_image($popular))?>" alt="" width="360" height="240" fetchpriority="high" decoding="async">
                <span class="splashy-list-feature__label"><i class="fa-solid fa-fire" aria-hidden="true"></i> Popular pick</span>
                <strong><?=cg_e($popular['name'])?></strong>
            </a>
        <?php endif; ?>
    </div>
    <?php
    return $games;
}
function splashy_shortcuts() {
    return [
        'random'=>['Random game','shuffle'], 'tag/2-player'=>['2 Player','user-group'],
        'tag/multiplayer'=>['Multiplayer','globe'], 'category/clicker-games'=>['Clicker & Idle','computer-mouse'],
        'tag/hypercasual'=>['Time Killers','hourglass-half'], 'tag/zombie'=>['Zombie','skull'],
        'tag/horror'=>['Horror','ghost'], 'best-games'=>['Most Played','fire'],
        'most-liked'=>['Most Liked','thumbs-up'],
    ];
}
function splashy_section($title, $route, $icon, $games, $tone) {
    if (!$games) return;
    echo '<section class="splashy-shelf splashy-shelf--'.cg_e($tone).'"><h2><a href="'.cg_e(cg_url($route)).'"><i class="fa-solid fa-'.cg_e($icon).'" aria-hidden="true"></i>'.cg_e($title).'<i class="fa-solid fa-angle-right" aria-hidden="true"></i></a></h2><div class="splashy-shelf__games">';
    foreach ($games as $game) echo cg_tile($game, 99, false);
    echo '</div></section>';
}
function cg_tile($g, $i = 0, $mosaic = true) {
    $large = $mosaic && ($g['_clover_large'] ?? in_array($i % 42, [0,1,4,5,8,11,13,30,42], true));
    $size = $large ? ' cg-tile--lg' : '';
    $load = $i < 10 ? 'eager' : 'lazy';
    $source = trim((string)($g['wt_video'] ?? ''));
    $preview = preg_match('~^https://[^\s]+\.mp4(?:[?#][^\s]*)?$~i', $source)
        ? ' data-clover-preview="'.cg_e($source).'"' : '';

    return '<article class="cg-tile'.$size.'" data-game-id="'.(int)$g['game_id'].'"><a class="cg-tile__link"'.$preview.' href="'.cg_e(cg_game_url($g)).'" aria-label="'.cg_e($g['name']).'"><img src="'.cg_e(cg_image($g)).'" alt="'.cg_e($g['name']).'" width="512" height="384" loading="'.$load.'" decoding="async"><span class="cg-tile__title">'.cg_e($g['name']).'</span></a><button class="cg-heart" data-favorite="'.(int)$g['game_id'].'" aria-label="Save '.cg_e($g['name']).' to favorites" aria-pressed="false"><i class="fa-regular fa-heart" aria-hidden="true"></i></button></article>';
}
function cg_grid($games, $mosaic = true, $collection = '') {
    echo '<div class="cg-wall"><div class="cg-wall__grid cg-wall__grid--mosaic"'.($collection ? ' data-collection="'.cg_e($collection).'"' : '').'>';
    foreach ($games as $i => $g) { echo cg_tile($g, $i, $mosaic); }
    echo '</div></div>';
}
function cg_categories() {
    static $rows;
    if ($rows === null) {
        $rows = cg_rows("SELECT c.*, COUNT(g.game_id) AS game_count, (SELECT image FROM gm_games x WHERE x.category=c.id AND x.published='1' ORDER BY x.plays DESC LIMIT 1) AS cover FROM gm_categories c LEFT JOIN gm_games g ON g.category=c.id AND g.published='1' GROUP BY c.id ORDER BY game_count DESC");
    }
    return $rows;
}
function cg_category_slug($c) { return slugify($c['name']); }
function cg_category_cards($limit = 0) {
    $categories = cg_categories(); if ($limit) { $categories = array_slice($categories, 0, $limit); }
    echo '<div class="splashy-categories">';
    foreach ($categories as $c) {
        $count = (int)$c['game_count'];
        $cover = $c['cover'] ?: $c['image'];
        if (!preg_match('~^https?://~i', (string)$cover)) $cover = cg_url((string)$cover);
        echo '<a class="splashy-category" href="'.cg_e(cg_url('category/'.cg_category_slug($c))).'"><img src="'.cg_e($cover).'" alt="" loading="lazy" decoding="async" width="86" height="86"><span><strong>'.cg_e($c['name']).'</strong><small>'.number_format($count).($count === 1 ? ' game' : ' games').'</small></span></a>';
    }
    echo '</div>';
}
function cg_browse_cards() {
    $choices = [
        'action'=>'Fast-paced adventures', 'adventure'=>'Find a new world', 'racing'=>'Take the wheel',
        'puzzle'=>'Put your brain to work', 'sports'=>'Play for the win', 'io'=>'Jump into a match',
        'girls'=>'Fashion and creative play', 'multiplayer'=>'Play together', 'shooting'=>'Practice your aim',
        'arcade'=>'Quick games and high scores', 'soccer'=>'Score the winning goal', 'cooking'=>'Make something tasty',
        'stickman'=>'Run, swing and fight', 'clicker'=>'Build up your score', '3d'=>'Explore in three dimensions',
    ];
    $cards = [];
    foreach (cg_categories() as $category) {
        $key = trim(slugify(preg_replace('/ Games$/i', '', $category['name'])), '-.');
        if (isset($choices[$key]) && $category['game_count'] > 0) $cards[$key] = $category;
    }
    echo '<div class="clover-browse-grid">';
    foreach ($choices as $key=>$description) {
        if (!isset($cards[$key])) continue;
        $category = $cards[$key];
        $preview = cg_games('g.category=?', 'i', [(int)$category['id']], 3);
        cg_browse_link(cg_url('category/'.cg_category_slug($category)), $category['name'], $description, $preview);
    }
    cg_browse_link(cg_url('categories'), 'All categories', 'See the complete catalog', cg_games('1','',[],3));
    echo '</div>';
}
function cg_browse_link($url, $name, $description, $games) {
    echo '<a class="clover-browse-card" href="'.cg_e($url).'"><span class="clover-browse-icon" aria-hidden="true">✦</span><span class="clover-browse-copy"><strong>'.cg_e($name).'</strong><small>'.cg_e($description).'</small></span><span class="clover-browse-previews" aria-hidden="true">';
    foreach ($games as $game) echo '<img src="'.cg_e(cg_image($game)).'" alt="" width="56" height="44" loading="lazy">';
    echo '</span><span aria-hidden="true">›</span></a>';
}
function cg_related_links($route, $games) {
    $links = [];
    if ($route === 'tag') {
        $rank = array_count_values(array_column($games,'category'));
        arsort($rank);
        $categories = array_column(cg_categories(), null, 'id');
        foreach (array_keys($rank) as $id) {
            if (!isset($categories[$id])) continue;
            $category = $categories[$id];
            $links[] = ['url'=>cg_url('category/'.cg_category_slug($category)), 'name'=>$category['name'], 'icon'=>'fa-layer-group'];
        }
    } else {
        $rank = [];
        foreach ($games as $game) {
            $ids = json_decode((string)$game['tags_ids'], true);
            if (!is_array($ids)) continue;
            foreach ($ids as $id) {
                if (!is_int($id) && !(is_string($id) && ctype_digit($id))) continue;
                $rank[(int)$id] = ($rank[(int)$id] ?? 0)+1;
            }
        }
        arsort($rank);
        $ids = array_slice(array_keys($rank), 0, 12);
        if ($ids) {
            $slots = implode(',', array_fill(0, count($ids), '?'));
            $tags = array_column(cg_rows("SELECT id,name,url FROM gm_tags WHERE id IN ($slots)",str_repeat('i',count($ids)),$ids),null,'id');
            foreach ($ids as $id) {
                if (empty($tags[$id]['url'])) continue;
                $links[] = ['url'=>cg_url('tag/'.rawurlencode($tags[$id]['url'])), 'name'=>$tags[$id]['name'], 'icon'=>'fa-tag', 'tag'=>$tags[$id]['url']];
            }
        }
    }
    echo '<nav class="clover-related-browse" aria-label="Explore related games">';
    foreach (array_slice($links,0,8) as $link) {
        $icon = '<i class="fa-solid '.cg_e($link['icon']).'" aria-hidden="true"></i>';
        $art = isset($link['tag']) ? cg_tag_art($link['tag'], $icon) : $icon;
        echo '<a href="'.cg_e($link['url']).'">'.$art.'<span>'.cg_e($link['name']).'</span></a>';
    }
    $directory = $route === 'tag' ? 'categories' : 'tags';
    echo '<a href="'.cg_url($directory).'"><i class="fa-solid fa-compass" aria-hidden="true"></i><span>All '.$directory.'</span></a></nav>';
}
function cg_search_pattern($query) {
    return strtr($query, ['!'=>'!!', '%'=>'!%', '_'=>'!_']);
}
function splashy_search_query(): string {
    global $cgSlug;
    $term = $_GET['q'] ?? $cgSlug;
    return is_string($term) && mb_check_encoding($term, 'UTF-8') ? mb_substr(trim($term), 0, 64) : '';
}

function splashy_search_results(string $term): void {
    global $cgPage;
    $size = 32;
    $category = $_GET['category'] ?? '';
    $category = $term !== '' && is_string($category) && ctype_digit($category) ? (int)$category : 0;
    $filters = [];
    $total = 0;
    $categories = [];
    if ($term === '') {
        $games = cg_games('1', '', [], $size, 'g.featured DESC, '.SPLASHY_NEW_ORDER);
    } else {
        $pattern = cg_search_pattern($term);
        $match = '%'.$pattern.'%';
        $categories = cg_rows(
            "SELECT g.category AS id, MAX(c.name) AS name, COUNT(*) AS game_count
             FROM gm_games g LEFT JOIN gm_categories c ON c.id=g.category
             WHERE g.published='1' AND g.name LIKE ? ESCAPE '!'
             GROUP BY g.category ORDER BY game_count DESC, id",
            's', [$match]
        );
        $total = (int)array_sum(array_column($categories, 'game_count'));
        if ($category) {
            $selected = array_values(array_filter($categories, static fn($row) => (int)$row['id'] === $category));
            if (!$selected || !$selected[0]['name']) $category = 0;
        }
        $where = "g.name LIKE ? ESCAPE '!'";
        $types = 's';
        $args = [$match];
        if ($category) {
            $where .= ' AND g.category=?';
            $types .= 'i';
            $args[] = $category;
        }
        $games = cg_games($where, $types.'s', [...$args, $pattern.'%'], $size,
            "CASE WHEN g.name LIKE ? ESCAPE '!' THEN 0 ELSE 1 END, g.plays DESC, g.game_id DESC",
            ($cgPage-1)*$size);
        $filters = ['q'=>$term];
        if ($category) $filters['category'] = $category;
    }
    $resultTotal = $category ? (int)$selected[0]['game_count'] : $total;
    $names = [];
    if ($games) {
        $ids = array_values(array_unique(array_filter(array_map('intval',array_column($games,'category')))));
        if ($ids) {
            $names = array_column(cg_rows('SELECT id,name FROM gm_categories WHERE id IN ('.implode(',', $ids).')'), 'name', 'id');
        }
    }
    ?>
    <section id="splashy-search-results" class="splashy-search-results" aria-labelledby="splashy-search-result-title">
        <h2 id="splashy-search-result-title"><?= $term === '' ? 'Discover new games' : number_format($resultTotal).' '.($resultTotal === 1 ? 'result' : 'results').' for “'.cg_e($term).'”' ?></h2>
        <?php if ($term !== '' && $categories): ?>
            <nav class="splashy-search-facets" aria-label="Filter results by category">
                <a href="<?=cg_e(cg_url('search').'?'.http_build_query(['q'=>$term]))?>"<?= $category ? '' : ' aria-current="page"' ?>>All <span><?=number_format($total)?></span></a>
                <?php
                $facets = array_slice(array_filter($categories, static fn($row) => $row['name']), 0, 7);
                if ($category && !in_array($category, array_map('intval',array_column($facets,'id')),true)) $facets[] = $selected[0];
                foreach ($facets as $facet): ?>
                    <a href="<?=cg_e(cg_url('search').'?'.http_build_query(['q'=>$term,'category'=>$facet['id']]))?>"<?= $category === (int)$facet['id'] ? ' aria-current="page"' : '' ?>><?=cg_e($facet['name'])?> <span><?=number_format((int)$facet['game_count'])?></span></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if ($games): ?>
            <div class="splashy-search-cards">
                <?php foreach ($games as $i => $game): ?>
                    <a class="splashy-search-card" href="<?=cg_e(cg_game_url($game))?>">
                        <img src="<?=cg_e(cg_image($game))?>" alt="" loading="<?=$i < 8 ? 'eager' : 'lazy'?>" decoding="async" width="160" height="120">
                        <strong><?=cg_e($game['name'])?></strong>
                        <?php if (isset($names[$game['category']])): ?><small><?=cg_e($names[$game['category']])?></small><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($term !== '') cg_pagination($resultTotal,$size,$filters); ?>
        <?php else: ?>
            <p class="splashy-search-empty">Try a shorter game name or start with one of the topics above.</p>
        <?php endif; ?>
    </section>
    <?php
}

function cg_heading($title, $count = null) {
    echo '<div class="clover-list-heading"><h1 class="cg-page-title">'.cg_e($title).'</h1>';
    if ($count !== null) { echo '<span class="clover-count">'.number_format((int)$count).' games</span>'; }
    echo '</div>';
}
function cg_pagination($total, $size = 160, $filters = []) {
    global $cgPage, $cgPath;
    if ($total <= $size) return;
    echo '<nav class="clover-pagination" aria-label="Pages">';
    if ($cgPage > 1) echo '<a class="clover-button" href="'.cg_e(cg_url($cgPath).'?'.http_build_query(['page'=>$cgPage-1]+$filters)).'">← Previous</a>';
    echo '<span>Page '.$cgPage.' of '.(int)ceil($total/$size).'</span>';
    if ($cgPage*$size < $total) echo '<a class="clover-button" href="'.cg_e(cg_url($cgPath).'?'.http_build_query(['page'=>$cgPage+1]+$filters)).'">Next →</a>';
    echo '</nav>';
}
function cg_doc($title, $html) {
    echo '<div class="cg-support"><article class="cg-doc"><h1 class="cg-doc__title">'.cg_e($title).'</h1>'.$html.'</article></div>';
}
function cg_safe_content($html) {
    // CMS-authored descriptions may contain formatting, but no executable markup.
    $html = preg_replace('~<(script|style|iframe)\b[^>]*>.*?</\1>~is', '', (string)$html);
    $html = strip_tags($html, '<p><br><strong><em><b><i><h2><h3><ul><ol><li><a>');
    $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\x27[^\x27]*\x27|[^\s>]+)/i', '', $html);
    return preg_replace('/href\s*=\s*(["\x27])\s*(?:javascript|data):.*?\1/i', 'href="#"', $html);
}
function cg_footer_description($page) {
    $r = cg_rows('SELECT description FROM gm_footer_description WHERE page_name=? LIMIT 1', 's', [$page]);
    return isset($r[0]['description']) ? cg_safe_content(htmlspecialchars_decode($r[0]['description'])) : '';
}

if (isset($_GET['clover_suggest']) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    header('Content-Type: application/json; charset=UTF-8');
    $query = $_GET['q'] ?? '';
    $query = is_string($query) ? trim($query) : '';
    $games = [];
    if (mb_strlen($query) >= 2 && mb_strlen($query) <= 64) {
        $pattern = cg_search_pattern($query);
        $where = "g.name LIKE ? ESCAPE '!'";
        $games = cg_games($where, 's', [$pattern.'%'], 8, 'g.plays DESC, g.game_id DESC');
        if (count($games) < 8) {
            $games = array_merge($games, cg_games($where." AND g.name NOT LIKE ? ESCAPE '!'", 'ss', ['%'.$pattern.'%', $pattern.'%'], 8-count($games)));
        }
    }
    echo json_encode(array_map(fn($game)=>['name'=>html_entity_decode($game['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),'url'=>cg_game_url($game),'image'=>cg_image($game)],$games), JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (empty($_SESSION['clover_nonce'])) { $_SESSION['clover_nonce'] = bin2hex(random_bytes(24)); }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_GET['clover_action'])) {
    header('Content-Type: application/json; charset=UTF-8');
    if (!hash_equals($_SESSION['clover_nonce'], (string)($_SERVER['HTTP_X_CLOVER_NONCE'] ?? ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
    $action = (string)$_GET['clover_action']; $id = (int)($_POST['game_id'] ?? 0);
    $g = cg_games('g.game_id=?', 'i', [$id], 1);
    if (!$g) { http_response_code(404); echo '{"ok":false}'; exit; }
    if (!empty($_SESSION['clover_action'][$action][$id]) && time() - (int)$_SESSION['clover_action'][$action][$id] < 30) { http_response_code(429); echo '{"ok":false}'; exit; }
    if ($action === 'play' || $action === 'like' || $action === 'dislike') {
        $column = ['play'=>'plays','like'=>'like_count','dislike'=>'dislike_count'][$action];
        $st = $GameMonetizeConnect->prepare("UPDATE gm_games SET $column=$column+1 WHERE game_id=?"); $st->bind_param('i', $id); $st->execute(); $st->close();
    } elseif ($action === 'report') {
        $subject = mb_substr(trim((string)($_POST['reason'] ?? 'Game issue')), 0, 250); $name = $g[0]['name'];
        $email = ''; $type = 'Bug'; $message = $subject;
        $st = $GameMonetizeConnect->prepare('INSERT INTO gm_reports (game_id,game_name,user_email,report_type,subject,message) VALUES (?,?,?,?,?,?)');
        $st->bind_param('isssss', $id, $name, $email, $type, $subject, $message); $st->execute(); $st->close();
    } else { http_response_code(400); echo '{"ok":false}'; exit; }
    $_SESSION['clover_action'][$action][$id] = time(); echo '{"ok":true}'; exit;
}
// Small read-only endpoint for local-browser favorites and recently played lists.
if (isset($_GET['clover_collection'])) {
    $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? '')))), 0, 100);
    $games = $ids ? cg_games('g.game_id IN ('.implode(',', array_fill(0, count($ids), '?')).')', str_repeat('i', count($ids)), $ids, 100) : [];
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(array_map(fn($g) => ['id'=>(int)$g['game_id'],'html'=>cg_tile($g,0,false)], $games)); exit;
}
if ($cgRoute === 'search' && ($_GET['search_fragment'] ?? '') === '1') {
    header('Cache-Control: no-store');
    splashy_search_results(splashy_search_query());
    exit;
}
if ($cgRoute === 'new-games' && ($_GET['splashy_batch'] ?? '') === '1') {
    $games = splashy_new_games($cgPage);
    header('Cache-Control: no-store');
    header('X-Splashy-Has-More: '.(count($games) > SPLASHY_BATCH_SIZE ? '1' : '0'));
    splashy_group_cards(array_slice($games, 0, SPLASHY_BATCH_SIZE), true);
    exit;
}
if ($cgRoute === 'random') {
    $g = cg_games('1', '', [], 1, 'RAND()');
    if ($g) { header('Location: '.cg_game_url($g[0]), true, 302); exit; }
}
$cgGame = null;
if ($cgRoute === 'game') {
    $games = cg_games('g.game_name=?', 's', [$cgSlug], 1);
    if (!$games) {
        $games = cg_games("LOWER(REPLACE(REPLACE(g.name, ' ', '-'), ':', ''))=?", 's', [$cgSlug], 1);
    }
    if (!$games) {
        foreach (cg_games('1','',[],300) as $g) { if (slugify($g['name'])===$cgSlug) { $games=[$g]; break; } }
    }
    $cgGame = $games[0] ?? null;
}
$cgTitles = ['home'=>'Free online games','categories'=>'All categories','tags'=>'All tags','new-games'=>'New Games','best-games'=>'Most Played','most-liked'=>'Most Liked','mobile-games'=>'Mobile Games','featured-games'=>'Featured Games','favorite-games'=>'Favorites','played-games'=>'Recently played','about'=>'About','contact'=>'Contact Us','privacy'=>'Privacy Policy','terms'=>'Terms of Use','cookie-policy'=>'Cookie Policy','faq'=>'FAQ','blogs'=>'Blog','login'=>'Sign in','signup'=>'Sign up','search'=>'Search games'];
$cgAuthRoute = in_array($cgRoute, ['login','signup'], true);
if ($cgAuthRoute && is_logged()) { header('Location: '.cg_url(is_admin() ? 'admin' : '')); exit; }
if ($cgRoute === 'logout') { require ABSPATH.'assets/sources/logout.php'; exit; }
if ($cgRoute === 'login') {
    // The CMS login view inserts this query value as raw markup.
    // Clover only returns users to its own home page.
    unset($_GET['redirect_url']);
}
$cgTitle = $cgGame ? $cgGame['name'] : ($cgTitles[$cgRoute] ?? ucwords(str_replace('-', ' ', $cgSlug ?: $cgRoute)));
$cgAsset = cg_url('templates/splashy');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=cg_e($cgTitle)?> | <?=cg_e($cgBrand)?></title><meta name="robots" content="noindex,nofollow,noarchive"><meta name="description" content="Discover free browser games on Splashy. Explore games, categories and favorites on desktop, phone and tablet."><link rel="icon" href="<?=cg_e($cgAsset)?>/image/splashy.png" type="image/png"><link rel="preload" href="<?=cg_e($cgAsset)?>/fonts/inter-latin-400.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/reference-base.css?v=20261120s"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/reference-play.css?v=20261120s"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/clovy.css?v=20261120heartsize"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/clover-green.css?v=20261120details"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/splashy.css?v=15"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><meta property="og:image" content="<?=cg_e($config['site_url'].'/templates/splashy/image/splashy.png')?>"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?=cg_e($config['site_url'].'/templates/splashy/image/splashy.png')?>"><link rel="stylesheet" href="<?=cg_url('static/demo-experience/language.css?v=20261120s')?>"><script src="<?=cg_url('static/demo-experience/language.js?v=splashy2')?>" defer></script><script src="<?=cg_e($cgAsset)?>/js/clover-green.js?v=splashy6" defer></script><?=gm_ga4_public_markup($config['google_tag_id'] ?? '', $cgRoute)?><script defer src="<?=cg_e($cgAsset)?>/js/splashy.js?v=5"></script></head>
<body class="cg-body cg-fill splashy-theme" data-origin="<?=cg_e($config['site_url'])?>" data-base="<?=cg_e($cgBase)?>" data-route="<?=cg_e($cgRoute)?>" data-nonce="<?=cg_e($_SESSION['clover_nonce'])?>">
<?php
if (is_admin()) {
    $cgAuthLinks = '<a href="'.cg_url('admin').'" class="cg-signin" aria-label="Admin"><i class="fa-solid fa-user" aria-hidden="true"></i><span class="cg-account-label">Admin</span></a>';
} elseif (is_logged()) {
    $cgLogout = cg_url('logout?token='.rawurlencode(\GameMonetize\CSRF::set(3, 3600)));
    $cgAuthLinks = '<a href="'.cg_e($cgLogout).'" class="cg-signin" aria-label="Sign out"><i class="fa-solid fa-user" aria-hidden="true"></i><span class="cg-account-label">Sign out</span></a>';
} else {
    $cgAuthLinks = '<a href="'.cg_url('login').'" class="cg-signin" aria-label="Sign in"><i class="fa-solid fa-user" aria-hidden="true"></i><span class="cg-account-label">Sign in</span></a>';
}
$cgShell = ['{{BASE}}'=>cg_e($cgBase), '{{SITE_NAME}}'=>cg_e($cgBrand)];
$cgLanguageMenu = (static function ($cgAsset) {
    $languages = ['en'=>'English','nl'=>'Nederlands','de'=>'Deutsch','fr'=>'Français','es'=>'Español','pt'=>'Português','hi'=>'Hindi (India)','ur'=>'Urdu (Pakistan)','tr'=>'Türkçe','id'=>'Bahasa Indonesia'];
    $flagCodes = ['en'=>'gb','nl'=>'nl','de'=>'de','fr'=>'fr','es'=>'es','pt'=>'pt','hi'=>'in','ur'=>'pk','tr'=>'tr','id'=>'id'];
    $flag = static fn($code) => '<img class="clover-language-flag" src="'.cg_e($cgAsset.'/image/language/'.$flagCodes[$code].'.png').'" alt="" width="24" height="24">';
    ob_start();
    echo '<details class="clover-language notranslate" translate="no"><summary aria-label="Language: English">'.$flag('en').'<span class="clover-language-label">English</span></summary><nav aria-label="Languages">';
    foreach ($languages as $code => $label) {
        echo '<button type="button" data-clover-lang="'.cg_e($code).'" lang="'.cg_e($code).'">'.$flag($code).'<span>'.cg_e($label).'</span></button>';
    }
    echo '<small>Google Translate</small></nav></details>';
    return ob_get_clean();
})($cgAsset);
echo strtr(file_get_contents(__DIR__.'/partials/header.html'), $cgShell + ['{{ACCOUNT_LINKS}}'=>$cgAuthLinks,'{{LANGUAGE_MENU}}'=>$cgLanguageMenu]); ?>
<div id="clover-mobile-menu" class="clover-mobile-menu" hidden><a href="<?=cg_url('random')?>">Random game</a><a href="<?=cg_url()?>">Home</a><a href="<?=cg_url('categories')?>">Categories</a><a href="<?=cg_url('new-games')?>">New Games</a><a href="<?=cg_url('best-games')?>">Trending</a><a href="<?=cg_url('mobile-games')?>">Mobile Games</a><a href="<?=cg_url('favorite-games')?>">My games</a><a href="<?=cg_url('played-games')?>">Recently played</a><a href="<?=cg_url('blogs')?>">Blog</a><a href="<?=cg_url('faq')?>">FAQ</a><a href="<?=cg_url('contact')?>">Contact Us</a></div>
<main class="cg-main <?=in_array($cgRoute,['home','category','tag','new-games','best-games','most-liked','mobile-games','featured-games','search','favorite-games','played-games'])?'clover-main--wall':''?>">
<?php
if ($cgRoute === 'home') {
    echo '<h1 class="sr-only">'.cg_e($cgBrand).' – free online games</h1>';
    echo '<nav class="splashy-shortcuts" aria-label="Discover games">';
    foreach (splashy_shortcuts() as $path => [$label,$icon]) {
        echo '<a href="'.cg_e(cg_url($path)).'"><i class="fa-solid fa-'.cg_e($icon).'" aria-hidden="true"></i>'.cg_e($label).'</a>';
    }
    echo '</nav>';
    $new = splashy_new_games(1);
    splashy_grid(array_slice($new, 0, SPLASHY_BATCH_SIZE), splashy_spotlight(), 'splashy-new-grid');
    if (count($new) > SPLASHY_BATCH_SIZE) {
        echo '<div class="splashy-more"><a class="clover-button" id="splashy-more-new" href="'.cg_e(cg_url('new-games?page=2')).'" aria-controls="splashy-new-grid">More new games</a><span role="status" id="splashy-more-status"></span></div>';
    }
    echo '<section class="splashy-directory"><h2><a href="'.cg_e(cg_url('categories')).'">Browse by Category <i class="fa-solid fa-angle-right" aria-hidden="true"></i></a></h2>';
    cg_category_cards();
    echo '</section>';
    splashy_section('Popular Right Now', 'best-games', 'ranking-star', cg_games('1','',[],12), 'amber');
    $shelves = ['puzzle-games'=>['puzzle-piece','lavender'],'racing-games'=>['flag-checkered','mint'],'arcade-games'=>['gamepad','sky']];
    foreach (cg_categories() as $category) {
        $slug = cg_category_slug($category);
        if (!isset($shelves[$slug])) continue;
        [$icon,$tone] = $shelves[$slug];
        splashy_section($category['name'], 'category/'.$slug, $icon,
            cg_games('g.category=?','i',[(int)$category['id']],12), $tone);
    }
    ?>
    <section class="splashy-home-description" aria-labelledby="splashy-home-description-title">
        <h2 id="splashy-home-description-title">Free online games on <?=cg_e($cgBrand)?></h2>
        <p>Find your next favorite game and play directly in your browser. Try a short round from <a href="<?=cg_e(cg_url('category/arcade-games'))?>">Arcade Games</a>, take on a longer challenge in <a href="<?=cg_e(cg_url('category/puzzle-games'))?>">Puzzle Games</a>, or head to <a href="<?=cg_e(cg_url('category/racing-games'))?>">Racing Games</a> when you feel like beating a lap time.</p>
        <p>Start with the game of the day or see what has just arrived in <a href="<?=cg_e(cg_url('new-games'))?>">New Games</a>. <a href="<?=cg_e(cg_url('best-games'))?>">Most Played</a> shows what draws the most players, and <a href="<?=cg_e(cg_url('most-liked'))?>">Most Liked</a> ranks games by player votes. Use <a href="<?=cg_e(cg_url('mobile-games'))?>">Mobile Games</a> to browse titles suited to a phone or tablet.</p>
        <p>For a match with someone else, browse <a href="<?=cg_e(cg_url('tag/2-player'))?>">2 Player</a> and <a href="<?=cg_e(cg_url('tag/multiplayer'))?>">Multiplayer</a> games. Tap the heart on any game you want to come back to. You can find it again in <a href="<?=cg_e(cg_url('favorite-games'))?>">My Games</a>.</p>
    </section>
    <?php
} elseif ($cgRoute === 'categories') {
    echo '<section class="splashy-directory"><h1>All categories</h1>';
    cg_category_cards();
    echo '</section>';
    echo '<section class="clover-editorial"><h2>All Categories</h2><p>Explore '.count(cg_categories()).' game categories. Pick a category, discover something new and save your favorites for later.</p></section>';
} elseif ($cgRoute === 'tags') {
    cg_heading('All tags'); echo '<div class="clover-tags-grid">';
    $tagOffset = ($cgPage - 1) * 96;
    foreach(cg_rows('SELECT name,url,total_games FROM gm_tags WHERE url IS NOT NULL AND url<>\'\' ORDER BY name,id LIMIT 96 OFFSET ?', 'i', [$tagOffset]) as $t) { echo '<a class="clover-tag-card" href="'.cg_e(cg_url('tag/'.$t['url'])).'"><span class="clover-tag-art" aria-hidden="true">'.cg_tag_art($t['url']).'</span><strong>'.cg_e($t['name']).'</strong><small>'.(int)$t['total_games'].' games</small></a>'; }
    echo '</div>';
    $tagTotal = cg_rows("SELECT COUNT(*) AS total FROM gm_tags WHERE url IS NOT NULL AND url<>''");
    cg_pagination((int)($tagTotal[0]['total'] ?? 0), 96);
} elseif ($cgRoute === 'search') {
    $term = splashy_search_query();
    $shortcuts = splashy_shortcuts();
    unset($shortcuts['random'],$shortcuts['best-games'],$shortcuts['most-liked']);
    $shortcuts['category/racing-games'] = ['Racing Games','flag-checkered'];
    $shortcuts['category/puzzle-games'] = ['Puzzle Games','puzzle-piece'];
    ?>
    <section class="splashy-search-page" aria-labelledby="splashy-search-title">
        <div class="splashy-search-panel">
            <h1 id="splashy-search-title">Find a game</h1>
            <form id="splashy-search-form" action="<?=cg_e(cg_url('search'))?>" method="get" role="search" aria-label="Search the catalog">
                <label for="splashy-search-query" class="sr-only">Game name</label>
                <input id="splashy-search-query" name="q" type="search" value="<?=cg_e($term)?>" maxlength="64" autocomplete="off" placeholder="Search <?=number_format(cg_count())?> games">
                <button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
                <a id="splashy-search-clear" href="<?=cg_e(cg_url('search'))?>"<?= $term === '' ? ' hidden' : '' ?>>Clear</a>
            </form>
            <nav class="splashy-search-topics" aria-label="Browse game topics">
                <?php foreach ($shortcuts as $path=>[$label,$icon]): ?>
                    <a href="<?=cg_e(cg_url($path))?>"><i class="fa-solid fa-<?=cg_e($icon)?>" aria-hidden="true"></i><?=cg_e($label)?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <p id="splashy-search-status" class="sr-only" role="status"></p>
        <?php splashy_search_results($term); ?>
    </section>
    <?php
} elseif (in_array($cgRoute, ['category','tag','new-games','best-games','most-liked','mobile-games','featured-games','favorite-games','played-games'])) {
    $where='1'; $types=''; $args=[]; $heading=$cgTitle; $description=''; $order='g.plays DESC, g.game_id DESC'; $collection='';
    if ($cgRoute==='category') {
        $cat=null; foreach(cg_categories() as $c) { if(cg_category_slug($c)===$cgSlug || slugify(preg_replace('/ Games$/i','',$c['name']))===$cgSlug) { $cat=$c; break; } }
        if($cat) { $heading=$cat['name']; $where='g.category=?'; $types='i'; $args=[(int)$cat['id']]; $description=cg_safe_content($cat['footer_description']??''); }
        else { $where='0'; http_response_code(404); }
    } elseif($cgRoute==='tag') {
        $tag=cg_rows('SELECT id,name,footer_description FROM gm_tags WHERE url=? LIMIT 1','s',[$cgSlug]);
        if($tag) { $heading=$tag[0]['name'].' Games'; $where="g.tags_ids LIKE ?"; $types='s'; $args=['%"'.$tag[0]['id'].'"%']; $description=cg_safe_content($tag[0]['footer_description']??''); }
        else { $where='0'; http_response_code(404); }
    } elseif($cgRoute==='new-games') { $order=SPLASHY_NEW_ORDER; }
    elseif($cgRoute==='most-liked') { $order='g.like_count DESC, g.plays DESC, g.game_id DESC'; }
    elseif($cgRoute==='featured-games') { $where="g.featured='1'"; }
    elseif(in_array($cgRoute,['favorite-games','played-games'])) { $where='0'; $collection=$cgRoute==='favorite-games'?'favorites':'recent'; }
    $filterable = in_array($cgRoute, ['category','tag','new-games','best-games','most-liked','featured-games'], true);
    $mobileOnly = $cgRoute === 'mobile-games' || ($filterable && ($_GET['device'] ?? '') === 'mobile');
    if ($mobileOnly) $where .= " AND g.mobile=1";
    $pageFilters = $mobileOnly && $filterable ? ['device'=>'mobile'] : [];
    $size = $cgRoute === 'new-games' ? SPLASHY_BATCH_SIZE : 168;
    $games=cg_games($where,$types,$args,$size,$order,($cgPage-1)*$size);
    $total=$collection?0:cg_count($where,$types,$args);
    $hasGames = (bool)$games;
    if ($filterable || $cgRoute === 'mobile-games') {
        $games = splashy_collection_banner($heading, $games, $total, $size, $mobileOnly, $filterable);
    } else {
        cg_heading($heading, $collection ? null : $total);
    }
    if ($collection) cg_grid($games,true,$collection);
    else splashy_grid($games);
    if($games && in_array($cgRoute,['category','tag'],true)) cg_related_links($cgRoute,$games);
    if(!$collection) cg_pagination($total, $size, $pageFilters);
    if(!$hasGames) echo '<section class="cg-empty" id="clover-empty"><h2>'.($collection?'Your games will appear here':'No games found').'</h2><p>'.($collection?'Save a game with the heart button, or play a game to get started.':'Try another search or explore all categories.').'</p><a href="'.cg_url().'" class="clover-button">Explore games</a></section>';
    echo '<section class="clover-editorial"><h2>'.cg_e($heading).'</h2>'.($description?:'<p>Choose a game above and start playing. Discover related games, save your favorites and return whenever you want.</p>').'</section>';
} elseif($cgRoute==='game' && $cgGame) {
    require __DIR__.'/partials/game.php';
} elseif($cgRoute==='faq') {
    $faqs=['What is Clover Games?'=>'A collection of free online games you can play directly in your browser.','Do I need to download anything?'=>'Open a game and press Play Now. Games load directly in your browser.','Do I need an account to play?'=>'You can browse and play games without signing in. Favorites are saved in this browser.','Is Clover Games free to use?'=>'You can browse and play the available browser games for free.','How do I save my favorites?'=>'Select the heart on a game tile or game page. Your saved games appear in Favorites.','Can I play on a phone or tablet?'=>'Many games support mobile devices. Controls and compatibility depend on the game.','What if a game does not load?'=>'Refresh the page, check your connection and try another game. You can use the Report control on the game page.','How can I get in touch?'=>'Visit the Contact Us page for help and support options.'];
    if($cgSlug) { $found=false; foreach($faqs as $q=>$a) if(slugify($q)===$cgSlug) { cg_doc($q,'<p>'.cg_e($a).'</p><p><a href="'.cg_url('faq').'">← All questions</a></p>'); $found=true; } if(!$found) { http_response_code(404); cg_doc('Question not found','<a href="'.cg_url('faq').'">View FAQ</a>'); } }
    else { echo '<div class="cg-support"><div class="clover-support-hero"><h1>FAQ</h1><p>Find quick answers about playing on Splashy.</p></div><div class="clover-faq-grid">'; foreach($faqs as $q=>$a) echo '<a class="clover-faq-card" href="'.cg_e(cg_url('faq/'.slugify($q))).'"><span>?</span><div><h2>'.cg_e($q).'</h2><p>'.cg_e($a).'</p></div><b>›</b></a>'; echo '</div></div>'; }
} elseif($cgRoute==='contact') {
    echo '<div class="cg-support"><div class="clover-support-hero"><h1>Contact Us</h1><p>Have a question, suggestion or a problem to report? Find the available support options below.</p></div><section class="clover-editorial"><h2>Questions and support</h2><p>For help with a game, open its game page and use Report. For general information, browse the <a href="'.cg_url('faq').'">FAQ</a>.</p></section><section class="clover-editorial"><h2>General inquiries</h2>'.(cg_footer_description('contact')?:'<p>Found a broken game or something that needs our attention? Use Report on its game page and tell us what happened.</p>').'</section></div>';
} elseif(in_array($cgRoute,['about','privacy','terms','cookie-policy'])) {
    $content=cg_footer_description($cgRoute);
    if(!$content) {
        $content=match($cgRoute) {
            'about'=>'<p>Clover Games brings free browser games together in a simple, fast interface. Browse categories, discover a game and play without installing an app.</p><p>Enjoy quick challenges, save your favorites and discover something new on your computer, phone or tablet.</p><h2>Game Categories</h2><p><a href="'.cg_url('categories').'">Explore all categories</a></p><h2>Contact</h2><p>See our <a href="'.cg_url('contact').'">Contact Us page</a> for available support information.</p>',
            'privacy'=>'<p>This demo stores favorites and recently played games in your browser. Embedded games are provided by third parties and can have their own privacy practices.</p><p>The site owner should configure their complete privacy notice in the CMS before using this theme for a production website.</p>',
            'cookie-policy'=>'<p>The CMS can use session cookies for account features. This theme uses local browser storage to remember favorites and recently played games.</p><p>Embedded games may use their own cookies or storage. You can clear site data in your browser settings.</p>',
            default=>'<p>This is a demonstration of the Clover Green theme. Games and related content belong to their respective owners. The site owner should configure the applicable terms in the CMS.</p>'
        };
    }
    cg_doc($cgTitle,$content);
} elseif($cgRoute==='blogs' || $cgRoute==='blog') {
    if($cgRoute==='blog' && $cgSlug) {
        $post=cg_rows('SELECT title,post,date_created FROM gm_blogs WHERE url=? LIMIT 1','s',[$cgSlug]);
        if($post) cg_doc($post[0]['title'],'<p>'.cg_e($post[0]['date_created']).'</p>'.cg_safe_content(htmlspecialchars_decode($post[0]['post'])));
        else { http_response_code(404); cg_doc('Article not found','<a href="'.cg_url('blogs').'">Back to blog</a>'); }
    } else {
        cg_heading('Blog'); echo '<div class="clover-category-grid">';
        foreach(cg_rows('SELECT title,url,image,image_url,date_created FROM gm_blogs ORDER BY date_created DESC LIMIT 36') as $post) { $image=$post['image_url']?:$post['image']; if(!preg_match('~^https?://~i',(string)$image)) $image=cg_url((string)$image); echo '<a class="clover-category" href="'.cg_e(cg_url('blog/'.$post['url'])).'">'.($image?'<img loading="lazy" src="'.cg_e($image).'" alt="">':'').'<div><span><strong>'.cg_e($post['title']).'</strong><small>'.cg_e($post['date_created']).'</small></span></div></a>'; }
        echo '</div>';
    }
} elseif(in_array($cgRoute,['login','signup'])) {
    $_GET['p']=$cgRoute;
    $themeData['is_redirect_login'] = '';
    include ABSPATH.'assets/sources/'.($cgRoute==='login'?'login':'register').'.php';
    echo '<section class="clover-auth clover-editorial"><h1>'.cg_e($cgTitle).'</h1>'.($themeData['page_content']??'').'<p><a href="'.cg_url($cgRoute==='login'?'signup':'login').'">'.($cgRoute==='login'?'Create an account':'Already have an account? Sign in').'</a></p></section>';
    if (($themeData['is_recaptcha'] ?? '') === 'yes') echo '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
} else {
    http_response_code(404); cg_doc('Page not found','<p>We could not find this page.</p><a class="clover-button" href="'.cg_url().'">Explore games</a>');
}
?>
</main>
<?php require __DIR__.'/partials/footer.php'; ?>
<div id="clover-google-translate" aria-hidden="true"></div>
<div class="demo-language-status" id="demo-language-status" role="status" hidden></div><div class="cg-toast" id="clover-toast" role="status" hidden></div>
<dialog id="clover-report"><form method="dialog"><h2>Report this game</h2><label for="clover-report-reason">What happened?</label><select id="clover-report-reason"><option>Game does not load</option><option>Controls do not work</option><option>Inappropriate content</option><option>Other issue</option></select><p>Tell us what went wrong so we can check the game.</p><button value="cancel">Cancel</button><button type="button" id="clover-report-send" class="clover-button">Send report</button></form></dialog>
</body></html>
