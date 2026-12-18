<?php
declare(strict_types=1);

/*
 * GamePortalScript Free CMS installer
 *
 * Upload this file together with free-cms.zip and database.sql to an empty
 * document root, then open /install.php in a browser.
 */

session_start();
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(300);

const GPS_PACKAGE_FILE = 'free-cms.zip';
const GPS_DATABASE_FILE = 'database.sql';
const GPS_INSTALL_LOCK = '.gameportalscript-installed';
const GPS_CONFIG_FILE = 'assets/includes/config.php';
const GPS_MIN_PHP = '8.0.0';

$root = __DIR__;
$errors = [];
$notes = [];
$success = false;
$installedUrl = '';
$autopostCron = null;

function gps_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function gps_post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function gps_normalize_url(string $url): string
{
    $url = trim($url);
    if ($url !== '' && !preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }
    return rtrim($url, '/');
}

function gps_detect_site_url(): string
{
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    if ($host === '' || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i', $host)) {
        return '';
    }

    $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https';

    return ($isHttps ? 'https://' : 'http://') . $host;
}

function gps_website_title_from_url(string $url): string
{
    $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST) ?: ''));
    if ($host === '') {
        return 'My Arcade Games';
    }
    $title = str_replace('-', ' ', $host);
    $title = preg_replace('/\.(?:com|net|org|io|co|info|biz|me|tv|ca|es|de|fr|it)$/', '', $title);
    $title = str_replace(['-', '_'], ' ', $title);
    $title = ucwords(trim((string) preg_replace('/\s+/', ' ', $title)));
    return $title === '' ? 'My Arcade Games' : $title;
}

function gps_admin_username_from_url(string $url): string
{
    return 'gamemonetize';
}

function gps_legacy_login_value(mysqli $db, string $value): string
{
    $value = trim($value);
    $value = $db->real_escape_string($value);
    $value = htmlspecialchars($value, ENT_QUOTES);
    $value = str_replace(['\\r\\n', '\\r', '\\n\\n', '\\n'], '<br>', $value);
    $value = stripslashes($value);
    return str_replace('&amp;#', '&#', $value);
}

function gps_url_status(string $url): int
{
    $context = stream_context_create([
        'http' => [
            'method' => 'HEAD',
            'timeout' => 8,
            'follow_location' => 0,
            'ignore_errors' => true,
        ],
        'https' => [
            'method' => 'HEAD',
            'timeout' => 8,
            'follow_location' => 0,
            'ignore_errors' => true,
        ],
    ]);

    $headers = @get_headers($url, true, $context);
    if ($headers === false) {
        return 0;
    }

    $statusLine = $headers[0];
    if (is_array($statusLine)) {
        $statusLine = end($statusLine);
    }
    if (!is_string($statusLine) || !preg_match('/\s(\d{3})\s/', $statusLine, $matches)) {
        return 0;
    }

    return (int) $matches[1];
}

