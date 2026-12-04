<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Reads the JSON body of a request.
 * PHP fills $_POST only for HTML forms, not for JSON, so we decode php://input ourselves.
 */
final class Request
{
    private static ?array $body = null;

    public static function body(): array
    {
        if (self::$body === null) {
            self::$body = self::decode((string) file_get_contents('php://input'));
        }

        return self::$body;
    }

    /**
     * Turn a raw JSON string into an array. Empty or invalid JSON stops with 400,
     * because the client sent something we can't read at all.
     */
    public static function decode(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            Response::error('The request body must be a JSON object.', 400);
        }

        return $data;
    }
}
