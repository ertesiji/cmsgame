<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
	exit;
}

$gpsOtherFixesPerformance = __DIR__ . '/performance-runtime.php';
require_once __DIR__ . '/username-onboarding.php';
require_once __DIR__ . '/recently-played.php';
if (is_file($gpsOtherFixesPerformance)) {
	require_once $gpsOtherFixesPerformance;
}

$gpsOtherFixesLocalization = __DIR__ . '/localization-bootstrap.php';
if (is_file($gpsOtherFixesLocalization)) {
	require_once $gpsOtherFixesLocalization;
}

$gpsOtherFixesSliderProvider = __DIR__ . '/admin-slider-provider.php';
if (is_file($gpsOtherFixesSliderProvider)) {
	require_once $gpsOtherFixesSliderProvider;
}

$gpsOtherFixesCrazyFirstSlider = __DIR__ . '/crazy-first-slider.php';
if (is_file($gpsOtherFixesCrazyFirstSlider)) {
	require_once $gpsOtherFixesCrazyFirstSlider;
}

$gpsOtherFixesCrazyPaintGuard = __DIR__ . '/crazy-paint-guard.php';
if (is_file($gpsOtherFixesCrazyPaintGuard)) {
	require_once $gpsOtherFixesCrazyPaintGuard;
}

$gpsOtherFixesCrazyLazyHome = __DIR__ . '/crazy-lazy-home-sliders.php';
if (is_file($gpsOtherFixesCrazyLazyHome)) {
	require_once $gpsOtherFixesCrazyLazyHome;
}

$gpsOtherFixesCrazySidebar = __DIR__ . '/crazy-sidebar-menu.php';
if (is_file($gpsOtherFixesCrazySidebar)) {
	require_once $gpsOtherFixesCrazySidebar;
}

$gpsOtherFixesPokiCompactMenu = __DIR__ . '/poki-compact-menu.php';
if (is_file($gpsOtherFixesPokiCompactMenu)) {
	require_once $gpsOtherFixesPokiCompactMenu;
}

$gpsOtherFixesCrazyFooter = __DIR__ . '/crazy-footer-layout.php';
if (is_file($gpsOtherFixesCrazyFooter)) {
	require_once $gpsOtherFixesCrazyFooter;
}

$gpsOtherFixesCrazyRandomCard = __DIR__ . '/crazy-random-card.php';
if (is_file($gpsOtherFixesCrazyRandomCard)) {
	require_once $gpsOtherFixesCrazyRandomCard;
}

$gpsOtherFixesCrazyTopMenu = __DIR__ . '/crazy-top-menu.php';
if (is_file($gpsOtherFixesCrazyTopMenu)) {
	require_once $gpsOtherFixesCrazyTopMenu;
}

$gpsOtherFixesCrazyAccountHub = __DIR__ . '/crazy-account-hub.php';
if (is_file($gpsOtherFixesCrazyAccountHub)) {
	require_once $gpsOtherFixesCrazyAccountHub;
}

$gpsOtherFixesCrazyAccountEngagement = __DIR__ . '/crazy-account-engagement.php';
if (is_file($gpsOtherFixesCrazyAccountEngagement)) {
	require_once $gpsOtherFixesCrazyAccountEngagement;
}

$gpsOtherFixesCrazyGamePlayer = __DIR__ . '/crazy-game-player.php';
if (is_file($gpsOtherFixesCrazyGamePlayer)) {
	require_once $gpsOtherFixesCrazyGamePlayer;
}

$gpsOtherFixesCrazyReadableText = __DIR__ . '/crazy-readable-text.php';
if (is_file($gpsOtherFixesCrazyReadableText)) {
	require_once $gpsOtherFixesCrazyReadableText;
}

$gpsOtherFixesCrazyMobileQr = __DIR__ . '/crazy-mobile-qr.php';
if (is_file($gpsOtherFixesCrazyMobileQr)) {
	require_once $gpsOtherFixesCrazyMobileQr;
}

$gpsOtherFixesCrazyMobileKids = __DIR__ . '/crazy-mobile-kids.php';
if (is_file($gpsOtherFixesCrazyMobileKids)) {
	require_once $gpsOtherFixesCrazyMobileKids;
}

$gpsOtherFixesThemeSwitcher = __DIR__ . '/pro-theme-switcher.php';
if (is_file($gpsOtherFixesThemeSwitcher)) {
	require_once $gpsOtherFixesThemeSwitcher;
}

// The administrator preview helper above applies its browser-only theme before
// this check. Poki PRO owns an independent mosaic renderer, so load it from the
// installed Other Fixes package before the Home source is built. Every other
// theme, including Poki Classic, remains completely untouched.
$gpsOtherFixesActiveTheme = strtolower(trim((string)($config['site_theme'] ?? '')));
if ($gpsOtherFixesActiveTheme === 'poki-pro' && (string)($_GET['p'] ?? 'home') !== 'admin') {
	$gpsOtherFixesPokiProShowcase = dirname(__DIR__) . '/professional_showcase/bootstrap.php';
	if (is_file($gpsOtherFixesPokiProShowcase)) {
		require_once $gpsOtherFixesPokiProShowcase;
	}
}

$gpsOtherFixesKiziProSearch = __DIR__ . '/kizi-pro-search.php';
if (is_file($gpsOtherFixesKiziProSearch)) {
	require_once $gpsOtherFixesKiziProSearch;
}

$gpsOtherFixesKiziProHomeLayout = __DIR__ . '/kizi-pro-home-layout.php';
if (is_file($gpsOtherFixesKiziProHomeLayout)) {
	require_once $gpsOtherFixesKiziProHomeLayout;
}

if (!function_exists('gps_other_fixes_clear_public_html_cache')) {
	function gps_other_fixes_clear_public_html_cache($theme = ''): int
	{
		$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'site'));
		$hostHash = hash('sha256', $host);
		$tempRoot = rtrim(sys_get_temp_dir(), '/\\');
		$removed = 0;
		$directories = glob($tempRoot . '/gps-pagespeed-html-v3-*-' . $hostHash, GLOB_ONLYDIR);
		if (is_array($directories)) {
			foreach ($directories as $directory) {
				$realDirectory = realpath($directory);
				if ($realDirectory === false
					|| dirname($realDirectory) !== realpath($tempRoot)
					|| strpos(basename($realDirectory), 'gps-pagespeed-html-v3-') !== 0) {
					continue;
				}
				$files = glob($realDirectory . '/*');
				if (is_array($files)) {
					foreach ($files as $file) {
						if (is_file($file) && @unlink($file)) {
							$removed++;
						}
					}
				}
				@rmdir($realDirectory);
			}
		}

		$theme = strtolower(trim((string)$theme));
		if (preg_match('/^[a-z0-9_-]+$/', $theme) === 1) {
			$stateFile = $tempRoot . '/gps-other-fixes-theme-' . $hostHash . '.txt';
			$temporary = $stateFile . '.' . bin2hex(random_bytes(5)) . '.tmp';
			if (@file_put_contents($temporary, $theme, LOCK_EX) !== false) {
				@rename($temporary, $stateFile);
			}
			@unlink($temporary);
		}

		return $removed;
	}
}