function gps_write_autopost_rule(string $filePath, string $newRandomString): void
{
    $replacement = 'RewriteRule ^links/' . $newRandomString . '$ index.php?p=public';

    if (!file_exists($filePath)) {
        if (file_put_contents($filePath, $replacement . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Could not create the .htaccess file for autopost.');
        }
        return;
    }

    $htaccessContent = file_get_contents($filePath);
    if ($htaccessContent === false) {
        throw new RuntimeException('Could not read the .htaccess file for autopost.');
    }

    if (preg_match('/RewriteRule \^links\/[A-Za-z0-9]+\$ index\.php\?p=public/', $htaccessContent)) {
        $updatedContent = preg_replace('/RewriteRule \^links\/[A-Za-z0-9]+\$ index\.php\?p=public/', $replacement, $htaccessContent);
    } else {
        $updatedContent = $htaccessContent . PHP_EOL . $replacement;
    }

    if (file_put_contents($filePath, $updatedContent, LOCK_EX) === false) {
        throw new RuntimeException('Could not update the .htaccess file for autopost.');
    }
}

function gps_enable_autopost_cron(mysqli $db, string $siteUrl, string $documentRoot): array
{
    $linksTable = 'gm_links';
    $tableExists = $db->query("SHOW TABLES LIKE '{$linksTable}'");
    if (!$tableExists || $tableExists->num_rows !== 1) {
        throw new RuntimeException('Autopost table not found.');
    }

    $failureColumn = $db->query("SHOW COLUMNS FROM `{$linksTable}` LIKE 'autopost_fail_count'");
    if (!$failureColumn || $failureColumn->num_rows !== 1) {
        if (!$db->query("ALTER TABLE `{$linksTable}` ADD COLUMN `autopost_fail_count` int(11) NOT NULL DEFAULT 0 AFTER `last_id`")) {
            throw new RuntimeException('Could not prepare the autopost failure counter.');
        }
    }

    $linksResult = $db->query("SELECT * FROM `{$linksTable}` WHERE name = 'autopost' LIMIT 1");
    if (!$linksResult) {
        throw new RuntimeException('Could not read the autopost link.');
    }
    if ($linksResult->num_rows < 1) {
        if (!$db->query("INSERT INTO `{$linksTable}`
            (name, url, is_active, is_chatgpt, language_list, rewrite_method, google_translate_language, last_id, autopost_fail_count)
            VALUES ('autopost', '', 0, 0, 'de,es,fr,it', 'chatgpt', 'es', NULL, 0)")) {
            throw new RuntimeException('Could not create the autopost link.');
        }
        $linksId = (int) $db->insert_id;
    } else {
        $linksData = $linksResult->fetch_assoc();
        $linksId = (int) $linksData['id'];
    }

    $attempts = 2;
    $lastError = '';

    while ($attempts-- > 0) {
        $newRandomString = bin2hex(random_bytes(20));
        $escapedString = $db->real_escape_string($newRandomString);

        if (!$db->query("UPDATE `{$linksTable}` SET is_active = 1, autopost_fail_count = 0, url = '{$escapedString}' WHERE id = {$linksId} LIMIT 1")) {
            throw new RuntimeException('Could not activate autopost link.');
        }

        gps_write_autopost_rule($documentRoot . '/.htaccess', $newRandomString);

        $autopostUrl = rtrim($siteUrl, '/') . '/links/' . $newRandomString;
        if (gps_url_status($autopostUrl) === 200) {
            return [
                'autopost_url' => $autopostUrl,
                'cron_url' => 'https://www.freecronjob.com.es/schedule-url.php?url=' . urlencode($autopostUrl),
            ];
        }

        $lastError = 'Autopost URL did not return HTTP 200. Regenerating a new link.';
    }

    throw new RuntimeException($lastError !== '' ? $lastError : 'Autopost URL could not be verified.');
}

function gps_register_freecronjob(string $autopostUrl): void
{
    $endpoint = 'https://www.freecronjob.com.es/api/cms-autopost-register.php';
    $payload = http_build_query(['url' => $autopostUrl], '', '&', PHP_QUERY_RFC3986);
    $body = false;
    $status = 0;

    if (function_exists('curl_init')) {
        $curl = curl_init($endpoint);
        if ($curl !== false) {
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 35,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_USERAGENT => 'GamePortalScript-Free-CMS-Installer/1.0',
            ]);
            $body = curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);
        }
    } elseif ((bool)ini_get('allow_url_fopen')) {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n"
                    . "User-Agent: GamePortalScript-Free-CMS-Installer/1.0\r\n",
                'content' => $payload,
                'timeout' => 35,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($endpoint, false, $context);
        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~i', $header, $match)) {
                $status = (int)$match[1];
            }
        }
    }

    $response = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($response) || ($response['status'] ?? '') !== 'ok') {
        throw new RuntimeException('FreeCronJob could not register the hourly autopost task.');
    }
}

function gps_remove_tree(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $path = $item->getPathname();
        if ($item->isDir() && !$item->isLink()) {
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($directory);
}

function gps_safe_zip_name(string $name): bool
{
    if ($name === '' || str_contains($name, "\0")) {
        return false;
    }
    $normalized = str_replace('\\', '/', $name);
    if (
        str_starts_with($normalized, '/')
        || preg_match('~^[A-Za-z]:/~', $normalized)
        || in_array('..', explode('/', $normalized), true)
    ) {
        return false;
    }
    return true;
}

function gps_extract_package(string $zipPath, string $staging): string
{
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException('The CMS ZIP cannot be opened.');
    }

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (!gps_safe_zip_name($name)) {
            $zip->close();
            throw new RuntimeException('The CMS ZIP contains an unsafe path.');
        }
        $opsys = 0;
        $attributes = 0;
        if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
            $mode = ($attributes >> 16) & 0170000;
            if ($mode === 0120000) {
                $zip->close();
                throw new RuntimeException('Symbolic links are not allowed in the CMS ZIP.');
            }
        }
    }

    if (!mkdir($staging, 0700, true) || !$zip->extractTo($staging)) {
        $zip->close();
        throw new RuntimeException('The CMS ZIP could not be extracted.');
    }
    $zip->close();

    $entries = array_values(array_filter(
        scandir($staging) ?: [],
        static fn(string $entry): bool => $entry !== '.' && $entry !== '..'
    ));
    if (count($entries) === 1 && is_dir($staging . DIRECTORY_SEPARATOR . $entries[0])) {
        return $staging . DIRECTORY_SEPARATOR . $entries[0];
    }
    return $staging;
}

function gps_copy_package(string $source, string $destination): void
{
    $protected = [
        strtolower(GPS_PACKAGE_FILE),
        strtolower(GPS_DATABASE_FILE),
        strtolower(basename(__FILE__)),
        strtolower(str_replace('\\', '/', GPS_CONFIG_FILE)),
        strtolower(GPS_INSTALL_LOCK),
    ];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $item) {
        $relative = str_replace('\\', '/', $iterator->getSubPathName());
        if (in_array(strtolower($relative), $protected, true)) {
            continue;
        }
        $target = $destination . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if ($item->isLink()) {
            throw new RuntimeException('The CMS package contains a symbolic link.');
        }
        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0755, true)) {
                throw new RuntimeException('Could not create CMS directory: ' . $relative);
            }
            continue;
        }
        $parent = dirname($target);
        if (!is_dir($parent) && !mkdir($parent, 0755, true)) {
            throw new RuntimeException('Could not create a CMS directory.');
        }
        if (!copy($item->getPathname(), $target)) {
            throw new RuntimeException('Could not install CMS file: ' . $relative);
        }
    }
}

