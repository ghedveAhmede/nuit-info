<?php

declare(strict_types=1);

/**
 * Front controller: every request goes through this file.
 */

use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

require dirname(__DIR__) . '/bootstrap.php';

// With "php -S", let the built-in server deliver real files (CSS, JS, images) itself.
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($requestedFile !== __FILE__ && is_file($requestedFile)) {
        return false;
    }
}

// Basic security headers.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

Session::start();

$router = new Router();
require BASE_PATH . '/routes/web.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], Router::currentPath());
} catch (HttpException $exception) {
    http_response_code($exception->statusCode);
    echo View::render('errors/error', [
        'pageTitle'  => 'Erreur ' . $exception->statusCode,
        'statusCode' => $exception->statusCode,
        'message'    => $exception->getMessage(),
    ], 'layouts/plain');
} catch (Throwable $exception) {
    // Unexpected problem (database down, bug...): log it, show a neutral page.
    log_exception($exception);
    http_response_code(500);
    $message = config('app.debug')
        ? $exception->getMessage()
        : "Une erreur interne est survenue. Elle a été enregistrée dans les journaux du serveur.";
    echo View::render('errors/error', ['pageTitle' => 'Erreur 500', 'statusCode' => 500, 'message' => $message], 'layouts/plain');
}
