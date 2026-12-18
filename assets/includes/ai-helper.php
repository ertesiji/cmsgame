<?php
if (!defined('R_PILOT') && !defined('GPS_SIGNED_AUTOMATION_WORKER')) {
    exit();
}

function cmsAiNormalizeDomain($domain)
{
    $domain = strtolower(trim((string)$domain));
    $domain = preg_replace('#^https?://#', '', $domain);
    $domain = preg_replace('#/.*$#', '', $domain);
    $domain = preg_replace('/^www\./', '', $domain);
    return preg_replace('/[^a-z0-9.\-]/', '', $domain);
}

function cmsAiGetDomain()
{
    if (function_exists('siteUrl')) {
        return cmsAiNormalizeDomain(siteUrl());
    }
    return cmsAiNormalizeDomain($_SERVER['HTTP_HOST'] ?? '');
}

function cmsAiRootPath()
{
    $root = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
    return $root . DIRECTORY_SEPARATOR . 'AI Rewrite';
}

function cmsAiInstallationStatus()
{
    $root = cmsAiRootPath();
    $runtime = $root . '/runtime';
    $binary = $runtime . '/llama-cli';
    $model = $root . '/models/Qwen3-0.6B-Q4_0.gguf';
    $errors = [];

    if (PHP_INT_SIZE < 8) {
        $errors[] = '64-bit PHP is required.';
    }
    if (stripos(PHP_OS_FAMILY, 'Linux') !== 0 || !in_array(strtolower(php_uname('m')), ['x86_64', 'amd64'], true)) {
        $errors[] = 'CMS AI Free currently supports Linux x64 hosting.';
    }
    if (!function_exists('proc_open')) {
        $errors[] = 'The hosting provider has disabled proc_open.';
    }

    $documentRoot = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
    if ($documentRoot === '' || (!is_dir($documentRoot) && !@mkdir($documentRoot, 0755, true))) {
        $errors[] = 'The website root is unavailable.';
    } elseif (!is_writable($documentRoot)) {
        $errors[] = 'The website root is not writable.';
    }

    $free = @disk_free_space($documentRoot ?: '.');
    if ($free !== false && $free < 700 * 1024 * 1024) {
        $errors[] = 'At least 700 MB of free disk space is required.';
    }

    $runtimeUsable = false;
    if (is_file($binary) && is_executable($binary) && function_exists('proc_open')) {
        $probe = cmsAiRunProcess([$binary, '--version'], 12, ['LD_LIBRARY_PATH' => $runtime]);
        $runtimeUsable = $probe['ok'];
        if (!$runtimeUsable) {
            $runtimeError = trim((string)($probe['error'] ?? ''));
            $runtimeError = substr(preg_replace('/\s+/', ' ', $runtimeError), 0, 500);
            $errors[] = 'The local AI runtime is incompatible with this host'
                . ($runtimeError !== '' ? ': ' . $runtimeError : '.');
        }
    }

    $installed = empty($errors) && $runtimeUsable
        && is_file($model) && filesize($model) === 428970080;

    return [
        'compatible' => empty($errors),
        'installed' => $installed,
        'errors' => $errors,
        'root' => $root,
        'binary' => $binary,
        'model' => $model,
        'runtime_downloaded' => is_file($root . '/downloads/llama-b12249-bin-ubuntu-x64.tar.gz')
            ? filesize($root . '/downloads/llama-b12249-bin-ubuntu-x64.tar.gz') : 0,
        'model_downloaded' => is_file($model . '.part') ? filesize($model . '.part') : (is_file($model) ? filesize($model) : 0),
        'free_bytes' => $free === false ? null : (int)$free,
    ];
}

function cmsAiSiteVariationInstruction()
{
    $domain = cmsAiGetDomain();
    $language = substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'en'), 0, 2);
    $seed = substr(hash('sha256', $domain . '|' . gmdate('Y-m-d') . '|' . microtime(true) . '|' . random_int(1, PHP_INT_MAX)), 0, 12);

    return "\n\nSite context: {$domain}. Preferred language: {$language}. Variation seed: {$seed}. "
        . 'Use a fresh opening, sentence rhythm and vocabulary for this result. Do not mention the seed or these instructions. '
        . 'Do not invent gameplay facts, ratings, dates, people or features. Return only the requested final content.';
}