function gps_sql_statements(string $sqlPath): Generator
{
    $stream = fopen($sqlPath, 'rb');
    if ($stream === false) {
        throw new RuntimeException('database.sql is unreadable.');
    }
    $buffer = '';
    $quote = '';
    $blockComment = false;
    $firstLine = true;
    try {
        while (($line = fgets($stream)) !== false) {
            if ($firstLine) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
                $firstLine = false;
            }
            for ($i = 0, $length = strlen($line); $i < $length; $i++) {
                $char = $line[$i];
                $next = $line[$i + 1] ?? '';
                $buffer .= $char;
                if ($blockComment) {
                    if ($char === '*' && $next === '/') {
                        $buffer .= $line[++$i];
                        $blockComment = false;
                    }
                } elseif ($quote !== '') {
                    if ($char === '\\' && $next !== '') {
                        $buffer .= $line[++$i];
                    } elseif ($char === $quote) {
                        if ($next === $quote) {
                            $buffer .= $line[++$i];
                        } else {
                            $quote = '';
                        }
                    }
                } elseif ($char === "'" || $char === '"' || $char === '`') {
                    $quote = $char;
                } elseif ($char === '/' && $next === '*') {
                    $buffer .= $line[++$i];
                    $blockComment = true;
                } elseif ($char === '#' || ($char === '-' && $next === '-' && ctype_space($line[$i + 2] ?? "\n"))) {
                    $buffer .= substr($line, $i + 1);
                    break;
                } elseif ($char === ';') {
                    yield $buffer;
                    $buffer = '';
                }
            }
        }
        if (!feof($stream) || $quote !== '' || $blockComment) {
            throw new RuntimeException('database.sql is incomplete or unreadable.');
        }
        if (trim($buffer) !== '') {
            yield $buffer;
        }
    } finally {
        fclose($stream);
    }
}

function gps_sql_executable_text(string $sql): string
{
    // Preserve executable MySQL version comments while removing leading comments.
    $sql = preg_replace('~/\*![0-9]*\s*(.*?)\*/~s', '$1', $sql) ?? $sql;
    do {
        $previous = $sql;
        $sql = preg_replace('~^\s*(?:/\*.*?\*/|--[^\r\n]*(?:\r?\n|$)|\#[^\r\n]*(?:\r?\n|$))~s', '', $sql) ?? $sql;
    } while ($sql !== $previous);
    return trim($sql, " \t\r\n;");
}

function gps_import_sql(mysqli $db, string $sqlPath): void
{
    $packet = $db->query('SELECT @@max_allowed_packet AS bytes');
    $maxBytes = $packet ? (int) $packet->fetch_assoc()['bytes'] : 1048576;
    if ($packet) {
        $packet->free();
    }
    $count = 0;
    // Validate the complete export before executing anything. Never change databases.
    foreach (gps_sql_statements($sqlPath) as $sql) {
        $check = gps_sql_executable_text($sql);
        if ($check === '') {
            continue;
        }
        if (preg_match('/^(?:(?:CREATE|DROP|ALTER)\s+(?:DATABASE|SCHEMA)\b|USE\b|DELIMITER\b)/i', $check)) {
            throw new RuntimeException('database.sql must contain only tables and data, not database changes or DELIMITER directives.');
        }
        if (strlen($sql) + 1024 >= $maxBytes) {
            throw new RuntimeException('One SQL statement exceeds the hosting packet limit. Export data as smaller INSERT statements.');
        }
        $count++;
    }
    if ($count === 0) {
        throw new RuntimeException('database.sql is empty.');
    }
    $number = 0;
    foreach (gps_sql_statements($sqlPath) as $sql) {
        if (gps_sql_executable_text($sql) === '') {
            continue;
        }
        $number++;
        $result = $db->query($sql);
        if ($result === false) {
            throw new RuntimeException('Database import failed at statement ' . $number . ': ' . $db->error);
        }
        if ($result instanceof mysqli_result) {
            $result->free();
        }
    }
}