if (!function_exists('gps_other_fixes_new_badge')) {
	function gps_other_fixes_new_badge($dateAdded): string
	{
		$publishedAt = is_numeric($dateAdded)
			? (int)$dateAdded
			: (int)(strtotime(trim((string)$dateAdded)) ?: 0);
		$now = time();

		if ($publishedAt <= 0 || $publishedAt > $now || ($now - $publishedAt) > 86400) {
			return '';
		}

		return "<span class='new_icon'></span>";
	}
}

if (!function_exists('gps_other_fixes_normalize_search_card_markup')) {
	function gps_other_fixes_normalize_search_card_markup($markup): string
	{
		global $config;

		$markup = (string)$markup;
		if (($config['site_theme'] ?? '') !== 'y8-pro') {
			return $markup;
		}

		$openingLinks = preg_match_all('/<a\b/i', $markup);
		$closingLinks = preg_match_all('/<\/a\s*>/i', $markup);
		if ($openingLinks === false || $closingLinks === false || $openingLinks <= $closingLinks) {
			return $markup;
		}

		$lastWrapperClose = strripos($markup, '</div>');
		if ($lastWrapperClose === false) {
			return $markup;
		}

		return substr($markup, 0, $lastWrapperClose)
			. "    </a>\n"
			. substr($markup, $lastWrapperClose);
	}
}

if (!function_exists('gps_other_fixes_google_tag_id')) {
	function gps_other_fixes_google_tag_id($value): string
	{
		$value = strtoupper(trim((string)$value));
		return preg_match('/^(?:G|GT|AW)-[A-Z0-9]+$/', $value) ? $value : '';
	}

	function gps_other_fixes_google_tag_admin_field($value): string
	{
		$value = htmlspecialchars(gps_other_fixes_google_tag_id($value), ENT_QUOTES, 'UTF-8');
		return '<span class="_tr5 _yt5 color-grey">Google tag ID</span>'
			. '<div class="_input-box"><input class="_text-input" type="text" name="ss_google_tag_id" value="' . $value . '" placeholder="G-XXXXXXXXXX"></div>'
			. '<p class="_tr5 color-grey" style="font-size:12px;margin:4px 0 12px;">Optional PRO setting. <a href="https://analytics.google.com/analytics/web/" target="_blank" rel="noopener noreferrer">Get your Google tag ID</a>. Leave empty to load no Google tag code.</p>';
	}

	function gps_other_fixes_google_tag_markup($value): string
	{
		$tagId = gps_other_fixes_google_tag_id($value);
		if ($tagId === '') {
			return '';
		}
		$escaped = htmlspecialchars($tagId, ENT_QUOTES, 'UTF-8');
		return '<script async src="https://www.googletagmanager.com/gtag/js?id=' . rawurlencode($tagId) . '"></script>'
			. '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
			. 'gtag("js",new Date());gtag("config","' . $escaped . '");</script>';
	}
}

if (!function_exists('gps_other_fixes_y8_home_slider_lead_card')) {
	function gps_other_fixes_y8_home_slider_lead_card($title, $url, $image, $count): string
	{
		global $config;
		if (($config['site_theme'] ?? '') !== 'y8-pro') {
			return '';
		}

		$title = trim((string)$title);
		$url = trim((string)$url);
		$image = trim((string)$image);
		if ($title === '' || $url === '' || $image === '') {
			return '';
		}

		$safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
		$safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
		$safeImage = htmlspecialchars($image, ENT_QUOTES, 'UTF-8');

		return '<li class="post splide__slide item_game slider_item gps-y8-slider-lead">'
			. '<a href="' . $safeUrl . '" class="gps-y8-slider-lead-link" title="' . $safeTitle . '">'
			. '<img src="' . $safeImage . '" alt="' . $safeTitle . '" width="300" height="129" loading="lazy" decoding="async" data-slider-lead="1">'
			. '<span class="gps-y8-slider-lead-text"><strong>' . $safeTitle . '</strong>'
			. '<small>' . number_format(max(0, (int)$count)) . ' games</small>'
			. '<span class="gps-y8-slider-lead-action">Explore</span></span>'
			. '</a></li>';
	}
}

