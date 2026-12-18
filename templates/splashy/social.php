<?php
function splashy_social_platforms(): array
{
    return [
        'tiktok' => ['TikTok', ['tiktok.com']],
        'youtube' => ['YouTube', ['youtube.com']],
        'instagram' => ['Instagram', ['instagram.com']],
        'discord' => ['Discord', ['discord.com', 'discord.gg']],
        'facebook' => ['Facebook', ['facebook.com', 'fb.com']],
        'x' => ['X', ['x.com', 'twitter.com']],
    ];
}
function splashy_social_url($value, array $domains): ?string
{
    if (!is_string($value)) return null;
    $value = trim($value);
    if ($value === '') return '';
    if (strlen($value) > 400 || filter_var($value, FILTER_VALIDATE_URL) === false) return null;
    $parts = parse_url($value);
    if (strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) return null;
    $host = strtolower($parts['host'] ?? '');
    foreach ($domains as $domain) {
        if ($host === $domain || str_ends_with($host, '.'.$domain)) return $value;
    }
    return null;
}
