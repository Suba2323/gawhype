<?php
$requestPath = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));

// The built-in PHP server ignores .htaccess, so block dotfiles here as well.
foreach (explode('/', $requestPath) as $segment) {
    if ($segment !== '' && str_starts_with($segment, '.')) {
        http_response_code(404);
        exit;
    }
}

return false;
