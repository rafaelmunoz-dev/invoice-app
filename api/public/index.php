<?php

declare(strict_types=1);

/*
 * Front controller: every API request goes through this file.
 */

use App\Controllers\AuthController;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';

// PHP warnings printed into the output would break the JSON. So we never print errors,
// we turn every warning into an exception and answer with a clean JSON error instead.
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    error_log((string) $e); // full details go to the server log, not to the client
    Response::error(Config::isDebug() ? $e->getMessage() : 'Something went wrong on the server.', 500);
});

Session::start();

$method = $_SERVER['REQUEST_METHOD'];

// One central check for all requests that change data, so no endpoint can forget it.
if (Csrf::needsCheck($method)) {
    Csrf::check();
}

$auth = new AuthController();

$router = new Router();

$router->get('/api/csrf', [$auth, 'csrf']);
$router->post('/api/register', [$auth, 'register']);
$router->post('/api/login', [$auth, 'login']);
$router->post('/api/logout', [$auth, 'logout']);
$router->get('/api/me', [$auth, 'me']);
$router->put('/api/me', [$auth, 'updateMe']);

$router->dispatch($method, $_SERVER['REQUEST_URI']);
