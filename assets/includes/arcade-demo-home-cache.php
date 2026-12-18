<?php

// This cache is used only by the anonymous Arcade demo homepage.
function gpsArcadeDemoHomeCachePath(): ?string
{
    if (($_SERVER['HTTP_HOST'] ?? '') !== 'demo.arcadegames.com.es'
        || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
        || ($_SERVER['REQUEST_URI'] ?? '') !== '/'
        || empty($_SERVER['HTTPS'])
        || $_SERVER['HTTPS'] === 'off'
        || !empty($_SERVER['HTTP_COOKIE'])
        || !empty($_SERVER['HTTP_AUTHORIZATION'])
        || isset($_SERVER['PHP_AUTH_USER'])
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        return null;
    }

    $userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $mobile = preg_match('/tablet|ipad|playbook|mobile|android|touch|webos|hpwos/i', $userAgent);
    $directory = rtrim(sys_get_temp_dir(), '/\\') . '/gps-arcade-home-' . hash('sha256', dirname(__DIR__, 2));
    return $directory . ($mobile ? '/mobile.json' : '/desktop.json');
}

function gpsArcadeDemoSendCachedHome(string $path): bool
{
    // Regenerate on traffic every 20 seconds so the homepage stays current
    // and the normal request continues to give the internal scheduler a turn.
    $modified = @filemtime($path);
    if ($modified === false || $modified < time() - 20) {
        return false;
    }

    $contents = @file_get_contents($path);
    $entry = $contents === false ? null : json_decode($contents, true);
    if (!is_string($entry['html'] ?? null) || !is_array($entry['preloads'] ?? null)) {
        return false;
    }

    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: private, no-store');
    header('X-Arcade-Home-Cache: HIT');
    foreach ($entry['preloads'] as $preload) {
        header($preload, false);
    }
    echo $entry['html'];
    return true;
}

function gpsArcadeDemoStoreHome(string $path, string $html): void
{
    if (http_response_code() !== 200 || array_diff(array_keys($_SESSION ?? []), ['addons', 'load_addons', 'language']) !== []
        || !str_starts_with(ltrim($html), '<!DOCTYPE html>')) {
        return;
    }

    $preloads = [];
    foreach (headers_list() as $header) {
        if (stripos($header, 'Location:') === 0
            || (stripos($header, 'Set-Cookie:') === 0
                && stripos($header, 'Set-Cookie: PHPSESSID=') !== 0)) {
            return;
        }
        if (preg_match('~^Link: <https://img\.gamemonetize\.com/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)>; rel=preload; as=image; fetchpriority=high$~i', $header)) {
            $preloads[] = $header;
        }
    }

    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
        return;
    }
    $contents = json_encode(['html' => $html, 'preloads' => $preloads]);
    if ($contents === false) {
        return;
    }
    $temporary = @tempnam($directory, 'entry-');
    if ($temporary === false) {
        return;
    }
    if (@file_put_contents($temporary, $contents) !== strlen($contents) || !@rename($temporary, $path)) {
        @unlink($temporary);
        return;
    }
    header('X-Arcade-Home-Cache: MISS');
}
