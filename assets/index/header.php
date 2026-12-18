<?php

if (is_logged()) {
	$themeData['header_user_avatar'] = getAvatar($userData['avatar_id'], $userData['gender'], 'thumb');
	$themeData['user_panel_xp'] = numberFormat($userData['xp']);
	$themeData['csrf_logout_token'] = \GameMonetize\CSRF::set(3, 3600);
}
$themeData['website_name'] = $_SERVER['HTTP_HOST'];
$themeData['site_name'] = $config['site_name'];
$date =  date('Ymdms');
$date = strtotime($date);
$deferCmsScript = ($cmsRequestHost ?? '') === 'demo.arcadegames.com.es'
    && in_array($_GET['p'] ?? '', ['home', 'play'], true)
    && ($config['site_theme'] ?? '') === 'crazygames-like' ? ' defer' : '';
$themeData['cms'] = "<script" . $deferCmsScript . " src='https://api.gamemonetize.com/cms.js?" . $date . "'></script>";
$themeData['cookie'] = ($config['ads_status']) ? '<script type="text/javascript">
window.cookieconsent_options = { "message":"This website uses cookies to ensure you get the best experience on our website.","dismiss":"Got it!","learnMore":"Learn more","link":"/privacy","target":"_blank","theme":"dark-bottom" };
</script>
<script type="text/javascript" src="' . $config['theme_path'] . '/js/cookieconsent.min.js"></script>' : '';

$themeData['header_class_access_menu'] = (is_logged()) ? '_rP5' : '';

$themeData['header_panel_menu_admin'] = (is_logged() && $userData['admin'] == 1) ? \GameMonetize\UI::view('header/header_panel_menu_admin') : '';

