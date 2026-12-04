<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Reads configuration from environment variables with sensible defaults.
 */
final class Config
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }

    /**
     * @return array{host: string, port: int, name: string, user: string, pass: string}
     */
    public static function database(): array
    {
        return [
            'host' => self::get('DB_HOST', '127.0.0.1'),
            'port' => (int) self::get('DB_PORT', '3306'),
            'name' => self::get('DB_NAME', 'invoice_app'),
            'user' => self::get('DB_USER', 'invoice'),
            'pass' => self::get('DB_PASS', 'invoice'),
        ];
    }

    public static function isDebug(): bool
    {
        return self::get('APP_DEBUG', 'false') === 'true';
    }
}
