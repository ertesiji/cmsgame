<?php 
    if (!defined('R_PILOT')) { exit(); }

        $otherFixesBootstrap = __DIR__ . '/../../pro/other_fixes/bootstrap.php';
        if (is_file($otherFixesBootstrap) && is_file(__DIR__ . '/../../includes/license/bootstrap.php')) {
            require_once __DIR__ . '/../../includes/license/bootstrap.php';
            if (function_exists('gps_license_installed_feature_allowed') && gps_license_installed_feature_allowed('other_fixes')) {
                require_once $otherFixesBootstrap;
            }
        }

        $menuDesignBootstrap = __DIR__ . '/../../pro/menu_design/bootstrap.php';
        if (is_file($menuDesignBootstrap) && is_file(__DIR__ . '/../../includes/license/bootstrap.php')) {
            require_once __DIR__ . '/../../includes/license/bootstrap.php';
            if (function_exists('gps_license_installed_feature_allowed') && gps_license_installed_feature_allowed('menu_design')) {
                require_once $menuDesignBootstrap;
            }
        }

        if ( !empty($_POST['ss_sitename']) && !empty($_POST['ss_siteurl']) && !empty($_POST['ss_sitetheme'])) {
            if ( isset($_POST['ss_sitename']) && isset($_POST['ss_siteurl']) && isset($_POST['ss_sitetheme'])) {
                $currentSetting = array();
                $currentSettingResult = $GameMonetizeConnect->query("SELECT * FROM ".SETTING." WHERE id='1' LIMIT 1");
                if ($currentSettingResult) {
                    $currentSetting = $currentSettingResult->fetch_assoc();
                    $currentSettingResult->free();
                }

                $proThemeFeatures = array(
                    'crazygames-pro' => 'crazygames_professional',
                    'y8-pro' => 'menu_design',
                    'kizi-pro' => 'professional_showcase',
                    'poki-pro' => 'professional_showcase'
                );
                $currentTheme = strtolower(trim((string)($currentSetting['site_theme'] ?? '')));
                $targetTheme = strtolower(trim((string)($_POST['ss_sitetheme'] ?? '')));
                // Returning to Classic must never require a PRO entitlement.
                $protectedTheme = $targetTheme;
                if (isset($proThemeFeatures[$protectedTheme])
                    && function_exists('gps_license_validate_pro_mutation')) {
                    $proMutation = gps_license_validate_pro_mutation($proThemeFeatures[$protectedTheme]);
                    if (empty($proMutation['ok'])) {
                        $proMutation = gps_license_validate_pro_mutation('other_fixes');
                    }
                    if (empty($proMutation['ok'])) {
                        $data['status'] = 403;
                        $data['error_message'] = (string)($proMutation['message']
                            ?? 'Renew and reactivate PRO before changing settings for a PRO template.');
                        return;
                    }
                }

                $adm_ss = array();
                $adm_ss['site_name']        = secureEncode($_POST['ss_sitename']);
                $adm_ss['site_url']         = secureEncode($_POST['ss_siteurl']);
                $adm_ss['site_theme']       = secureEncode($_POST['ss_sitetheme']);
                $adm_ss['site_description'] = secureEncode($_POST['ss_sitedescription'] ?? ($currentSetting['site_description'] ?? ''));
                $adm_ss['site_keywords']    = secureEncode($_POST['ss_sitekeywords'] ?? ($currentSetting['site_keywords'] ?? ''));
                $adm_ss['site_ads']         = (isset($_POST['ss_ads'])) ? '1' : '0';
                $adm_ss['xp_play']          = secureEncode($_POST['ss_xp_play'] ?? ($currentSetting['xp_play'] ?? '0'));
                $adm_ss['xp_report']        = secureEncode($_POST['ss_xp_report'] ?? ($currentSetting['xp_report'] ?? '0'));
                $adm_ss['xp_register']      = secureEncode($_POST['ss_xp_register'] ?? ($currentSetting['xp_register'] ?? '0'));
                $adm_ss['featured_game_limit'] = secureEncode($_POST['ss_featured_game_limit'] ?? ($currentSetting['featured_game_limit'] ?? '0'));
                $adm_ss['mp_game_limit']    = secureEncode($_POST['ss_mp_game_limit'] ?? ($currentSetting['mp_game_limit'] ?? '0'));
                $adm_ss['game_image_storage'] = isset($_POST['ss_remote_game_images']) ? 'remote_images' : 'local_images';
                require_once ABSPATH . 'assets/includes/google-analytics.php';
                $ga4Submitted = array_key_exists('ss_ga4_measurement_id', $_POST);
                if ($ga4Submitted) {
                    $submittedValue = $_POST['ss_ga4_measurement_id'];
                    $googleTagId = gm_ga4_measurement_id($submittedValue);
                    if (!is_string($submittedValue) || (trim($submittedValue) !== '' && $googleTagId === '')) {
                        $data['status'] = 400;
                        $data['error_message'] = 'Enter a GA4 Measurement ID starting with G-, or leave it blank.';
                        return;
                    }
                } else {
                    $googleTagId = function_exists('gps_other_fixes_google_tag_id')
                        ? gps_other_fixes_google_tag_id($_POST['ss_google_tag_id'] ?? '')
                        : (string)($currentSetting['google_tag_id'] ?? '');
                    if (function_exists('gps_other_fixes_google_tag_id') && trim((string)($_POST['ss_google_tag_id'] ?? '')) !== '' && $googleTagId === '') {
                        $data['error_message'] = 'Google tag ID must look like G-XXXXXXXXXX, GT-XXXXXXXX or AW-XXXXXXXXX.';
                    }
                }
                $adm_ss['google_tag_id'] = secureEncode($googleTagId);

$tagCardBaseStyle = isset($_POST['tag_card_base_style']) ? secureEncode($_POST['tag_card_base_style']) : ($currentSetting['tag_card_base_style'] ?? 'custom');
$allowedTagCardBaseStyles = array('custom', 'purple', 'green', 'red', 'blue', 'gamemonetize');

if (!in_array($tagCardBaseStyle, $allowedTagCardBaseStyles, true)) {
	$tagCardBaseStyle = 'custom';
}

$adm_ss['tag_card_base_style'] = $tagCardBaseStyle;

$tagCardPresetColors = array(
	'purple'       => '#2A1064',
	'green'        => '#064D25',
	'red'          => '#4A0C1C',
	'blue'         => '#071C4F',
	'gamemonetize' => '#063B6D',
	'custom'       => '#2A1064'
);

$tagCardFadeColor = isset($_POST['tag_card_fade_color']) ? trim((string)$_POST['tag_card_fade_color']) : (string)($currentSetting['tag_card_fade_color'] ?? '');

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $tagCardFadeColor)) {
	$tagCardFadeColor = isset($tagCardPresetColors[$tagCardBaseStyle]) ? $tagCardPresetColors[$tagCardBaseStyle] : '#2A1064';
}

