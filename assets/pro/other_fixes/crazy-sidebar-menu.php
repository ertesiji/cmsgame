<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
	exit;
}

if (!function_exists('gps_other_fixes_crazy_sidebar_items')) {
	function gps_other_fixes_crazy_sidebar_items(): array
	{
		global $GameMonetizeConnect;
		if (!($GameMonetizeConnect instanceof mysqli) || !defined('SIDEBAR')) {
			return [];
		}

		$defaults = [
			'home' => ['Home', '', 'fa fa-home'],
			'new' => ['New Games', 'new-games', 'fa fa-star-o'],
			'best' => ['Popular', 'best-games', 'fa fa-fire'],
			'featured' => ['Featured', 'featured-games', 'fa fa-magic'],
			'played' => ['Played Games', 'played-games', 'fa fa-history'],
			'blog' => ['Blog', 'blogs', 'fa fa-pencil-square-o'],
			'category_page' => ['Categories', 'categories', 'fa fa-th-large'],
			'search' => ['Search', '', 'fa fa-search'],
		];
		$items = [];
		$sourceSql = 'SELECT s.id,s.name,s.type,s.category_tags_id,s.custom_link,s.icon,s.ordering';
		if (defined('CATEGORIES') && defined('TAGS')) {
			$sourceSql .= ',c.name AS category_name,c.category_pilot,t.name AS tag_name,t.url AS tag_url'
				. ' FROM ' . SIDEBAR . ' s'
				. " LEFT JOIN " . CATEGORIES . " c ON LOWER(s.type)='category' AND c.id=s.category_tags_id"
				. " LEFT JOIN " . TAGS . " t ON LOWER(s.type)='tags' AND t.id=s.category_tags_id";
		} else {
			$sourceSql .= ' FROM ' . SIDEBAR . ' s';
		}
		$sourceSql .= ' ORDER BY CAST(s.ordering AS UNSIGNED),s.id';
		$result = @$GameMonetizeConnect->query($sourceSql);
		if (!($result instanceof mysqli_result)) {
			return [];
		}

		while ($row = $result->fetch_assoc()) {
			$type = strtolower(trim((string)($row['type'] ?? '')));
			if ($type === 'separator') {
				$items[] = ['type' => 'separator'];
				continue;
			}

			$label = trim(strip_tags((string)($row['name'] ?? '')));
			$icon = trim((string)preg_replace('/[^A-Za-z0-9 _-]+/', '', (string)($row['icon'] ?? '')));
			$path = '';
			$url = '';
			$target = '_self';
			if (isset($defaults[$type])) {
				[$fallbackLabel, $path, $fallbackIcon] = $defaults[$type];
				$label = $label !== '' ? $label : $fallbackLabel;
				$icon = $icon !== '' ? $icon : $fallbackIcon;
			} elseif ($type === 'category' && defined('CATEGORIES')) {
				$slug = trim((string)($row['category_pilot'] ?? ''));
				if ($slug === '') {
					continue;
				}
				$label = $label !== '' ? $label : trim((string)($row['category_name'] ?? 'Category'));
				$path = 'category/' . ltrim($slug, '/');
			} elseif ($type === 'tags' && defined('TAGS')) {
				$slug = trim((string)($row['tag_url'] ?? ''));
				if ($slug === '') {
					continue;
				}
				$label = $label !== '' ? $label : trim((string)($row['tag_name'] ?? 'Tag'));
				$path = 'tag/' . ltrim($slug, '/');
			} elseif ($type === 'custom') {
				$url = trim((string)($row['custom_link'] ?? ''));
				$scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?? ''));
				if ($url === '' || ($scheme !== '' && !in_array($scheme, ['http', 'https'], true))) {
					continue;
				}
				$target = '_blank';
			} else {
				continue;
			}

			$items[] = [
				'type' => $type,
				'label' => $label !== '' ? $label : 'Menu',
				'icon' => $icon !== '' ? $icon : 'sports_esports',
				'path' => trim($path, '/'),
				'url' => $url,
				'target' => $target,
			];
		}
		$result->free();

		$hasPlayedGames = false;
		foreach ($items as $item) {
			if (trim((string)($item['path'] ?? ''), '/') === 'played-games') {
				$hasPlayedGames = true;
				break;
			}
		}
		if (!$hasPlayedGames) {
			$playedGames = [
				'type' => 'played',
				'label' => 'Played Games',
				'icon' => 'fa fa-history',
				'path' => 'played-games',
				'url' => '',
				'target' => '_self',
			];
			$insertAt = 0;
			foreach ($items as $index => $item) {
				$insertAt = $index + 1;
				if (trim((string)($item['path'] ?? ''), '/') === 'new-games') {
					break;
				}
			}
			array_splice($items, $insertAt, 0, [$playedGames]);
		}

		$deduplicated = [];
		$positions = [];
		foreach ($items as $item) {
			if (($item['type'] ?? '') === 'separator') {
				$deduplicated[] = $item;
				continue;
			}
			$destination = trim((string)($item['url'] ?? ''));
			if ($destination === '') {
				$destination = trim((string)($item['path'] ?? ''), '/');
			}
			$key = $destination !== ''
				? 'destination:' . strtolower($destination)
				: 'type:' . strtolower((string)($item['type'] ?? 'menu'));
			if (isset($positions[$key])) {
				unset($deduplicated[$positions[$key]]);
			}
			$deduplicated[] = $item;
			$positions[$key] = array_key_last($deduplicated);
		}
		return array_values($deduplicated);
	}
}