function gps_seed_database(
    mysqli $db,
    string $siteUrl,
    string $siteTitle,
    string $adminDisplayName,
    string $adminUser,
    string $adminEmail,
    string $passwordHash
): void {
    $requiredTables = ['gm_account', 'gm_users', 'gm_setting', 'gm_ads', 'gm_theme'];
    foreach ($requiredTables as $table) {
        $escaped = $db->real_escape_string($table);
        $result = $db->query("SHOW TABLES LIKE '{$escaped}'");
        if (!$result || $result->num_rows !== 1) {
            throw new RuntimeException("database.sql is missing required table {$table}.");
        }
    }

    $privateTables = ['gm_account', 'gm_users', 'gm_ads', 'gm_theme', 'gm_setting'];
    foreach ($privateTables as $table) {
        if (!$db->query("DELETE FROM `{$table}`")) {
            throw new RuntimeException("Could not reset private installation data in {$table}.");
        }
    }
    foreach (['gm_chatgpt', 'gm_reports', 'gm_game_actions'] as $table) {
        $escaped = $db->real_escape_string($table);
        $exists = $db->query("SHOW TABLES LIKE '{$escaped}'");
        if ($exists && $exists->num_rows === 1 && !$db->query("DELETE FROM `{$table}`")) {
            throw new RuntimeException("Could not reset private installation data in {$table}.");
        }
    }

    $chatgptTable = $db->query("SHOW TABLES LIKE 'gm_chatgpt'");
    if ($chatgptTable && $chatgptTable->num_rows === 1) {
        $providerColumn = $db->query("SHOW COLUMNS FROM `gm_chatgpt` LIKE 'llm_provider'");
        $seedAi = $providerColumn && $providerColumn->num_rows === 1
            ? "INSERT INTO `gm_chatgpt` (`id`, `api_key`, `llm_provider`, `template_game`, `maximum_words`) VALUES (1, NULL, 'cmsai', 'rewrite this: \$description', 0)"
            : "INSERT INTO `gm_chatgpt` (`id`, `api_key`, `template_game`, `maximum_words`) VALUES (1, NULL, 'rewrite this: \$description', 0)";
        if (!$db->query($seedAi)) {
            throw new RuntimeException('Could not create the default game rewrite template.');
        }
    }

    $statement = $db->prepare(
        'INSERT INTO gm_account
        (id, name, username, password, admin, email, avatar_id, xp, language, profile_theme, ip,
         registration_date, last_logged, last_update_info, active)
        VALUES (1, ?, ?, ?, "1", ?, 0, 0, "english", "style-1", ?, ?, 0, 0, "1")'
    );
    if (!$statement) {
        throw new RuntimeException('Could not prepare the administrator account.');
    }
    $name = $adminDisplayName !== '' ? $adminDisplayName : 'Administrator';
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 250);
    $created = time();
    $statement->bind_param('sssssi', $name, $adminUser, $passwordHash, $adminEmail, $ip, $created);
    if (!$statement->execute()) {
        throw new RuntimeException('Could not create the administrator account: ' . $statement->error);
    }
    $statement->close();

    $db->query("INSERT INTO gm_users (user_id, gender, about) VALUES (1, '1', '')");
    $db->query("INSERT INTO gm_ads
        (id, `728x90`, `300x250`, `600x300`, `728x90_main`, `300x250_main`, ads_video)
        VALUES (1, '', '', '', '', '', '')");
    $db->query("INSERT INTO gm_theme (theme_id, theme_class) VALUES
        (1, 'style-1'), (2, 'style-1-image'), (3, 'style-2'), (4, 'style-2-image'),
        (5, 'style-3'), (6, 'style-3-image'), (7, 'style-4'), (8, 'style-5'),
        (9, 'style-6'), (10, 'style-7')");

    $setting = $db->prepare(
        'INSERT INTO gm_setting
        (id, site_name, site_url, site_theme, site_description, site_keywords, ads_status, ad_time,
         language, featured_game_limit, mp_game_limit, xp_play, xp_report, xp_register, plays,
         custom_game_feed_url, settings_1, settings_2, settings_3, settings_4, settings_5,
         settings_6, settings_7, settings_8, settings_9, settings_10, is_sidebar_enabled)
        VALUES
        (1, ?, ?, "crazygames-like", "Best Free Online Games",
         "games, online, arcade, html5, browser games", "0", 10, "english",
         8, 12, 50, 100, 10, 0, "https://gamemonetize.com/feed.php?format=0&num=60",
         "", "", "", "", "", "", "", "", "", "", 0)'
    );
    if (!$setting) {
        throw new RuntimeException('Could not prepare the website settings.');
    }
    $setting->bind_param('ss', $siteTitle, $siteUrl);
    if (!$setting->execute()) {
        throw new RuntimeException('Could not create the website settings: ' . $setting->error);
    }
    $setting->close();

    $categoriesTable = $db->query("SHOW TABLES LIKE 'gm_categories'");
    if ($categoriesTable && $categoriesTable->num_rows === 1) {
        $db->query("INSERT INTO gm_categories (id, category_pilot, name, image) VALUES
            (1, 'action-games', 'Action Games', '/cat/action-games.jpg'),
            (2, 'racing-games', 'Racing Games', '/cat/racing-games.png'),
            (3, 'shooting-games', 'Shooting Games', '/cat/shooting-games.jpg'),
            (4, 'arcade-games', 'Arcade Games', '/cat/arcade-games.jpg'),
            (5, 'puzzle-games', 'Puzzle Games', '/cat/puzzle-games.jpg'),
            (6, 'strategy-games', 'Strategy Games', '/cat/strategy-games.png'),
            (7, 'multiplayer-games', 'Multiplayer Games', '/cat/multiplayer-games.jpg'),
            (8, 'sports-games', 'Sports Games', '/cat/sports-games.png'),
            (9, 'fighting-games', 'Fighting Games', '/cat/fighting-games.png')");
    }
}

function gps_write_config(
    string $path,
    string $host,
    int $port,
    string $database,
    string $username,
    string $password,
    string $encryption
): void {
    $configHost = $port === 3306 ? $host : $host . ':' . $port;
    $contents = "<?php\n"
        . "\$dbGM = array(\n"
        . "    'host' => " . var_export($configHost, true) . ",\n"
        . "    'user' => " . var_export($username, true) . ",\n"
        . "    'pass' => " . var_export($password, true) . ",\n"
        . "    'name' => " . var_export($database, true) . "\n"
        . ");\n"
        . "\$encryption = " . var_export($encryption, true) . ";\n";

    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException('Could not create the configuration directory.');
    }
    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        throw new RuntimeException('Could not write the CMS database configuration.');
    }
    @chmod($path, 0640);
}

