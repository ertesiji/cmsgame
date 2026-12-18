<?php
/**
* @package GameMonetize.com CMS - Modern Arcade Script
*
*
* @author GameMonetize.com
*
*/

$cmsDemoHosts = [
    'demo.arcadegames.com.es',
    'crazy.gameportalscript.com',
    'y8.gameportalscript.com',
    'kizi.gameportalscript.com',
    'poki.gameportalscript.com',
];
$cmsRequestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
$cmsRequestHost = preg_replace('/:\d+$/', '', $cmsRequestHost);
$cmsIsDemoHost = in_array($cmsRequestHost, $cmsDemoHosts, true);

if ($cmsIsDemoHost) {
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
}

$gpsPageSpeedEarlyCache = __DIR__ . '/assets/pro/pagespeed/early-cache.php';
if (is_file($gpsPageSpeedEarlyCache)) {
    require $gpsPageSpeedEarlyCache;
}

$gpsArcadeDemoHomeCache = null;
if ($cmsRequestHost === 'demo.arcadegames.com.es') {
    require_once __DIR__ . '/assets/includes/arcade-demo-home-cache.php';
    $gpsArcadeDemoHomeCache = gpsArcadeDemoHomeCachePath();
    if ($gpsArcadeDemoHomeCache !== null && gpsArcadeDemoSendCachedHome($gpsArcadeDemoHomeCache)) {
        exit;
    }
}

// --- 1. CONNECT TO DATABASE ---
include('assets/includes/config.php'); 
$conn = new mysqli($dbGM['host'], $dbGM['user'], $dbGM['pass'], $dbGM['name']);

if (!$conn->connect_error) {
    // --- 2. CAPTURE THE FULL URL ---
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $current_url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

    // --- 3. CHECK DATABASE FOR MATCH ---
    // This looks for the exact link you saved in the Manager
    $stmt = $conn->prepare("SELECT new_url FROM gm_redirects WHERE old_url = ?");
    $stmt->bind_param("s", $current_url);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        // --- 4. EXECUTE REDIRECT ---
        // This moves the user to the New URL
        header("Location: " . $row['new_url'], true, 301);
        exit();
    }
    $stmt->close();
}


