<?php
if (!defined('R_PILOT')) {
    exit();
}

/*
|--------------------------------------------------------------------------
| Safe gm_chatgpt save handler
|--------------------------------------------------------------------------
| Fixes old CMS database issue:
| - Adds missing blog template columns if old database does not have them
| - Makes sure row id=1 exists
| - Then saves normally
|--------------------------------------------------------------------------
*/

$table = CHATGPT;

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function chatgptColumnExists($db, $table, $column)
{
    $tableSafe = str_replace('`', '', $table);
    $columnSafe = mysqli_real_escape_string($db, $column);

    $check = $db->query("SHOW COLUMNS FROM `{$tableSafe}` LIKE '{$columnSafe}'");

    return ($check && $check->num_rows > 0);
}

function chatgptAddColumnIfMissing($db, $table, $column, $definition)
{
    if (chatgptColumnExists($db, $table, $column)) {
        return true;
    }

    $tableSafe = str_replace('`', '', $table);
    $columnSafe = str_replace('`', '', $column);

    return $db->query("ALTER TABLE `{$tableSafe}` ADD COLUMN `{$columnSafe}` {$definition}");
}

function chatgptPostText($db, $key, $default = '')
{
    return isset($_POST[$key])
        ? mysqli_real_escape_string($db, trim((string) $_POST[$key]))
        : $default;
}

function chatgptPostInt($key, $default = 0)
{
    return isset($_POST[$key]) ? (int) $_POST[$key] : (int) $default;
}

/*
|--------------------------------------------------------------------------
| Add missing columns for newer admin form
|--------------------------------------------------------------------------
*/

chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'llm_provider', "varchar(50) NOT NULL DEFAULT 'no_ai'");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'template_blog', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'template_blog_tag', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'template_blog_title', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'template_blog_related_box', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'openai_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'deepseek_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'mimo_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'gemini_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'groq_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'openrouter_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cloudflare_api_token', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cloudflare_account_id', "varchar(100) DEFAULT NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cerebras_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'huggingface_api_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cms_ai_key', "text NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cms_ai_domain', "varchar(255) DEFAULT NULL");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'cms_ai_registered', "tinyint(1) NOT NULL DEFAULT 0");
chatgptAddColumnIfMissing($GameMonetizeConnect, $table, 'rewrite_old_games_limit', "int(11) NOT NULL DEFAULT 1");

/*
|--------------------------------------------------------------------------
| Make sure row id=1 exists
|--------------------------------------------------------------------------
*/

$tableSafe = str_replace('`', '', $table);

$GameMonetizeConnect->query("
    INSERT INTO `{$tableSafe}` (`id`)
    SELECT 1
    WHERE NOT EXISTS (
        SELECT 1 FROM `{$tableSafe}` WHERE `id` = 1
    )
");

/*
|--------------------------------------------------------------------------
| Read POST values
|--------------------------------------------------------------------------
*/

if (($_POST['cms_cloud_connect'] ?? null) === '1') {
    $key = $_POST['openrouter_api_key'] ?? '';
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
        || !is_string($key) || !preg_match('/\Ask-or-v1-[a-zA-Z0-9_-]{24,200}\z/', $key)) {
        $data = ['status' => 400, 'error_message' => 'The OpenRouter connection could not be verified.'];
        return;
    }

    $saveCloud = $GameMonetizeConnect->prepare("UPDATE `{$tableSafe}` SET llm_provider = 'cmscloud', chatgpt_model = 'openrouter/free', openrouter_api_key = ? WHERE id = 1");
    if (!$saveCloud || !$saveCloud->bind_param('s', $key) || !$saveCloud->execute()) {
        $data = ['status' => 500, 'error_message' => 'The website could not save the connection.'];
        return;
    }
    $saveCloud->close();
    $data = ['status' => 200];
    return;
}

$llm_provider = isset($_POST['llm_provider']) ? trim((string)$_POST['llm_provider']) : 'no_ai';

$allowedProviders = ['no_ai', 'openai', 'deepseek', 'mimo', 'gemini', 'groq', 'openrouter', 'cloudflare', 'cerebras', 'huggingface', 'freefailover', 'cmscloud', 'cmsai'];

if (!in_array($llm_provider, $allowedProviders, true)) {
    $llm_provider = 'no_ai';
}