$publicProBootstrap = ABSPATH . 'assets/includes/license/bootstrap.php';
if (is_file($publicProBootstrap)) {
	require_once $publicProBootstrap;
}
if ($_GET['p'] != 'login') {
	if (
		$userData['admin'] == 0
		|| $_GET['p'] == 'play'
		|| $_GET['p'] == 'new-games'
		|| $_GET['p'] == 'search'
		|| $_GET['p'] == 'terms'
		|| $_GET['p'] == 'privacy'
		|| $_GET['p'] == 'about'
		|| $_GET['p'] == 'categories'
		|| $_GET['p'] == 'best-games'
		|| $_GET['p'] == 'featured-games'
		|| $_GET['p'] == 'played-games'
		|| $_GET['p'] == 'favorite-games'
		|| $_GET['p'] == 'tagspage'
		|| $_GET['p'] == 'tags'
		|| $_GET['p'] == 'contact'
		|| $_GET['p'] == 'blogs'
		|| is_page('home')
	) {

		$json = file_get_contents('https://api.gamemonetize.com/cms.json');
		$arr = json_decode($json, true);
		$domain = $_SERVER['HTTP_HOST'];
		$domain = preg_replace('#^(http(s)?://)?w{3}\.#', '$1', $domain);

		try {
			foreach ($arr['response']['games'] as $game) {
				if ($game['domain'] === $domain) {
					header("Location: https://gamemonetize.com?utm_source=blockedcms&domain=" . $domain);
					break;
				}
			}
		} catch (Exception $e) {
		}

		if (gps_theme_is('poki-like') || gps_theme_is('y8-like')) {
			$sql_cat_query = $GameMonetizeConnect->query("SELECT * FROM " . CATEGORIES);
			$ct_r = '';
			while ($category = $sql_cat_query->fetch_array()) {
				$themeData['category_id'] = $category['id'];
				$themeData['category_name'] = $category['name'];
				$themeData['category_image'] = $category['image'];

				$numbergames = $GameMonetizeConnect->query("SELECT COUNT(*) FROM " . GAMES . " where category=" . $category['id']);
				$numbergames = $numbergames->fetch_array()[0];

				$themeData['category_number'] = $numbergames;
				$themeData['category_url'] = siteUrl() . '/category/'	. slugify($category['name']);
				$ct_r .= \GameMonetize\UI::view('category/categories-list-2');
			}

			$themeData['categories_list_2'] = $ct_r;
			$themeData['category_content'] = \GameMonetize\UI::view('category/categories-2');

			if (!gps_theme_is('crazygames-like')) {
				$sql_tag_query = $GameMonetizeConnect->query("SELECT * FROM " . TAGS . " WHERE show_home = 1");
				$tag_r = '';
				while ($tag = $sql_tag_query->fetch_array()) {
					$themeData['tag_id'] = $tag['id'];
					$themeData['tag_name'] = $tag['name'];

					$themeData['tag_url'] = siteUrl() . '/tag/'	. slugify($tag['name']);

					$baseTagImagePath = 'tag-img/' . slugify($tag['name']);
					$formats = ['.png', '.webp'];
					$defaultTagImagePath = 'templates/poki-like/image/tag.png';

					$themeData['tags_thumb'] = $defaultTagImagePath; // Default value
					$themeData['tag_image'] = $defaultTagImagePath; // Default value

					foreach ($formats as $format) {
						if (file_exists($baseTagImagePath . $format)) {
							$themeData['tags_thumb'] = '/' . $baseTagImagePath . $format;
							$themeData['tag_image'] = '/' . $baseTagImagePath . $format;
							break;
						}
					}

					$tag_r .= \GameMonetize\UI::view('tags/tags-list-home');
				}

				$themeData['tags_list'] = $tag_r;
			}
		}

		if (!function_exists('buildSidebarAdminIconHtml')) {
			function buildSidebarAdminIconHtml($icon = '', $fallbackImg = '', $alt = '')
			{
				$icon = trim((string)$icon);
				$fallbackImg = trim((string)$fallbackImg);
				$alt = htmlspecialchars((string)$alt, ENT_QUOTES);

				if ($icon !== '') {
					if (strpos($icon, 'fa-') !== false) {
						return '<div class="sidebar-admin-icon-wrap">
							<i class="' . htmlspecialchars($icon, ENT_QUOTES) . ' sidebar-admin-icon"></i>
						</div>';
					}

					return '<div class="sidebar-admin-icon-wrap">
						<span class="material-symbols-outlined sidebar-admin-icon">' . htmlspecialchars($icon, ENT_QUOTES) . '</span>
					</div>';
				}

				if ($fallbackImg !== '') {
					return '<div class="sidebar-admin-icon-wrap">
						<img src="' . htmlspecialchars($fallbackImg, ENT_QUOTES) . '" alt="' . $alt . ' image" class="sidebar-admin-icon-img">
					</div>';
				}

				return '<div class="sidebar-admin-icon-wrap">
					<span class="material-symbols-outlined sidebar-admin-icon">sell</span>
				</div>';
			}
		}

		if (gps_theme_is('crazygames-like')) {
			// Get sidebar data
			$sidebarItems = "";
			$sidebarDataQuery = "SELECT * FROM " . SIDEBAR . " ORDER BY CAST(ordering AS UNSIGNED)";
			$sidebarData = $GameMonetizeConnect->query($sidebarDataQuery);
			$ct_r = "";
			$tag_r = "";
			while ($sidebar = $sidebarData->fetch_array()) {
				if ($sidebar['type'] != "separator" && $sidebar['type'] != "search") {
						if ($sidebar['type'] == "category") {
							$categoryData = $GameMonetizeConnect->query("SELECT * FROM " . CATEGORIES . " WHERE id = " . (int)$sidebar['category_tags_id'] . " LIMIT 1");
							if ($categoryData !== null && $categoryData->num_rows > 0) {
								$categoryData = $categoryData->fetch_array();

								$categorySlug = !empty($categoryData['category_pilot']) ? $categoryData['category_pilot'] : slugify($categoryData['name']);

								$themeData['category_id'] = $categoryData['id'];
								$themeData['category_name'] = $sidebar['name'] !== '' ? $sidebar['name'] : $categoryData['name'];
								$themeData['category_image'] = $categoryData['image'];
								$themeData['category_url'] = siteUrl() . '/category/' . $categorySlug;

								$themeData['sidebar_icon_html'] = buildSidebarAdminIconHtml(
									$sidebar['icon'],
									$categoryData['image'],
									$themeData['category_name']
								);

								$ct_r .= \GameMonetize\UI::view('category/categories-list-2');
							}
						}

					if ($sidebar['type'] == "tags") {
						$tagsData = $GameMonetizeConnect->query("SELECT * FROM " . TAGS . " WHERE id = " . (int)$sidebar['category_tags_id'] . " LIMIT 1");
						if ($tagsData !== null && $tagsData->num_rows > 0) {
							$tagsData = $tagsData->fetch_array();

							$tagSlug = !empty($tagsData['url']) ? $tagsData['url'] : slugify($tagsData['name']);

							$themeData['tag_id'] = $tagsData['id'];
							$themeData['tag_name'] = $sidebar['name'] !== '' ? $sidebar['name'] : $tagsData['name'];
							$themeData['tag_url'] = siteUrl() . '/tag/' . $tagSlug;
							$themeData['tag_image'] = siteUrl() . '/templates/crazygames-like/image/tag.png';

							$iconHtml = buildSidebarAdminIconHtml(
								$sidebar['icon'],
								siteUrl() . '/templates/crazygames-like/image/tag.png',
								$themeData['tag_name']
							);

							$themeData['tags_home_card_html'] = '<a href="' . $themeData['tag_url'] . '" class="border-transparent border-l-4 text-white flex items-center font-semibold no-underline h-[34px] hover:text-opacity-65 hover:[&>div.truncate]:pl-2 [&>div.truncate]:mr-2 hover:[&>div.truncate]:mr-0 text-[15px]">
								' . $iconHtml . '
								<div class="relative truncate transition-all duration-300">' . htmlspecialchars($themeData['tag_name'], ENT_QUOTES) . '</div>
							</a>';

							$tag_r .= \GameMonetize\UI::view('tags/tags-list-home');
						}
					}
				}
			}
			$themeData['categories_list_2'] = $ct_r;
			$themeData['category_content'] = \GameMonetize\UI::view('category/categories-2');
			$themeData['tags_list'] = $tag_r;
		}

		$themeData['config_this_year'] =  date("Y");

		$whitelist = array(
			'127.0.0.1',
			'::1'
		);
		$themeData['load_more_url'] = "";
		if (!in_array($_SERVER['REMOTE_ADDR'], $whitelist)) {
			$themeData['load_more_url'] = "";
		} else {
			$themeData['load_more_url'] = siteUrl();
		}

		$themeData['footer_bar'] = \GameMonetize\UI::view('footer/footer_bar');
		$themeData['footer_content'] = \GameMonetize\UI::view('footer/content');
		$themeData['pro_visual_preset_control'] = function_exists('gps_cvp_public_control')
			? gps_cvp_public_control()
			: '';
		if (!gps_theme_is('crazygames-like')) {
			$themeData['footer_content'] .= $themeData['pro_visual_preset_control'];
		}
		$themeData['pro_menu_design'] = function_exists('gps_menu_design_markup')
			? gps_menu_design_markup()
			: '';
		$themeData['pro_menu_design_actions'] = function_exists('gps_menu_design_actions_markup')
			? gps_menu_design_actions_markup()
			: '';
		$themeData['header'] = \GameMonetize\UI::view('header/content');

		// Get setting data
		$settingDataQuery = "SELECT * FROM " . SETTING . " LIMIT 1";
		$settingData = $GameMonetizeConnect->query($settingDataQuery);
		$settingData = $settingData->fetch_array();

		$keepY8MenuHeader = $config['site_theme'] === 'y8-pro' && $themeData['pro_menu_design'] !== '';
		if ($settingData['is_sidebar_enabled'] && !gps_theme_is('crazygames-like') && !$keepY8MenuHeader) {
			$themeData['header'] = "";

			// Get sidebar data
			$sidebarItems = "";
			$sidebarDataQuery = "SELECT * FROM " . SIDEBAR . " ORDER BY CAST(ordering AS UNSIGNED)";
			$sidebarData = $GameMonetizeConnect->query($sidebarDataQuery);
			while ($sidebar = $sidebarData->fetch_array()) {
				if ($sidebar['type'] != "separator" && $sidebar['type'] != "search") {
					$arrayDefaultType = ["home", "new", "best", "featured", "played", "search", "blog", "category_page"];
					if (in_array($sidebar['type'], $arrayDefaultType)) {
						$url = "";
						switch ($sidebar['type']) {
							case "new":
								$url = "new-games";
								break;
							case "best":
								$url = "best-games";
								break;
							case "featured":
								$url = "featured-games";
								break;
							case "played":
								$url = "played-games";
								break;
							case "blog":
								$url = "blogs";
								break;
							case "category_page":
								$url = "categories";
								break;
							default:
						}
						$sidebarUrl = siteUrl() . "/" . $url;
					}

					if ($sidebar['type'] == "category") {
						$categoryData = $GameMonetizeConnect->query("SELECT * FROM " . CATEGORIES . " WHERE id = {$sidebar['category_tags_id']} LIMIT 1");
						if ($categoryData !== null) {
							$categoryData = $categoryData->fetch_array();
							$sidebarUrl = siteUrl() . "/category/" . $categoryData['category_pilot'];
						}
					}

					if ($sidebar['type'] == "tags") {
						$tagsData = $GameMonetizeConnect->query("SELECT * FROM " . TAGS . " WHERE id = {$sidebar['category_tags_id']} LIMIT 1");
						if ($tagsData !== null) {
							$tagsData = $tagsData->fetch_array();
							$sidebarUrl = siteUrl() . "/tag/" . $tagsData['url'];
						}
					}

					$themeData['header_sidebar_target'] = "_self";

					if ($sidebar['type'] == "custom") {
						$sidebarUrl = $sidebar['custom_link'];
						$themeData['header_sidebar_target'] = "_blank";
					}


					// Icon
					$sidebarIcon = $sidebar['icon'];
					if (strpos($sidebar['icon'], "fa-") !== false) {
						$sidebarIcon = "<i class='" . $sidebar['icon'] . "'></i>";
					}
					$themeData['header_sidebar_url'] = $sidebarUrl;
					$themeData['header_sidebar_icon'] = $sidebarIcon;
					$themeData['header_sidebar_name'] = $sidebar['name'];
					$sidebarItems .= \GameMonetize\UI::view('header/sidebar/item');
				} else if ($sidebar['type'] == "search") {
					$sidebarItems .= \GameMonetize\UI::view('header/sidebar/search');
				} else {
					$sidebarItems .= \GameMonetize\UI::view('header/sidebar/separator');
				}
			}

			$sidebarItems .= \GameMonetize\UI::view('header/sidebar/blank');
			$themeData['header_sidebar_items'] = $sidebarItems;
			$themeData['sidebar'] = \GameMonetize\UI::view('header/sidebar/index');
			$themeData['sidebar_margin'] = "margin-left: 3em";
		}
	}
}
if ($_GET['p'] == 'login') {
	$themeData['header_panel_dropdown'] = (is_logged()) ? \GameMonetize\UI::view('header/header_user_panel') : '';
	// $themeData['footer_content'] = \GameMonetize\UI::view('footer/content_admin');
}


