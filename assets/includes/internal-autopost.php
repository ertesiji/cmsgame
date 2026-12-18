<?php
if (!defined('ABSPATH')) {
    exit();
}

const GPS_AUTOPOST_DEFAULT_INTERVAL = 1800;

function gpsInternalAutomationEnsure($db)
{
    if (!($db instanceof mysqli)) return false;
    $sql = "CREATE TABLE IF NOT EXISTS `gm_internal_automation` (
        `id` tinyint unsigned NOT NULL,
        `new_games_enabled` tinyint(1) NOT NULL DEFAULT 1,
        `rewrite_enabled` tinyint(1) NOT NULL DEFAULT 0,
        `interval_seconds` int unsigned NOT NULL DEFAULT " . GPS_AUTOPOST_DEFAULT_INTERVAL . ",
        `target_words` smallint unsigned NOT NULL DEFAULT 140,
        `job_cursor` int unsigned NOT NULL DEFAULT 0,
        `last_trigger` int unsigned NOT NULL DEFAULT 0,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if (!$db->query($sql)) return false;
    return (bool)$db->query("INSERT IGNORE INTO `gm_internal_automation` (`id`, `interval_seconds`) VALUES (1, " . GPS_AUTOPOST_DEFAULT_INTERVAL . ")");
}

function gpsInternalAutomationSettings($db)
{
    if (!gpsInternalAutomationEnsure($db)) return null;
    $result = $db->query("SELECT * FROM `gm_internal_automation` WHERE `id` = 1 LIMIT 1");
    return ($result && $result->num_rows) ? $result->fetch_assoc() : null;
}

function gpsInternalAutomationMemoryBytes()
{
    $value = trim((string)ini_get('memory_limit'));
    if ($value === '' || $value === '-1') return 1024 * 1024 * 1024;
    $unit = strtolower(substr($value, -1));
    $number = (float)$value;
    if ($unit === 'g') return (int)($number * 1024 * 1024 * 1024);
    if ($unit === 'm') return (int)($number * 1024 * 1024);
    if ($unit === 'k') return (int)($number * 1024);
    return max(0, (int)$number);
}

function gpsInternalAutomationBatchSize()
{
    $bytes = gpsInternalAutomationMemoryBytes();
    if ($bytes >= 1024 * 1024 * 1024) return 3;
    if ($bytes >= 512 * 1024 * 1024) return 2;
    return 1;
}

function gpsInternalAutomationRewriteJobs()
{
    return ['autopost_old_games', 'autopost_tags', 'autopost_categories', 'autopost_footer', 'autopost_old_blogs'];
}

function gpsInternalAutomationToken($length = 40)
{
    try {
        return substr(bin2hex(random_bytes((int)ceil($length / 2))), 0, $length);
    } catch (Throwable $error) {
        return substr(hash('sha256', uniqid('', true) . mt_rand()), 0, $length);
    }
}

function gpsInternalAutomationEnsureRewriteLinks($db)
{
    if (!($db instanceof mysqli)) return false;
    foreach (gpsInternalAutomationRewriteJobs() as $jobName) {
        $safeName = $db->real_escape_string($jobName);
        $result = $db->query("SELECT `id`, `url` FROM " . LINKS . " WHERE `name` = '{$safeName}' LIMIT 1");
        if ($result && $result->num_rows) {
            $row = $result->fetch_assoc();
            $token = trim((string)$row['url']);
            if ($token === '') $token = gpsInternalAutomationToken();
            $safeToken = $db->real_escape_string($token);
            if (!$db->query("UPDATE " . LINKS . " SET `url` = '{$safeToken}', `is_active` = 1 WHERE `id` = " . (int)$row['id'] . " LIMIT 1")) return false;
        } else {
            $token = gpsInternalAutomationToken();
            $safeToken = $db->real_escape_string($token);
            if (!$db->query("INSERT INTO " . LINKS . " (`name`, `url`, `is_active`, `is_chatgpt`, `language_list`, `last_id`) VALUES ('{$safeName}', '{$safeToken}', 1, 1, '', 0)")) return false;
        }
    }
    return true;
}

