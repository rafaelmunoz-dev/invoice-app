<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testCompileTurnsParametersIntoNamedGroups(): void
    {
        $this->assertSame('#^/api/clients/(?P<id>[0-9]+)$#', Router::compile('/api/clients/{id}'));
    }

    public function testMatchesEveryHttpMethod(): void
    {
        $router = new Router();
        $router->get('/api/clients/{id}', static fn () => 'show');
        $router->put('/api/clients/{id}', static fn () => 'update');
        $router->patch('/api/clients/{id}', static fn () => 'patch');
        $router->delete('/api/clients/{id}', static fn () => 'destroy');

        foreach (['GET' => 'show', 'PUT' => 'update', 'PATCH' => 'patch', 'DELETE' => 'destroy'] as $method => $expected) {
            $match = $router->match($method, '/api/clients/7');

            $this->assertSame(200, $match['status'], $method);
            $this->assertSame($expected, ($match['handler'])());
            $this->assertSame(['id' => '7'], $match['params']);
        }
    }

    public function testUnknownPathIs404(): void
    {
        $router = new Router();
        $router->get('/api/clients', static fn () => 'index');

        $this->assertSame(404, $router->match('GET', '/api/nope')['status']);
    }

    public function testKnownPathWithWrongMethodIs405(): void
    {
        $router = new Router();
        $router->get('/api/clients', static fn () => 'index');

        $this->assertSame(405, $router->match('DELETE', '/api/clients')['status']);
    }

    public function testIgnoresQueryStringAndTrailingSlash(): void
    {
        $router = new Router();
        $router->get('/api/invoices', static fn () => 'index');

        $this->assertSame(200, $router->match('GET', '/api/invoices/?status=paid&q=RE-2026')['status']);
    }

    public function testParametersMustBeNumeric(): void
    {
        $router = new Router();
        $router->get('/api/invoices/{id}', static fn () => 'show');

        $this->assertSame(404, $router->match('GET', '/api/invoices/abc')['status']);
        $this->assertSame(404, $router->match('GET', '/api/invoices/1;DROP')['status']);
    }
}
