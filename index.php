<?php
declare(strict_types=1);

$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$basePath = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
$installerPath = ($basePath === '' || $basePath === '.') ? '/install.php' : $basePath . '/install.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: ' . $installerPath, true, 302);
?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Open CMS installer</title></head>
<body><p><a href="<?= htmlspecialchars($installerPath, ENT_QUOTES, 'UTF-8') ?>">Open the GamePortalScript CMS installer</a></p></body>
</html>
