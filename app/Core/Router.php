<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Maps a URL to a controller method.
 *
 * Routes are declared in routes/web.php:
 *   $router->get('/logs/{id}', [LogController::class, 'show']);
 *
 * {id} placeholders only match digits and are passed to the method as integers.
 * Every route requires a logged-in user unless it is declared with ['guest' => true].
 * Every POST route is checked for a valid CSRF token before the controller runs.
 */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    private function add(string $method, string $path, array $handler, array $options): void
    {
        // "/logs/{id}" becomes the regular expression "#^/logs/(\d+)$#"
        $pattern = '#^' . preg_replace('#\{[A-Za-z_]+\}#', '(\d+)', $path) . '$#';

        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'guest'   => $options['guest'] ?? false,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $pathExists = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            $pathExists = true;
            if ($route['method'] !== $method) {
                continue;
            }

            if (!$route['guest'] && !Auth::check()) {
                redirect('/login');
            }

            if ($method === 'POST' && !Csrf::isValid($_POST['_token'] ?? null)) {
                // 400 rather than the non-standard 419: Apache turns unknown codes into 500.
                abort(400, "Le formulaire a expiré. Rechargez la page et recommencez.");
            }

            [$controllerClass, $action] = $route['handler'];
            $parameters = array_map('intval', array_slice($matches, 1));

            (new $controllerClass())->$action(...$parameters);
            return;
        }

        if ($pathExists) {
            abort(405, "Cette action n'est pas disponible avec cette méthode.");
        }
        abort(404, "Cette page n'existe pas.");
    }

    /**
     * Extracts the application path from the requested URL.
     * Works both with "php -S" (app at the root) and with Apache in a sub-folder.
     */
    public static function currentPath(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);

        $basePath = base_path_url();
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }

        $path = '/' . trim($path, '/');
        return $path;
    }
}
