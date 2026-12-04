<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Starts the PHP session with safe cookie settings.
 *
 * Why a session cookie and not a JWT in localStorage:
 * an HttpOnly cookie can't be read by JavaScript, so an XSS bug can't steal the login.
 * The React app and the API run on the same origin, so the browser sends the cookie automatically.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('invoice_session');
            session_start([
                'cookie_httponly' => true,   // not readable from JavaScript
                'cookie_samesite' => 'Lax',  // not sent with POST requests from other sites
                'use_strict_mode' => true,   // ignore session ids the server didn't create
            ]);
        }
    }
}
