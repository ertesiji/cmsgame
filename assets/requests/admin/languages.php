<?php

if (!defined('R_PILOT')) {
    exit();
}

require_once ABSPATH . 'assets/includes/language-manager.php';
list($storageReady, $storageMessage) = gmLanguageManagerEnsure($GameMonetizeConnect);
if (!$storageReady) {
    $data['status'] = 500;
    $data['error_message'] = $storageMessage;
    return;
}

$action = strtolower(trim((string)($_POST['language_action'] ?? 'save')));
$code = gmLanguageManagerCode($_POST['language_code'] ?? '');
$name = trim((string)($_POST['language_name'] ?? ''));
$translations = isset($_POST['translations']) && is_array($_POST['translations'])
    ? $_POST['translations']
    : array();

if ($action === 'ai_translate') {
    if ($code === '' || $name === '') {
        $data['status'] = 400;
        $data['error_message'] = 'Enter the language name and code before using AI.';
        return;
    }
    list($ok, $translated, $message) = gmLanguageManagerAiTranslate($GameMonetizeConnect, $code, $name, $translations);
    $data['status'] = $ok ? 200 : 422;
    if ($ok) {
        $data['success_message'] = $message;
        $data['translations'] = $translated;
    } else {
        $data['error_message'] = $message;
    }
    return;
}

$activate = $action === 'save_activate';
list($ok, $message) = gmLanguageManagerSave($GameMonetizeConnect, $code, $name, $translations, $activate);
$data['status'] = $ok ? 200 : 422;
if ($ok) {
    $data['success_message'] = $message;
    $data['active_language'] = $activate ? $code : (string)($config['language'] ?? 'english');
} else {
    $data['error_message'] = $message;
}

