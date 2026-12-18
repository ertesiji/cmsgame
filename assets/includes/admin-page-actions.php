<?php
/**
 * Place the current page's edit link in a fixed corner for CMS administrators.
 */
function gmPlacePageEditAction(string $html, array $pageData, string $page, array $rows): string
{
    if (!is_logged() || !is_admin() || http_response_code() >= 400) {
        return $html;
    }

    $actions = [
        'play' => ['game', 'games', 'game_id', 'Edit Game'],
        'tagspage' => ['tag', 'tags', 'id', 'Edit Tag'],
        'categories' => ['category', 'categories', 'id', 'Edit Category'],
        'blogs' => ['blog', 'blogs', 'id', 'Edit Blog'],
    ];
    if (!isset($actions[$page])) {
        return $html;
    }

    [$type, $route, $key, $label] = $actions[$page];
    if ($page !== 'play' && empty($_GET[$type])) {
        return $html;
    }
    $old = (string) ($pageData['edit_' . $type . '_button'] ?? '');
    $id = (int) ($rows[$type][$key] ?? 0);
    if ($old !== '' && preg_match('~/admin/' . $route . '/edit/([1-9][0-9]*)[\x22\x27]~', $old, $existing)) {
        $id = (int) $existing[1];
    }
    if ($id <= 0) {
        return $html;
    }

    $link = '<div class="gm-admin-page-tools" aria-label="Page administration"'
        . ' style="position:fixed;right:max(12px,env(safe-area-inset-right));'
        . 'bottom:max(12px,env(safe-area-inset-bottom));z-index:2147483647;pointer-events:none;">'
        . '<a href="/admin/' . $route . '/edit/' . $id . '" target="_blank" rel="noopener"'
        . ' style="pointer-events:auto;display:inline-flex;align-items:center;min-height:36px;padding:7px 12px;'
        . 'border-radius:8px;background:#6244ba;color:#fff;text-decoration:none;'
        . 'font:700 13px/1.2 system-ui,sans-serif;">' . $label . '</a></div>';

    if (strripos($html, '</body>') === false) {
        return $html;
    }
    if ($old !== '') {
        $html = str_replace($old, '', $html);
    }
    return substr_replace($html, $link, strripos($html, '</body>'), 0);
}
