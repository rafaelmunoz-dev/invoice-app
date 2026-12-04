<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testDecodesJsonObject(): void
    {
        $this->assertSame(['name' => 'Mia', 'items' => [1, 2]], Request::decode('{"name":"Mia","items":[1,2]}'));
    }

    public function testEmptyBodyIsEmptyArray(): void
    {
        $this->assertSame([], Request::decode(''));
        $this->assertSame([], Request::decode("  \n"));
    }
}
