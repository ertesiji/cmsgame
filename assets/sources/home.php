<?php
// Licensed Poki PRO uses the same listing pipeline as Popular so Home, category,
// tag, discovery and footer pages share one layout. Other themes keep their
// existing dedicated Home output.
$gpsUsePokiProListingHome = ($config['site_theme'] ?? '') === 'poki-pro'
	&& function_exists('gps_license_installed_feature_allowed')
	&& gps_license_installed_feature_allowed('other_fixes');

if (!function_exists('categoryCardImage')) {
	function categoryCardImage($categoryName, $storedImage, $siteTheme)
	{
		$theme = preg_replace('/[^a-z0-9-]/i', '', (string)$siteTheme);
		$slug = slugify((string)$categoryName);
		$baseSlug = preg_replace('/-games$/', '', $slug);
		$imageNames = array_unique(array($slug, $baseSlug . '-games'));
		$extensions = array('jpg', 'png', 'webp', 'jpeg');

		foreach ($imageNames as $imageName) {
			foreach ($extensions as $extension) {
				$relativePath = 'templates/' . $theme . '/image/' . $imageName . '.' . $extension;
				if (is_file(ABSPATH . $relativePath)) {
					return '/' . $relativePath;
				}
			}
		}

		$storedImage = trim((string)$storedImage);
		if ($storedImage !== '') {
			if (preg_match('#^https?://#i', $storedImage)) {
				return $storedImage;
			}

			$storedPath = ltrim($storedImage, '/\\');
			if (is_file(ABSPATH . $storedPath)) {
				return '/' . str_replace('\\', '/', $storedPath);
			}
		}

		return '/templates/poki-like/image/tag.png';
	}
}

$themeData['ads_300'] = getADS('300x250_main');
$themeData['ads_top'] = getADS('728x90_main');
$date =  date('Ymdms');
$date = strtotime($date);
$themeData['cms'] = "<script src='https://api.gamemonetize.com/cms.js?" . $date . "'></script>";


if ($config['site_theme'] == 'poki-like') {
	$newGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' ORDER BY date_added DESC LIMIT 85");
} elseif ($config['site_theme'] == 'crazygames-like') {
	$newGames_query = $GameMonetizeConnect->query("SELECT g.*, c.name as category_name, c.image as category_image FROM " . GAMES . " g JOIN " . CATEGORIES . " c ON g.category = c.id WHERE g.published='1' ORDER BY g.plays DESC, g.date_added DESC LIMIT 30");
} else {
	$newGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' ORDER BY date_added desc, featured_sorting desc LIMIT 65");
}

