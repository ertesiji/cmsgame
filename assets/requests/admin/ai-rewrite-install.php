<?php
if (!defined('R_PILOT')) {
    exit();
}

require_once __DIR__ . '/../../includes/ai-helper.php';

function cmsAiInstallerPrepareDirectories($root)
{
    foreach ([$root, $root . '/downloads', $root . '/models', $root . '/runtime'] as $directory) {
        if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
            return false;
        }
    }
    @file_put_contents($root . '/.htaccess', "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n", LOCK_EX);
    @file_put_contents($root . '/index.php', "<?php http_response_code(404); exit;\n", LOCK_EX);
    return true;
}

function cmsAiInstallerDownloadChunk($url, $target, $expectedSize, $chunkSize = 8388608)
{
    $current = is_file($target) ? filesize($target) : 0;
    if ($current >= $expectedSize) {
        return $current;
    }
    $end = min($expectedSize - 1, $current + $chunkSize - 1);
    $temporary = $target . '.chunk';
    $handle = @fopen($temporary, 'wb');
    if (!$handle) {
        throw new RuntimeException('Cannot create a temporary download file.');
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FILE => $handle,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_RANGE => $current . '-' . $end,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => 'GamePortalScript-CMS-AI-Installer/1.0',
    ]);
    $ok = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    fclose($handle);

    if (!$ok || !in_array($http, [200, 206], true)) {
        @unlink($temporary);
        throw new RuntimeException($error !== '' ? $error : ('Download returned HTTP ' . $http . '.'));
    }

    $received = filesize($temporary);
    if ($http === 200 && $current > 0) {
        @unlink($temporary);
        throw new RuntimeException('This host or proxy does not support resumable downloads.');
    }
    if ($received <= 0 || ($current + $received) > $expectedSize) {
        @unlink($temporary);
        throw new RuntimeException('Invalid download chunk received.');
    }

    $input = fopen($temporary, 'rb');
    $output = fopen($target, $current === 0 ? 'wb' : 'ab');
    if (!$input || !$output) {
        if (is_resource($input)) fclose($input);
        if (is_resource($output)) fclose($output);
        @unlink($temporary);
        throw new RuntimeException('Cannot append the download chunk.');
    }
    stream_copy_to_stream($input, $output);
    fclose($input);
    fclose($output);
    @unlink($temporary);
    clearstatcache(true, $target);
    return filesize($target);
}

function cmsAiInstallerFindTar()
{
    foreach (['/usr/bin/tar', '/bin/tar'] as $binary) {
        if (is_file($binary) && is_executable($binary)) {
            return $binary;
        }
    }
    return null;
}

$action = isset($_POST['installer_action']) ? trim((string)$_POST['installer_action']) : 'status';
$status = cmsAiInstallationStatus();

if ($action === 'status') {
    $data['status'] = 200;
    $data['installer'] = $status;
    return;
}

if ($action !== 'install') {
    $data['status'] = 400;
    $data['error_message'] = 'Unsupported installer action.';
    return;
}

if (!$status['compatible']) {
    $data['status'] = 400;
    $data['error_message'] = implode(' ', $status['errors']);
    $data['installer'] = $status;
    return;
}

$root = $status['root'];
if (!cmsAiInstallerPrepareDirectories($root)) {
    $data['status'] = 400;
    $data['error_message'] = 'Cannot create the AI Rewrite folder.';
    return;
}

$lockHandle = fopen($root . '/install.lock', 'c');
if (!$lockHandle || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    if (is_resource($lockHandle)) fclose($lockHandle);
    $data['status'] = 409;
    $data['error_message'] = 'Another AI installation request is already running.';
    return;
}

try {
    $runtimeArchive = $root . '/downloads/llama-b12249-bin-ubuntu-x64.tar.gz';
    $runtimeSize = 23158473;
    $runtimeHash = '410c097a269a2d4b969de0b084ac55e71350aae4db0219df7eccc8677f251d36';
    $runtimeUrl = 'https://github.com/ggml-org/llama.cpp/releases/download/b12249/llama-b12249-bin-ubuntu-x64.tar.gz';

    if (!is_file($root . '/runtime/llama-cli')) {
        $downloaded = cmsAiInstallerDownloadChunk($runtimeUrl, $runtimeArchive, $runtimeSize);
        if ($downloaded >= $runtimeSize) {
            if (!hash_equals($runtimeHash, hash_file('sha256', $runtimeArchive))) {
                @unlink($runtimeArchive);
                throw new RuntimeException('The llama.cpp download failed its SHA-256 verification.');
            }
            $tar = cmsAiInstallerFindTar();
            if (!$tar) {
                throw new RuntimeException('The hosting provider does not provide the tar extractor required by CMS AI Free.');
            }
            $extract = cmsAiRunProcess([$tar, '-xzf', $runtimeArchive, '-C', $root . '/runtime', '--strip-components=1'], 90);
            if (!$extract['ok'] || !is_file($root . '/runtime/llama-cli')) {
                throw new RuntimeException('Could not extract llama.cpp. ' . $extract['error']);
            }
            @chmod($root . '/runtime/llama-cli', 0755);
            @unlink($runtimeArchive);

            $probe = cmsAiRunProcess([$root . '/runtime/llama-cli', '--version'], 12, [
                'LD_LIBRARY_PATH' => $root . '/runtime'
            ]);
            if (!$probe['ok']) {
                throw new RuntimeException('The official local AI runtime is not compatible with this host. ' . $probe['error']);
            }
        }
    }

    $modelPart = $root . '/models/Qwen3-0.6B-Q4_0.gguf.part';
    $modelPath = $root . '/models/Qwen3-0.6B-Q4_0.gguf';
    $modelSize = 428970080;
    // Hugging Face X-Linked-ETag is the Git LFS object SHA-256 for this exact file.
    $modelHash = 'da2572f16c06133561ce56accaa822216f2391ef4d37fba427801cd6736417d4';
    $modelUrl = 'https://huggingface.co/ggml-org/Qwen3-0.6B-GGUF/resolve/main/Qwen3-0.6B-Q4_0.gguf?download=true';

    if (!is_file($modelPath)) {
        $downloaded = cmsAiInstallerDownloadChunk($modelUrl, $modelPart, $modelSize);
        if ($downloaded >= $modelSize) {
            if (!hash_equals($modelHash, hash_file('sha256', $modelPart))) {
                @unlink($modelPart);
                throw new RuntimeException('The local AI model failed its SHA-256 verification.');
            }
            if (!@rename($modelPart, $modelPath)) {
                throw new RuntimeException('Could not activate the downloaded AI model.');
            }
        }
    }

    $status = cmsAiInstallationStatus();
    $data['status'] = 200;
    $data['installer'] = $status;
    $data['success_message'] = $status['installed']
        ? 'CMS AI Free is installed and ready.'
        : 'AI Rewrite download is continuing.';
} catch (Throwable $error) {
    $data['status'] = 400;
    $data['error_message'] = $error->getMessage();
    $data['installer'] = cmsAiInstallationStatus();
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
