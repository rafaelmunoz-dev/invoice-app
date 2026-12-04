<?php

declare(strict_types=1);

/**
 * Read a text value from a request array ($_GET or the JSON body).
 * Someone can send {"email": ["x"]} or ?q[]=x to get an array instead of a string.
 * That would crash functions like trim(), so anything that is not a string is treated as empty.
 */
function input(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? $value : '';
}
