<?php

/**
 * Helpers for safe "return to the page you came from" redirects.
 * Only known pages in this project may be used as a redirect target.
 */

function appBasePath(): string
{
    static $basePath = null;
    if ($basePath !== null) {
        return $basePath;
    }

    $appDirectory = realpath(dirname(__DIR__));
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));

    if ($appDirectory !== false && $documentRoot !== false) {
        $appDirectory = str_replace('\\', '/', $appDirectory);
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');

        if (strcasecmp($appDirectory, $documentRoot) === 0) {
            return $basePath = '';
        }

        if (stripos($appDirectory, $documentRoot . '/') === 0) {
            return $basePath = substr($appDirectory, strlen($documentRoot));
        }
    }

    $scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    return $basePath = $scriptDirectory === '/' ? '' : rtrim($scriptDirectory, '/');
}

function safeRedirectTarget(?string $target, string $default = 'index.php'): string
{
    $allowedPages = [
        'index.php',
        'topics.php',
        'articles.php',
        'resources.php',
        'research.php',
        'publications.php',
        'knowledge-collection.php',
        'women.php',
        'learning.php',
        'involved.php',
        'about.php',
        'videos.php',
        'instagram.php',
        'admin/dashboard.php',
    ];

    $target = trim((string) $target);
    if ($target === '' || strlen($target) > 512) {
        return $default;
    }

    // Reject control characters, backslashes, protocol-relative URLs and schemes.
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $target) || str_starts_with($target, '//') || str_contains($target, '://')) {
        return $default;
    }

    $parts = parse_url($target);
    if ($parts === false
        || isset($parts['scheme'])
        || isset($parts['host'])
        || isset($parts['port'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['fragment'])
    ) {
        return $default;
    }

    $path = (string) ($parts['path'] ?? '');
    if ($path === '' || str_starts_with($path, '/')) {
        return $default;
    }

    $segments = explode('/', $path);
    foreach ($segments as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..') {
            return $default;
        }
    }

    if (!in_array($path, $allowedPages, true)) {
        return $default;
    }

    $query = (string) ($parts['query'] ?? '');
    if ($query !== '' && !preg_match('/^[A-Za-z0-9_\-=&%.+]*$/', $query)) {
        return $default;
    }

    return $query === '' ? $path : $path . '?' . $query;
}

function currentRelativeDestination(): string
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $requestPath = rawurldecode((string) (parse_url($requestUri, PHP_URL_PATH) ?: '/'));
    $query = (string) (parse_url($requestUri, PHP_URL_QUERY) ?? '');
    $basePath = appBasePath();

    if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
        $requestPath = substr($requestPath, strlen($basePath));
    }

    $requestPath = ltrim($requestPath, '/');
    $target = $requestPath . ($query !== '' ? '?' . $query : '');

    return safeRedirectTarget($target, 'index.php');
}

function redirectParam(): ?string
{
    return isset($_GET['redirect']) && is_string($_GET['redirect']) ? $_GET['redirect'] : null;
}

function loginUrlWithRedirect(?string $target = null): string
{
    $safeTarget = safeRedirectTarget($target, 'index.php');
    return $safeTarget === 'index.php'
        ? 'login.php'
        : 'login.php?redirect=' . rawurlencode($safeTarget);
}

function registerUrlWithRedirect(?string $target = null): string
{
    $safeTarget = safeRedirectTarget($target, 'index.php');
    return $safeTarget === 'index.php'
        ? 'register.php'
        : 'register.php?redirect=' . rawurlencode($safeTarget);
}