$ngm_r = '';
$ngm_top = '';
$ids = '';
$counter = 0;
while ($newGames = $newGames_query->fetch_array()) {
	$newGame_data = gameData($newGames);
	$themeData['new_game_url'] = $newGame_data['game_url'];

	$themeData['new_game_image'] = $newGame_data['image_url'];

	preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
	$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
	if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
		$themeData['new_game_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
	} else {
		$themeData['new_game_wt_video'] = isset($newGame_data['wt_video']) ? $newGame_data['wt_video'] : '';
	}

	$themeData['new_game_name'] = $newGame_data['name'];
	$themeData['new_game_wt_video'] = isset($newGames['wt_video']) ? $newGames['wt_video'] : '';
	$themeData['new_game_wt_video'] = isset($newGames['wt_video']) ? $newGames['wt_video'] : '';
	$themeData['new_game_image_alt'] = $newGame_data['name'];

	$themeData['new_game_featured'] = $newGame_data['featured'];

	$ids .= $newGames['game_id'] . ',';
	$themeData['new_game_name_1'] = '';

	$counter++;

	if ($config['site_theme'] == 'crazygames-like') {
		if (isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', strtolower($_SERVER['HTTP_USER_AGENT'])) || isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(mobile|android|touch|webos|hpwos)/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
			if ($counter > 5) {
				$themeData['new_game_name_1'] = "<div class='flex items-center space-x-5'>
								<img src='{$themeData['new_game_image']}' alt='{$newGame_data['name']}' loading='lazy' class='object-cover rounded-lg size-10 shrink-0'>
								<div class='flex-1 truncate'>
									<div class='text-base font-bold text-white truncate'>{$newGame_data['name']}</div>
									<div class='text-sm font-bold text-white text-opacity-50 truncate'>{$newGame_data['category_name']}</div>
								</div>
								<div class='flex items-center justify-center pl-1 rounded-full size-10 bg-violet-500 shrink-0'><i class='text-xl text-white fa fa-play' aria-hidden='true'></i></div>
							</div>";

				$ngm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
			} else {
				$themeData['new_game_name'] = '';
				$themeData['home_top_game_image_loading'] = $counter === 1
					? 'loading="eager" fetchpriority="high"'
					: 'loading="lazy" decoding="async"';
				$themeData['new_game_name_1'] = "<div class='flex items-end w-full space-x-4'>
								<img src='{$themeData['new_game_image']}' alt='{$newGame_data['name']}' loading='lazy' class='rounded-lg size-[46px] object-cover shrink-0'>
								<div class='flex-1 truncate'>
									<div class='text-base font-bold text-white truncate'>{$newGame_data['name']}</div>
									<div class='flex items-center mt-1 text-sm font-bold text-white truncate'>
										<img src='{$newGame_data['category_image']}' alt='{$newGame_data['name']}' loading='lazy' class='rounded-sm size-[18px] object-cover shrink-0 mr-2'>
										{$newGame_data['category_name']}
									</div>
								</div>
								<div class='flex items-center justify-center pl-1 rounded-full size-10 bg-violet-500 shrink-0'><i class='text-xl text-white fa fa-play' aria-hidden='true'></i></div>
							</div>";
				$ngm_top .= \GameMonetize\UI::view('game/list-each/home-top-games-list');
			}
		} else {
			if ($counter % 5 == 1) {
				if ($counter === 1 && preg_match('~^https://img\.gamemonetize\.com/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)$~i', $themeData['new_game_image'])) {
					header('Link: <' . $themeData['new_game_image'] . '>; rel=preload; as=image; fetchpriority=high', false);
				}
				$ngm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
			} else {
				if ($counter % 5 == 2) {
					$ngm_r .= "<div class='grid grid-cols-2 grid-rows-2 w-[356px] shrink-0 gap-2'>";
				}
				$ngm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
			}
			if ($counter % 5 == 0) {
				$ngm_r .= "</div>";
			}
		}
	} else {
		$ngm_r .= \GameMonetize\UI::view('game/list-each/new-games-list');
	}
}



if ($_GET['p'] == 'home') {
	$cat = $_GET["cat"];
	if ($cat <> "") {
		$cat = str_replace('-', '.', $cat);
		$cat = ucfirst($cat);
		$themeData['tag_name'] = '<div class="category-section-top" style="text-align:center;font-size:20px;margin-bottom:10px;margin-top:0px;">
	<h1 style="color:#fc0;height: inherit;line-height: inherit;font-size: inherit;text-indent: inherit;font-size:29px;line-height: 25px;">' . $cat . '</h2>
	<h2 style="color:#000;font-size:14px;margin-top:15px;">Play ' . $cat . ' Free Online at GameFree.Games! We have chosen best ' . $cat . ' games which you can play online for free. enjoy!</h2>
</div>

';
	}
}

$themeData['new_game_ids'] .= rtrim($ids, ',');
$uses_slider_only_home = in_array($config['site_theme'], ['kizi', 'y8-like'], true);
$themeData['new_game_page'] = $uses_slider_only_home ? 'home' : 'games';
$themeData['poki_home_layout_class'] = $config['site_theme'] == 'poki-like' ? 'poki-home-mosaic' : '';

$themeData['new_games_list'] = $ngm_r;
$themeData['home_top_games_list'] = $ngm_top;

$footer_description = getFooterDescription('home');

$themeData['footer_description'] = isset($footer_description->description) ? htmlspecialchars_decode($footer_description->description) : "";;
$themeData['footer_description_modified'] = $themeData['footer_description'];
$themeData['footer_description_has_content'] = isset($footer_description->has_content) ? $footer_description->has_content : "";
$themeData['footer_description_content_value'] = isset($footer_description->content_value) ? $footer_description->content_value : "";

if (function_exists('gps_showcase_home_markup')
	&& ($config['site_theme'] === 'kizi-pro'
		|| ($config['site_theme'] === 'poki-pro' && !$gpsUsePokiProListingHome))) {
	$professionalShowcaseHome = gps_showcase_home_markup();
	if ($professionalShowcaseHome !== '') {
		$themeData['page_content'] = $professionalShowcaseHome;
		return;
	}
}