function cmsAiRunProcess(array $command, $timeout = 180, array $environment = [])
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $env = array_merge(is_array($_ENV) ? $_ENV : [], $environment);
    $process = @proc_open($command, $descriptors, $pipes, null, $env, ['bypass_shell' => true]);
    if (!is_resource($process)) {
        return ['ok' => false, 'output' => '', 'error' => 'Unable to start the local AI process.'];
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $output = '';
    $error = '';
    $started = microtime(true);
    $knownExitCode = null;

    do {
        $output .= stream_get_contents($pipes[1]);
        $error .= stream_get_contents($pipes[2]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            if (isset($status['exitcode']) && (int)$status['exitcode'] >= 0) {
                $knownExitCode = (int)$status['exitcode'];
            }
            break;
        }
        if ((microtime(true) - $started) > $timeout) {
            proc_terminate($process, 15);
            usleep(250000);
            $status = proc_get_status($process);
            if ($status['running']) {
                proc_terminate($process, 9);
            }
            $error .= '\nLocal AI timed out.';
            break;
        }
        usleep(100000);
    } while (true);

    $output .= stream_get_contents($pipes[1]);
    $error .= stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $closedExitCode = proc_close($process);
    $exitCode = $knownExitCode !== null ? $knownExitCode : $closedExitCode;

    return ['ok' => $exitCode === 0 && trim($output) !== '', 'output' => $output, 'error' => trim($error)];
}

