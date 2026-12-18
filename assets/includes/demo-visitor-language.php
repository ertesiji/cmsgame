<?php
function demo_visitor_language(): string
{
    global $config;
    if (!in_array($_GET['p'] ?? 'home', ['admin','login','setting','register','signup'], true)) {
        $base = htmlspecialchars(rtrim(siteUrl(), '/').'/static/demo-experience', ENT_QUOTES, 'UTF-8');
        $languages = ['en'=>['English','gb'],'nl'=>['Nederlands','nl'],'de'=>['Deutsch','de'],'fr'=>['Français','fr'],'es'=>['Español','es'],'pt'=>['Português','pt'],'hi'=>['Hindi (India)','in'],'ur'=>['Urdu (Pakistan)','pk'],'tr'=>['Türkçe','tr'],'id'=>['Bahasa Indonesia','id']];
        $flag = static fn($country) => '<img class="clover-language-flag" src="'.$base.'/flags/'.$country.'.png" alt="" width="21" height="21">';
        $html = '<details class="clover-language clover-language-legacy notranslate" translate="no" hidden><summary aria-label="Language: English">'.$flag('gb').'<span class="clover-language-label">English</span></summary><nav aria-label="Languages">';
        foreach ($languages as $code => [$name,$country]) {
            $html .= '<button type="button" data-clover-lang="'.$code.'" lang="'.$code.'">'.$flag($country).'<span>'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'</span></button>';
        }
        $site = htmlspecialchars(rtrim(siteUrl(), '/'), ENT_QUOTES, 'UTF-8');
        if (is_admin()) {
            $account = '<a class="demo-account-link" href="'.$site.'/admin">Admin</a>';
        } elseif (is_logged()) {
            $logout = $site.'/index.php?p=logout&amp;token='.rawurlencode(\GameMonetize\CSRF::set(3, 3600));
            $account = '<a class="demo-account-link" href="'.$logout.'">Sign out</a>';
        } else {
            $account = '<a class="demo-account-link" href="'.$site.'/login">Sign in</a>';
        }
        $dock = ($config['site_theme'] ?? '') === 'poki-like' ? ' demo-menu-poki-dock' : '';
        return '<div class="demo-menu-controls notranslate'.$dock.'" translate="no" hidden>'.$account.$html.'<small>Google Translate</small></nav></details></div><div id="clover-google-translate" aria-hidden="true"></div><div id="demo-language-status" class="demo-language-status" role="status" hidden></div><link rel="stylesheet" href="'.$base.'/language.css?v=20261120dock"><script defer src="'.$base.'/language.js?v=20261120dock"></script>';
    }
    return '';
}