// Nginx fallback router. Apache installations normally populate these values
// through .htaccess, while Nginx sends the clean path directly to index.php.
if (!isset($_GET['p'])) {
    $cmsRoutePath = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $cmsStaticRoutes = [
        '' => 'home',
        'home' => 'home',
        'new-games' => 'new-games',
        'best-games' => 'best-games',
        'random' => 'random',
        'about' => 'about',
        'tags' => 'tags',
        'privacy' => 'privacy',
        'terms' => 'terms',
        'contact' => 'contact',
        'featured-games' => 'featured-games',
        'played-games' => 'played-games',
        'favorite-games' => 'favorite-games',
        'categories' => 'categories',
        'blogs' => 'blogs',
        'login' => 'login',
        'signup' => 'signup',
        'setting' => 'setting',
        'error' => 'error',
        'admin' => 'admin',
    ];

    if (isset($cmsStaticRoutes[$cmsRoutePath])) {
        $_GET['p'] = $cmsStaticRoutes[$cmsRoutePath];
        if ($cmsRoutePath === 'setting') {
            $_GET['section'] = 'info';
        } elseif ($cmsRoutePath === 'admin') {
            $_GET['section'] = 'global';
        }
    } elseif (preg_match('~^admin/([A-Za-z0-9_-]+)(?:/([A-Za-z0-9_-]+))?(?:/([^/]+))?$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'admin';
        $_GET['section'] = rawurldecode($cmsMatch[1]);

        if ($_GET['section'] === 'gameDescriptionDownload') {
            $_GET['section'] = 'gamedescription';
        }

        if (!empty($cmsMatch[2])) {
            if ($_GET['section'] === 'games' && ctype_digit($cmsMatch[2]) && empty($cmsMatch[3])) {
                $_GET['page'] = (int)$cmsMatch[2];
            } else {
                $_GET['action'] = rawurldecode($cmsMatch[2]);
            }
        }

        if (!empty($cmsMatch[3])) {
            $cmsAdminIdKeys = [
                'games' => 'gid',
                'users' => 'uid',
            ];
            $cmsAdminIdKey = $cmsAdminIdKeys[$_GET['section']] ?? 'cid';
            $_GET[$cmsAdminIdKey] = rawurldecode($cmsMatch[3]);
        }
    } elseif (preg_match('~^game/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'play';
        $_GET['id'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^category/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'categories';
        $_GET['category'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^tag/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'tagspage';
        $_GET['tag'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^blog/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'blogs';
        $_GET['blog'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^search-handler/(.*)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'search-handler';
        $_GET['q'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^search/(.*)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'search';
        $_GET['q'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^([A-Za-z0-9.-]+)-games$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'home';
        $_GET['cat'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^profile/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'profile';
        $_GET['id'] = rawurldecode($cmsMatch[1]);
    } elseif (preg_match('~^logout/(.+)$~', $cmsRoutePath, $cmsMatch)) {
        $_GET['p'] = 'logout';
        $_GET['token'] = rawurldecode($cmsMatch[1]);
    }
}

if (!isset($_GET['p'])) {
    $_GET['p'] = 'home';
}

require_once dirname( __FILE__ ) . '/gm-load.php';


if (isset($_GET['demo_favorites'])) {
    require ABSPATH . 'assets/includes/demo-favorites.php';
    exit;
}

if (isset($_GET['gps_internal_worker'])) {
    require_once ABSPATH . 'assets/includes/internal-autopost.php';
    gpsInternalAutomationAuthenticateWorker();
}

$arcadeDemoTheme = $config['site_theme'] ?? '';
if (in_array($arcadeDemoTheme, ['clover-green', 'splashy'], true) && !in_array($_GET['p'] ?? '', ['admin','public'], true)) {
    require_once ABSPATH . 'assets/includes/internal-autopost.php';
    gpsInternalAutopostSchedule($GameMonetizeConnect);
    require __DIR__ . '/templates/' . $arcadeDemoTheme . '/render.php';
    exit;
}


// Generic loader for the separately delivered PageSpeed PRO package. The
// Free CMS contains no optimization implementation and continues normally
// when the signed feature package is not installed for this host.
$gpsPageSpeedBootstrap = ABSPATH . 'assets/pro/pagespeed/bootstrap.php';
if (is_file($gpsPageSpeedBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    if (gps_license_installed_feature_allowed('pagespeed_optimization')) {
        require_once $gpsPageSpeedBootstrap;
    }
}

// Load the separately delivered Crazy Visual Presets implementation only
// after its signed, domain-bound PRO entitlement has been verified.
$gpsVisualPresetsBootstrap = ABSPATH . 'assets/pro/crazy_visual_presets/bootstrap.php';
if (is_file($gpsVisualPresetsBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    // Other Fixes also owns the protected browser-level Classic/PRO theme
    // chooser. The palette controls remain harmless when no Crazy PRO theme
    // is selected, while Free installations still never load this runtime.
    if (gps_license_installed_feature_allowed('crazy_visual_presets')
        || gps_license_installed_feature_allowed('other_fixes')) {
        require_once $gpsVisualPresetsBootstrap;
    }
}

// Load the separately delivered visitor translation feature only when its
// signed package belongs to this exact licensed domain and installation.
$gpsTranslateBootstrap = ABSPATH . 'assets/pro/translate/bootstrap.php';
if (is_file($gpsTranslateBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    if (gps_license_installed_feature_allowed('translate')) {
        require_once $gpsTranslateBootstrap;
    }
}

// Small public-site corrections remain isolated in their separately signed
// and domain-bound PRO package. Free installations keep their legacy output.
$gpsOtherFixesBootstrap = ABSPATH . 'assets/pro/other_fixes/bootstrap.php';
if (is_file($gpsOtherFixesBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    if (gps_license_installed_feature_allowed('other_fixes')) {
        require_once $gpsOtherFixesBootstrap;
    }
}

// Menu layouts are delivered as their own protected PRO feature. During the
// transition from the earlier combined package, an existing PRO installation
// may use the cached entitlement until the dedicated package marker is added.
$gpsMenuDesignBootstrap = ABSPATH . 'assets/pro/menu_design/bootstrap.php';
if (is_file($gpsMenuDesignBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    $gpsMenuDesignAllowed = gps_license_installed_feature_allowed('menu_design');
    if (!$gpsMenuDesignAllowed && gps_license_installed_feature_allowed('other_fixes')) {
        $gpsMenuDesignClaims = function_exists('gps_license_cached_bound_claims')
            ? gps_license_cached_bound_claims()
            : [];
        $gpsMenuDesignStatus = strtolower(trim((string)($gpsMenuDesignClaims['status'] ?? '')));
        $gpsMenuDesignPlan = strtolower(trim((string)($gpsMenuDesignClaims['plan'] ?? 'free')));
        $gpsMenuDesignExpiryRaw = trim((string)($gpsMenuDesignClaims['license_expires_at'] ?? ''));
        $gpsMenuDesignExpiry = $gpsMenuDesignExpiryRaw === ''
            ? false
            : strtotime($gpsMenuDesignExpiryRaw . ' UTC');
        $gpsMenuDesignAllowed = $gpsMenuDesignClaims !== []
            && $gpsMenuDesignPlan !== 'free'
            && ($gpsMenuDesignStatus === '' || $gpsMenuDesignStatus === 'active')
            && ($gpsMenuDesignExpiry === false || $gpsMenuDesignExpiry >= time());
    }
    if ($gpsMenuDesignAllowed) {
        require_once $gpsMenuDesignBootstrap;
    }
}

// The redesigned CrazyGames dashboard and its player engagement system are
// installed as one dedicated, domain-bound PRO package. Free installations
// never load its UI or its database-backed runtime.
$gpsCrazyProfessionalBootstrap = ABSPATH . 'assets/pro/crazygames_professional/bootstrap.php';
if (is_file($gpsCrazyProfessionalBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    if (gps_license_installed_feature_allowed('crazygames_professional')) {
        require_once $gpsCrazyProfessionalBootstrap;
    }
}

// The Poki PRO and Kizi PRO themes are delivered together as a protected
// presentation package. Classic templates never load this implementation.
$gpsProfessionalShowcaseBootstrap = ABSPATH . 'assets/pro/professional_showcase/bootstrap.php';
if (is_file($gpsProfessionalShowcaseBootstrap)) {
    require_once ABSPATH . 'assets/includes/license/bootstrap.php';
    $gpsProfessionalShowcaseAllowed = gps_license_installed_feature_allowed('professional_showcase')
        || gps_license_installed_feature_allowed('other_fixes');
    if ($gpsProfessionalShowcaseAllowed) {
        require_once $gpsProfessionalShowcaseBootstrap;
    }
}

require_once ABSPATH . 'assets/index/header_tags.php';
require_once ABSPATH . 'assets/index/header.php';
require_once ABSPATH . 'assets/index/footer.php';
require_once ABSPATH . 'assets/index/page.php';

// Traffic-assisted internal scheduler. New-game publication is enabled by
// default; optional old-content rewriting is controlled from the dashboard.
$gpsInternalAutopost = ABSPATH . 'assets/includes/internal-autopost.php';
if (is_file($gpsInternalAutopost)) {
    require_once $gpsInternalAutopost;
    gpsInternalAutopostSchedule($GameMonetizeConnect);
}

$gpsRenderedIndex = \GameMonetize\UI::view('index');
if (function_exists('gmLocalizationApplyCorePage')) {
    gmLocalizationApplyCorePage($themeData);
    $gpsRenderedIndex = \GameMonetize\UI::view('index');
}
if (function_exists('gps_other_fixes_localization_render')) {
    $gpsRenderedIndex = gps_other_fixes_localization_render($gpsRenderedIndex);
}
if ($gpsArcadeDemoHomeCache !== null && ($config['site_theme'] ?? '') === 'crazygames-like') {
    gpsArcadeDemoStoreHome($gpsArcadeDemoHomeCache, $gpsRenderedIndex);
}
if (is_logged() && is_admin()) {
    require_once ABSPATH . 'assets/includes/admin-page-actions.php';
    $gpsRenderedIndex = gmPlacePageEditAction(
        $gpsRenderedIndex,
        $themeData,
        (string) ($_GET['p'] ?? ''),
        ['game' => $get_game ?? [], 'tag' => $get_tags ?? [],
         'category' => $get_category ?? [], 'blog' => $blog ?? []]
    );
}
echo $gpsRenderedIndex;


$GameMonetizeConnect->close();
