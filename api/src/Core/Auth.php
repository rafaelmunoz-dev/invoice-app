<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Session based login for the API.
 */
final class Auth
{
    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user === null && isset($_SESSION['user_id'])) {
            self::$user = User::find((int) $_SESSION['user_id']);
        }

        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function login(array $user): void
    {
        // A new session id after login prevents session fixation attacks.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
    }

    /**
     * Stop with 401 if nobody is logged in. Returns the user id, which every
     * query for clients and invoices needs.
     */
    public static function requireId(): int
    {
        $id = self::id();

        if ($id === null) {
            Response::error('Please log in.', 401);
        }

        return $id;
    }
}