function gpsInternalAutomationWorkerSignature($payload)
{
    global $dbGM;
    $secret = (string)($dbGM['pass'] ?? '');
    return $secret === '' ? '' : hash_hmac('sha256', 'gps-internal-autopost:' . ($dbGM['name'] ?? '') . ':' . $payload, $secret);
}

function gpsInternalAutomationAuthenticateWorker()
{
    $payload = (string)($_SERVER['HTTP_X_GPS_AUTOMATION_JOB'] ?? '');
    $signature = (string)($_SERVER['HTTP_X_GPS_AUTOMATION_SIGNATURE'] ?? '');
    $expected = gpsInternalAutomationWorkerSignature($payload);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $expected === ''
        || !hash_equals($expected, $signature)
        || !preg_match('/\A([0-9]{10}):([A-Za-z0-9]{20,128}):([1-3]):(1[0-4][0-9]|150)\z/', $payload, $job)
        || abs(time() - (int)$job[1]) > 60) {
        http_response_code(403);
        exit('Internal automation request denied.');
    }

    define('GPS_SIGNED_AUTOMATION_WORKER', true);
    ignore_user_abort(true);
    $_GET['p'] = 'public';
    $_GET['internal_run'] = 1;
    $_GET['internal_limit'] = (int)$job[3];
    $_GET['internal_words'] = (int)$job[4];
    $_SERVER['REQUEST_URI'] = '/links/' . $job[2];
}

function gpsInternalAutomationUsesCloud($db)
{
    $query = $db->query("SELECT * FROM " . CHATGPT . " WHERE id = 1 LIMIT 1");
    $settings = $query ? $query->fetch_assoc() : null;
    return ($settings['llm_provider'] ?? '') === 'cmscloud' && trim((string)($settings['openrouter_api_key'] ?? '')) !== '';
}

function gpsInternalAutomationStartGameRewrite($db, int $gameId): bool
{
    try {
        $db->query("CREATE TABLE IF NOT EXISTS gm_internal_game_rewrites (
            game_id INT UNSIGNED NOT NULL PRIMARY KEY,
            state ENUM('pending','saved','failed') NOT NULL,
            started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        return (bool)$db->query("INSERT INTO gm_internal_game_rewrites (game_id, state) VALUES ({$gameId}, 'pending')");
    } catch (Throwable $error) {
        error_log('Could not initialize internal game rewrite status: ' . get_class($error));
        return false;
    }
}

function gpsInternalAutomationPublishResponse($status, $message, $slug = null, ?callable $afterResponse = null, ?int $gameId = null)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    $response = ['status' => $status];
    $response[$status === 200 ? 'success_message' : 'error_message'] = $message;
    if ($slug !== null) $response['game_slug'] = $slug;
    if ($gameId !== null) $response['game_id'] = $gameId;
    if ($afterResponse !== null) {
        $response['rewrite_state'] = 'pending';
        register_shutdown_function(static function () use ($afterResponse) {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            } else {
                while (ob_get_level() > 0 && @ob_end_flush()) {}
                flush();
            }
            try {
                $afterResponse();
            } catch (Throwable $error) {
                error_log('Internal game rewrite failed: ' . get_class($error));
            }
        });
    }
    $body = json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($afterResponse !== null) header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}

function gpsInternalAutomationPublishNow($token, $targetWords, int $batch = 1)
{
    $payload = time() . ':' . $token . ':' . $batch . ':' . $targetWords;
    $signature = gpsInternalAutomationWorkerSignature($payload);
    $url = rtrim(siteUrl(), '/') . '/index.php?gps_internal_worker=1';
    $client = curl_init($url);
    curl_setopt_array($client, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 13,
        CURLOPT_HTTPHEADER => [
            'X-GPS-Automation-Job: ' . $payload,
            'X-GPS-Automation-Signature: ' . $signature,
        ],
    ]);
    $body = curl_exec($client);
    $httpStatus = curl_getinfo($client, CURLINFO_RESPONSE_CODE);
    curl_close($client);
    $result = json_decode((string)$body, true);
    if (in_array($httpStatus, [200, 409, 500, 502], true) && ($result['status'] ?? null) === $httpStatus) {
        return $result;
    }
    return ['status' => 504, 'error_message' => 'Publication could not be confirmed. Check Games before trying again.'];
}

