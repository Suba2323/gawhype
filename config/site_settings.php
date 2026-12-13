<?php

require_once __DIR__ . '/database.php';

/**
 * Small key/value settings store used by the public Instagram section.
 * Missing tables or database errors fall back to safe defaults so the
 * public website keeps working.
 */
function siteSettings(): array
{
    static $settings = null;

    if (is_array($settings)) {
        return $settings;
    }

    $settings = [];

    try {
        $conn = db();
        $result = $conn->query('SELECT setting_key, setting_value FROM site_settings');
        while ($row = $result->fetch_assoc()) {
            $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    } catch (Throwable $error) {
        error_log('Site settings read failed: ' . $error->getMessage());
    }

    return $settings;
}

function siteSetting(string $key, string $default = ''): string
{
    $settings = siteSettings();
    return array_key_exists($key, $settings) ? (string) $settings[$key] : $default;
}

function siteSafeUrl(string $url, string $fallback = ''): string
{
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }

    $parts = parse_url($url);
    if ($parts === false || empty($parts['host']) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)) {
        return $fallback;
    }

    return $url;
}

function instagramSettings(): array
{
    static $cached = null;

    if (is_array($cached)) {
        return $cached;
    }

    $defaultProfile = 'https://www.instagram.com/';
    $profile = siteSafeUrl(siteSetting('instagram_profile_url', $defaultProfile), $defaultProfile);
    $explore = siteSafeUrl(siteSetting('instagram_explore_url', $profile), $profile);
    $enabled = siteSetting('instagram_enabled', '1') === '1';

    return $cached = [
        'profile_url' => $profile,
        'explore_url' => $explore,
        'enabled' => $enabled,
    ];
}