if ($config['site_theme'] === 'y8-pro' && function_exists('gps_menu_design_home_markup')) {
	$themeData['page_content'] = gps_menu_design_home_markup() . ($themeData['footer_content'] ?? '');
	return;
}

if ($config['site_theme'] === 'crazygames-pro' && function_exists('gps_crazy_pro_home_markup')) {
	$crazyProfessionalHome = gps_crazy_pro_home_markup();
	if ($crazyProfessionalHome !== '') {
		$themeData['page_content'] = $crazyProfessionalHome . ($themeData['footer_content'] ?? '');
		return;
	}
}

if ($config['site_theme'] == 'kizi' || $config['site_theme'] == 'y8-like' || $config['site_theme'] == 'crazygames-like') {
	// get all slider games
	$all_slider_container = "";
	$deferred_kizi_slider_container = "";
	$kizi_slider_count = 0;
	$defer_kizi_slider_images = static function (string $sliderHtml) use ($config): string {
		if (!in_array($config['site_theme'], ['kizi', 'y8-like'], true)) {
			return $sliderHtml;
		}

		$imageIndex = 0;
		$placeholder = 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=';
		return preg_replace_callback('/<img\b[^>]*>/i', static function (array $match) use (&$imageIndex, $placeholder): string {
			if (strpos($match[0], 'data-slider-lead=') !== false) {
				return $match[0];
			}
			$imageIndex++;
			if ($imageIndex <= 8 || !preg_match('/\bsrc=(["\'])(.*?)\1/i', $match[0], $source)) {
				return $match[0];
			}

			$deferredSource = htmlspecialchars_decode($source[2], ENT_QUOTES);
			$replacement = 'src="' . $placeholder . '" data-kizi-src="' . htmlspecialchars($deferredSource, ENT_QUOTES) . '"';
			return preg_replace('/\bsrc=(["\'])(.*?)\1/i', $replacement, $match[0], 1);
		}, $sliderHtml);
	};
	$append_home_slider = static function (string $sliderHtml) use (&$all_slider_container, &$deferred_kizi_slider_container, &$kizi_slider_count, $defer_kizi_slider_images, $config): void {
		$sliderHtml = $defer_kizi_slider_images($sliderHtml);
		if (in_array($config['site_theme'], ['kizi', 'y8-like'], true)) {
			$kizi_slider_count++;
			if ($kizi_slider_count > 6) {
				$deferred_kizi_slider_container .= $sliderHtml;
				return;
			}
		}
		$all_slider_container .= $sliderHtml;
	};
	if ($config['site_theme'] == 'crazygames-like') {
		$slider_data = $GameMonetizeConnect->query("SELECT * FROM " . SLIDERS . " ORDER BY ordering ASC LIMIT 4");
	} else {
		$slider_data = $GameMonetizeConnect->query("SELECT * FROM " . SLIDERS . " ORDER BY ordering ASC");
	}

	$index = 1;
	while ($slider = $slider_data->fetch_array()) {
		if ($slider['type'] == 'new') {
			// new games
			$all_splide_item = "";
			$newGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' ORDER BY date_added desc, featured_sorting desc LIMIT 20");

			while ($newGames = $newGames_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
			}

						$themeData['splide_header_id'] = $index;
				$themeData['splide_header_title'] = 'New Games';
				$themeData['splide_header_url'] = siteUrl() . "/new-games";

				$leadCard = getHomeSliderLeadCardHtml('New Games', $themeData['splide_header_url'], 'new-games');

				if ($config['site_theme'] == 'crazygames-like' && $leadCard !== '') {
					$all_splide_item = $leadCard . $all_splide_item;
				}

				$themeData['splide_items'] = $all_splide_item;

				$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
		}

		if ($slider['type'] == 'best') {
			// new games
			$all_splide_item = "";
			$games_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' ORDER BY plays DESC LIMIT 20");

			while ($newGames = $games_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
			}

			$themeData['splide_header_id'] = $index;
			$themeData['splide_header_title'] = 'Best Games';
			$themeData['splide_header_url'] = siteUrl() . "/best-games";

			$leadCard = getHomeSliderLeadCardHtml('Best Games', $themeData['splide_header_url'], 'best-games');

			if ($config['site_theme'] == 'crazygames-like' && $leadCard !== '') {
				$all_splide_item = $leadCard . $all_splide_item;
			}
			$themeData['splide_items'] = $all_splide_item;

			$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
		}

		if ($slider['type'] == 'featured') {
			// new games
			$all_splide_item = "";
			$games_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE published='1' AND featured='1' ORDER BY date_added DESC LIMIT 20");

			while ($newGames = $games_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
			}

				$themeData['splide_header_id'] = $index;
				$themeData['splide_header_title'] = 'Featured Games';
				$themeData['splide_header_url'] = siteUrl() . "/featured-games";

				$leadCard = getHomeSliderLeadCardHtml('Featured Games', $themeData['splide_header_url'], 'featured-games');

				if ($config['site_theme'] == 'crazygames-like' && $leadCard !== '') {
					$all_splide_item = $leadCard . $all_splide_item;
				}

				$themeData['splide_items'] = $all_splide_item;

				$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
		}

		if ($slider['type'] == 'played') {
			// new games
			$all_splide_item = "";
			$fav = explode(',,', $_COOKIE['playedgames']);
			// remove empty values from $fav
			if (strlen($_COOKIE['playedgames']) > 0) {
				foreach ($fav as $game_id) {
					$resultset[] = $game_id;
				}
				$string = implode(",", $resultset);
				$str = trim($string, ",");
				$comma_separated = rtrim($str, ',');
				$games_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " where `game_id` IN (" . $comma_separated . ") order by date_added DESC LIMIT 20");


				while ($newGames = $games_query->fetch_array()) {
					$newGame_data = gameData($newGames);
					$themeData['splide_item_url'] = $newGame_data['game_url'];
					$themeData['splide_item_image'] = $newGame_data['image_url'];
					$themeData['splide_item_image'] = $newGame_data['image_url'];
					$themeData['splide_item_title'] = $newGame_data['name'];
					$themeData['splide_item_video_url'] = $newGames['video_url'];

					preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
					$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
					if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
						$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
					} else {
						$themeData['splide_item_wt_video'] = $newGames['wt_video'];
					}

					$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
				}

				$themeData['splide_header_id'] = $index;
				$themeData['splide_header_title'] = 'Played Games';
				$themeData['splide_header_url'] = siteUrl() . "/played-games";

				$themeData['splide_items'] = $all_splide_item;

				$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
			}
		}

		if ($slider['type'] == 'category') {
			// new games
			$all_splide_item = "";
			$sliderFallbackImage = '';
			$category_id = $slider['category_tags_id'];
			$games_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE category = '{$category_id}' AND published = '1' ORDER BY featured DESC LIMIT 20");

			while ($newGames = $games_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				if ($sliderFallbackImage === '') {
					$sliderFallbackImage = $themeData['splide_item_image'];
				}
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
			}

						$category_query = $GameMonetizeConnect->query("SELECT * FROM " . CATEGORIES . " WHERE id='" . (int)$category_id . "'");
			$category_data = $category_query->fetch_array();

			$categorySlug = !empty($category_data['category_pilot']) ? $category_data['category_pilot'] : slugify($category_data['name']);

			$themeData['splide_header_id'] = $index;
			$themeData['splide_header_title'] = "{$category_data['name']}";
			$themeData['splide_header_url'] = siteUrl() . "/category/" . $categorySlug;

			$sliderImg = getSliderCardImage($category_data['name'], $categorySlug);
			if ($sliderImg === '') {
				$sliderImg = $sliderFallbackImage;
			}
			$categoryCount = 0;
			if ($config['site_theme'] === 'crazygames-like' || ($config['site_theme'] === 'y8-like' && function_exists('gps_other_fixes_y8_home_slider_lead_card'))) {
				$categoryCountQuery = $GameMonetizeConnect->query("SELECT COUNT(*) FROM " . GAMES . " WHERE category='" . (int)$category_id . "' AND published='1'");
				$categoryCount = $categoryCountQuery ? (int)$categoryCountQuery->fetch_array()[0] : 0;
			}

			if ($config['site_theme'] == 'crazygames-like' && $sliderImg != '') {
				$sliderLeadCard = '<a href="' . $themeData['splide_header_url'] . '" class="home-slider-lead-card" title="' . htmlspecialchars($category_data['name'], ENT_QUOTES) . '">
					<img src="' . $sliderImg . '" alt="' . htmlspecialchars($category_data['name'], ENT_QUOTES) . ' image" width="728" height="312" loading="lazy" decoding="async">
					<span class="home-slider-lead-card-text">
						<strong>' . htmlspecialchars($category_data['name'], ENT_QUOTES) . '</strong>
						<small>' . number_format($categoryCount) . ' games</small>
					</span>
				</a>';

				$all_splide_item = $sliderLeadCard . $all_splide_item;
			} elseif (function_exists('gps_other_fixes_y8_home_slider_lead_card')) {
				$all_splide_item = gps_other_fixes_y8_home_slider_lead_card($category_data['name'], $themeData['splide_header_url'], $sliderImg, $categoryCount) . $all_splide_item;
			}

			$themeData['splide_items'] = $all_splide_item;

			$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
		}

		if ($slider['type'] == 'tags') {
			// new games
			$all_splide_item = "";
			$sliderFallbackImage = '';
			$tags_id = $slider['category_tags_id'];
			$games_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " WHERE tags_ids LIKE '%\"{$tags_id}\"%' AND published = '1' ORDER BY featured DESC LIMIT 20");

			while ($newGames = $games_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				if ($sliderFallbackImage === '') {
					$sliderFallbackImage = $themeData['splide_item_image'];
				}
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item');
			}

			$tags_query = $GameMonetizeConnect->query("SELECT * FROM " . TAGS . " WHERE id='{$tags_id}'");
			$tags_data = $tags_query->fetch_array();

			$themeData['splide_header_id'] = $index;
			$themeData['splide_header_title'] = "{$tags_data['name']}";
			$themeData['splide_header_url'] = siteUrl() . "/tag/{$tags_data['url']}";

			$tagSlug = !empty($tags_data['url']) ? $tags_data['url'] : slugify($tags_data['name']);
			$sliderImg = getSliderCardImage($tags_data['name'], $tagSlug);
			if ($sliderImg === '') {
				$sliderImg = $sliderFallbackImage;
			}
			$tagCount = 0;
			if ($config['site_theme'] === 'y8-like' && function_exists('gps_other_fixes_y8_home_slider_lead_card')) {
				$tagCountQuery = $GameMonetizeConnect->query("SELECT COUNT(*) FROM " . GAMES . " WHERE tags_ids LIKE '%\"" . (int)$tags_id . "\"%' AND published='1'");
				$tagCount = $tagCountQuery ? (int)$tagCountQuery->fetch_array()[0] : 0;
			}

			if ($config['site_theme'] == 'crazygames-like' && $sliderImg != '') {
				$sliderLeadCard = '<a href="' . $themeData['splide_header_url'] . '" class="home-slider-lead-card" title="' . htmlspecialchars($tags_data['name'], ENT_QUOTES) . '">
					<img src="' . $sliderImg . '" alt="' . htmlspecialchars($tags_data['name'], ENT_QUOTES) . ' image" width="728" height="312" loading="lazy" decoding="async">
					<span class="home-slider-lead-card-text">
						<strong>' . htmlspecialchars($tags_data['name'], ENT_QUOTES) . '</strong>
					</span>
				</a>';

				$all_splide_item = $sliderLeadCard . $all_splide_item;
			} elseif (function_exists('gps_other_fixes_y8_home_slider_lead_card')) {
				$all_splide_item = gps_other_fixes_y8_home_slider_lead_card($tags_data['name'], $themeData['splide_header_url'], $sliderImg, $tagCount) . $all_splide_item;
			}

			$themeData['splide_items'] = $all_splide_item;

			$append_home_slider(\GameMonetize\UI::view('game/splide_container'));
		}

		$index++;
	}

	if (in_array($config['site_theme'], ['kizi', 'y8-like'], true)) {
		if ($deferred_kizi_slider_container !== '') {
			$all_slider_container .= '<div id="kizi-home-slider-deferred"></div>'
				. '<template id="kizi-home-slider-template">' . $deferred_kizi_slider_container . '</template>';
		}
		$all_slider_container .= '<script id="kizi-home-slider-loader">document.addEventListener("DOMContentLoaded",function(){'
			. 'var host=document.getElementById("kizi-home-slider-deferred"),template=document.getElementById("kizi-home-slider-template"),busy=false,activated=false;'
			. 'function hydrate(root){(root||document).querySelectorAll("img[data-kizi-src],img[data-gps-src]").forEach(function(image){var source=image.getAttribute("data-kizi-src")||image.getAttribute("data-gps-src");if(!source)return;image.loading="lazy";image.decoding="async";image.src=source;if(image.dataset.gpsSrcset)image.srcset=image.dataset.gpsSrcset;if(image.dataset.gpsSizes)image.sizes=image.dataset.gpsSizes;image.removeAttribute("data-kizi-src");image.removeAttribute("data-gps-src");image.removeAttribute("data-gps-srcset");image.removeAttribute("data-gps-sizes");image.removeAttribute("data-gps-interaction");image.classList.remove("gps-deferred-image");});}'
			. 'var events=["pointermove","mousemove","pointerdown","click","touchstart","keydown","scroll"];'
			. 'function activate(event){if(activated||(event&&event.isTrusted===false))return;activated=true;hydrate(document);events.forEach(function(type){(type==="scroll"?window:document).removeEventListener(type,activate);});}'
			. 'events.forEach(function(type){(type==="scroll"?window:document).addEventListener(type,activate,{passive:true});});'
			. 'if(!host||!template)return;function loadNext(){if(busy)return;busy=true;var count=0,node;'
			. 'while(count<2&&(node=template.content.firstElementChild)){host.appendChild(node);count++;}hydrate(host);busy=false;'
			. 'if(!template.content.firstElementChild){window.removeEventListener("scroll",onScroll);template.remove();}}'
			. 'function onScroll(event){if(event.isTrusted&&window.scrollY+window.innerHeight>=document.documentElement.scrollHeight-600)loadNext();}'
			. 'window.addEventListener("scroll",onScroll,{passive:true});});</script>';
	}
}