function gps_preflight(string $root): array
{
    return [
        ['PHP ' . GPS_MIN_PHP . '+', version_compare(PHP_VERSION, GPS_MIN_PHP, '>='), PHP_VERSION],
        ['MySQLi extension', extension_loaded('mysqli'), extension_loaded('mysqli') ? 'Available' : 'Missing'],
        ['ZIP extension', class_exists('ZipArchive'), class_exists('ZipArchive') ? 'Available' : 'Missing'],
        ['JSON extension', extension_loaded('json'), extension_loaded('json') ? 'Available' : 'Missing'],
        ['Document root writable', is_writable($root), is_writable($root) ? 'Writable' : 'Not writable'],
        [GPS_PACKAGE_FILE, is_readable($root . '/' . GPS_PACKAGE_FILE), is_readable($root . '/' . GPS_PACKAGE_FILE) ? 'Ready' : 'Missing'],
        [GPS_DATABASE_FILE, is_readable($root . '/' . GPS_DATABASE_FILE), is_readable($root . '/' . GPS_DATABASE_FILE) ? 'Ready' : 'Missing'],
    ];
}

$detectedUrl = gps_detect_site_url();

if (empty($_SESSION['gps_installer_csrf'])) {
    $_SESSION['gps_installer_csrf'] = bin2hex(random_bytes(24));
}

