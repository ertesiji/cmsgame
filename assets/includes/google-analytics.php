<?php
function gm_ga4_measurement_id($value): string
{
    $id = is_string($value) ? strtoupper(trim($value)) : '';
    return preg_match('/\AG-[A-Z0-9]{1,29}\z/', $id) ? $id : '';
}

function gm_ga4_public_markup($value, string $route): string
{
    $id = gm_ga4_measurement_id($value);
    if ($id === '' || in_array($route, ['admin', 'public', 'login', 'securelogin', 'logout', 'register', 'signup', 'profile', 'setting'], true)) {
        return '';
    }
    return '<script async src="https://www.googletagmanager.com/gtag/js?id='.rawurlencode($id).'"></script>'
        . '<script>window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){window.dataLayer.push(arguments);};'
        . 'gtag("js",new Date());gtag("config",'.json_encode($id).');</script>';
}
