<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testInputReturnsStringsOnly(): void
    {
        $data = ['name' => 'Mia', 'tags' => ['a'], 'age' => 30];

        $this->assertSame('Mia', input($data, 'name'));
        $this->assertSame('', input($data, 'tags'));
        $this->assertSame('', input($data, 'age'));
        $this->assertSame('', input($data, 'missing'));
    }
}
