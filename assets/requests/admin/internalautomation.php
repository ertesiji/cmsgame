<?php
if (!defined('R_PILOT')) exit();

require_once ABSPATH . 'assets/includes/internal-autopost.php';
header('Content-Type: application/json; charset=utf-8');
$action = trim((string)($_POST['action'] ?? 'status'));

if (!gpsInternalAutomationEnsure($GameMonetizeConnect)) {
    $data = ['status' => 500, 'error_message' => 'Could not prepare internal automation storage.'];
    return;
}

if ($action === 'rewrite_status') {
    $gameId = (int)($_POST['game_id'] ?? 0);
    $state = 'unknown';
    if ($gameId > 0) {
        try {
            $result = $GameMonetizeConnect->query("SELECT state, TIMESTAMPDIFF(SECOND, started_at, CURRENT_TIMESTAMP) AS age
                FROM gm_internal_game_rewrites WHERE game_id = {$gameId}");
            $row = $result ? $result->fetch_assoc() : null;
            if ($row) {
                $state = $row['state'] === 'pending' && (int)$row['age'] >= 75 ? 'unknown' : $row['state'];
            }
        } catch (mysqli_sql_exception $error) {
            error_log('Could not read internal game rewrite status: ' . $error->getCode());
        }
    }
    $data = ['status' => 200, 'rewrite_state' => $state];
    return;
}

if ($action === 'update') {
    $newGames = !empty($_POST['new_games_enabled']) ? 1 : 0;
    $rewrite = !empty($_POST['rewrite_enabled']) ? 1 : 0;
    $interval = isset($_POST['interval_seconds']) ? (string)min(3600, max(60, (int)$_POST['interval_seconds'])) : 'NULL';
    $words = min(150, max(100, (int)($_POST['target_words'] ?? 140)));
    if ($rewrite && !gpsInternalAutomationEnsureRewriteLinks($GameMonetizeConnect)) {
        $data = ['status' => 500, 'error_message' => 'Could not prepare the internal rewrite jobs.'];
        return;
    }
    $ok = $GameMonetizeConnect->query("UPDATE `gm_internal_automation` SET `new_games_enabled`={$newGames}, `rewrite_enabled`={$rewrite}, `interval_seconds`=COALESCE({$interval}, `interval_seconds`), `target_words`={$words} WHERE `id`=1");
    if ($newGames) $GameMonetizeConnect->query("UPDATE " . LINKS . " SET `is_active`=1 WHERE `name`='autopost' LIMIT 1");
    $data = $ok ? ['status' => 200, 'success_message' => 'Internal automation settings saved.'] : ['status' => 500, 'error_message' => 'Could not save internal automation settings.'];
} elseif ($action === 'run_now') {
    $settings = gpsInternalAutomationSettings($GameMonetizeConnect);
    if ($settings && (int)$settings['rewrite_enabled']) gpsInternalAutomationEnsureRewriteLinks($GameMonetizeConnect);
    $started = gpsInternalAutopostSchedule($GameMonetizeConnect, GPS_AUTOPOST_DEFAULT_INTERVAL, true);
    $data = match (true) {
        is_array($started) => $started,
        $started => ['status' => 200, 'success_message' => 'The AI rewrite round was queued.'],
        default => ['status' => 409, 'error_message' => 'Automation could not start. Check your saved settings or try again in a few seconds.'],
    };
}

$settings = gpsInternalAutomationSettings($GameMonetizeConnect);
$memoryBytes = gpsInternalAutomationMemoryBytes();
$data['settings'] = [
    'new_games_enabled' => (int)($settings['new_games_enabled'] ?? 1),
    'rewrite_enabled' => (int)($settings['rewrite_enabled'] ?? 0),
    'interval_seconds' => (int)($settings['interval_seconds'] ?? GPS_AUTOPOST_DEFAULT_INTERVAL),
    'target_words' => (int)($settings['target_words'] ?? 140),
    'last_trigger' => (int)($settings['last_trigger'] ?? 0),
    'memory_limit_mb' => $memoryBytes > 0 ? round($memoryBytes / 1048576) : 0,
    'batch_size' => gpsInternalAutomationBatchSize(),
];
