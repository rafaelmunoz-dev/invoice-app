<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidDataHasNoErrors(): void
    {
        $v = (new Validator(['email' => 'mia@example.com', 'name' => 'Mia']))
            ->required('email', 'Email')
            ->email('email', 'Email')
            ->required('name', 'Name');

        $this->assertFalse($v->fails());
    }

    public function testRequiredTreatsSpacesAsEmpty(): void
    {
        $v = (new Validator(['name' => '   ']))->required('name', 'Name');

        $this->assertSame('Name is required.', $v->errors()['name']);
    }

    public function testNonStringJsonValuesCountAsEmpty(): void
    {
        // JSON can contain arrays, numbers or null. Text fields must be strings.
        $v = (new Validator(['a' => ['x'], 'b' => 123, 'c' => null, 'd' => true]))
            ->required('a', 'A')->required('b', 'B')->required('c', 'C')->required('d', 'D');

        $this->assertCount(4, $v->errors());
    }

    public function testMinAndMaxCountCharacters(): void
    {
        $v = (new Validator(['short' => 'abc', 'name' => 'Müller']))
            ->min('short', 5, 'Short')
            ->max('name', 6, 'Name'); // 6 characters, 7 bytes

        $this->assertArrayHasKey('short', $v->errors());
        $this->assertArrayNotHasKey('name', $v->errors());
    }

    public function testPatternChecksFormatButSkipsEmptyValues(): void
    {
        $iban = '/^[A-Z]{2}[0-9]{2}[A-Z0-9]{10,30}$/';

        $this->assertFalse((new Validator(['iban' => 'DE89370400440532013000']))->pattern('iban', $iban, 'bad')->fails());
        $this->assertTrue((new Validator(['iban' => 'not-an-iban']))->pattern('iban', $iban, 'bad')->fails());
        $this->assertFalse((new Validator(['iban' => '']))->pattern('iban', $iban, 'bad')->fails());
    }

    public function testSameComparesTwoFields(): void
    {
        $v = (new Validator(['password' => 'secret123', 'password_confirmation' => 'secret124']))
            ->same('password_confirmation', 'password', 'Password confirmation');

        $this->assertTrue($v->fails());
    }

    public function testAddErrorKeepsOnlyFirstErrorPerField(): void
    {
        $v = (new Validator(['email' => '']))->required('email', 'Email');
        $v->addError('email', 'This email is already registered.');

        $this->assertSame('Email is required.', $v->errors()['email']);
    }
}
