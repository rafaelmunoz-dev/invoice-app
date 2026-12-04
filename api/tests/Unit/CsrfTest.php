<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        // A plain array is enough to act as the session in these tests.
        $_SESSION = [];
    }

    public function testTokenIsCreatedOnceAndReused(): void
    {
        $token = Csrf::token();

        $this->assertSame(64, strlen($token)); // 32 random bytes as hex
        $this->assertSame($token, Csrf::token());
    }

    public function testVerify(): void
    {
        $token = Csrf::token();

        $this->assertTrue(Csrf::verify($token));
        $this->assertFalse(Csrf::verify('wrong'));
        $this->assertFalse(Csrf::verify(null));
    }

    public function testVerifyFailsWithoutSessionToken(): void
    {
        $this->assertFalse(Csrf::verify('anything'));
    }

    public function testOnlyChangingMethodsNeedTheToken(): void
    {
        $this->assertFalse(Csrf::needsCheck('GET'));
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->assertTrue(Csrf::needsCheck($method), $method);
        }
    }
}
