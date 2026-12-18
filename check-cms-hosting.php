<?php
declare(strict_types=1);

/*
 * GamePortalScript CMS hosting compatibility checker.
 * Upload this one file, open it in a browser, run the optional tests, then delete it.
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', '0');

function gps_check_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gps_check_ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '' || $value === '-1') {
        return -1;
    }
    $number = (float) $value;
    $unit = strtolower(substr($value, -1));
    return match ($unit) {
        'g' => (int) ($number * 1024 * 1024 * 1024),
        'm' => (int) ($number * 1024 * 1024),
        'k' => (int) ($number * 1024),
        default => (int) $number,
    };
}

function gps_check_result(string $name, bool $passed, string $detail, bool $required = true): array
{
    return compact('name', 'passed', 'detail', 'required');
}

function gps_check_post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

if (empty($_SESSION['gps_host_check_csrf'])) {
    $_SESSION['gps_host_check_csrf'] = bin2hex(random_bytes(24));
}

$checks = [];
$checks[] = gps_check_result('PHP 8.0 or newer', version_compare(PHP_VERSION, '8.0.0', '>='), 'Installed: ' . PHP_VERSION);

$requiredExtensions = [
    'mysqli' => 'MySQL database connection',
    'curl' => 'license API, updates and remote content',
    'json' => 'CMS data and API responses',
    'mbstring' => 'UTF-8 titles and descriptions',
    'zip' => 'one-click CMS and PRO updates',
    'gd' => 'game images, logos and WebP processing',
    'openssl' => 'secure HTTPS and license verification',
    'SimpleXML' => 'sitemaps and XML imports',
    'fileinfo' => 'secure upload validation',
];
foreach ($requiredExtensions as $extension => $purpose) {
    $loaded = extension_loaded($extension);
    $checks[] = gps_check_result(
        strtoupper($extension) . ' extension',
        $loaded,
        $loaded ? 'Available — ' . $purpose : 'Missing — required for ' . $purpose
    );
}

$rootTest = __DIR__ . '/.gps-write-test-' . bin2hex(random_bytes(5));
$rootWritable = @file_put_contents($rootTest, 'ok', LOCK_EX) !== false;
if ($rootWritable) {
    @unlink($rootTest);
}
$checks[] = gps_check_result(
    'Website root is writable',
    $rootWritable,
    $rootWritable ? 'CMS files and configuration can be created' : 'PHP cannot write in ' . __DIR__
);

$tempDirectory = sys_get_temp_dir();
$checks[] = gps_check_result(
    'Temporary directory is writable',
    is_dir($tempDirectory) && is_writable($tempDirectory),
    $tempDirectory
);

$memoryLimit = (string) ini_get('memory_limit');
$memoryBytes = gps_check_ini_bytes($memoryLimit);
$checks[] = gps_check_result(
    'Memory limit',
    $memoryBytes === -1 || $memoryBytes >= 128 * 1024 * 1024,
    $memoryLimit . ' (128M or more recommended)'
);

$uploadLimit = (string) ini_get('upload_max_filesize');
$uploadBytes = gps_check_ini_bytes($uploadLimit);
$checks[] = gps_check_result(
    'Upload size',
    $uploadBytes === -1 || $uploadBytes >= 32 * 1024 * 1024,
    $uploadLimit . ' (32M or more recommended)'
);

$postLimit = (string) ini_get('post_max_size');
$postBytes = gps_check_ini_bytes($postLimit);
$checks[] = gps_check_result(
    'POST size',
    $postBytes === -1 || $postBytes >= 32 * 1024 * 1024,
    $postLimit . ' (32M or more recommended)'
);

$executionLimit = (int) ini_get('max_execution_time');
$checks[] = gps_check_result(
    'Execution time',
    $executionLimit === 0 || $executionLimit >= 30,
    $executionLimit === 0 ? 'Unlimited' : $executionLimit . ' seconds (30+ recommended)'
);

$https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
$checks[] = gps_check_result(
    'HTTPS enabled',
    $https,
    $https ? 'Secure connection detected' : 'Install an SSL certificate before going live',
    false
);

$networkResult = null;
$databaseResult = null;
$formError = '';
$dbTestAllowed = $https || in_array(
    strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')),
    ['localhost', '127.0.0.1', '[::1]'],
    true
);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals((string) $_SESSION['gps_host_check_csrf'], gps_check_post('csrf'))) {
        $formError = 'The test session expired. Reload this page and try again.';
    } elseif (isset($_POST['test_network'])) {
        if (!function_exists('curl_init')) {
            $networkResult = ['passed' => false, 'detail' => 'The CURL extension is missing.'];
        } else {
            $curl = curl_init('https://api.gameportalscript.com/cms-news.php');
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'GamePortalScript-Hosting-Check/1.0',
            ]);
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $curlError = curl_errno($curl);
            curl_close($curl);
            $networkPassed = $curlError === 0 && $status >= 200 && $status < 500 && is_string($body);
            $networkResult = [
                'passed' => $networkPassed,
                'detail' => $networkPassed
                    ? 'Secure outbound connection works (HTTP ' . $status . ').'
                    : 'The server could not reach the GamePortalScript API securely.',
            ];
        }
    } elseif (isset($_POST['test_database']) && !$dbTestAllowed) {
        $formError = 'For security, database credentials can be tested only when this page uses HTTPS.';
    } elseif (isset($_POST['test_database'])) {
        $host = gps_check_post('db_host', 'localhost');
        $port = (int) gps_check_post('db_port', '3306');
        $name = gps_check_post('db_name');
        $user = gps_check_post('db_user');
        $password = (string) ($_POST['db_password'] ?? '');

        if ($host === '' || $name === '' || $user === '' || $port < 1 || $port > 65535) {
            $formError = 'Enter valid MySQL host, port, database name and username.';
        } elseif (!extension_loaded('mysqli')) {
            $databaseResult = ['passed' => false, 'detail' => 'The MySQLi extension is missing.'];
        } else {
            mysqli_report(MYSQLI_REPORT_OFF);
            $db = @new mysqli($host, $user, $password, $name, $port);
            if ($db->connect_errno) {
                $databaseResult = [
                    'passed' => false,
                    'detail' => 'MySQL connection failed. Check the credentials and database permissions.',
                ];
            } else {
                $db->set_charset('utf8mb4');
                $testTable = 'gps_host_check_' . bin2hex(random_bytes(5));
                $createOk = $db->query("CREATE TABLE `{$testTable}` (`id` INT NOT NULL) ENGINE=InnoDB");
                $dropOk = false;
                if ($createOk) {
                    $dropOk = (bool) $db->query("DROP TABLE `{$testTable}`");
                }
                $versionResult = $db->query('SELECT VERSION() AS version');
                $versionRow = $versionResult ? $versionResult->fetch_assoc() : null;
                $version = is_array($versionRow) ? (string) ($versionRow['version'] ?? 'unknown') : 'unknown';
                $db->close();
                $databaseResult = [
                    'passed' => (bool) $createOk && $dropOk,
                    'detail' => $createOk && $dropOk
                        ? 'MySQL connection and table permissions work. Server: ' . $version
                        : 'Connected, but this user cannot create and remove CMS tables.',
                ];
            }
        }
    }
}

$requiredChecks = array_filter($checks, static fn(array $check): bool => $check['required']);
$failedRequired = count(array_filter($requiredChecks, static fn(array $check): bool => !$check['passed']));
$baseCompatible = $failedRequired === 0;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>GamePortalScript CMS Hosting Check</title>
    <style>
        :root{color-scheme:dark;--bg:#09101e;--card:#131d31;--line:#293754;--text:#f2f6ff;--muted:#9eacc9;--ok:#40d883;--bad:#ff6576;--warn:#ffcc4d;--blue:#15c4e8}
        *{box-sizing:border-box}body{margin:0;background:radial-gradient(circle at top right,#18294e,var(--bg) 52%);color:var(--text);font:16px/1.5 system-ui,-apple-system,Segoe UI,sans-serif}
        main{width:min(980px,calc(100% - 28px));margin:38px auto 75px}.brand{font-weight:900;color:var(--blue);letter-spacing:.05em}h1{font-size:clamp(30px,5vw,48px);margin:.15em 0}.muted{color:var(--muted)}
        .summary,.card{background:rgba(19,29,49,.96);border:1px solid var(--line);border-radius:18px;padding:23px;margin:18px 0}.summary{border-left:6px solid var(--ok)}.summary.bad{border-left-color:var(--bad)}
        .checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px}.check{background:#0c1528;border:1px solid #202e4b;border-radius:12px;padding:13px}.check-head{display:flex;justify-content:space-between;gap:12px;font-weight:750}.ok{color:var(--ok)}.bad-text{color:var(--bad)}.warn{color:var(--warn)}.detail{font-size:14px;color:var(--muted);margin-top:5px}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}label{display:block;font-weight:700;margin:8px 0 5px}input{width:100%;padding:12px;border:1px solid #344667;border-radius:9px;background:#0b1426;color:#fff;font:inherit}
        button{border:0;border-radius:10px;padding:12px 17px;background:linear-gradient(90deg,#00b9d8,#6068ff);color:#fff;font:800 15px inherit;cursor:pointer}.secondary{background:#243453}.result{padding:12px 14px;border-radius:10px;margin:12px 0;background:#0c1528;border-left:4px solid var(--ok)}.result.bad{border-left-color:var(--bad)}
        code{background:#080e1a;padding:2px 6px;border-radius:5px}.delete{border:1px solid #6a3d48;background:#291721;color:#ffc0c8}.small{font-size:14px}@media(max-width:650px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<main>
    <div class="brand">GAMEPORTALSCRIPT</div>
    <h1>CMS hosting compatibility</h1>
    <p class="muted">This file checks only your hosting. It does not install the CMS and does not send database credentials anywhere.</p>

    <section class="summary <?= $baseCompatible ? '' : 'bad' ?>">
        <h2><?= $baseCompatible ? '✓ Basic hosting requirements passed' : '✕ Hosting needs changes' ?></h2>
        <p><?= $baseCompatible
            ? 'Run the optional database and outbound HTTPS tests before installing the Free CMS.'
            : $failedRequired . ' required check(s) failed. Ask your hosting provider to enable or increase them.' ?></p>
    </section>

    <section class="card">
        <h2>Server checks</h2>
        <div class="checks">
            <?php foreach ($checks as $check): ?>
                <div class="check">
                    <div class="check-head">
                        <span><?= gps_check_h((string) $check['name']) ?></span>
                        <span class="<?= $check['passed'] ? 'ok' : ($check['required'] ? 'bad-text' : 'warn') ?>">
                            <?= $check['passed'] ? 'PASS' : ($check['required'] ? 'FAIL' : 'RECOMMENDED') ?>
                        </span>
                    </div>
                    <div class="detail"><?= gps_check_h((string) $check['detail']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($formError !== ''): ?><div class="result bad"><?= gps_check_h($formError) ?></div><?php endif; ?>

    <section class="card">
        <h2>Outbound HTTPS test</h2>
        <p class="muted">Checks whether this hosting can securely contact the license, news and update service. It makes one request only.</p>
        <?php if (is_array($networkResult)): ?>
            <div class="result <?= $networkResult['passed'] ? '' : 'bad' ?>"><?= gps_check_h((string) $networkResult['detail']) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= gps_check_h((string) $_SESSION['gps_host_check_csrf']) ?>">
            <button type="submit" name="test_network" value="1">Test secure connection</button>
        </form>
    </section>

    <section class="card">
        <h2>Optional MySQL test</h2>
        <p class="muted">Credentials stay on this server and are never stored. The test creates and immediately removes one empty test table.</p>
        <?php if (!$dbTestAllowed): ?><div class="result bad">Enable HTTPS before entering database credentials.</div><?php endif; ?>
        <?php if (is_array($databaseResult)): ?>
            <div class="result <?= $databaseResult['passed'] ? '' : 'bad' ?>"><?= gps_check_h((string) $databaseResult['detail']) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= gps_check_h((string) $_SESSION['gps_host_check_csrf']) ?>">
            <div class="grid">
                <div><label>MySQL host</label><input name="db_host" required value="<?= gps_check_h(gps_check_post('db_host', 'localhost')) ?>"></div>
                <div><label>MySQL port</label><input name="db_port" required inputmode="numeric" value="<?= gps_check_h(gps_check_post('db_port', '3306')) ?>"></div>
                <div><label>Database name</label><input name="db_name" required value="<?= gps_check_h(gps_check_post('db_name')) ?>"></div>
                <div><label>Database username</label><input name="db_user" required value="<?= gps_check_h(gps_check_post('db_user')) ?>"></div>
                <div style="grid-column:1/-1"><label>Database password</label><input name="db_password" type="password" value=""></div>
            </div>
            <p><button type="submit" name="test_database" value="1" <?= $dbTestAllowed ? '' : 'disabled' ?>>Test MySQL compatibility</button></p>
        </form>
    </section>

    <section class="card delete">
        <strong>Important:</strong> delete <code>check-cms-hosting.php</code> after testing. Do not leave diagnostic files publicly accessible.
    </section>
</main>
</body>
</html>