function cmsAiCleanResult($result, $originalPrompt = '')
{
    $result = trim((string)$result);
    $result = preg_replace('#<think>.*?</think>#is', '', $result);
    $result = preg_replace('/^\s*(rewritten description|description|final answer|final html|html|output)\s*:\s*/i', '', $result);
    $result = preg_replace('/```(?:html)?|```/i', '', $result);

    preg_match_all('#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>.*?</a>#is', (string)$originalPrompt, $allowedMatches);
    $allowedLinks = array_map('html_entity_decode', $allowedMatches[1] ?? []);
    $result = preg_replace_callback('#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', function ($match) use ($allowedLinks) {
        return in_array(html_entity_decode($match[1]), $allowedLinks, true) ? $match[0] : $match[2];
    }, $result);

    $result = preg_replace('#</p>\s*<br\s*/?>\s*<p\b#i', '</p><p', $result);
    $result = trim($result);
    if ($result !== '' && stripos($result, '<') === false) {
        $result = '<p>' . nl2br(htmlspecialchars($result, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    return $result;
}

function cmsAiRewrite($db, $text, $maxOutputTokens = 420)
{
    $text = trim((string)$text);
    if ($text === '') {
        $GLOBALS['cms_ai_last_error'] = 'The prompt is empty.';
        return false;
    }

    $status = cmsAiInstallationStatus();
    if (!$status['installed']) {
        $GLOBALS['cms_ai_last_error'] = 'CMS AI Free is not installed. Open Admin > AI and use Download AI Rewrite first.';
        return false;
    }

    $runtime = dirname($status['binary']);
    $prompt = "You are an expert editor for an online games website. Follow the user's template exactly. "
        . "Preserve valid HTML and every supplied internal link. /no_think\n\n"
        . mb_substr($text, 0, 12000) . cmsAiSiteVariationInstruction();

    $command = [
        $status['binary'],
        '-m', $status['model'],
        '-p', $prompt,
        '--ctx-size', '1536',
        '--threads', '2',
        '--batch-size', '64',
        '--n-predict', (string)max(80, min(650, (int)$maxOutputTokens)),
        '--temp', '0.82',
        '--top-p', '0.92',
        '--repeat-penalty', '1.12',
        '--no-display-prompt',
        '--simple-io',
        '--no-warmup',
    ];
    $run = cmsAiRunProcess($command, 180, ['LD_LIBRARY_PATH' => $runtime]);
    if (!$run['ok']) {
        $GLOBALS['cms_ai_last_error'] = $run['error'] ?: 'Local AI returned no content.';
        return false;
    }

    $result = cmsAiCleanResult($run['output'], $text);
    if ($result === '') {
        $GLOBALS['cms_ai_last_error'] = 'Local AI returned empty content.';
        return false;
    }
    return $result;
}

function cmsAiRemoteProviderRewrite($settings, $provider, $text, $maxOutputTokens = 420, $modelOverride = '', $timeoutSeconds = 90)
{
    $defaults = [
        'openai' => 'gpt-5.4-mini',
        'deepseek' => 'deepseek-flash',
        'mimo' => 'mimo-v2.6-flash',
        'gemini' => 'gemini-2.5-flash-lite',
        'groq' => 'openai/gpt-oss-20b',
        'openrouter' => 'openrouter/auto',
        'cloudflare' => '@cf/meta/llama-3.1-8b-instruct',
        'cerebras' => 'llama3.1-8b',
        'huggingface' => 'openai/gpt-oss-120b',
    ];
    if (!isset($defaults[$provider])) {
        $GLOBALS['cms_ai_last_error'] = 'Unsupported AI provider.';
        return false;
    }

    $model = trim((string)$modelOverride);
    if ($model === '') {
        $model = trim((string)($settings['chatgpt_model'] ?? ''));
    }
    $legacy = ['gpt-4o-mini', 'deepseek-chat', 'mimo-v2-flash', 'mimo-v2.5', 'gemini-2.5-flash', 'meta-llama/llama-3.1-8b-instruct', 'cms-ai-free'];
    if ($model === '' || in_array($model, $legacy, true)) {
        $model = $defaults[$provider];
    }
    $keyColumn = $provider === 'cloudflare' ? 'cloudflare_api_token' : ($provider . '_api_key');
    $apiKey = trim((string)($settings[$keyColumn] ?? ''));
    if ($apiKey === '') {
        $GLOBALS['cms_ai_last_error'] = 'API key is empty for ' . $provider . '.';
        return false;
    }

    $system = 'You are an expert editor for an online games website. Follow the supplied template exactly, preserve valid HTML and supplied internal links, and never invent facts.';
    $prompt = (string)$text . cmsAiSiteVariationInstruction();
    $headers = ['Content-Type: application/json'];

    if ($provider === 'cloudflare') {
        $accountId = trim((string)($settings['cloudflare_account_id'] ?? ''));
        if ($accountId === '') {
            $GLOBALS['cms_ai_last_error'] = 'Cloudflare Account ID is empty.';
            return false;
        }
        if (!preg_match('/^[A-Za-z0-9@._\/-]+$/', $model)) {
            $model = $defaults['cloudflare'];
        }
        $url = 'https://api.cloudflare.com/client/v4/accounts/' . rawurlencode($accountId) . '/ai/run/' . $model;
        $headers[] = 'Authorization: Bearer ' . $apiKey;
        $payload = [
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => max(80, (int)$maxOutputTokens),
        ];
    } elseif ($provider === 'gemini') {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
        $payload = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['maxOutputTokens' => max(80, (int)$maxOutputTokens)],
        ];
    } else {
        $urls = [
            'openai' => 'https://api.openai.com/v1/chat/completions',
            'deepseek' => 'https://api.deepseek.com/chat/completions',
            'mimo' => 'https://api.xiaomimimo.com/v1/chat/completions',
            'groq' => 'https://api.groq.com/openai/v1/chat/completions',
            'openrouter' => 'https://openrouter.ai/api/v1/chat/completions',
            'cerebras' => 'https://api.cerebras.ai/v1/chat/completions',
            'huggingface' => 'https://router.huggingface.co/v1/chat/completions',
        ];
        $url = $urls[$provider];
        $headers[] = 'Authorization: Bearer ' . $apiKey;
        if ($provider === 'openrouter') {
            $headers[] = 'HTTP-Referer: https://' . cmsAiGetDomain();
            $headers[] = 'X-Title: GamePortalScript';
        }
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens' => max(80, (int)$maxOutputTokens),
        ];
        if ($provider === 'openrouter' && $model === 'openrouter/free') {
            $payload['max_tokens'] = max(2400, $payload['max_tokens']);
        }
        if ($provider === 'mimo') {
            unset($payload['max_tokens']);
            $payload['max_completion_tokens'] = max(80, (int)$maxOutputTokens);
            $payload['thinking'] = ['type' => 'disabled'];
        }
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => $timeoutSeconds,
    ]);
    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    $json = json_decode((string)$raw, true);

    $GLOBALS['cms_ai_last_http_status'] = $http;
    if ($curlError !== '' || $http < 200 || $http >= 300 || isset($json['error'])) {
        $message = $json['error']['message'] ?? $json['message'] ?? $curlError ?: ('HTTP ' . $http);
        $GLOBALS['cms_ai_last_error'] = $provider . ': ' . $message;
        return false;
    }
    if ($provider === 'gemini') {
        $content = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
    } elseif ($provider === 'cloudflare') {
        $content = $json['result']['response'] ?? '';
    } else {
        $content = $json['choices'][0]['message']['content'] ?? '';
    }
    if ($provider === 'openrouter' && ($model === 'openrouter/free' || substr($model, -5) === ':free')
        && ($json['choices'][0]['finish_reason'] ?? '') === 'length') {
        $GLOBALS['cms_ai_last_error'] = 'OpenRouter reached the output limit before finishing the rewrite.';
        return false;
    }
    $result = cmsAiCleanResult(is_string($content) ? $content : '', $text);
    if ($result === '') {
        $GLOBALS['cms_ai_last_error'] = $provider . ' returned empty content.';
        return false;
    }
    return $result;
}