function getPageTitleAndDescription()
{
	$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
	$page = basename(trim($path, "/"));

	$pageTitle = explode(" - ", td_title())[0];
	$pageDescription = "";

	if ($page == "new-games") {
		$pageTitle = "New Games";
		$pageDescription = "Discover the latest free online games!";
	} elseif ($page == "best-games") {
		$pageTitle = "Popular Games";
		$pageDescription = "Check out the most popular games trending right now!";
	} elseif ($page == "featured-games") {
		$pageTitle = "Featured Games";
		$pageDescription = "Enjoy our selection of featured games for you!";
	} elseif ($page == "tags") {
		$pageTitle = "ALL FREE GAMES CATEGORIES. <br />CHOOSE ANY GAME TAG AND START PLAYING NOW!";
		$pageDescription = "Looking for a game of a certain type? Check out the extensive list of game categories. We have been labeling games using tags and categories for more than a decade. This page list hundreds of different tags representing entire collections of games that can be played in a browser.";
	}

	return [
		'title' => $pageTitle,
		'description' => $pageDescription
	];
}

$pageData = getPageTitleAndDescription();

$themeData['page_title'] = $pageData['title'];
$themeData['page_description'] = $pageData['description'];

if (gps_theme_is('poki-like')) {
	$bestGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' ORDER BY plays DESC LIMIT 6");
	$bgm_r = '';
	$ids = '';
	while ($newGames = $bestGames_query->fetch_array()) {
		$newGame_data = gameData($newGames);
		$themeData['new_game_url'] = $newGame_data['game_url'];
		$themeData['new_game_image'] = $newGame_data['image_url'];
		$themeData['new_game_name'] = $newGame_data['name'];
		$themeData['new_game_video_url'] = $newGame_data['video_url'];

		$themeData['new_game_featured'] = $newGame_data['featured'];

		$bgm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
		$ids .= $newGames['game_id'] . ',';
	}

	$themeData['popular_game_list'] = $bgm_r;

	if (!isset($_COOKIE['playedgames'])) {
		$themeData['games_played_left'] = "<div class='category-section-top' style='text-align:center;font-size:20px;margin-bottom:10px;margin-top:20px;'>
			<i class='fa fa-chevron-right'></i></span><strong style='color:#fc0'>
	You didn't play any game recently. Games you played will appear here.</strong>
	</div>";
	} else {
		$fav = explode(',,', $_COOKIE['playedgames']);
		$pgm_r = '';
		// remove empty values from $fav
		if (strlen($_COOKIE['playedgames']) > 0) {
			foreach ($fav as $game_id) {
				$resultset[] = $game_id;
			}
			$string = implode(",", $resultset);
			$str = trim($string, ",");
			$comma_separated = rtrim($str, ',');
			$playedGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " where `game_id` IN (" . $comma_separated . ") order by date_added DESC LIMIT 12");

			while ($newGames = $playedGames_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['new_game_url'] = $newGame_data['game_url'];
				$themeData['new_game_image'] = $newGame_data['image_url'];
				$themeData['new_game_name'] = $newGame_data['name'];
				$themeData['new_game_rating'] = $newGames['rating'];
				$themeData['new_game_wt_video'] = isset($newGames['wt_video']) ? $newGames['wt_video'] : '';

				$pgm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
			}
		}

		$themeData['games_played_left'] = $pgm_r;
	}
}
