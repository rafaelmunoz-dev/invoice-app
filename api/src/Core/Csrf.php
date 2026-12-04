<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protects the API against cross-site request forgery.
 *
 * The React app gets the token from GET /api/csrf and sends it back in the
 * "X-CSRF-Token" header with every request that changes data.
 * Another website can make the browser send our cookie, but it can't read the token,
 * so it can't build a valid request.
 */
final class Csrf
{
    public const HEADER = 'HTTP_X_CSRF_TOKEN'; // how PHP names the "X-CSRF-Token" header in $_SERVER

    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION['_csrf'])
            && hash_equals($_SESSION['_csrf'], $token); // constant time, no timing attacks
    }

    /**
     * GET requests only read data, so they don't need a token.
     */
    public static function needsCheck(string $method): bool
    {
        return in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
    }

    public static function check(): void
    {
        if (!self::verify($_SERVER[self::HEADER] ?? null)) {
            Response::error('Invalid or missing CSRF token. Please reload the page.', 403);
        }
    }
}