function gpsInternalAutomationDispatch($targets, $targetWords)
{
    foreach ($targets as $job => $token) {
        $batch = $job === 'autopost' ? 1 : gpsInternalAutomationBatchSize();
        gpsInternalAutomationPublishNow($token, $targetWords, $batch);
    }
}

function gpsInternalAutopostSchedule($db, $intervalSeconds = GPS_AUTOPOST_DEFAULT_INTERVAL, $force = false)
{
    if (!($db instanceof mysqli) || PHP_SAPI === 'cli') return false;
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (!$force && (!in_array($method, ['GET', 'HEAD'], true)
        || preg_match('#/(links(?:_|/)|gm-request\.php|localization-cron\.php|ping\.php)#i', $path))) return false;

    $settings = gpsInternalAutomationSettings($db);
    if (!$settings || (!(int)$settings['new_games_enabled'] && !(int)$settings['rewrite_enabled'])) return false;
    $interval = max(60, (int)($settings['interval_seconds'] ?: $intervalSeconds));
    if (!$force && (int)$settings['last_trigger'] > time() - $interval) return false;

    $siteParts = parse_url(siteUrl());
    $siteHost = strtolower(preg_replace('/^www\./', '', (string)($siteParts['host'] ?? 'site')));
    $lock = @fopen(rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'gps-internal-automation-' . hash('sha256', $siteHost) . '.lock', 'c');
    if (!$lock || !@flock($lock, LOCK_EX | LOCK_NB)) { if (is_resource($lock)) fclose($lock); return false; }

    $cursor = (int)$settings['job_cursor'];
    $rewriteEnabled = (int)$settings['rewrite_enabled'] && gpsInternalAutomationUsesCloud($db);
    $jobs = [];
    if ((int)$settings['new_games_enabled']) $jobs[] = 'autopost';
    if ($rewriteEnabled) {
        $rewriteJobs = gpsInternalAutomationRewriteJobs();
        $start = $cursor % count($rewriteJobs);
        $limit = gpsInternalAutomationBatchSize();
        for ($i = 0; $i < $limit; $i++) $jobs[] = $rewriteJobs[($start + $i) % count($rewriteJobs)];
    }
    $jobs = array_values(array_unique($jobs));
    $targets = [];
    $targetWords = min(150, max(100, (int)$settings['target_words']));
    foreach ($jobs as $jobName) {
        $safeName = $db->real_escape_string($jobName);
        $query = $db->query("SELECT `url` FROM " . LINKS . " WHERE `name` = '{$safeName}' AND `is_active` = 1 AND `url` <> '' LIMIT 1");
        if (!$query || !$query->num_rows) continue;
        $row = $query->fetch_assoc();
        $token = (string)$row['url'];
        if (preg_match('/\A[A-Za-z0-9]{20,128}\z/', $token)) $targets[$jobName] = $token;
    }
    if (!$targets) { flock($lock, LOCK_UN); fclose($lock); return false; }
    $db->query("UPDATE `gm_internal_automation` SET `last_trigger` = " . time() . ", `job_cursor` = `job_cursor` + 1 WHERE `id` = 1");
    flock($lock, LOCK_UN); fclose($lock);

    $publishToken = $force ? ($targets['autopost'] ?? null) : null;
    if ($publishToken !== null) unset($targets['autopost']);
    if ($targets) {
        register_shutdown_function(static function () use ($targets, $targetWords) {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            gpsInternalAutomationDispatch($targets, $targetWords);
        });
    }
    return $publishToken === null ? true : gpsInternalAutomationPublishNow($publishToken, $targetWords);
}