$tagCardFadeColor = strtoupper($tagCardFadeColor);
$adm_ss['tag_card_fade_color'] = secureEncode($tagCardFadeColor);

$customCssSaved = true;
if (isset($_POST['theme_custom_css']) || isset($_POST['tag_card_fade_color']) || isset($_POST['tag_card_base_style'])) {
    $cssTheme = $_POST['theme_custom_css_theme'] ?? ($currentTheme ?: $targetTheme);
    $safe_theme_folder = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$cssTheme);
    $custom_css_path = __DIR__ . '/../../../templates/' . $safe_theme_folder . '/css/custom-theme.css';
    $theme_custom_css = is_file($custom_css_path) ? file_get_contents($custom_css_path) : '';
    if (isset($_POST['theme_custom_css']) && is_string($_POST['theme_custom_css'])) {
        $theme_custom_css = str_ireplace(['<style', '</style', '<script', '</script>'], '', trim(stripslashes($_POST['theme_custom_css'])));
    }
    $customCssSaved = $theme_custom_css !== false && is_dir(dirname($custom_css_path)) && is_writable(dirname($custom_css_path));
    if ($customCssSaved) {
        $hex = ltrim($tagCardFadeColor, '#');
        $tagCardR = hexdec(substr($hex, 0, 2));
        $tagCardG = hexdec(substr($hex, 2, 2));
        $tagCardB = hexdec(substr($hex, 4, 2));

        $tagCardCssVersion = time();

        $tagCardAutoCss = "/* === AUTO TAG CARD COLOR START === */\n";
        $tagCardAutoCss .= "/* generated: {$tagCardCssVersion} */\n";
        $tagCardAutoCss .= ":root {\n";
        $tagCardAutoCss .= "    --tag-card-left-rgb: {$tagCardR}, {$tagCardG}, {$tagCardB};\n";
        $tagCardAutoCss .= "    --tag-card-bg: {$tagCardFadeColor};\n";
        $tagCardAutoCss .= "    --tag-card-default-end: {$tagCardFadeColor};\n";
        $tagCardAutoCss .= "}\n";
        $tagCardAutoCss .= "/* === AUTO TAG CARD COLOR END === */\n";

        $theme_custom_css = preg_replace(
        	'/\/\* === AUTO TAG CARD BASE START === \*\/[\s\S]*?\/\* === AUTO TAG CARD BASE END === \*\//',
        	'',
        	$theme_custom_css
        );

        $theme_custom_css = preg_replace(
        	'/\/\* === AUTO TAG CARD COLOR START === \*\/[\s\S]*?\/\* === AUTO TAG CARD COLOR END === \*\//',
        	'',
        	$theme_custom_css
        );

        $theme_custom_css = trim($theme_custom_css) . "\n\n" . $tagCardAutoCss;
        $customCssSaved = file_put_contents($custom_css_path, $theme_custom_css, LOCK_EX) !== false;
    }
}

                                /* Upload and overwrite current theme logo */
                /* Upload and overwrite selected theme logo */