if (!function_exists('gps_other_fixes_poki_full_card_markup')) {
	function gps_other_fixes_poki_full_card_markup(): string
	{
		global $config;
		$theme = strtolower(trim((string)($config['site_theme'] ?? '')));
		$universalRuntime = '';
		$universalRuntime .= gps_other_fixes_recently_played_runtime();
		if (function_exists('gps_other_fixes_pro_social_runtime')) {
			$universalRuntime .= gps_other_fixes_pro_social_runtime();
		}
		if (in_array($theme, ['crazygames-pro', 'y8-pro', 'kizi-pro', 'poki-pro'], true)
			&& function_exists('gps_other_fixes_deferred_account_loader')) {
			$universalRuntime .= gps_other_fixes_deferred_account_loader($theme);
		}
		$page = (string)($_GET['p'] ?? 'home');
		$pokiDiscoveryPages = ['home', 'new-games', 'best-games', 'featured-games', 'played-games', 'favorite-games', 'search', 'categories', 'tags', 'tagspage', 'category', 'tag'];
		if ($theme === 'poki-pro' && in_array($page, $pokiDiscoveryPages, true)
			&& function_exists('gps_other_fixes_deferred_player_hub_loader')) {
			$universalRuntime .= gps_other_fixes_deferred_player_hub_loader($theme);
		}
		if (function_exists('gps_other_fixes_pro_theme_switcher_runtime')) {
			$universalRuntime .= gps_other_fixes_pro_theme_switcher_runtime();
		}
		if (function_exists('gps_other_fixes_kizi_pro_search_runtime')) {
			$universalRuntime .= gps_other_fixes_kizi_pro_search_runtime();
		}
		if (function_exists('gps_other_fixes_kizi_pro_home_layout_runtime')) {
			$universalRuntime .= gps_other_fixes_kizi_pro_home_layout_runtime();
		}
		if (function_exists('gps_other_fixes_kizi_pro_pages_runtime')) {
			$universalRuntime .= gps_other_fixes_kizi_pro_pages_runtime();
		}
		if (function_exists('gps_other_fixes_crazy_readable_text_runtime')) {
			$universalRuntime .= gps_other_fixes_crazy_readable_text_runtime();
		}
		if ($theme === 'poki-like' && $page === 'play') {
			$universalRuntime .= '<style id="gps-other-fixes-poki-classic-game-images">'
				. '#gamePlay-content{isolation:isolate!important;background:#17324d!important}'
				. '#gamePlay-content:after{content:"";position:absolute;z-index:-1;inset:0;pointer-events:none;background:radial-gradient(circle at 50% 42%,rgba(255,255,255,.2),transparent 34%),linear-gradient(180deg,rgba(9,41,62,.12),rgba(9,41,62,.42))}'
				. '#gamePlay-content>.gamePlay-bg{z-index:-2!important;inset:-3%!important;width:106%!important;height:106%!important;object-position:center!important;filter:blur(15px) saturate(1.12) contrast(1.04) brightness(.82)!important;transform:scale(1.035)!important}'
				. '.gamePlay-icon{width:160px!important;height:120px!important;min-width:160px!important;min-height:120px!important;border:3px solid rgba(255,255,255,.94)!important;border-radius:20px!important;background-color:#fff!important;background-size:cover!important;background-position:center!important;box-shadow:0 16px 38px rgba(0,35,55,.38),0 0 0 6px rgba(255,255,255,.13)!important}'
				. '.play-game-list-grid-container .play-game-post{position:relative;border-color:rgba(255,255,255,.9)!important;border-radius:16px!important;box-shadow:0 5px 12px rgba(21,115,127,.2),inset 0 0 0 1px rgba(7,156,244,.08)!important;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease!important}'
				. '.play-game-list-grid-container .play-game-post>a{display:block;overflow:hidden;border-radius:14px}'
				. '.play-game-list-grid-container .play-game-post img{object-position:center!important;filter:saturate(1.08) contrast(1.04)!important;transform:scale(1.01);transition:filter .2s ease,transform .24s ease!important}'
				. '.play-game-list-grid-container .play-game-post:hover{z-index:3;border-color:#fff!important;box-shadow:0 11px 25px rgba(21,115,127,.32),0 0 0 3px rgba(7,156,244,.28)!important;transform:translateY(-3px) scale(1.025)}'
				. '.play-game-list-grid-container .play-game-post:hover img{filter:saturate(1.16) contrast(1.06)!important;transform:scale(1.055)}'
				. '@media(max-width:560px){.gamePlay-icon{width:128px!important;height:96px!important;min-width:128px!important;min-height:96px!important;border-radius:16px!important}}'
				. '</style>';
		}
		if (($config['site_theme'] ?? '') === 'crazygames-pro') {
			$isPublicRoute = (string)($_GET['p'] ?? 'home') !== 'admin';
			$runtime = function_exists('gps_other_fixes_crazy_paint_guard_runtime')
				? gps_other_fixes_crazy_paint_guard_runtime()
				: '';
			$runtime .= $isPublicRoute
				? '<style id="gps-other-fixes-crazy-first-paint">html,body{background-color:#0b102c!important;background-image:linear-gradient(180deg,#0d122f 0%,#0c112d 52%,#0a0f29 100%)!important;background-attachment:fixed!important;color:#f8f8ff!important}</style>'
				: '';
			$runtime .= function_exists('gps_other_fixes_crazy_first_slider_runtime')
				? gps_other_fixes_crazy_first_slider_runtime()
				: '';
			if (function_exists('gps_other_fixes_crazy_lazy_slider_runtime')) {
				$runtime .= gps_other_fixes_crazy_lazy_slider_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_sidebar_runtime')) {
				$runtime .= gps_other_fixes_crazy_sidebar_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_footer_runtime')) {
				$runtime .= gps_other_fixes_crazy_footer_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_random_card_runtime')) {
				$runtime .= gps_other_fixes_crazy_random_card_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_top_menu_runtime')) {
				$runtime .= gps_other_fixes_crazy_top_menu_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_game_player_runtime')) {
				$runtime .= gps_other_fixes_crazy_game_player_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_mobile_qr_runtime')) {
				$runtime .= gps_other_fixes_crazy_mobile_qr_runtime();
			}
			if (function_exists('gps_other_fixes_crazy_mobile_kids_runtime')) {
				$runtime .= gps_other_fixes_crazy_mobile_kids_runtime();
			}
			if (function_exists('gps_other_fixes_slider_image_admin_runtime')) {
				$runtime .= gps_other_fixes_slider_image_admin_runtime();
			}
			$markup = $runtime . $universalRuntime;
			return function_exists('gps_other_fixes_optimize_runtime_markup')
				? gps_other_fixes_optimize_runtime_markup($markup) : $markup;
		}
		if (($config['site_theme'] ?? '') === 'y8-pro') {
			$markup = $universalRuntime . '<style id="gps-other-fixes-y8-side-games">'
				. '.gps-y8-home-sliders .splide .slider_item:not(.gps-y8-slider-lead){flex:0 0 173px!important;width:173px!important;height:129px!important;margin-right:12px!important;}'
				. '.gps-y8-home-sliders .splide__list{height:129px!important;min-height:129px!important;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead{position:relative;flex:0 0 300px!important;width:300px!important;height:129px!important;margin-right:12px!important;background:#111!important;border-radius:10px;overflow:hidden;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-link{position:relative;display:block;width:100%;height:100%;overflow:hidden;color:#fff;text-decoration:none;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-link:after{position:absolute;inset:0;content:"";background:linear-gradient(90deg,rgba(0,0,0,.8) 0%,rgba(0,0,0,.42) 55%,rgba(0,0,0,.08) 100%);}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead img{display:block;width:100%!important;height:100%!important;object-fit:cover!important;transition:transform .18s ease;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-text{position:absolute;z-index:2;left:18px;top:50%;display:flex;max-width:62%;transform:translateY(-50%);flex-direction:column;align-items:flex-start;color:#fff;text-shadow:0 1px 5px rgba(0,0,0,.65);}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-text strong{display:block;max-width:100%;font-size:23px;line-height:1.05;font-weight:900;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-text small{margin-top:5px;font-size:12px;line-height:1;font-weight:800;color:#fff;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-action{margin-top:11px;padding:5px 11px;border-radius:999px;background:#d60000;font-size:12px;line-height:1;font-weight:900;color:#fff;}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-link:hover img,.gps-y8-home-sliders .gps-y8-slider-lead-link:focus-visible img{transform:scale(1.035);}'
				. '.gps-y8-home-sliders .gps-y8-slider-lead-link:hover .gps-y8-slider-lead-action,.gps-y8-home-sliders .gps-y8-slider-lead-link:focus-visible .gps-y8-slider-lead-action{background:#ff2020;}'
				. '@media (min-width:1101px){'
				. '#game-col>.game-info>.game-left,#game-col>.game-info>.game-right{display:flex!important;width:144px;align-items:flex-start;background:transparent!important;}'
				. '#game-col .game-left .relategames,#game-col .game-right .relategames{width:144px;height:auto;max-height:none;padding:0;background:transparent!important;border-radius:0;box-shadow:none;}'
				. '#game-col .relategames>ul{margin-top:8px;}'
				. '#game-col .relategames li a{margin:0 0 10px;padding:0;background:transparent!important;color:#212121;transition:color .16s ease;}'
				. '#game-col .relategames li img{display:block;width:128px;height:96px;object-fit:cover;border:2px solid #dedede;border-radius:10px;background:transparent;box-sizing:border-box;transition:border-color .16s ease,box-shadow .16s ease;}'
				. '#game-col .relategames .post-name{display:block!important;width:128px!important;max-width:128px;color:#212121!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;transition:color .16s ease;}'
				. '#game-col .relategames li a:hover,#game-col .relategames li a:focus-visible,#game-col .relategames li a:hover .post-name,#game-col .relategames li a:focus-visible .post-name{color:#d60000!important;}'
				. '#game-col .relategames li a:hover img,#game-col .relategames li a:focus-visible img{border-color:#d60000;box-shadow:0 0 0 2px rgba(214,0,0,.12);}'
				. '}'
				. '@media (max-width:1100px){#game-col>.game-info>.game-left,#game-col>.game-info>.game-right{display:none!important;}}'
				. '</style>';
			return function_exists('gps_other_fixes_optimize_runtime_markup')
				? gps_other_fixes_optimize_runtime_markup($markup) : $markup;
		}
		if (($config['site_theme'] ?? '') !== 'poki-pro') {
			return function_exists('gps_other_fixes_optimize_runtime_markup')
				? gps_other_fixes_optimize_runtime_markup($universalRuntime) : $universalRuntime;
		}

		$pokiCompactMenu = function_exists('gps_other_fixes_poki_compact_menu_runtime')
			? gps_other_fixes_poki_compact_menu_runtime()
			: '';
		$markup = $universalRuntime . $pokiCompactMenu . '<style id="gps-other-fixes-poki-full-cards">'
			. '.poki-home-mosaic>.post>.game-item{display:block;width:100%;height:100%;background:#fff;}'
			. '.poki-home-mosaic>.post>.game-item>img{display:block;width:100%;height:100%;min-height:0;aspect-ratio:auto;object-fit:contain;background:#fff;}'
			. 'html.gps-showcase-poki-home .gps-sp-poki-band{grid-auto-flow:row;box-sizing:border-box;width:100%;max-width:100%;gap:16px!important;overflow-x:auto;overflow-y:hidden;overscroll-behavior-inline:contain;scroll-snap-type:x proximity;scrollbar-width:thin;scrollbar-color:#079cf4 rgba(255,255,255,.42);}'
			. 'html.gps-showcase-poki-home .gps-sp-poki-band>.gps-sp-poki-card{box-sizing:border-box;width:114px!important;height:114px!important;min-width:114px!important;max-width:114px!important;aspect-ratio:1/1!important;scroll-snap-align:start;}'
			. 'html.gps-showcase-poki-home .gps-sp-poki-band>.gps-sp-poki-card img{display:block;width:100%!important;height:100%!important;object-fit:cover!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening,html.gps-showcase-poki-home .poki-band-grid{grid-template-columns:repeat(8,114px)!important;grid-template-rows:repeat(3,114px)!important;justify-content:safe center;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-hero-a,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-main{grid-column:1/4!important;grid-row:1/4!important;width:374px!important;height:374px!important;min-width:374px!important;max-width:374px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a1,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-a{grid-column:4!important;grid-row:1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a2,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-b{grid-column:5!important;grid-row:1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a3,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-c{grid-column:4!important;grid-row:2!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a4,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-d{grid-column:5!important;grid-row:2!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a5,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-e{grid-column:4!important;grid-row:3!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-a6,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-f{grid-column:5!important;grid-row:3!important;}'
			. 'html.gps-showcase-poki-home .poki-band-opening .poki-slot-hero-b,html.gps-showcase-poki-home .poki-band-grid .poki-slot-grid-hero{grid-column:6/9!important;grid-row:1/4!important;width:374px!important;height:374px!important;min-width:374px!important;max-width:374px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-showcase{grid-template-columns:repeat(6,114px)!important;grid-template-rows:repeat(2,114px)!important;justify-content:safe center;}'
			. 'html.gps-showcase-poki-home .poki-band-showcase>.gps-sp-poki-card{grid-row:1/3!important;width:244px!important;height:244px!important;min-width:244px!important;max-width:244px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-showcase .poki-slot-feature-main{grid-column:1/3!important;}html.gps-showcase-poki-home .poki-band-showcase .poki-slot-popular-main{grid-column:3/5!important;}html.gps-showcase-poki-home .poki-band-showcase .poki-slot-family-main{grid-column:5/7!important;}'
			. 'html.gps-showcase-poki-home .poki-band-strip{grid-template-columns:repeat(10,114px)!important;grid-template-rows:114px!important;justify-content:safe center;}'
			. 'html.gps-showcase-poki-home .poki-band-strip>.gps-sp-poki-card{grid-column:auto!important;grid-row:1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-story{grid-template-columns:repeat(7,114px)!important;grid-template-rows:repeat(3,114px)!important;justify-content:safe center;}'
			. 'html.gps-showcase-poki-home .poki-band-story .poki-slot-story-hero{grid-column:1/4!important;grid-row:1/4!important;width:374px!important;height:374px!important;min-width:374px!important;max-width:374px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-story .poki-slot-story-main{grid-column:4/6!important;grid-row:1/3!important;width:244px!important;height:244px!important;min-width:244px!important;max-width:244px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .poki-band-story .poki-slot-story-a{grid-column:4!important;grid-row:3!important;}html.gps-showcase-poki-home .poki-band-story .poki-slot-story-b{grid-column:5!important;grid-row:3!important;}'
			. 'html.gps-showcase-poki-home .poki-band-story .poki-slot-story-wide{grid-column:6/8!important;grid-row:1/3!important;width:244px!important;height:244px!important;min-width:244px!important;max-width:244px!important;aspect-ratio:1/1!important;}'
			. 'html.gps-showcase-poki-home .gps-sp-poki-band::-webkit-scrollbar{height:7px;}html.gps-showcase-poki-home .gps-sp-poki-band::-webkit-scrollbar-track{border-radius:8px;background:rgba(255,255,255,.42);}html.gps-showcase-poki-home .gps-sp-poki-band::-webkit-scrollbar-thumb{border-radius:8px;background:#079cf4;}'
			. '</style>';
		return function_exists('gps_other_fixes_optimize_runtime_markup')
			? gps_other_fixes_optimize_runtime_markup($markup) : $markup;
	}
}

