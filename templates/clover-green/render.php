<?php
/** Clover Green: a presentation layer over the original GameMonetize CMS. */
if (!defined('ABSPATH') || !isset($GameMonetizeConnect)) { http_response_code(404); exit; }
require_once ABSPATH.'assets/includes/game-description.php';
require_once ABSPATH.'assets/includes/game-media.php';
require_once ABSPATH.'assets/includes/google-analytics.php';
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
$cgBrand = trim((string)($config['site_name'] ?? '')) ?: 'Clover Games';
$config['site_url'] = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $cgHost . $cgPrefix;
$config['theme_path'] = $cgBase . '/templates/clover-green';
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
function cg_home_games($page) {
    // Match the reference wall using games already present in this CMS catalog.
    $reference = json_decode(file_get_contents(__DIR__.'/reference-mosaic.json'), true) ?: [];
    if (!$reference) return cg_games('1','',[],160,'g.plays DESC, g.game_id DESC',($page-1)*160);
    $names = array_column($reference, 'name');
    $matches = cg_games('g.name IN ('.implode(',',array_fill(0,count($names),'?')).')',str_repeat('s',count($names)),$names,300,'g.game_id DESC');
    $map=[]; foreach($matches as $g) { $map[mb_strtolower($g['name'])]=$g; }
    $pinned=[];
    foreach($reference as $item) { $key=mb_strtolower($item['name']); if(isset($map[$key])) { $g=$map[$key]; $g['_clover_large']=$item['large']; $pinned[]=$g; unset($map[$key]); } }
    $start=($page-1)*160; $selected=array_slice($pinned,$start,160);
    if(count($selected)<160) {
        $ids=array_column($pinned,'game_id'); $where=$ids?'g.game_id NOT IN ('.implode(',',array_fill(0,count($ids),'?')).')':'1';
        $selected=array_merge($selected,cg_games($where,str_repeat('i',count($ids)),$ids,160-count($selected),'g.plays DESC, g.game_id DESC',max(0,$start-count($pinned))));
    }
    return $selected;
}
function cg_tile($g, $i = 0, $mosaic = true) {
    $large = $mosaic && ($g['_clover_large'] ?? in_array($i % 42, [0,1,4,5,8,11,13,30,42], true));
    $size = $large ? ' cg-tile--lg' : '';
    $load = $i < 18 ? 'eager' : 'lazy';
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
    echo '<div class="clover-category-grid">';
    foreach ($categories as $i => $c) {
        $cover = $c['cover'] ?: $c['image'];
        if (!preg_match('~^https?://~i', (string)$cover)) { $cover = cg_url((string)$cover); }
        echo '<a class="clover-category" href="'.cg_e(cg_url('category/'.cg_category_slug($c))).'"><img src="'.cg_e($cover).'" alt="" loading="lazy" width="512" height="288"><div><span class="clover-category-icon">'.['✦','◎','✿','♟','⚑','◆'][$i%6].'</span><span><strong>'.cg_e($c['name']).'</strong><small>'.number_format((int)$c['game_count']).' games</small></span><span class="clover-arrow">›</span></div></a>';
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
function cg_heading($title, $count = null) {
    echo '<div class="clover-list-heading"><h1 class="cg-page-title">'.cg_e($title).'</h1>';
    if ($count !== null) { echo '<span class="clover-count">'.number_format((int)$count).' games</span>'; }
    echo '</div>';
}
function cg_pagination($total, $size = 160) {
    global $cgPage, $cgPath;
    if ($total <= $size) return;
    echo '<nav class="clover-pagination" aria-label="Pages">';
    if ($cgPage > 1) echo '<a class="clover-button" href="'.cg_e(cg_url($cgPath).'?page='.($cgPage-1)).'">← Previous</a>';
    echo '<span>Page '.$cgPage.' of '.(int)ceil($total/$size).'</span>';
    if ($cgPage*$size < $total) echo '<a class="clover-button" href="'.cg_e(cg_url($cgPath).'?page='.($cgPage+1)).'">Next →</a>';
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
$cgTitles = ['home'=>'Free online games','categories'=>'All categories','tags'=>'All tags','new-games'=>'New Games','best-games'=>'Trending Games','featured-games'=>'Featured Games','favorite-games'=>'Favorites','played-games'=>'Recently played','about'=>'About','contact'=>'Contact Us','privacy'=>'Privacy Policy','terms'=>'Terms of Use','cookie-policy'=>'Cookie Policy','faq'=>'FAQ','blogs'=>'Blog','login'=>'Sign in','signup'=>'Sign up','search'=>'Search games'];
$cgAuthRoute = in_array($cgRoute, ['login','signup'], true);
if ($cgAuthRoute && is_logged()) { header('Location: '.cg_url(is_admin() ? 'admin' : '')); exit; }
if ($cgRoute === 'logout') { require ABSPATH.'assets/sources/logout.php'; exit; }
if ($cgRoute === 'login') {
    // The CMS login view inserts this query value as raw markup.
    // Clover only returns users to its own home page.
    unset($_GET['redirect_url']);
}
$cgTitle = $cgGame ? $cgGame['name'] : ($cgTitles[$cgRoute] ?? ucwords(str_replace('-', ' ', $cgSlug ?: $cgRoute)));
$cgAsset = cg_url('templates/clover-green');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=cg_e($cgTitle)?> | <?=cg_e($cgBrand)?></title><meta name="robots" content="noindex,nofollow,noarchive"><meta name="description" content="Discover free browser games on Clover Games. Explore games, categories and favorites on desktop, phone and tablet."><link rel="icon" href="<?=cg_e($cgAsset)?>/image/clover.svg" type="image/svg+xml"><link rel="preload" href="<?=cg_e($cgAsset)?>/fonts/inter-latin-400.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/reference-base.css?v=20261120s"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/reference-play.css?v=20261120s"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/clovy.css?v=20261120heartsize"><link rel="stylesheet" href="<?=cg_e($cgAsset)?>/css/clover-green.css?v=20261120details"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><meta property="og:image" content="<?=cg_e($config['site_url'].'/static/demo-experience/share/clover.jpg')?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?=cg_e($config['site_url'].'/static/demo-experience/share/clover.jpg')?>"><link rel="stylesheet" href="<?=cg_url('static/demo-experience/language.css?v=20261120s')?>"><script src="<?=cg_url('static/demo-experience/language.js?v=20261120s')?>" defer></script><script src="<?=cg_e($cgAsset)?>/js/clover-green.js?v=20261120interaction" defer></script><?=gm_ga4_public_markup($config['google_tag_id'] ?? '', $cgRoute)?></head>
<body class="cg-body cg-fill" data-origin="<?=cg_e($config['site_url'])?>" data-base="<?=cg_e($cgBase)?>" data-route="<?=cg_e($cgRoute)?>" data-nonce="<?=cg_e($_SESSION['clover_nonce'])?>">
<div class="cg-decor" aria-hidden="true"><?php for($i=1;$i<=9;$i++):?><span class="cg-clover cg-clover--<?=$i?>"></span><?php endfor?></div>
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
$cgLanguageMenu = '';
if (!$cgAuthRoute && !in_array($cgRoute, ['profile','setting'], true)) {
    $languages = ['en'=>'English','nl'=>'Nederlands','de'=>'Deutsch','fr'=>'Français','es'=>'Español','pt'=>'Português','hi'=>'Hindi (India)','ur'=>'Urdu (Pakistan)','tr'=>'Türkçe','id'=>'Bahasa Indonesia'];
    $flagCodes = ['en'=>'gb','nl'=>'nl','de'=>'de','fr'=>'fr','es'=>'es','pt'=>'pt','hi'=>'in','ur'=>'pk','tr'=>'tr','id'=>'id'];
    $flag = static fn($code) => '<img class="clover-language-flag" src="'.cg_e($cgAsset.'/image/language/'.$flagCodes[$code].'.png').'" alt="" width="24" height="24">';
    ob_start();
    echo '<details class="clover-language notranslate" translate="no"><summary aria-label="Language: English">'.$flag('en').'<span class="clover-language-label">English</span></summary><nav aria-label="Languages">';
    foreach ($languages as $code => $label) {
        echo '<button type="button" data-clover-lang="'.cg_e($code).'" lang="'.cg_e($code).'">'.$flag($code).'<span>'.cg_e($label).'</span></button>';
    }
    echo '<small>Google Translate</small></nav></details><div id="clover-google-translate" aria-hidden="true"></div>';
    $cgLanguageMenu = ob_get_clean();
}
echo strtr(file_get_contents(__DIR__.'/partials/header.html'), $cgShell + ['{{ACCOUNT_LINKS}}'=>$cgAuthLinks,'{{LANGUAGE_MENU}}'=>$cgLanguageMenu]); ?>
<div id="clover-mobile-menu" class="clover-mobile-menu" hidden><a href="<?=cg_url('random')?>">Random game</a><a href="<?=cg_url()?>">Home</a><a href="<?=cg_url('categories')?>">Categories</a><a href="<?=cg_url('new-games')?>">New Games</a><a href="<?=cg_url('best-games')?>">Trending</a><a href="<?=cg_url('favorite-games')?>">Favorites</a><a href="<?=cg_url('played-games')?>">Recently played</a><a href="<?=cg_url('blogs')?>">Blog</a><a href="<?=cg_url('faq')?>">FAQ</a><a href="<?=cg_url('contact')?>">Contact Us</a></div>
<main class="cg-main <?=in_array($cgRoute,['home','category','tag','new-games','best-games','featured-games','search','favorite-games','played-games'])?'clover-main--wall':''?>">
<?php
if ($cgRoute === 'home') {
    echo '<h1 class="sr-only">'.cg_e($cgBrand).' – free online games</h1>';
    $games = cg_home_games($cgPage);
    cg_grid($games);
    cg_pagination(cg_count());
    echo '<section class="cg-browse"><div class="cg-browse__head"><h2>Browse by Category</h2><p>Pick a category.</p></div>';
    cg_browse_cards();
    echo '<div class="clover-discovery-links"><a href="'.cg_url('categories').'">All categories</a><a href="'.cg_url('tags').'">Browse tags</a><a href="'.cg_url('new-games').'">Latest games</a></div></section>';
    echo '<section class="cg-home-seo clover-editorial"><h2>Free online games on '.cg_e($cgBrand).'</h2><p>Find your next favorite game and play directly in your browser. Explore racing, action, puzzles and more on your computer, phone or tablet.</p><h2>Top free games</h2><ol class="clover-top-games">';
    foreach(array_slice($games,0,10) as $g) { echo '<li><a href="'.cg_e(cg_game_url($g)).'">'.cg_e($g['name']).'</a></li>'; }
    echo '</ol><h2>Play with friends</h2><p>Browse our categories to discover games to share, quick challenges and new adventures. Save games with the heart button and find them again in Favorites.</p><h2>What is '.cg_e($cgBrand).'?</h2><p>A place to discover free online games, from quick puzzles to new adventures. Choose a game, press Play Now and enjoy playing in your browser.</p></section>';
} elseif ($cgRoute === 'categories') {
    cg_heading('All categories'); cg_category_cards();
    echo '<section class="clover-editorial"><h2>All Categories</h2><p>Explore '.count(cg_categories()).' game categories. Pick a category, discover something new and save your favorites for later.</p></section>';
} elseif ($cgRoute === 'tags') {
    cg_heading('All tags'); echo '<div class="clover-tags-grid">';
    $tagOffset = ($cgPage - 1) * 96;
    foreach(cg_rows('SELECT name,url,total_games FROM gm_tags WHERE url IS NOT NULL AND url<>\'\' ORDER BY name,id LIMIT 96 OFFSET ?', 'i', [$tagOffset]) as $t) { echo '<a class="clover-tag-card" href="'.cg_e(cg_url('tag/'.$t['url'])).'"><span class="clover-tag-art" aria-hidden="true">'.cg_tag_art($t['url']).'</span><strong>'.cg_e($t['name']).'</strong><small>'.(int)$t['total_games'].' games</small></a>'; }
    echo '</div>';
    $tagTotal = cg_rows("SELECT COUNT(*) AS total FROM gm_tags WHERE url IS NOT NULL AND url<>''");
    cg_pagination((int)($tagTotal[0]['total'] ?? 0), 96);
} elseif (in_array($cgRoute, ['category','tag','new-games','best-games','featured-games','search','favorite-games','played-games'])) {
    $where='1'; $types=''; $args=[]; $heading=$cgTitle; $description=''; $order='g.plays DESC, g.game_id DESC'; $collection='';
    if ($cgRoute==='category') {
        $cat=null; foreach(cg_categories() as $c) { if(cg_category_slug($c)===$cgSlug || slugify(preg_replace('/ Games$/i','',$c['name']))===$cgSlug) { $cat=$c; break; } }
        if($cat) { $heading=$cat['name']; $where='g.category=?'; $types='i'; $args=[(int)$cat['id']]; $description=cg_safe_content($cat['footer_description']??''); }
        else { $where='0'; http_response_code(404); }
    } elseif($cgRoute==='tag') {
        $tag=cg_rows('SELECT id,name,footer_description FROM gm_tags WHERE url=? LIMIT 1','s',[$cgSlug]);
        if($tag) { $heading=$tag[0]['name'].' Games'; $where="g.tags_ids LIKE ?"; $types='s'; $args=['%"'.$tag[0]['id'].'"%']; $description=cg_safe_content($tag[0]['footer_description']??''); }
        else { $where='0'; http_response_code(404); }
    } elseif($cgRoute==='new-games') { $order='g.date_added DESC, g.game_id DESC'; }
    elseif($cgRoute==='featured-games') { $where="g.featured='1'"; }
    elseif($cgRoute==='search') { $q=trim((string)($_GET['q']??$cgSlug)); $heading='Search: '.$q; $where="g.name LIKE ? ESCAPE '!'"; $types='s'; $args=['%'.cg_search_pattern($q).'%']; }
    elseif(in_array($cgRoute,['favorite-games','played-games'])) { $where='0'; $collection=$cgRoute==='favorite-games'?'favorites':'recent'; }
    $games=cg_games($where,$types,$args,160,$order,($cgPage-1)*160);
    $total=$collection?0:cg_count($where,$types,$args);
    cg_heading($heading, $collection ? null : $total);
    cg_grid($games,true,$collection);
    if($games && in_array($cgRoute,['category','tag'],true)) cg_related_links($cgRoute,$games);
    if(!$collection) cg_pagination($total);
    if(!$games) echo '<section class="cg-empty" id="clover-empty"><h2>'.($collection?'Your games will appear here':'No games found').'</h2><p>'.($collection?'Save a game with the heart button, or play a game to get started.':'Try another search or explore all categories.').'</p><a href="'.cg_url().'" class="clover-button">Explore games</a></section>';
    echo '<section class="clover-editorial"><h2>'.cg_e($heading).'</h2>'.($description?:'<p>Choose a game above and start playing. Discover related games, save your favorites and return whenever you want.</p>').'</section>';
} elseif($cgRoute==='game' && $cgGame) {
    $g=$cgGame; $data=gameData($g); $image=cg_image($g);
    $playUrl=(string)($data['file_url']??$data['file']??$g['file']);
    if(!preg_match('~^https?://~i',$playUrl)) $playUrl=cg_url('data-games/'.ltrim($playUrl,'/'));
    $related=cg_games('g.category=? AND g.game_id<>?','ii',[(int)$g['category'],(int)$g['game_id']],18);
    $excluded = [(int)$g['game_id'], ...array_map('intval', array_column($related, 'game_id'))];
    $placeholders = implode(',', array_fill(0, count($excluded), '?'));
    $moreGames = cg_games('g.game_id NOT IN ('.$placeholders.')',str_repeat('i',count($excluded)),$excluded,32);
    echo '<div class="clover-game-layout"><div class="clover-game-main"><section class="clover-player-card"><div id="clover-player" class="clover-player" data-game-id="'.(int)$g['game_id'].'" data-play-url="'.cg_e($playUrl).'" style="--game-cover:url(&quot;'.cg_e($image).'&quot;)"><div class="clover-player-bg" aria-hidden="true"><div class="gm-stage-preview" data-gm-preview="'.cg_e($g['wt_video'] ?? '').'"></div></div><div class="clover-launch"><img src="'.cg_e($image).'" width="192" height="144" alt="'.cg_e($g['name']).'"><h1>'.cg_e($g['name']).'</h1><button class="clover-play" data-play>Play Now <i class="fa-regular fa-circle-play" aria-hidden="true"></i></button></div></div><div class="clover-toolbar"><img src="'.cg_e($image).'" alt="" width="24" height="24"><span class="clover-toolbar-name">'.cg_e($g['name']).'</span><span class="clover-plays"><i class="fa-solid fa-gamepad"></i> '.number_format((int)$g['plays']).' plays</span><button data-vote="like" aria-label="Like"><i class="fa-regular fa-thumbs-up"></i> <span>'.(int)$g['like_count'].'</span></button><button data-vote="dislike" aria-label="Dislike"><i class="fa-regular fa-thumbs-down"></i> <span>'.(int)$g['dislike_count'].'</span></button><button data-favorite="'.(int)$g['game_id'].'" aria-label="Save to favorites" aria-pressed="false"><i class="fa-regular fa-heart"></i></button><button data-report><i class="fa-regular fa-flag"></i> Report</button><button class="clover-fullscreen" data-fullscreen>⛶ Fullscreen</button></div></section>';
    $walkthrough = gm_deferred_walkthrough($g);
    if ($walkthrough !== '') {
        echo '<section class="clover-editorial clover-game-walkthrough"><h2>'.cg_e($g['name']).' walkthrough</h2>'.$walkthrough.'</section>';
    }
    echo gm_deferred_game_media_assets();
    echo '</div><aside class="clover-game-rail" aria-label="Similar games">';
    foreach($related as $i=>$r) echo cg_tile($r,$i,false);
    echo '</aside></div><section class="clover-more-games" aria-label="More games"><h2>More games</h2>';
    cg_grid($moreGames, true);
    echo '</section>';
    cg_related_links('category', [$g]);
    $categoryMap = array_column(cg_categories(), null, 'id');
    $genre = $categoryMap[(int)$g['category']] ?? null;
    $genreUrl = $genre ? cg_url('category/'.cg_category_slug($genre)) : '';
    $supportsMobile = !empty($g['mobile']);
    $controls = trim((string)($g['instructions'] ?? ''));
    $controls = preg_replace('/^Controls(?:\s*:\s*|\s+)/i', '', $controls);
    $tagIds = json_decode((string)($g['tags_ids'] ?? ''), true);
    $tagIds = is_array($tagIds) ? array_slice(array_values(array_unique(array_filter(array_map('intval', $tagIds), fn($id) => $id > 0))), 0, 32) : [];
    $gameTags = [];
    $associated = [];
    if ($tagIds) {
        $slots = implode(',', array_fill(0, count($tagIds), '?'));
        $gameTags = cg_rows("SELECT name,url FROM gm_tags WHERE id IN ($slots) AND url<>'' ORDER BY name", str_repeat('i', count($tagIds)), $tagIds);
        $pattern = ',('.implode('|', $tagIds).'),';
        $associated = cg_rows(
            "SELECT category, COUNT(*) AS matches_count FROM gm_games
             WHERE published='1' AND category>0 AND game_id<>?
             AND CONCAT(',', REPLACE(REPLACE(REPLACE(REPLACE(tags_ids,'[',''),']',''),'\"',''),' ',''), ',') REGEXP ?
             GROUP BY category ORDER BY matches_count DESC, category LIMIT 8",
            'is', [(int)$g['game_id'], $pattern]
        );
    }
    if (!$associated && $genre && (int)$genre['game_count'] > 1) {
        $associated = [['category'=>(int)$genre['id'], 'matches_count'=>(int)$genre['game_count'] - 1]];
    }
    $rows = [
        ['fa-keyboard', 'Controls', $controls !== '' ? nl2br(cg_e($controls)) : 'See the in-game instructions.'],
        ['fa-display', 'Supported devices', $supportsMobile ? 'Computer, phone and tablet' : 'Computer'],
    ];
    if ($genre) {
        $rows[] = ['fa-shapes', 'Genre', '<a href="'.cg_e($genreUrl).'">'.cg_e($genre['name']).'</a>'];
    }
    if ((int)$g['date_added'] > 0) {
        $rows[] = ['fa-calendar-days', 'Added', cg_e(date('F j, Y', (int)$g['date_added']))];
    }
?>
<article class="clover-editorial clover-game-details">
    <header class="clover-details-intro">
        <img class="clover-details-cover" src="<?=cg_e($image)?>" alt="" width="180" height="180" loading="lazy">
        <div class="clover-details-copy">
            <nav class="clover-details-crumb" aria-label="Breadcrumb">
                <a href="<?=cg_url()?>">Games</a>
                <?php if ($genre): ?><span aria-hidden="true">›</span><a href="<?=cg_e($genreUrl)?>"><?=cg_e($genre['name'])?></a><?php endif; ?>
                <span aria-hidden="true">›</span><span aria-current="page"><?=cg_e($g['name'])?></span>
            </nav>
            <h2><?=cg_e($g['name'])?></h2>
            <div class="clover-game-description"><?=gm_render_game_description((string)$g['description'])?></div>
            <button type="button" class="clover-button clover-details-play" data-play><i class="fa-solid fa-play" aria-hidden="true"></i> Play Now</button>
        </div>
    </header>

    <section class="clover-details-section" aria-labelledby="clover-about-game">
        <h2 id="clover-about-game">About this game</h2>
        <dl class="clover-details-facts">
            <?php foreach ($rows as [$icon, $label, $value]): ?>
                <div class="clover-detail-fact">
                    <dt><i class="fa-solid <?=$icon?>" aria-hidden="true"></i> <?=cg_e($label)?></dt>
                    <dd><?=$value?></dd>
                </div>
            <?php endforeach; ?>
            <?php if ($gameTags): ?>
                <div class="clover-detail-fact clover-detail-fact--tags">
                    <dt><i class="fa-solid fa-tags" aria-hidden="true"></i> Tags</dt>
                    <dd class="clover-detail-tags">
                        <?php foreach ($gameTags as $tag): ?>
                            <a href="<?=cg_e(cg_url('tag/'.rawurlencode($tag['url'])))?>"><?=cg_e($tag['name'])?></a>
                        <?php endforeach; ?>
                    </dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="clover-details-section" aria-labelledby="clover-related-categories">
        <header class="clover-details-section-head">
            <h2 id="clover-related-categories">Related categories</h2>
            <a href="<?=cg_url('categories')?>">All categories <span aria-hidden="true">→</span></a>
        </header>
        <?php if ($associated): ?>
            <ul class="clover-detail-categories">
                <?php foreach ($associated as $match):
                    $category = $categoryMap[(int)$match['category']] ?? null;
                    if (!$category) continue;
                ?>
                    <li><a href="<?=cg_e(cg_url('category/'.cg_category_slug($category)))?>"><?=cg_e($category['name'])?> <span><?=number_format((int)$match['matches_count'])?></span></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="clover-details-section clover-details-faq" aria-labelledby="clover-game-faq">
        <h2 id="clover-game-faq">FAQ</h2>
        <details><summary>Can I play <?=cg_e($g['name'])?> on a phone?</summary>
            <p><?=$supportsMobile ? 'You can play this game on a phone, tablet or computer.' : 'This game is listed for computers.'?></p></details>
        <details><summary>Do I need to download <?=cg_e($g['name'])?>?</summary><p>Open the game in your browser with Play Now.</p></details>
        <details><summary>How do I exit fullscreen?</summary><p>Press Escape or select the fullscreen control again.</p></details>
    </section>
</article>
<?php
} elseif($cgRoute==='faq') {
    $faqs=['What is Clover Games?'=>'A collection of free online games you can play directly in your browser.','Do I need to download anything?'=>'Open a game and press Play Now. Games load directly in your browser.','Do I need an account to play?'=>'You can browse and play games without signing in. Favorites are saved in this browser.','Is Clover Games free to use?'=>'You can browse and play the available browser games for free.','How do I save my favorites?'=>'Select the heart on a game tile or game page. Your saved games appear in Favorites.','Can I play on a phone or tablet?'=>'Many games support mobile devices. Controls and compatibility depend on the game.','What if a game does not load?'=>'Refresh the page, check your connection and try another game. You can use the Report control on the game page.','How can I get in touch?'=>'Visit the Contact Us page for help and support options.'];
    if($cgSlug) { $found=false; foreach($faqs as $q=>$a) if(slugify($q)===$cgSlug) { cg_doc($q,'<p>'.cg_e($a).'</p><p><a href="'.cg_url('faq').'">← All questions</a></p>'); $found=true; } if(!$found) { http_response_code(404); cg_doc('Question not found','<a href="'.cg_url('faq').'">View FAQ</a>'); } }
    else { echo '<div class="cg-support"><div class="clover-support-hero"><h1>FAQ</h1><p>Find quick answers about playing on Clover Games.</p></div><div class="clover-faq-grid">'; foreach($faqs as $q=>$a) echo '<a class="clover-faq-card" href="'.cg_e(cg_url('faq/'.slugify($q))).'"><span>?</span><div><h2>'.cg_e($q).'</h2><p>'.cg_e($a).'</p></div><b>›</b></a>'; echo '</div></div>'; }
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
<?php echo strtr(file_get_contents(__DIR__.'/partials/footer.html'), $cgShell); ?>
<div class="demo-language-status" id="demo-language-status" role="status" hidden></div><div class="cg-toast" id="clover-toast" role="status" hidden></div>
<dialog id="clover-report"><form method="dialog"><h2>Report this game</h2><label for="clover-report-reason">What happened?</label><select id="clover-report-reason"><option>Game does not load</option><option>Controls do not work</option><option>Inappropriate content</option><option>Other issue</option></select><p>Tell us what went wrong so we can check the game.</p><button value="cancel">Cancel</button><button type="button" id="clover-report-send" class="clover-button">Send report</button></form></dialog>
</body></html>