if ($config['site_theme'] == 'y8-like' || gps_theme_is('poki-like')) {
	$sql_cat_query = $GameMonetizeConnect->query("SELECT * FROM " . CATEGORIES . " WHERE show_home='1'" . ($config['site_theme'] === 'y8-like' ? " ORDER BY id LIMIT 5" : ""));
	$ct_r = '';
	while ($category = $sql_cat_query->fetch_array()) {
		$themeData['category_id'] = $category['id'];
		$themeData['category_name'] = $category['name'];
		$themeData['category_image'] = categoryCardImage($category['name'], $category['image'], $config['site_theme']);

		$numbergames = $GameMonetizeConnect->query("SELECT COUNT(*) FROM " . GAMES . " where category=" . $category['id']);
		$numbergames = $numbergames->fetch_array()[0];

				$themeData['category_number'] = $numbergames;
		$themeData['category_url'] = siteUrl() . '/category/' . slugify($category['name']);

		$sliderImg = getSliderCardImage($category['name'], slugify($category['name']));

		if ($config['site_theme'] == 'crazygames-like' && $sliderImg != '') {
			$themeData['category_home_card_html'] = '<a href="' . $themeData['category_url'] . '" class="slider-cat-card" title="' . htmlspecialchars($category['name'], ENT_QUOTES) . '">
				<img src="' . $sliderImg . '" alt="' . htmlspecialchars($category['name'], ENT_QUOTES) . ' image" width="728" height="312" loading="lazy" decoding="async">
				<span class="slider-cat-card-text">
					<strong>' . htmlspecialchars($category['name'], ENT_QUOTES) . '</strong>
					<small>' . number_format((int)$numbergames) . ' games</small>
				</span>
			</a>';
		} else {
			$themeData['category_home_card_html'] = '<a href="' . $themeData['category_url'] . '" class="bg-[#212233] p-4 rounded-2xl flex flex-col text-white text-base font-bold flex-1 shrink-0 w-full">
				<img src="' . $themeData['category_image'] . '" alt="' . htmlspecialchars($category['name'], ENT_QUOTES) . ' image" class="object-cover mb-2 rounded-lg size-9">
				<div class="truncate">' . htmlspecialchars($category['name'], ENT_QUOTES) . '</div>
			</a>';
		}

		$ct_r .= \GameMonetize\UI::view('category/categories-list-home');
	}

	$themeData['categories_list_home'] = $ct_r;
	$themeData['category_content'] = \GameMonetize\UI::view('category/categories-list-home');

	$sql_tag_query = $GameMonetizeConnect->query("SELECT * FROM " . TAGS . " WHERE show_home='1'" . ($config['site_theme'] === 'y8-like' ? " ORDER BY id LIMIT 7" : ""));
	$tag_r = '';
	while ($tag = $sql_tag_query->fetch_array()) {
		$themeData['tag_id'] = $tag['id'];
		$themeData['tag_name'] = $tag['name'];

		$baseTagImagePath = 'tag-img/' . slugify($tag['name']);
		$formats = ['.png', '.webp'];
		$defaultTagImagePath = 'templates/poki-like/image/tag.png';

		$themeData['tag_image'] = $defaultTagImagePath; // Default value

		foreach ($formats as $format) {
			if (file_exists($baseTagImagePath . $format)) {
				$themeData['tag_image'] = $baseTagImagePath . $format;
				break;
			}
		}

				$themeData['tag_url'] = siteUrl() . '/tag/' . slugify($tag['name']);

		$sliderImg = getSliderCardImage($tag['name'], slugify($tag['name']));

		if ($config['site_theme'] == 'crazygames-like' && $sliderImg != '') {
			$themeData['tags_home_card_html'] = '<a href="' . $themeData['tag_url'] . '" class="slider-cat-card" title="' . htmlspecialchars($tag['name'], ENT_QUOTES) . '">
				<img src="' . $sliderImg . '" alt="' . htmlspecialchars($tag['name'], ENT_QUOTES) . ' image" width="728" height="312" loading="lazy" decoding="async">
				<span class="slider-cat-card-text">
					<strong>' . htmlspecialchars($tag['name'], ENT_QUOTES) . '</strong>
				</span>
			</a>';
		} else {
			$themeData['tags_home_card_html'] = '<a href="' . $themeData['tag_url'] . '" class="flex items-center text-base font-bold text-white text-opacity-75 no-underline bg-[#212233] h-10 px-4 rounded-lg hover:bg-violet-900">
				<img class="mr-2 size-4" src="' . $themeData['tag_image'] . '" alt="' . htmlspecialchars($tag['name'], ENT_QUOTES) . ' image" loading="lazy">
				' . htmlspecialchars($tag['name'], ENT_QUOTES) . '
			</a>';
		}

		$tag_r .= \GameMonetize\UI::view('tags/tags-list-home');
	}

	$themeData['tags_list_home'] = $tag_r;
}