$logoSaved = true;
$logoError = '';

if (!empty($_FILES['theme_logo_upload']['name'])) {
    $logoMap = array(
        'crazygames-like' => array(
            'dir'  => __DIR__ . '/../../../static/logo/crazygames-like/',
            'file' => 'logo-crazygames.webp',
            'w'    => 240,
            'h'    => 128
        ),
        'kizi' => array(
            'dir'  => __DIR__ . '/../../../static/logo/kizi/',
            'file' => 'logo-kizi.webp',
            'w'    => 164,
            'h'    => 100
        ),
        'poki-like' => array(
            'dir'  => __DIR__ . '/../../../static/logo/poki/',
            'file' => 'logo-poki.webp',
            'w'    => 326,
            'h'    => 140
        ),
        'y8-like' => array(
            'dir'  => __DIR__ . '/../../../static/logo/y8/',
            'file' => 'logo-y8.webp',
            'w'    => 163,
            'h'    => 70
        )
    );

    /*
     * Logo upload uses its own dropdown: theme_logo_target.
     * Site theme dropdown changes the live theme.
     * Logo dropdown chooses which logo file is overwritten.
     * No CSS file is edited here.
     */
    $currentLogoTheme = isset($_POST['theme_logo_target'])
        ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['theme_logo_target'])
        : '';

    if ($currentLogoTheme === '') {
        $logoSaved = false;
        $logoError = 'Logo upload failed: please select a logo theme.';
    } elseif (!isset($logoMap[$currentLogoTheme])) {
        $logoSaved = false;
        $logoError = 'Logo upload failed: theme logo path not configured.';
    } elseif (!isset($_FILES['theme_logo_upload']['tmp_name']) || !is_uploaded_file($_FILES['theme_logo_upload']['tmp_name'])) {
        $logoSaved = false;
        $logoError = 'Logo upload failed: invalid uploaded file.';
    } elseif (!function_exists('imagewebp')) {
        $logoSaved = false;
        $logoError = 'Logo upload failed: PHP GD WebP support missing.';
    } else {
        $tmpLogo = $_FILES['theme_logo_upload']['tmp_name'];
        $logoInfo = @getimagesize($tmpLogo);

        if (!$logoInfo || empty($logoInfo['mime'])) {
            $logoSaved = false;
            $logoError = 'Logo upload failed: invalid image.';
        } else {
            $mime = strtolower($logoInfo['mime']);
            $sourceImage = false;

            if ($mime === 'image/png') {
                $sourceImage = @imagecreatefrompng($tmpLogo);
            } elseif ($mime === 'image/jpeg' || $mime === 'image/jpg') {
                $sourceImage = @imagecreatefromjpeg($tmpLogo);
            } elseif ($mime === 'image/webp') {
                $sourceImage = @imagecreatefromwebp($tmpLogo);
            }

            if (!$sourceImage) {
                $logoSaved = false;
                $logoError = 'Logo upload failed: only PNG, JPG, JPEG, and WebP allowed.';
            } else {
                $targetW = (int) $logoMap[$currentLogoTheme]['w'];
                $targetH = (int) $logoMap[$currentLogoTheme]['h'];

                $srcW = imagesx($sourceImage);
                $srcH = imagesy($sourceImage);

                $scale = min($targetW / $srcW, $targetH / $srcH);
                $newW = (int) round($srcW * $scale);
                $newH = (int) round($srcH * $scale);
                $dstX = (int) round(($targetW - $newW) / 2);
                $dstY = (int) round(($targetH - $newH) / 2);

                $finalLogo = imagecreatetruecolor($targetW, $targetH);
                imagealphablending($finalLogo, false);
                imagesavealpha($finalLogo, true);

                $transparent = imagecolorallocatealpha($finalLogo, 0, 0, 0, 127);
                imagefilledrectangle($finalLogo, 0, 0, $targetW, $targetH, $transparent);

                imagecopyresampled(
                    $finalLogo,
                    $sourceImage,
                    $dstX,
                    $dstY,
                    0,
                    0,
                    $newW,
                    $newH,
                    $srcW,
                    $srcH
                );

                $logoDir = $logoMap[$currentLogoTheme]['dir'];
                $logoPath = $logoDir . $logoMap[$currentLogoTheme]['file'];

                if (!is_dir($logoDir)) {
                    @mkdir($logoDir, 0755, true);
                }

                if (!is_dir($logoDir) || !is_writable($logoDir)) {
                    $logoSaved = false;
                    $logoError = 'Logo upload failed: logo folder is not writable.';
                } else {
                    $logoSaved = imagewebp($finalLogo, $logoPath, 80);

                    if (!$logoSaved) {
                        $logoError = 'Logo upload failed: could not save WebP.';
                    }
                }

                imagedestroy($sourceImage);
                imagedestroy($finalLogo);
            }
        }
    }
}
                if (empty($adm_ss['xp_play']) && $adm_ss['xp_play'] == NULL && is_numeric($adm_ss['xp_play'])) {
                    $adm_ss['xp_play'] = '0';
                } if (empty($adm_ss['xp_report']) && $adm_ss['xp_report'] == NULL && is_numeric($adm_ss['xp_report'])) {
                    $adm_ss['xp_report'] = '0';
                } if (empty($adm_ss['xp_register']) && $adm_ss['xp_register'] == NULL && is_numeric($adm_ss['xp_register'])) {
                    $adm_ss['xp_register'] = '0';
                } if (empty($adm_ss['featured_game_limit']) && $adm_ss['featured_game_limit'] == NULL && is_numeric($adm_ss['featured_game_limit'])) {
                    $adm_ss['featured_game_limit'] = '0';
                } if (empty($adm_ss['mp_game_limit']) && $adm_ss['mp_game_limit'] == NULL && is_numeric($adm_ss['mp_game_limit'])) {
                    $adm_ss['mp_game_limit'] = '0';
                }
                
                $settingColumns = array();
                $settingColumnsResult = $GameMonetizeConnect->query("SHOW COLUMNS FROM ".SETTING);
                if ($settingColumnsResult) {
                    while ($settingColumn = $settingColumnsResult->fetch_assoc()) {
                        $settingColumns[$settingColumn['Field']] = true;
                    }
                    $settingColumnsResult->free();
                }

                $settingValues = array(
                    'site_name' => $adm_ss['site_name'],
                    'site_url' => $adm_ss['site_url'],
                    'site_theme' => $adm_ss['site_theme'],
                    'site_description' => $adm_ss['site_description'],
                    'site_keywords' => $adm_ss['site_keywords'],
                    'language' => (string)($currentSetting['language'] ?? 'english'),
                    'ads_status' => $adm_ss['site_ads'],
                    'xp_play' => $adm_ss['xp_play'],
                    'xp_report' => $adm_ss['xp_report'],
                    'xp_register' => $adm_ss['xp_register'],
                    'featured_game_limit' => $adm_ss['featured_game_limit'],
                    'mp_game_limit' => $adm_ss['mp_game_limit'],
                    'tag_card_base_style' => $adm_ss['tag_card_base_style'],
                    'tag_card_fade_color' => $adm_ss['tag_card_fade_color'],
                    'settings_10' => $adm_ss['game_image_storage']
                );
                foreach (['ss_sitekey' => 'recaptcha_site_key', 'ss_secretkey' => 'recaptcha_secret_key'] as $postField => $column) {
                    if (isset($_POST[$postField]) && is_string($_POST[$postField])) {
                        $settingValues[$column] = secureEncode($_POST[$postField]);
                    }
                }
                if ($ga4Submitted && $googleTagId !== '' && !isset($settingColumns['google_tag_id'])) {
                    try {
                        $created = $GameMonetizeConnect->query("ALTER TABLE " . SETTING . " ADD COLUMN google_tag_id VARCHAR(32) NOT NULL DEFAULT ''");
                        if (!$created && $GameMonetizeConnect->errno !== 1060) {
                            $data['error_message'] = 'The database could not enable Google Analytics storage.';
                            return;
                        }
                    } catch (mysqli_sql_exception $exception) {
                        if ($exception->getCode() !== 1060) {
                            $data['error_message'] = 'The database could not enable Google Analytics storage.';
                            return;
                        }
                    }
                    $settingColumns['google_tag_id'] = true;
                }
                if (($ga4Submitted || function_exists('gps_other_fixes_google_tag_id')) && isset($settingColumns['google_tag_id'])) {
                    $settingValues['google_tag_id'] = $adm_ss['google_tag_id'];
                }
                if (isset($_POST['ss_splashy_social'])) {
                    require_once ABSPATH.'templates/splashy/social.php';
                    $submitted = $_POST['ss_splashy_social'];
                    if (!is_array($submitted)) {
                        $data['error_message'] = 'Invalid Splashy social links.';
                        return;
                    }
                    $links = [];
                    foreach (splashy_social_platforms() as $platform => [$label, $domains]) {
                        $url = splashy_social_url($submitted[$platform] ?? '', $domains);
                        if ($url === null) {
                            $data['error_message'] = 'Enter a valid HTTPS link for '.$label.'.';
                            return;
                        }
                        if ($url !== '') $links[$platform] = $url;
                    }
                    if ($links && !isset($settingColumns['splashy_social_links'])) {
                        try {
                            $created = $GameMonetizeConnect->query("ALTER TABLE ".SETTING." ADD COLUMN splashy_social_links TEXT NULL");
                            if (!$created && $GameMonetizeConnect->errno !== 1060) {
                                $data['error_message'] = 'The database could not enable Splashy social links.';
                                return;
                            }
                        } catch (mysqli_sql_exception $exception) {
                            if ($exception->getCode() !== 1060) {
                                $data['error_message'] = 'The database could not enable Splashy social links.';
                                return;
                            }
                        }
                        $settingColumns['splashy_social_links'] = true;
                    }
                    if (isset($settingColumns['splashy_social_links'])) {
                        $settingValues['splashy_social_links'] = $GameMonetizeConnect->real_escape_string(json_encode($links, JSON_UNESCAPED_SLASHES));
                    }
                }
                $settingAssignments = array();
                foreach ($settingValues as $settingColumnName => $settingValue) {
                    if (isset($settingColumns[$settingColumnName])) {
                        $settingAssignments[] = "`{$settingColumnName}`='{$settingValue}'";
                    }
                }

                $result = false;
                if (!empty($settingAssignments) && empty($data['error_message'])) {
                    try {
                        $result = $GameMonetizeConnect->query(
                            "UPDATE ".SETTING." SET ".implode(', ', $settingAssignments)." WHERE id='1'"
                        );
                    } catch (mysqli_sql_exception $settingException) {
                        $data['error_message'] = 'Database update failed: ' . $settingException->getMessage();
                    }
                }

                $menuDesignSettingsSaved = true;
                $menuDesignSettingsError = '';
                if ($result && function_exists('gps_menu_design_save_footer_links') && isset($_POST['gps_menu_game_url'])) {
                    $menuDesignSaveResult = gps_menu_design_save_footer_links(array(
                        'game_url' => $_POST['gps_menu_game_url'] ?? '',
                        'gallery_url' => $_POST['gps_menu_gallery_url'] ?? '',
                        'youtube_url' => $_POST['gps_menu_youtube_url'] ?? '',
                        'contact_url' => $_POST['gps_menu_contact_url'] ?? '',
                        'footer_description' => $_POST['gps_menu_footer_description'] ?? '',
                        'copyright_name' => $_POST['gps_menu_copyright_name'] ?? ''
                    ));
                    $menuDesignSettingsSaved = !empty($menuDesignSaveResult['ok']);
                    $menuDesignSettingsError = (string)($menuDesignSaveResult['message'] ?? 'Menu Design footer links could not be saved.');
                }

                if ($result
                    && function_exists('gps_other_fixes_clear_public_html_cache')
                    && (string)($currentSetting['site_theme'] ?? '') !== (string)$adm_ss['site_theme']) {
                    gps_other_fixes_clear_public_html_cache($adm_ss['site_theme']);
                }

                if ($result && $customCssSaved && $logoSaved && $menuDesignSettingsSaved) {
                    $data['status'] = 200;
                    $data['success_message'] = $lang['setting_saved'];
                } else {
                    if (!$result && empty($data['error_message'])) {
                        $data['error_message'] = 'Database update failed: ' . $GameMonetizeConnect->error;
                    } elseif (!$customCssSaved) {
                        $data['error_message'] = 'Settings saved, but custom-theme.css could not be written. Check permission: templates/' . $safe_theme_folder . '/css/custom-theme.css';
                    } elseif (!$menuDesignSettingsSaved) {
                        $data['error_message'] = $menuDesignSettingsError;
                    } else {
                        $data['error_message'] = $logoError;
                    }
                }
            } else { $data['error_message'] = $lang['error_message']; }
        } else { $data['error_message'] = $lang['empty_place']; }