$llm_provider = mysqli_real_escape_string($GameMonetizeConnect, $llm_provider);

$openai_api_key = chatgptPostText($GameMonetizeConnect, 'openai_api_key');
$deepseek_api_key = chatgptPostText($GameMonetizeConnect, 'deepseek_api_key');
$mimo_api_key = chatgptPostText($GameMonetizeConnect, 'mimo_api_key');
$gemini_api_key = chatgptPostText($GameMonetizeConnect, 'gemini_api_key');
$groq_api_key = chatgptPostText($GameMonetizeConnect, 'groq_api_key');
$openrouter_api_key = chatgptPostText($GameMonetizeConnect, 'openrouter_api_key');
$cloudflare_api_token = chatgptPostText($GameMonetizeConnect, 'cloudflare_api_token');
$cloudflare_account_id = chatgptPostText($GameMonetizeConnect, 'cloudflare_account_id');
$cerebras_api_key = chatgptPostText($GameMonetizeConnect, 'cerebras_api_key');
$huggingface_api_key = chatgptPostText($GameMonetizeConnect, 'huggingface_api_key');

$cms_ai_key = chatgptPostText($GameMonetizeConnect, 'cms_ai_key');
$cms_ai_domain = chatgptPostText($GameMonetizeConnect, 'cms_ai_domain');
$cms_ai_registered = !empty($cms_ai_key) ? 1 : 0;

$template_game = chatgptPostText($GameMonetizeConnect, 'template_game');
$template_category = chatgptPostText($GameMonetizeConnect, 'template_category');
$template_tags = chatgptPostText($GameMonetizeConnect, 'template_tags');


$random_words_before_tags = chatgptPostText($GameMonetizeConnect, 'random_words_before_tags');
$random_words_after_tags = chatgptPostText($GameMonetizeConnect, 'random_words_after_tags');

$chatgpt_model = chatgptPostText($GameMonetizeConnect, 'chatgpt_model');
$maximum_words = chatgptPostInt('maximum_words', 0);
$rewrite_old_games_limit = chatgptPostInt('rewrite_old_games_limit', 1);

/*
|--------------------------------------------------------------------------
| Save settings
|--------------------------------------------------------------------------
*/

// Older forms may still submit these prompts.
$optionalPromptUpdates = '';
foreach (['template_footer', 'template_blog', 'template_blog_tag', 'template_blog_title', 'template_blog_related_box'] as $field) {
    if (isset($_POST[$field])) {
        $value = chatgptPostText($GameMonetizeConnect, $field);
        $optionalPromptUpdates .= "`{$field}` = '{$value}', ";
    }
}

$save = $GameMonetizeConnect->query("
    UPDATE `{$tableSafe}`
    SET {$optionalPromptUpdates}
        `llm_provider` = '{$llm_provider}',
        `openai_api_key` = '{$openai_api_key}',
        `deepseek_api_key` = '{$deepseek_api_key}',
        `mimo_api_key` = '{$mimo_api_key}',
        `gemini_api_key` = '{$gemini_api_key}',
        `groq_api_key` = '{$groq_api_key}',
        `openrouter_api_key` = '{$openrouter_api_key}',
        `cloudflare_api_token` = '{$cloudflare_api_token}',
        `cloudflare_account_id` = '{$cloudflare_account_id}',
        `cerebras_api_key` = '{$cerebras_api_key}',
        `huggingface_api_key` = '{$huggingface_api_key}',

        `cms_ai_key` = '{$cms_ai_key}',
        `cms_ai_domain` = '{$cms_ai_domain}',
        `cms_ai_registered` = '{$cms_ai_registered}',

        `template_game` = '{$template_game}',
        `template_category` = '{$template_category}',
        `template_tags` = '{$template_tags}',
        `random_words_before_tags` = '{$random_words_before_tags}',
        `random_words_after_tags` = '{$random_words_after_tags}',
        `chatgpt_model` = '{$chatgpt_model}',
        `maximum_words` = '{$maximum_words}',
        `rewrite_old_games_limit` = '{$rewrite_old_games_limit}'
    WHERE `id` = 1
");

if (!$save) {
    $data['status'] = 400;
    $data['error_message'] = mysqli_error($GameMonetizeConnect);
    return;
}

$data['status'] = 200;
$data['success_message'] = $lang['chatgpt_saved'] ?? 'ChatGPT settings saved successfully.';