if (!function_exists('gps_other_fixes_crazy_sidebar_runtime')) {
	function gps_other_fixes_crazy_sidebar_runtime(): string
	{
		global $config;
		if (($config['site_theme'] ?? '') !== 'crazygames-pro') {
			return '';
		}

		$itemsJson = json_encode(gps_other_fixes_crazy_sidebar_items(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$runtime = <<<'HTML'
<style id="gps-other-fixes-crazy-sidebar">
html.gps-crazy-pro-active .gps-cp-primary,html.gps-crazy-pro-global .gps-cp-primary{overflow:visible!important;overscroll-behavior:auto;background:#080d22!important;border-right-color:#1d2444!important;scrollbar-width:none;touch-action:pan-y}
html.gps-crazy-pro-active .gps-cp-primary::-webkit-scrollbar,html.gps-crazy-pro-global .gps-cp-primary::-webkit-scrollbar{display:none;width:0;height:0}
html.gps-crazy-pro-active .gps-cp-primary-links,html.gps-crazy-pro-global .gps-cp-primary-links{display:grid!important;flex:0 0 auto;gap:3px!important;width:100%}
html.gps-crazy-pro-active .gps-cp-primary-links>a,html.gps-crazy-pro-global .gps-cp-primary-links>a{min-height:52px!important;border-color:transparent!important;background:transparent!important;color:#aeb3d3!important;transition:color .16s ease,background .16s ease,border-color .16s ease}
html.gps-crazy-pro-active .gps-cp-primary-links>a i,html.gps-crazy-pro-global .gps-cp-primary-links>a i{color:#b8bddd!important;font-size:22px!important;line-height:1!important;transition:color .16s ease,transform .16s ease}
html.gps-crazy-pro-active .gps-cp-primary-links>a i.material-symbols-outlined,html.gps-crazy-pro-global .gps-cp-primary-links>a i.material-symbols-outlined{font-family:'Material Symbols Outlined','Material Icons Outlined'!important;font-style:normal!important;font-weight:400!important;letter-spacing:normal!important;text-transform:none!important;white-space:nowrap!important;word-wrap:normal!important;direction:ltr!important;-webkit-font-feature-settings:'liga'!important;-webkit-font-smoothing:antialiased!important}
html.gps-crazy-pro-active .gps-cp-primary-links>a:hover,html.gps-crazy-pro-active .gps-cp-primary-links>a:focus-visible,html.gps-crazy-pro-active .gps-cp-primary-links>a.is-active,html.gps-crazy-pro-global .gps-cp-primary-links>a:hover,html.gps-crazy-pro-global .gps-cp-primary-links>a:focus-visible,html.gps-crazy-pro-global .gps-cp-primary-links>a.is-active{border-color:#333b67!important;background:#121932!important;color:#fff!important;outline:0}
html.gps-crazy-pro-active .gps-cp-primary-links>a:hover i,html.gps-crazy-pro-active .gps-cp-primary-links>a:focus-visible i,html.gps-crazy-pro-active .gps-cp-primary-links>a.is-active i,html.gps-crazy-pro-global .gps-cp-primary-links>a:hover i,html.gps-crazy-pro-global .gps-cp-primary-links>a:focus-visible i,html.gps-crazy-pro-global .gps-cp-primary-links>a.is-active i{color:#9b8cff!important;transform:scale(1.06)}
html.gps-crazy-pro-active .gps-cp-menu-separator,html.gps-crazy-pro-global .gps-cp-menu-separator{display:block;height:1px;margin:7px 8px;background:#252c53}
html.gps-crazy-pro-active .gps-cp-nav-app,html.gps-crazy-pro-global .gps-cp-nav-app{display:none!important}
@media(min-width:821px){html.gps-crazy-pro-active.gps-crazy-pro-active .gps-cp-primary{position:relative!important;top:0!important;bottom:auto!important;align-self:stretch!important;height:auto!important;min-height:100vh!important;max-height:none!important;padding-top:84px!important;padding-bottom:18px!important;overflow:visible!important}html.gps-crazy-pro-global.gps-crazy-pro-global .gps-cp-global-primary{position:absolute!important;top:76px!important;bottom:auto!important;height:auto!important;min-height:calc(100vh - 76px)!important;max-height:none!important;padding-bottom:18px!important;overflow:visible!important}html.gps-crazy-pro-global.gps-crazy-pro-global body{min-height:calc(76px + var(--gps-cp-natural-menu-height,100vh))!important}}
@media(max-width:820px){html.gps-crazy-pro-active .gps-cp-primary,html.gps-crazy-pro-global .gps-cp-primary{overflow-y:auto!important;overscroll-behavior:contain}html.gps-crazy-pro-active .gps-cp-primary-links>a,html.gps-crazy-pro-global .gps-cp-primary-links>a{min-height:48px!important}}
</style>
<script>(function(){var initial=__ITEMS__,endpoint='/assets/requests/crazy-sidebar-menu.php';function cleanPath(value){try{return new URL(value,location.href).pathname.replace(/^\/+|\/+$/g,'');}catch(e){return '';}}function icon(item){var node=document.createElement('i'),value=(item.icon||'sports_esports').trim();if(value.indexOf('fa-')!==-1){node.className=value.indexOf('fa ')===0||value.indexOf('fa-solid')!==-1||value.indexOf('fa-regular')!==-1?' '+value:'fa '+value;}else{node.className='material-icons-outlined material-symbols-outlined';node.textContent=value;}node.setAttribute('aria-hidden','true');return node;}function render(links,items){var current=cleanPath(location.href),fragment=document.createDocumentFragment();items.forEach(function(item){if(item.type==='separator'){var divider=document.createElement('span');divider.className='gps-cp-menu-separator';divider.setAttribute('aria-hidden','true');fragment.appendChild(divider);return;}var link=document.createElement('a'),path=(item.path||'').replace(/^\/+|\/+$/g,'');link.href=item.url||('/'+path);link.dataset.short=item.label||'Menu';if(item.target==='_blank'){link.target='_blank';link.rel='noopener noreferrer';}link.appendChild(icon(item));var text=document.createElement('span');text.textContent=item.label||'Menu';link.appendChild(text);if(item.type==='search'){link.href='#';link.dataset.cpManagedSearch='1';}else if((path===''&&current==='')||(path!==''&&(current===path||current.indexOf(path+'/')===0))){link.classList.add('is-active');link.setAttribute('aria-current','page');}fragment.appendChild(link);});links.replaceChildren(fragment);}function sizePage(nav){document.documentElement.style.setProperty('--gps-cp-natural-menu-height',Math.max(nav.scrollHeight,window.innerHeight-76)+'px');}function enhance(items){var nav=document.querySelector('.gps-cp-primary'),links=nav&&nav.querySelector('.gps-cp-primary-links');if(!nav||!links){return false;}render(links,items);nav.dataset.gpsFullMenu='1';nav.querySelector('.gps-cp-nav-app')?.remove();sizePage(nav);if(nav.dataset.gpsManagedBound!=='1'){nav.dataset.gpsManagedBound='1';nav.addEventListener('click',function(event){if(event.target.closest('[data-cp-managed-search]')){event.preventDefault();var field=document.querySelector('.gps-cp-topbar input[type="search"]');field?.focus();}},true);window.addEventListener('resize',function(){sizePage(nav);},{passive:true});}return true;}function start(){if(!enhance(initial)){var observer=new MutationObserver(function(){if(enhance(initial)){observer.disconnect();refresh();}});observer.observe(document.documentElement,{childList:true,subtree:true});setTimeout(function(){observer.disconnect();},10000);return;}refresh();}function refresh(){fetch(endpoint+'?v='+Date.now(),{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json'}}).then(function(response){if(!response.ok)throw new Error('menu');return response.json();}).then(function(data){if(data&&Array.isArray(data.items))enhance(data.items);}).catch(function(){});}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();})();</script>
HTML;
		require_once __DIR__ . '/crazy-sidebar-scroll.php';
		return str_replace('__ITEMS__', $itemsJson ?: '[]', $runtime)
			. gps_other_fixes_crazy_sidebar_scroll_runtime();
	}
}