// Get setting data
$settingDataQuery = "SELECT * FROM " . SETTING . " LIMIT 1";
$settingData = $GameMonetizeConnect->query($settingDataQuery);
$settingData = $settingData->fetch_array();

if ($settingData["is_sidebar_enabled"]) {
	$themeData['categories_tags_home'] = "";
} else {
	$themeData['categories_tags_home'] = \GameMonetize\UI::view('home/categories-tags-home');
}

// $themeData['categories_tags_home'] = \GameMonetize\UI::view('home/categories-tags-home');
if ($config['site_theme'] == 'crazygames-like') {
	// new games
	$all_splide_item = "";
	$fav = array_filter(explode(',', $_COOKIE['playedgames']));
	// remove empty values from $fav
	if (strlen($_COOKIE['playedgames']) > 0) {
		$fav = array_unique($fav);
		foreach ($fav as $game_id) {
			$resultset[] = $game_id;
		}
		$comma_separated = implode(",", array_map('intval', $fav));
		$recentlyPlayedGames_query = $GameMonetizeConnect->query("SELECT * FROM " . GAMES . " where `game_id` IN (" . $comma_separated . ") order by date_added DESC LIMIT 20");

		if ($recentlyPlayedGames_query->num_rows > 0) {
			$all_splide_item = "";

			while ($newGames = $recentlyPlayedGames_query->fetch_array()) {
				$newGame_data = gameData($newGames);
				$themeData['splide_item_url'] = $newGame_data['game_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_image'] = $newGame_data['image_url'];
				$themeData['splide_item_title'] = $newGame_data['name'];
				$themeData['splide_item_video_url'] = $newGames['video_url'];

				preg_match('/([^\/]+\.mp4)$/', $newGames['wt_video'], $matches);
				$baseVideoThumbPath = $_SERVER['DOCUMENT_ROOT'] . '/games-thumb-video/' . $matches[1];
				if (gpsUseLocalPreviewVideos() && file_exists($baseVideoThumbPath)) {
					$themeData['splide_item_wt_video'] = str_replace($_SERVER['DOCUMENT_ROOT'], '', $baseVideoThumbPath);
				} else {
					$themeData['splide_item_wt_video'] = $newGames['wt_video'];
				}

				$all_splide_item .= \GameMonetize\UI::view('game/splide_item_home_recent_played');
			}

			$themeData['splide_header_id'] = 12312312;
			$themeData['splide_header_title'] = 'Played Games';
			$themeData['splide_header_url'] = siteUrl() . "/played-games";

			$themeData['splide_items'] = $all_splide_item;

			$themeData['top_info'] = \GameMonetize\UI::view('game/splide_container_home_recent_played');
		} else {
			$themeData['top_info'] = \GameMonetize\UI::view('home/top-info');
		}
	} else {
		$themeData['top_info'] = \GameMonetize\UI::view('home/top-info');
	}
}

