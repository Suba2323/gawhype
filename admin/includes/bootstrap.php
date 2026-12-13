<?php

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/admin.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/site_settings.php';

startAppSession();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');

const ADMIN_PER_PAGE = 20;

function adminEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adminDate(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '—' : date('M j, Y', $timestamp);
}

function adminTime(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '—' : date('g:i A', $timestamp);
}

function adminDateTime(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? '—' : date('M j, Y · g:i A', $timestamp);
}

function adminFormatNumber(int|float|string|null $value): string
{
    return number_format((float) ($value ?? 0));
}

function adminTruncate(?string $value, int $length = 48): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') {
        return '—';
    }

    if (function_exists('mb_strlen') && mb_strlen($value) > $length) {
        return mb_substr($value, 0, $length - 1) . '…';
    }

    if (!function_exists('mb_strlen') && strlen($value) > $length) {
        return substr($value, 0, $length - 1) . '…';
    }

    return $value;
}

function adminActivityLabel(string $type): array
{
    return [
        'login' => ['Signed in', 'badge-success'],
        'restricted_access' => ['Member page access', 'badge-neutral'],
        'video_click' => ['Video button click', 'badge-rose'],
        'video_view' => ['Video watched', 'badge-plum'],
        'instagram_click' => ['Instagram click', 'badge-pink'],
        'feature_access' => ['Feature access', 'badge-info'],
    ][$type] ?? [ucwords(str_replace('_', ' ', $type)), 'badge-neutral'];
}

function adminUserStatus(?string $lastLogin): array
{
    if (!$lastLogin) {
        return ['Never signed in', 'badge-neutral'];
    }

    $timestamp = strtotime($lastLogin);
    if ($timestamp !== false && $timestamp >= strtotime('-30 days')) {
        return ['Active', 'badge-success'];
    }

    return ['Inactive', 'badge-warning'];
}

function adminIsPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function adminRedirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function adminSafeAdminRedirect(?string $target, string $default = 'dashboard.php'): string
{
    $target = trim((string) $target);
    if ($target === '' || str_contains($target, '..') || str_contains($target, '\\') || str_contains($target, '://')) {
        return $default;
    }

    $path = (string) (parse_url($target, PHP_URL_PATH) ?? '');
    $path = basename($path);

    return in_array($path, adminPageWhitelist(), true) ? $path : $default;
}

function adminCsrfToken(): string
{
    if (empty($_SESSION['admin_csrf_token']) || !is_string($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function adminCsrfField(): string
{
    return '<input type="hidden" name="_token" value="' . adminEscape(adminCsrfToken()) . '">';
}

function adminVerifyCsrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(adminCsrfToken(), $token)) {
        http_response_code(419);
        header('Content-Type: text/html; charset=utf-8');
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Session expired | GAWHYPE Admin</title>
            <style>
                body { display: grid; min-height: 100vh; margin: 0; place-items: center; background: #fff9f6; color: #342733; font-family: 'Segoe UI', Arial, sans-serif; }
                .card { width: min(440px, calc(100% - 40px)); padding: 38px 32px; border: 1px solid #eadde4; border-radius: 22px; background: #fff; box-shadow: 0 20px 50px rgba(72, 24, 55, .10); text-align: center; }
                h1 { margin: 0 0 10px; color: #481837; font-size: 24px; }
                p { margin: 0 0 22px; color: #756974; line-height: 1.65; }
                a { display: inline-flex; min-height: 44px; align-items: center; padding: 0 20px; border-radius: 999px; background: #741f4e; color: #fff; font-weight: 700; text-decoration: none; }
            </style>
        </head>
        <body>
            <main class="card">
                <h1>Session expired</h1>
                <p>Your security token is no longer valid. Go back, refresh the page, and try again.</p>
                <a href="dashboard.php">Return to dashboard</a>
            </main>
        </body>
        </html>
        <?php
        exit;
    }
}

function adminFlash(string $type, string $message): void
{
    $_SESSION['admin_flashes'][] = [
        'type' => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function adminTakeFlashes(): array
{
    $flashes = $_SESSION['admin_flashes'] ?? [];
    unset($_SESSION['admin_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function adminPageNumber(): int
{
    $page = (int) ($_GET['page'] ?? 1);
    return max(1, $page);
}

function adminPagination(int $page, int $totalPages, array $params = []): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $page = min(max(1, $page), $totalPages);
    $link = static function (int $target) use ($params): string {
        $params['page'] = $target;
        return '?' . http_build_query($params);
    };

    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);

    $html = '<nav class="pagination" aria-label="Pagination">';
    $html .= $page > 1
        ? '<a class="page-btn" href="' . adminEscape($link($page - 1)) . '" aria-label="Previous page">‹</a>'
        : '<span class="page-btn is-disabled" aria-hidden="true">‹</span>';

    if ($start > 1) {
        $html .= '<a class="page-btn" href="' . adminEscape($link(1)) . '">1</a>';
        if ($start > 2) {
            $html .= '<span class="page-gap">…</span>';
        }
    }

    for ($number = $start; $number <= $end; $number++) {
        $html .= $number === $page
            ? '<span class="page-btn is-current" aria-current="page">' . $number . '</span>'
            : '<a class="page-btn" href="' . adminEscape($link($number)) . '">' . $number . '</a>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<span class="page-gap">…</span>';
        }
        $html .= '<a class="page-btn" href="' . adminEscape($link($totalPages)) . '">' . $totalPages . '</a>';
    }

    $html .= $page < $totalPages
        ? '<a class="page-btn" href="' . adminEscape($link($page + 1)) . '" aria-label="Next page">›</a>'
        : '<span class="page-btn is-disabled" aria-hidden="true">›</span>';

    $html .= '</nav>';

    return $html;
}

function adminValidDate(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date) {
        return null;
    }

    $errors = DateTimeImmutable::getLastErrors();
    if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
        return null;
    }

    return $date->format('Y-m-d');
}

function adminUrlIsSafe(?string $url): bool
{
    $url = trim((string) $url);
    if ($url === '' || strlen($url) > 500) {
        return false;
    }

    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return false;
    }

    return in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true);
}

/**
 * Build a prepared statement with a dynamic WHERE clause.
 * $types and $values must stay aligned.
 */
function adminPrepare(mysqli $conn, string $sql, string $types = '', array $values = []): mysqli_stmt
{
    $statement = $conn->prepare($sql);
    if ($types !== '' && $values !== []) {
        $statement->bind_param($types, ...$values);
    }
    return $statement;
}
