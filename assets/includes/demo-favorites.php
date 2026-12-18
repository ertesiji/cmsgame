<?php
if (!defined('ABSPATH')) { exit; }

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo '[]';
    return;
}
$slug = $_GET['slug'] ?? '';
$rawIds = $_GET['ids'] ?? '';
if (is_string($slug) && preg_match('/\A[a-zA-Z0-9._-]{1,180}\z/', $slug)) {
    $where = 'game_name = ?';
    $values = [$slug];
} elseif (is_string($rawIds) && preg_match('/\A[0-9,]{1,1200}\z/', $rawIds)) {
    $values = array_values(array_unique(array_filter(array_map('intval', array_slice(explode(',', $rawIds), 0, 100)))));
    $where = 'game_id IN (' . implode(',', array_fill(0, count($values), '?')) . ')';
}
if (empty($values)) { echo '[]'; return; }

$statement = $GameMonetizeConnect->prepare("SELECT game_id, game_name, name, image, import FROM gm_games WHERE published='1' AND $where LIMIT 100");
$statement->execute($values);
$result = [];
foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $game) {
    $result[] = [
        'id' => (int)$game['game_id'],
        'slug' => (string)$game['game_name'],
        'title' => (string)$game['name'],
        'url' => rtrim(siteUrl(), '/') . '/game/' . rawurlencode($game['game_name']),
        'image' => gameImageUrl($game['image'], $game['import']),
    ];
}
echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE);