$themeData['all_splide_containers'] = $config['site_theme'] === 'y8-like' && function_exists('gps_other_fixes_y8_home_slider_lead_card')
	? '<div class="gps-y8-home-sliders">' . $all_slider_container . '</div>'
	: $all_slider_container;

if ($config['site_theme'] == 'crazygames-like') {
	if (isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
		$themeData['new_games'] = \GameMonetize\UI::view('game/home-games');
	} elseif (isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(mobile|android|touch|webos|hpwos)/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
		$themeData['new_games'] = \GameMonetize\UI::view('game/home-games');
	} else {
		$sql_cat_query = $GameMonetizeConnect->query(
			"SELECT c.*, COALESCE(g.game_count, 0) AS homepage_game_count FROM " . CATEGORIES . " c "
			. "LEFT JOIN (SELECT category, COUNT(*) AS game_count FROM " . GAMES . " GROUP BY category) g ON g.category = c.id"
		);
		$ct_r = '';

		while ($category = $sql_cat_query->fetch_array()) {
			$themeData['category_id'] = $category['id'];
			$themeData['category_name'] = $category['name'];
			$themeData['category_image'] = categoryCardImage($category['name'], $category['image'], $config['site_theme']);

			$categorySlug = !empty($category['category_pilot']) ? $category['category_pilot'] : slugify($category['name']);
			$themeData['category_url'] = siteUrl() . '/category/' . $categorySlug;

			$numbergames = (int)$category['homepage_game_count'];

			$themeData['category_number'] = $numbergames;

			$sliderImg = getSliderCardImage($category['name'], $categorySlug);

			if ($config['site_theme'] == 'crazygames-like' && $sliderImg != '') {
				$themeData['category_home_card_html'] = '<a href="' . $themeData['category_url'] . '" class="slider-cat-card" title="' . htmlspecialchars($category['name'], ENT_QUOTES) . '">
					<img src="' . $sliderImg . '" alt="' . htmlspecialchars($category['name'], ENT_QUOTES) . ' image" width="728" height="312" loading="lazy" decoding="async">
					<span class="slider-cat-card-text">
						<strong>' . htmlspecialchars($category['name'], ENT_QUOTES) . '</strong>
						<small>' . number_format((int)$numbergames) . ' games</small>
					</span>
				</a>';
			} else {
				$themeData['category_home_card_html'] = '<a href="' . $themeData['category_url'] . '" class="bg-[#212233] p-4 rounded-2xl flex flex-col text-white text-base font-bold flex-1 shrink-0 w-full h-full">
					<img src="' . $themeData['category_image'] . '" alt="' . htmlspecialchars($category['name'], ENT_QUOTES) . ' image" class="object-cover mb-2 rounded-lg size-9">
					<div class="truncate">' . htmlspecialchars($category['name'], ENT_QUOTES) . '</div>
				</a>';
			}

			$ct_r .= "<div class='home-category-card-group inline-block align-top'>";
			$ct_r .= \GameMonetize\UI::view('category/categories-list-home');
			$ct_r .= "</div>";
		}

		$themeData['categories_list_home'] = $ct_r;
		$themeData['new_games'] = \GameMonetize\UI::view('game/home-games-desktop');
	}
} else {
	$themeData['new_games'] = \GameMonetize\UI::view('game/new-games');
}

$themeData['page_content'] = \GameMonetize\UI::view('home/content');