require_once __DIR__ . '/achievement-share.php';
require_once __DIR__ . '/player-community.php';

if (!function_exists('gps_other_fixes_player_hub_runtime')) {
	function gps_other_fixes_player_hub_escape($value): string
	{
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	}

	function gps_other_fixes_player_hub_table_exists(string $table): bool
	{
		global $GameMonetizeConnect;
		static $known = [];
		if (isset($known[$table])) {
			return $known[$table];
		}
		if (!($GameMonetizeConnect instanceof mysqli) || preg_match('/^[a-z0-9_]+$/i', $table) !== 1) {
			return $known[$table] = false;
		}
		$result = @$GameMonetizeConnect->query("SHOW TABLES LIKE '" . $GameMonetizeConnect->real_escape_string($table) . "'");
		return $known[$table] = $result instanceof mysqli_result && $result->num_rows > 0;
	}

	function gps_other_fixes_player_hub_rows(string $sql): array
	{
		global $GameMonetizeConnect;
		if (!($GameMonetizeConnect instanceof mysqli)) {
			return [];
		}
		$result = @$GameMonetizeConnect->query($sql);
		if (!($result instanceof mysqli_result)) {
			return [];
		}
		$rows = [];
		while ($row = $result->fetch_assoc()) {
			$rows[] = $row;
		}
		$result->free();
		return $rows;
	}

	function gps_other_fixes_player_hub_user_id(): int
	{
		global $userData;
		return function_exists('is_logged') && is_logged() ? max(0, (int)($userData['id'] ?? 0)) : 0;
	}

	function gps_other_fixes_player_hub_is_public_route(): bool
	{
		$path = trim((string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? ''), '/');
		$first = strtolower((string)(explode('/', $path, 2)[0] ?? ''));
		$page = strtolower(trim((string)($_GET['p'] ?? 'home')));
		$blocked = ['login', 'admin', 'administration', 'dashboard', 'setting'];
		return !in_array($first, $blocked, true) && !in_array($page, $blocked, true);
	}

	function gps_other_fixes_player_hub_snapshot(int $userId): array
	{
		$snapshot = [
			'today_unique' => 0,
			'week_unique' => 0,
			'month_unique' => 0,
			'year_unique' => 0,
			'unique_games' => 0,
			'total_points' => 0,
			'achievements' => [],
			'leaderboards' => [],
			'community' => [
				'likes' => 0,
				'dislikes' => 0,
				'votes' => 0,
				'rating' => 0.0,
				'active_players' => 0,
			],
		];
		if (defined('GAMES')) {
			$ratings = gps_other_fixes_player_hub_rows(
				'SELECT COALESCE(SUM(like_count),0) AS likes,COALESCE(SUM(dislike_count),0) AS dislikes '
				. 'FROM ' . GAMES . ' WHERE published=1'
			);
			$likes = max(0, (int)($ratings[0]['likes'] ?? 0));
			$dislikes = max(0, (int)($ratings[0]['dislikes'] ?? 0));
			$votes = $likes + $dislikes;
			$snapshot['community']['likes'] = $likes;
			$snapshot['community']['dislikes'] = $dislikes;
			$snapshot['community']['votes'] = $votes;
			$snapshot['community']['rating'] = $votes > 0 ? round(($likes / $votes) * 5, 1) : 0.0;
		}
		if (!gps_other_fixes_player_hub_table_exists('gm_crazy_pro_activity')) {
			return $snapshot;
		}
		$communityActivity = gps_other_fixes_player_hub_rows('SELECT COUNT(DISTINCT user_id) AS active_players FROM gm_crazy_pro_activity');
		$snapshot['community']['active_players'] = max(0, (int)($communityActivity[0]['active_players'] ?? 0));
		if ($userId > 0) {
			$periods = gps_other_fixes_player_hub_rows(
				'SELECT '
				. 'COUNT(DISTINCT CASE WHEN played_on=UTC_DATE() THEN game_id END) AS today_unique,'
				. 'COUNT(DISTINCT CASE WHEN played_on>=DATE_SUB(UTC_DATE(),INTERVAL WEEKDAY(UTC_DATE()) DAY) THEN game_id END) AS week_unique,'
				. "COUNT(DISTINCT CASE WHEN played_on>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01') THEN game_id END) AS month_unique,"
				. 'COUNT(DISTINCT CASE WHEN played_on>=MAKEDATE(YEAR(UTC_DATE()),1) THEN game_id END) AS year_unique,'
				. 'COUNT(DISTINCT game_id) AS unique_games,COALESCE(SUM(points),0) AS total_points '
				. "FROM gm_crazy_pro_activity WHERE user_id={$userId}"
			);
			$profile = gps_other_fixes_player_hub_table_exists('gm_crazy_pro_profiles')
				? gps_other_fixes_player_hub_rows("SELECT total_points,unique_games FROM gm_crazy_pro_profiles WHERE user_id={$userId} LIMIT 1") : [];
			$achievements = gps_other_fixes_player_hub_table_exists('gm_crazy_pro_achievements')
				? gps_other_fixes_player_hub_rows("SELECT achievement_key FROM gm_crazy_pro_achievements WHERE user_id={$userId}") : [];
			foreach (['today_unique', 'week_unique', 'month_unique', 'year_unique', 'unique_games', 'total_points'] as $metric) {
				$snapshot[$metric] = (int)($periods[0][$metric] ?? 0);
			}
			$snapshot['unique_games'] = max($snapshot['unique_games'], (int)($profile[0]['unique_games'] ?? 0));
			$snapshot['total_points'] = max($snapshot['total_points'], (int)($profile[0]['total_points'] ?? 0));
			$snapshot['achievements'] = array_column($achievements, 'achievement_key');
		}
		if (defined('ACCOUNTS') && defined('USERS')) {
			$conditions = [
				'today' => 'a.played_on=UTC_DATE()',
				'week' => 'a.played_on>=DATE_SUB(UTC_DATE(),INTERVAL WEEKDAY(UTC_DATE()) DAY)',
				'month' => "a.played_on>=DATE_FORMAT(UTC_DATE(),'%Y-%m-01')",
				'year' => 'a.played_on>=MAKEDATE(YEAR(UTC_DATE()),1)',
				'all' => '1=1',
			];
			foreach ($conditions as $period => $condition) {
				$snapshot['leaderboards'][$period] = gps_other_fixes_player_hub_rows(
					'SELECT a.user_id,COALESCE(NULLIF(ac.name,\'\'),NULLIF(ac.username,\'\'),CONCAT(\'Player \',a.user_id)) AS player_name,'
					. 'ac.avatar_id,COALESCE(u.gender,1) AS gender,SUM(a.points) AS score FROM gm_crazy_pro_activity a '
					. 'LEFT JOIN ' . ACCOUNTS . ' ac ON ac.id=a.user_id LEFT JOIN ' . USERS . ' u ON u.user_id=a.user_id WHERE ' . $condition . ' '
					. 'GROUP BY a.user_id,ac.name,ac.username,ac.avatar_id,u.gender ORDER BY score DESC,a.user_id ASC LIMIT 25'
				);
			}
		}
		return $snapshot;
	}

	function gps_other_fixes_player_hub_markup(string $theme): string
	{
		$userId = gps_other_fixes_player_hub_user_id();
		$snapshot = gps_other_fixes_player_hub_snapshot($userId);
		$goalData = [
			['today', 'Today', 'Play 1 game today', 'today_unique', 1, 'fa-sun-o'],
			['week', 'Week', 'Play 3 games this week', 'week_unique', 3, 'fa-calendar-check-o'],
			['month', 'Month', 'Play 10 games this month', 'month_unique', 10, 'fa-calendar'],
			['year', 'Year', 'Play 25 games this year', 'year_unique', 25, 'fa-star'],
			['all', 'All Time', 'Play 50 different games', 'unique_games', 50, 'fa-trophy'],
		];
		$goals = '';
		foreach ($goalData as [$period, $short, $label, $metric, $goal, $icon]) {
			$value = (int)($snapshot[$metric] ?? 0);
			$percent = min(100, (int)round(($value / max(1, $goal)) * 100));
			$goals .= '<li data-of-goal="' . $period . '" data-value="' . $value . '" data-goal="' . $goal . '"><i class="fa ' . $icon . '"></i><span><b>'
				. gps_other_fixes_player_hub_escape($label) . '</b><small><strong>' . gps_other_fixes_player_hub_escape($short) . '</strong> <em data-of-value>'
				. number_format(min($value, $goal)) . '</em> / ' . number_format($goal) . '</small><u style="--progress:' . $percent . '%"></u></span></li>';
		}

		$achievementGoals = ['first_game' => ['fa-shield', 1], 'five_games' => ['fa-diamond', 5], 'twenty_five_games' => ['fa-star', 25], 'hundred_games' => ['fa-trophy', 100]];
		$achievements = '';
		$unlocked = 0;
		foreach ($achievementGoals as $key => [$icon, $goal]) {
			$isUnlocked = in_array($key, (array)$snapshot['achievements'], true) || (int)$snapshot['unique_games'] >= $goal;
			$unlocked += $isUnlocked ? 1 : 0;
			$achievements .= '<span data-of-achievement="' . $goal . '" class="' . ($isUnlocked ? 'is-unlocked' : '') . '" title="Play ' . $goal . ' different games"><i class="fa ' . $icon . '"></i></span>';
		}

		$periodLabels = ['today' => 'Today', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year', 'all' => 'All Time'];
		$tabs = '';
		$boards = '';
		$hasLeaderboard = false;
		foreach ($periodLabels as $period => $label) {
			$rows = array_slice((array)($snapshot['leaderboards'][$period] ?? []), 0, 5);
			$hasLeaderboard = $hasLeaderboard || $rows !== [];
			$tabs .= '<button type="button" data-of-tab="' . $period . '"' . ($period === 'week' ? ' class="is-active"' : '') . '>' . $label . '</button>';
			$list = '';
			foreach ($rows as $index => $player) {
				$avatar = function_exists('getAvatar') ? getAvatar((int)($player['avatar_id'] ?? 0), (int)($player['gender'] ?? 1), 'small') : '';
				$list .= '<li><em>' . ($index + 1) . '</em>'
					. ($avatar !== '' ? '<img src="' . gps_other_fixes_player_hub_escape($avatar) . '" alt="" width="28" height="28" loading="lazy">' : '<i class="fa fa-user-circle"></i>')
					. '<span>' . gps_other_fixes_player_hub_escape((string)($player['player_name'] ?? 'Player')) . '</span><b>' . number_format((int)($player['score'] ?? 0)) . '</b></li>';
			}
			if ($list === '') {
				$list = '<li class="gps-of-empty">No activity yet.</li>';
			}
			$boards .= '<ol class="gps-of-leaderboard' . ($period === 'week' ? ' is-active' : '') . '" data-of-board="' . $period . '">' . $list . '</ol>';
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
		foreach (array_slice((array)($snapshot['leaderboards']['all'] ?? []), 0, 6) as $player) {
			$avatar = function_exists('getAvatar') ? getAvatar((int)($player['avatar_id'] ?? 0), (int)($player['gender'] ?? 1), 'small') : '';
			if ($avatar !== '') {
				$communityAvatars .= '<img src="' . gps_other_fixes_player_hub_escape($avatar) . '" alt="" width="30" height="30" loading="lazy">';
			}
		}
		$communitySummary = [];
		if ($communityVotes > 0) {
			$communitySummary[] = number_format($communityVotes) . ' game ' . ($communityVotes === 1 ? 'vote' : 'votes');
		}
		if ($activePlayers > 0) {
			$communitySummary[] = number_format($activePlayers) . ' active ' . ($activePlayers === 1 ? 'player' : 'players');
		}
		$communityMarkup = '<section class="gps-of-community-box"' . ($hasCommunity ? '' : ' hidden') . '><h2><span><i class="fa fa-heart" aria-hidden="true"></i> Community Love</span></h2>'
			. ($communityVotes > 0 ? '<div class="gps-of-rating-stars" aria-label="' . gps_other_fixes_player_hub_escape(number_format($communityRating, 1)) . ' out of 5 stars">' . $communityStars . '</div><p><strong>' . number_format($communityRating, 1) . ' / 5</strong></p>' : '')
			. ($communitySummary !== [] ? '<p>' . gps_other_fixes_player_hub_escape(implode(' · ', $communitySummary)) . '</p>' : '')
			. ($communityAvatars !== '' ? '<div class="gps-of-community-avatars" aria-label="Active community members">' . $communityAvatars . '</div>' : '') . '</section>';
		$loginPrompt = $userId === 0 ? '<a class="gps-of-sign-in" href="' . gps_other_fixes_player_hub_escape(rtrim(siteUrl(), '/') . '/login') . '">Sign in with Google to save progress</a>' : '';

		return '<aside class="gps-of-player-hub gps-of-' . gps_other_fixes_player_hub_escape($theme) . '" data-of-logged="' . ($userId > 0 ? '1' : '0')
			. '" data-of-personal="1" data-of-leaderboard="' . ($hasLeaderboard ? '1' : '0') . '" data-of-community="' . ($hasCommunity ? '1' : '0') . '" aria-label="Player progress">'
			. '<section class="gps-of-goals"><h2>Daily &amp; Long-Term Challenges</h2><ul class="gps-of-challenges">' . $goals . '</ul>' . $loginPrompt . '</section>'
			. '<section class="gps-of-achievement-box"><h2>Achievements <small data-of-achievement-count>' . $unlocked . ' / 4</small></h2><div class="gps-of-achievements">' . $achievements . '</div><p><span data-of-unique>' . number_format((int)$snapshot['unique_games']) . '</span> different games &middot; <span data-of-xp>' . number_format((int)$snapshot['total_points']) . '</span> XP</p></section>'
			. '<section class="gps-of-board-box"' . ($hasLeaderboard ? '' : ' hidden') . '><h2>Leaderboard</h2><div class="gps-of-tabs" role="tablist">' . $tabs . '</div>' . $boards . '</section>' . $communityMarkup . '</aside>';
	}

	function gps_other_fixes_player_hub_runtime(): string
	{
		global $config;
		if (!gps_other_fixes_player_hub_is_public_route()) {
			return '';
		}
		$theme = strtolower(trim((string)($config['site_theme'] ?? '')));
		$proThemes = ['crazygames-pro', 'y8-pro', 'kizi-pro', 'poki-pro'];
		if (!in_array($theme, $proThemes, true)) {
			return '';
		}

		$userId = gps_other_fixes_player_hub_user_id();
		$tracker = '';
		if (($_GET['p'] ?? '') === 'play' && !empty($_GET['id']) && function_exists('getGame2')) {
			$game = getGame2((string)$_GET['id']);
			$gameId = (int)($game['game_id'] ?? 0);
			if ($gameId > 0) {
				$tracker = '<script>document.addEventListener("DOMContentLoaded",function(){var logged=' . ($userId > 0 ? 'true' : 'false') . ',id=' . $gameId . ',sent=false,selector=".play-now-button,.gamePlay-button,.gamePlay-icon,#gamePlay-content";function record(){if(sent){return;}sent=true;if(logged){var d=new FormData();d.append("game_id",String(id));if(navigator.sendBeacon){navigator.sendBeacon("/assets/requests/crazygames-professional-event.php",d);}else{fetch("/assets/requests/crazygames-professional-event.php",{method:"POST",credentials:"same-origin",body:d,keepalive:true}).catch(function(){});}return;}try{var key="gpsProPlayerActivityV1",data=JSON.parse(localStorage.getItem(key)||"{\\"events\\":[]}"),day=new Date().toISOString().slice(0,10);data.events=Array.isArray(data.events)?data.events:[];if(!data.events.some(function(e){return Number(e.g)===id&&e.d===day;})){data.events.push({g:id,d:day,p:10});}data.events=data.events.slice(-500);localStorage.setItem(key,JSON.stringify(data));}catch(e){}}function isPlayTarget(target){return target&&target.closest&&target.closest(selector);}document.addEventListener("click",function(e){if(isPlayTarget(e.target)){record();}},true);document.addEventListener("keydown",function(e){if((e.key==="Enter"||e.key===" ")&&isPlayTarget(e.target)){record();}},true);});</script>';
			}
		}
		if (($_GET['p'] ?? 'home') !== 'home') {
			return $tracker;
		}

		$markup = gps_other_fixes_player_hub_markup($theme);
		if ($markup === '') {
			return $tracker;
		}
		$json = json_encode($markup, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		return $tracker . <<<'HTML'
<style id="gps-other-fixes-player-hub">
.gps-cp-widget[data-cp-source="challenges"],.gps-cp-widget[data-cp-source="achievements"],.gps-cp-widget[data-cp-source="leaderboard"]{display:none!important}
.gps-of-player-hub{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;box-sizing:border-box;width:100%;margin:18px 0;padding:14px;border:1px solid rgba(110,93,220,.24);border-radius:16px;background:#111735;color:#eef2ff;font:500 13px/1.35 Arial,sans-serif;box-shadow:0 10px 28px rgba(14,20,54,.15)}
.gps-of-player-hub section{min-width:0;padding:14px;border:1px solid rgba(159,137,255,.2);border-radius:12px;background:rgba(23,29,66,.92)}.gps-of-player-hub section[hidden]{display:none!important}.gps-of-player-hub h2{display:flex;justify-content:space-between;gap:8px;margin:0 0 12px;color:#fff;font-size:15px}.gps-of-player-hub h2 small{color:#bac4ea;font-size:11px}.gps-of-challenges,.gps-of-leaderboard{display:grid;gap:8px;margin:0;padding:0;list-style:none}.gps-of-challenges li{display:flex;gap:9px;align-items:center}.gps-of-challenges li>i{display:grid;width:30px;height:30px;place-items:center;border-radius:9px;background:#7139d8;color:#fff}.gps-of-challenges li span{display:grid;flex:1;gap:2px}.gps-of-challenges b{font-size:11px}.gps-of-challenges small{color:#aeb9dc;font-size:10px}.gps-of-challenges small strong{margin-right:5px;color:inherit}.gps-of-challenges em{color:#fff;font-style:normal}.gps-of-challenges u{position:relative;height:4px;overflow:hidden;border-radius:5px;background:#2c345f;text-decoration:none}.gps-of-challenges u:after{position:absolute;inset:0 auto 0 0;width:var(--progress);content:"";background:linear-gradient(90deg,#8645ef,#ef5ac4)}.gps-of-achievements{display:flex;gap:10px}.gps-of-achievements span{display:grid;width:42px;height:42px;place-items:center;border-radius:12px;background:#30385f;color:#737b9f;font-size:18px}.gps-of-achievements .is-unlocked{background:linear-gradient(145deg,#7840e8,#aa5bf0);color:#fff;box-shadow:0 4px 12px rgba(126,64,232,.32)}.gps-of-player-hub section>p{margin:12px 0 0;color:#b8c2e2;font-size:11px}.gps-of-tabs{display:flex;gap:4px;overflow-x:auto;margin:-4px 0 10px}.gps-of-tabs button{border:0;border-radius:7px;padding:5px 7px;background:#2b335d;color:#bdc6e5;font:700 10px Arial;white-space:nowrap;cursor:pointer}.gps-of-tabs button.is-active{background:#7a3fea;color:#fff}.gps-of-leaderboard{display:none}.gps-of-leaderboard.is-active{display:grid}.gps-of-leaderboard li{display:grid;grid-template-columns:20px 28px minmax(0,1fr) auto;gap:7px;align-items:center}.gps-of-leaderboard em{color:#f7ca47;font-style:normal;font-weight:800;text-align:center}.gps-of-leaderboard img,.gps-of-leaderboard>li>i{width:28px;height:28px;border-radius:50%}.gps-of-leaderboard>li>i{display:grid;place-items:center;color:#a99ad8;font-size:24px}.gps-of-leaderboard span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.gps-of-leaderboard b{font-size:11px}.gps-of-leaderboard .gps-of-empty{display:block;color:#aeb9dc;font-size:11px}.gps-of-crazygames-pro{grid-template-columns:1fr;margin:0 0 14px}.gps-of-y8-pro{border-color:#eceef2;background:#fff;color:#24262b;box-shadow:0 8px 24px rgba(27,31,42,.08)}.gps-of-y8-pro section{border-color:#eceef2;background:#fafafa}.gps-of-y8-pro h2{color:#1d1f23}.gps-of-y8-pro h2 small,.gps-of-y8-pro section>p,.gps-of-y8-pro .gps-of-challenges small{color:#666}.gps-of-y8-pro .gps-of-challenges li>i{background:#ef3838}.gps-of-y8-pro .gps-of-tabs button{background:#eee;color:#555}.gps-of-y8-pro .gps-of-tabs button.is-active{background:#ef3838;color:#fff}.gps-of-kizi-pro{border-color:#5dd8ff;background:linear-gradient(180deg,#078eea,#0366c8)}.gps-of-kizi-pro section{border-color:rgba(255,255,255,.38);background:rgba(0,63,154,.55)}.gps-of-poki-pro{border-color:#fff;background:rgba(255,255,255,.94);color:#143555;box-shadow:0 8px 24px rgba(21,126,142,.18)}.gps-of-poki-pro section{border-color:#d5eef0;background:#f8ffff}.gps-of-poki-pro h2{color:#0f3255}.gps-of-poki-pro h2 small,.gps-of-poki-pro section>p,.gps-of-poki-pro .gps-of-challenges small{color:#55758a}.gps-of-poki-pro .gps-of-challenges li>i{background:#079cf4}.gps-of-poki-pro .gps-of-tabs button{background:#e5f7fa;color:#315c70}.gps-of-poki-pro .gps-of-tabs button.is-active{background:#079cf4;color:#fff}
.gps-of-sign-in{display:block;margin-top:12px;border-radius:8px;padding:9px 10px;background:#793ee8;color:#fff!important;text-align:center;text-decoration:none;font-weight:800}.gps-of-community-box h2 span{display:flex;gap:7px;align-items:center}.gps-of-community-box h2 i{color:#ef4f69}.gps-of-rating-stars{display:flex;gap:4px;color:#ffc928;font-size:20px}.gps-of-community-box p strong{color:inherit;font-size:17px}.gps-of-community-avatars{display:flex;margin-top:13px;padding-left:5px}.gps-of-community-avatars img{width:30px;height:30px;margin-left:-5px;border:2px solid #1b214a;border-radius:50%;object-fit:cover}.gps-of-y8-pro .gps-of-community-avatars img,.gps-of-poki-pro .gps-of-community-avatars img{border-color:#fff}.gps-of-y8-pro .gps-of-sign-in{background:#ef3838}.gps-of-kizi-pro .gps-of-sign-in{background:#ffb300;color:#063975!important}.gps-of-poki-pro .gps-of-sign-in{background:#079cf4}
@media(max-width:1150px){.gps-of-player-hub{grid-template-columns:1fr 1fr}}@media(max-width:620px){.gps-of-player-hub{grid-template-columns:1fr;margin:14px 0;padding:10px}}
</style>
HTML
			. '<script>(function(){var html=' . $json . ',theme=' . json_encode($theme) . ';function localMetrics(){var out={today:0,week:0,month:0,year:0,all:0,xp:0},now=new Date(),today=now.toISOString().slice(0,10),week=new Date(Date.UTC(now.getUTCFullYear(),now.getUTCMonth(),now.getUTCDate()-((now.getUTCDay()+6)%7))).toISOString().slice(0,10),month=today.slice(0,7)+"-01",year=today.slice(0,4)+"-01-01",sets={today:{},week:{},month:{},year:{},all:{}};try{var data=JSON.parse(localStorage.getItem("gpsProPlayerActivityV1")||"{\\"events\\":[]}");(Array.isArray(data.events)?data.events:[]).forEach(function(e){var id=String(e.g||""),d=String(e.d||"");if(!id||!d){return;}sets.all[id]=1;out.xp+=Number(e.p)||10;if(d>=year){sets.year[id]=1;}if(d>=month){sets.month[id]=1;}if(d>=week){sets.week[id]=1;}if(d===today){sets.today[id]=1;}});}catch(e){}Object.keys(sets).forEach(function(k){out[k]=Object.keys(sets[k]).length;});return out;}function mount(){var root=document.createElement("div");root.innerHTML=html;var hub=root.firstElementChild;if(!hub){return;}var target=null,anchor=null;if(theme==="crazygames-pro"){document.querySelectorAll(".gps-cp-widget[data-cp-source=challenges],.gps-cp-widget[data-cp-source=achievements],.gps-cp-widget[data-cp-source=leaderboard]").forEach(function(n){n.remove();});target=document.querySelector(".gps-cp-sidebar");anchor=target&&target.firstElementChild;}else if(theme==="y8-pro"){target=document.querySelector(".gps-md-home");anchor=target&&target.querySelector(".gps-md-discover");}else if(theme==="kizi-pro"){target=document.querySelector(".gps-sp-kizi-main");anchor=target&&target.querySelector(".gps-sp-kizi-row");}else if(theme==="poki-pro"){target=document.querySelector(".gps-sp-poki-main");anchor=target&&target.querySelector(".gps-sp-poki-band");}if(!target||document.querySelector(".gps-of-player-hub")){return;}if(hub.dataset.logged!=="1"){var m=localMetrics();if(m.all>0){hub.dataset.personal="1";hub.querySelectorAll(".gps-of-goals,.gps-of-achievement-box").forEach(function(n){n.hidden=false;});var vals={today:m.today,week:m.week,month:m.month,year:m.year,all:m.all};hub.querySelectorAll("[data-of-goal]").forEach(function(n){var v=vals[n.dataset.ofGoal]||0,g=Number(n.dataset.goal)||1;n.dataset.value=String(v);var value=n.querySelector("[data-of-value]");if(value){value.textContent=String(Math.min(v,g));}var bar=n.querySelector("u");if(bar){bar.style.setProperty("--progress",Math.min(100,Math.round(v/g*100))+"%");}});var unlocked=0;hub.querySelectorAll("[data-of-achievement]").forEach(function(n){var yes=m.all>=Number(n.dataset.ofAchievement||0);n.classList.toggle("is-unlocked",yes);if(yes){unlocked++;}});var count=hub.querySelector("[data-of-achievement-count]"),unique=hub.querySelector("[data-of-unique]"),xp=hub.querySelector("[data-of-xp]");if(count){count.textContent=unlocked+" / 4";}if(unique){unique.textContent=String(m.all);}if(xp){xp.textContent=String(m.xp);}}}if(hub.dataset.personal!=="1"&&hub.dataset.leaderboard!=="1"){return;}hub.querySelectorAll("[data-of-tab]").forEach(function(button){button.addEventListener("click",function(){var period=button.dataset.ofTab;hub.querySelectorAll("[data-of-tab]").forEach(function(n){n.classList.toggle("is-active",n===button);});hub.querySelectorAll("[data-of-board]").forEach(function(n){n.classList.toggle("is-active",n.dataset.ofBoard===period);});});});if(anchor&&anchor.parentNode===target){anchor.insertAdjacentElement("beforebegin",hub);}else{target.appendChild(hub);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",mount,{once:true});}else{mount();}})();</script>';
	}
}