$preflight = gps_preflight($root);
$preflight[] = ['Detected website URL', $detectedUrl !== '', $detectedUrl !== '' ? $detectedUrl : 'Unavailable'];
$ready = !in_array(false, array_column($preflight, 1), true);
$alreadyInstalled = file_exists($root . '/' . GPS_INSTALL_LOCK) || file_exists($root . '/' . GPS_CONFIG_FILE);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($alreadyInstalled) {
        $errors[] = 'A CMS installation already exists. This installer will not overwrite it.';
    } elseif (!hash_equals((string) $_SESSION['gps_installer_csrf'], gps_post('csrf'))) {
        $errors[] = 'The installer session expired. Reload the page and try again.';
    } elseif (!$ready) {
        $errors[] = 'Resolve the hosting compatibility problems shown below first.';
    } else {
        $siteUrl = $detectedUrl;
        $defaultSiteTitle = gps_website_title_from_url($detectedUrl);
        $siteTitle = gps_post('site_title', $defaultSiteTitle);
        $dbHost = gps_post('db_host', 'localhost');
        $dbPort = (int) gps_post('db_port', '3306');
        $dbName = gps_post('db_name');
        $dbUser = gps_post('db_user');
        $dbPassword = (string) ($_POST['db_password'] ?? '');
        $adminUser = gps_post('admin_username', gps_admin_username_from_url($detectedUrl));
        $adminEmail = gps_post('admin_email');
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        $adminConfirm = (string) ($_POST['admin_confirm'] ?? '');

        if (!filter_var($siteUrl, FILTER_VALIDATE_URL) || !in_array(parse_url($siteUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $errors[] = 'Enter a valid website URL, including the domain.';
        }
        if ($siteTitle === '' || strlen($siteTitle) > 120) {
            $errors[] = 'Enter a website title of up to 120 characters.';
        }
        if (
            $dbHost === ''
            || $dbName === ''
            || $dbUser === ''
            || $dbPort < 1
            || $dbPort > 65535
            || !preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $dbName)
        ) {
            $errors[] = 'Enter valid MySQL connection details.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $adminUser)) {
            $errors[] = 'The admin username must use 3-50 letters, numbers, or underscores.';
        }
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid administrator email address.';
        }
        if ($adminPassword === '' || $adminPassword !== $adminConfirm) {
            $errors[] = 'Enter the same administrator password in both fields.';
        }

        if (!$errors) {
            $staging = $root . DIRECTORY_SEPARATOR . '.gps-install-' . bin2hex(random_bytes(8));
            mysqli_report(MYSQLI_REPORT_OFF);
            $db = null;
            try {
                $db = @new mysqli($dbHost, $dbUser, $dbPassword, '', $dbPort);
                if ($db->connect_errno) {
                    throw new RuntimeException('Could not connect to MySQL. Check the username, password, host, port, and permissions.');
                }
                $db->set_charset('utf8mb4');

                if (!$db->select_db($dbName)) {
                    throw new RuntimeException('The database does not exist or this MySQL user cannot access it. Create an empty database in your hosting panel, then try again.');
                }

                $tables = $db->query('SHOW TABLES');
                if (!$tables || $tables->num_rows > 0) {
                    throw new RuntimeException('For safety, select a completely empty database.');
                }

                $packageRoot = gps_extract_package($root . '/' . GPS_PACKAGE_FILE, $staging);
                gps_copy_package($packageRoot, $root);
                gps_import_sql($db, $root . '/' . GPS_DATABASE_FILE);

                $encryption = bin2hex(random_bytes(32));
                $loginPassword = gps_legacy_login_value($db, $adminPassword);
                $passwordHash = sha1(str_rot13($loginPassword . $encryption));
                gps_seed_database($db, $siteUrl, $siteTitle, gps_website_title_from_url($siteUrl), $adminUser, $adminEmail, $passwordHash);
                gps_write_config(
                    $root . '/' . GPS_CONFIG_FILE,
                    $dbHost,
                    $dbPort,
                    $dbName,
                    $dbUser,
                    $dbPassword,
                    $encryption
                );

                try {
                    $autopostCron = gps_enable_autopost_cron($db, $siteUrl, $root);
                    gps_register_freecronjob((string)$autopostCron['autopost_url']);
                } catch (Throwable $autopostException) {
                    $notes[] = 'Autopost could not be enabled automatically: ' . $autopostException->getMessage();
                }

                if (!is_dir($root . '/assets/includes')) {
                    throw new RuntimeException('The CMS package is incomplete.');
                }
                if (!file_exists($root . '/assets/includes/install-blank.php')) {
                    file_put_contents($root . '/assets/includes/install-blank.php', "<?php\n");
                }
                if (file_put_contents(
                    $root . '/' . GPS_INSTALL_LOCK,
                    "Installed: " . gmdate('c') . "\nSite: " . $siteUrl . "\n",
                    LOCK_EX
                ) === false) {
                    throw new RuntimeException('The installation completed but the safety lock could not be created.');
                }

                if (!empty($_POST['remove_package'])) {
                    @unlink($root . '/' . GPS_PACKAGE_FILE);
                    @unlink($root . '/' . GPS_DATABASE_FILE);
                }
                $success = true;
                $installedUrl = $siteUrl;
                unset($_SESSION['gps_installer_csrf']);
            } catch (Throwable $exception) {
                $errors[] = $exception->getMessage();
            } finally {
                if ($db instanceof mysqli) {
                    try {
                        $db->close();
                    } catch (Throwable) {
                        // A failed mysqli constructor may already leave the object closed.
                    }
                }
                gps_remove_tree($staging);
            }
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install GamePortalScript Free CMS</title>
    <style>
        :root{color-scheme:dark;--bg:#0b1020;--card:#151d33;--line:#2a3659;--text:#eef3ff;--muted:#9ba9c9;--cyan:#18c8e8;--green:#42d37c;--red:#ff6b6b}
        *{box-sizing:border-box}body{margin:0;background:linear-gradient(145deg,#080c18,#111b34);color:var(--text);font:16px/1.5 system-ui,-apple-system,Segoe UI,sans-serif}
        main{display:flex;flex-direction:column;width:min(1160px,calc(100% - 28px));margin:10px auto 55px}.brand{color:var(--cyan);font-size:13px;font-weight:800;letter-spacing:.04em}.card{background:rgba(21,29,51,.96);border:1px solid var(--line);border-radius:16px;padding:14px 18px;margin:7px 0;box-shadow:0 20px 60px rgba(0,0,0,.25)}
        h1{font-size:clamp(27px,3vw,34px);margin:0}h2{font-size:19px;margin:0 0 9px}.intro{margin:4px 0 8px}.muted{color:var(--muted)}.checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
        .check{display:flex;justify-content:space-between;gap:15px;padding:11px 13px;background:#0d1427;border-radius:10px}.ok{color:var(--green)}.bad,.error{color:var(--red)}
        .notice{border-left:4px solid var(--red);padding:12px 15px;background:#281827;margin:12px 0}.success{border-left-color:var(--green);background:#11271d}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 13px}.full{grid-column:1/-1}label{display:block;color:#cbd5ee;font-weight:650;margin-bottom:4px}
        input{width:100%;border:1px solid #344467;border-radius:9px;background:#0c1325;color:#fff;padding:8px 11px;font:inherit}input:focus{outline:2px solid var(--cyan);border-color:transparent}
        button,.button-link{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:11px;background:linear-gradient(90deg,#05b8d8,#5d65ff);color:#fff;font:700 17px inherit;padding:14px 22px;cursor:pointer;text-decoration:none}button:disabled{opacity:.45;cursor:not-allowed}
        .button-link{background:#202d4c;border:1px solid #40527d}.actions{display:flex;flex-wrap:wrap;gap:12px;align-items:center}
        form{order:1}.install-columns{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:8px;align-items:start}.setup-card,.admin-card{margin:0;height:100%}.install-actions{margin:7px 0}.install-note{margin:0 0 5px}.hosting-card{order:2}.tutorial-card{order:3}.database-help-old,.admin-user-help{display:none}.small{font-size:13px}.checkbox{display:flex;align-items:center;gap:9px}.checkbox input{width:auto}.video-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.video-box{background:#0d1427;border:1px solid var(--line);border-radius:13px;padding:14px}.video-box h3{margin:0 0 10px}.video-box video{display:block;width:100%;max-height:330px;border-radius:9px;background:#050914}.tutorial-copy{margin-top:16px;background:#0d1427;border-radius:12px;padding:15px 18px}.tutorial-copy p{margin:7px 0}@media(max-width:900px){.install-columns{grid-template-columns:1fr}.grid{grid-template-columns:1fr 1fr}.video-grid{grid-template-columns:1fr}}@media(max-width:560px){.grid{grid-template-columns:1fr}.card{padding:17px}.actions button{width:100%}}
    </style>
</head>
<body>
<main>
    <div class="brand">GAMEPORTALSCRIPT</div>
    <h1>Free CMS installer</h1>
    <p class="muted intro">Complete the fields below to check the database connection and install the Free CMS.</p>

    <?php if ($success): ?>
        <section class="card">
            <div class="notice success">
                <strong>Installation completed successfully.</strong><br>
                Delete <code>install.php</code> from the server, then open your administrator panel.
            </div>
            <?php if (!empty($notes)): ?>
                <div class="notice" style="margin-top:14px">
                    <?php foreach ($notes as $note): ?>
                        <div><?= gps_h($note) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p><a href="<?= gps_h($installedUrl . '/login') ?>" style="color:var(--cyan)">Open CMS login</a></p>
        </section>
    <?php else: ?>
        <?php foreach ($errors as $error): ?>
            <div class="notice error"><?= gps_h($error) ?></div>
        <?php endforeach; ?>

        <?php if ($alreadyInstalled): ?>
            <div class="notice">A CMS installation is already present. Reinstallation is blocked to protect the website.</div>
        <?php endif; ?>

        <section class="card hosting-card">
            <h2>3. Automatic hosting check</h2>
            <div class="checks">
                <?php foreach ($preflight as [$label, $status, $detail]): ?>
                    <div class="check">
                        <span><?= gps_h((string) $label) ?></span>
                        <strong class="<?= $status ? 'ok' : 'bad' ?>"><?= gps_h((string) $detail) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <form id="gps-install-form" method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= gps_h((string) $_SESSION['gps_installer_csrf']) ?>">
            <div class="install-columns">
            <section class="card setup-card">
                <h2>1. Website and database</h2>
                <details class="database-help-old" style="margin:0 0 20px;background:#0d1427;border:1px solid #2a3659;border-radius:12px;padding:14px">
                    <summary style="cursor:pointer;font-weight:800;color:var(--cyan)">Beginner help: create a database in a few clicks</summary>
                    <div class="small muted" style="margin-top:12px">
                        <p><strong>Before installing:</strong> create one new, completely empty database and a MySQL user in your hosting panel.</p>
                        <p><strong>cPanel:</strong> open <em>MySQL® Databases</em> → create a database → create a user → add the user to the database → select <em>All Privileges</em>.</p>
                        <p><strong>Plesk:</strong> open <em>Databases</em> → <em>Add Database</em> → enter a database name → create a database user and password.</p>
                        <p><strong>DirectAdmin:</strong> open <em>MySQL Management</em> → <em>Create New Database</em> → choose the database name, username and password.</p>
                        <p>Copy the resulting host, database name, username and password into the fields below. Hosting accounts often add your account prefix automatically, for example <code>account_games</code>.</p>
                    </div>
                </details>
                <div class="grid">
                    <div>
                        <label for="site_url">Detected subdomain</label>
                        <input id="site_url" type="url" readonly value="<?= gps_h($detectedUrl) ?>">
                        <?php if ($detectedUrl !== ''): ?>
                            <p class="small muted" style="margin-top:8px">
                                <strong>Subdomain link:</strong>
                                <a href="<?= gps_h($detectedUrl) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--cyan)"><?= gps_h($detectedUrl) ?></a>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div style="grid-column:span 2">
                        <label for="site_title">Website title</label>
                        <input id="site_title" name="site_title" required maxlength="120" value="<?= gps_h(gps_post('site_title', gps_website_title_from_url($detectedUrl))) ?>" placeholder="My Arcade Games">
                    </div>
                    <div>
                        <label for="db_host">MySQL host</label>
                        <input id="db_host" name="db_host" required value="<?= gps_h(gps_post('db_host', 'localhost')) ?>">
                    </div>
                    <div>
                        <label for="db_port">MySQL port</label>
                        <input id="db_port" name="db_port" required inputmode="numeric" value="<?= gps_h(gps_post('db_port', '3306')) ?>">
                    </div>
                    <div>
                        <label for="db_name">Database name</label>
                        <input id="db_name" name="db_name" required value="<?= gps_h(gps_post('db_name')) ?>">
                    </div>
                    <div>
                        <label for="db_user">Database username</label>
                        <input id="db_user" name="db_user" required value="<?= gps_h(gps_post('db_user')) ?>">
                    </div>
                    <div>
                        <label for="db_password">Database password</label>
                        <input id="db_password" name="db_password" type="password" value="">
                    </div>
                    <p class="full muted">Only an existing, completely empty database is accepted. The installer will never create, overwrite, or reuse a database containing tables.</p>
                </div>
            </section>

            <section class="card admin-card">
                <h2>2. Administrator account</h2>
                <div class="grid">
                    <div>
                        <label for="admin_username">Admin username</label>
                        <input id="admin_username" name="admin_username" maxlength="50" value="<?= gps_h(gps_post('admin_username', gps_admin_username_from_url($detectedUrl))) ?>" placeholder="<?= gps_h(gps_admin_username_from_url($detectedUrl)) ?>">
                        <p class="small muted admin-user-help">Default username: gamemonetize. You may change it before installation.</p>
                    </div>
                    <div>
                        <label for="admin_email">Admin email</label>
                        <input id="admin_email" name="admin_email" type="email" required value="<?= gps_h(gps_post('admin_email')) ?>">
                    </div>
                    <div>
                        <label for="admin_password">Admin password</label>
                        <input id="admin_password" name="admin_password" type="password" required>
                    </div>
                    <div>
                        <label for="admin_confirm">Confirm password</label>
                        <input id="admin_confirm" name="admin_confirm" type="password" required>
                    </div>
                    <div class="full checkbox">
                        <input id="remove_package" name="remove_package" type="checkbox" value="1" checked>
                        <label for="remove_package" style="margin:0">Remove the ZIP and SQL file after successful installation</label>
                    </div>
                </div>
            </section>
            </div>

            <div class="actions install-actions">
                <button type="submit" <?= (!$ready || $alreadyInstalled) ? 'disabled' : '' ?>>Test connection and install</button>
            </div>
            <p class="muted small install-note">Only an existing empty database is accepted. Credentials never leave this server.</p>
        </form>

        <section class="card tutorial-card">
            <h2>4. Beginner video tutorials</h2>
            <div class="video-grid">
                <div class="video-box">
                    <h3>Create the database</h3>
                    <video controls preload="metadata">
                        <source src="database.mp4" type="video/mp4">
                        Your browser cannot play this video. <a href="database.mp4">Open database.mp4</a>.
                    </video>
                </div>
                <div class="video-box">
                    <h3>Upload files and install the CMS</h3>
                    <video controls preload="metadata">
                        <source src="how%20to%20install%20cms.mp4" type="video/mp4">
                        Your browser cannot play this video. <a href="how%20to%20install%20cms.mp4">Open the installation video</a>.
                    </video>
                </div>
            </div>
            <div class="tutorial-copy small muted">
                <p><strong>Upload all 6 files</strong> to the website root: <code>index.php</code>, <code>install.php</code>, <code>free-cms.zip</code>, <code>database.sql</code>, <code>database.mp4</code>, and <code>how to install cms.mp4</code>. Then open only your domain; <code>index.php</code> sends you directly to this installer.</p>
                <p><strong>cPanel:</strong> MySQL Databases → create database → create user → add the user with All Privileges.</p>
                <p><strong>Plesk:</strong> Databases → Add Database → create its database user and password.</p>
                <p><strong>DirectAdmin:</strong> MySQL Management → Create New Database.</p>
                <p>Then return to the top, complete the fields, and click <strong>Test connection and install</strong>.</p>
            </div>
        </section>
    <?php endif; ?>
</main>
<script>
(() => {
    const storageKey = 'gps-installer-fields-v2:' + window.location.pathname;
    <?php if ($success): ?>
    try { window.sessionStorage.removeItem(storageKey); } catch (error) {}
    <?php else: ?>
    const form = document.getElementById('gps-install-form');
    if (!form) return;
    const fieldNames = [
        'site_title', 'db_host', 'db_port', 'db_name', 'db_user', 'db_password',
        'admin_username', 'admin_email', 'admin_password', 'admin_confirm', 'remove_package'
    ];
    try {
        const saved = JSON.parse(window.sessionStorage.getItem(storageKey) || '{}');
        fieldNames.forEach((name) => {
            const field = form.elements.namedItem(name);
            if (!field || !Object.prototype.hasOwnProperty.call(saved, name)) return;
            if (field.type === 'checkbox') {
                field.checked = saved[name] === true;
            } else {
                field.value = String(saved[name]);
            }
        });
    } catch (error) {}
    form.addEventListener('submit', () => {
        const values = {};
        fieldNames.forEach((name) => {
            const field = form.elements.namedItem(name);
            if (!field) return;
            values[name] = field.type === 'checkbox' ? field.checked : field.value;
        });
        try { window.sessionStorage.setItem(storageKey, JSON.stringify(values)); } catch (error) {}
    });
    <?php endif; ?>
})();
</script>
</body>
</html>