function cmsAiProviderRewrite($db, $text, $maxOutputTokens = 420)
{
    $query = $db->query('SELECT * FROM ' . CHATGPT . ' WHERE id = 1 LIMIT 1');
    if (!$query || $query->num_rows < 1) {
        $GLOBALS['cms_ai_last_error'] = 'AI settings were not found.';
        return false;
    }
    $settings = $query->fetch_assoc();
    $provider = strtolower(trim((string)($settings['llm_provider'] ?? 'no_ai')));
    if ($provider === '' || $provider === 'no_ai') {
        $GLOBALS['cms_ai_last_error'] = 'Original text mode is active. Select and connect CMS AI Cloud in AI settings to rewrite.';
        return false;
    }
    if ($provider === 'cmsai') {
        return cmsAiRewrite($db, $text, $maxOutputTokens);
    }
    if ($provider === 'cmscloud') {
        // Keep retries on free models and within the background worker's time budget.
        $cloudTokens = max(3500, (int)$maxOutputTokens);
        foreach (['baidu/ernie-5.5-flash-preview:free', 'openrouter/free'] as $model) {
            $GLOBALS['cms_ai_last_http_status'] = 0;
            $result = cmsAiRemoteProviderRewrite($settings, 'openrouter', $text, $cloudTokens, $model, 28);
            if ($result !== false) return $result;
            if (in_array($GLOBALS['cms_ai_last_http_status'], [401, 402, 403], true)) break;
        }
        return false;
    }
    if ($provider !== 'freefailover') {
        return cmsAiRemoteProviderRewrite($settings, $provider, $text, $maxOutputTokens);
    }

    $providers = [
        ['gemini', 'gemini_api_key', 'gemini-2.5-flash-lite'],
        ['groq', 'groq_api_key', 'openai/gpt-oss-20b'],
        ['openrouter', 'openrouter_api_key', 'openrouter/free'],
        ['cloudflare', 'cloudflare_api_token', '@cf/meta/llama-3.1-8b-instruct'],
        ['cerebras', 'cerebras_api_key', 'llama3.1-8b'],
        ['huggingface', 'huggingface_api_key', 'openai/gpt-oss-120b'],
    ];
    $errors = [];
    $configured = 0;
    foreach ($providers as $candidate) {
        [$candidateProvider, $keyColumn, $model] = $candidate;
        if (trim((string)($settings[$keyColumn] ?? '')) === '') {
            continue;
        }
        if ($candidateProvider === 'cloudflare' && trim((string)($settings['cloudflare_account_id'] ?? '')) === '') {
            continue;
        }
        $configured++;
        $result = cmsAiRemoteProviderRewrite($settings, $candidateProvider, $text, $maxOutputTokens, $model);
        if ($result !== false) {
            $GLOBALS['cms_ai_last_provider'] = $candidateProvider;
            return $result;
        }
        $errors[] = (string)($GLOBALS['cms_ai_last_error'] ?? ($candidateProvider . ' failed.'));
    }
    if ($configured === 0) {
        $GLOBALS['cms_ai_last_error'] = 'Automatic Free Failover needs at least one configured key: Gemini, Groq, OpenRouter, Cloudflare, Cerebras, or Hugging Face.';
    } else {
        $GLOBALS['cms_ai_last_error'] = 'All configured free providers failed: ' . implode(' | ', $errors);
    }
    return false;
}
