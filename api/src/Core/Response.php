<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sends JSON responses and ends the request.
 * Every answer of the API goes through here, so the format is always the same.
 */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * 204 No Content, e.g. after a successful DELETE.
     */
    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    /**
     * Error format used by the whole API:
     * { "message": "...", "errors": { "field": "..." } }
     *
     * @param array<string, string> $errors
     */
    public static function error(string $message, int $status, array $errors = []): never
    {
        $body = ['message' => $message];
        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        self::json($body, $status);
    }
}
