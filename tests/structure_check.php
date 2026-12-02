<?php

declare(strict_types=1);

/**
 * Static consistency check: no server or database needed.
 *
 *   php tests/structure_check.php
 *
 * Verifies that required project files exist, that every route points to an
 * existing controller method, that every view/partial referenced in the code
 * exists, and that every App\ class used can be autoloaded.
 */

require dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/TestCase.php';

use App\Core\Router;

section('Required files');

$requiredFiles = [
    'README.md', 'CLAUDE.md', 'CONTRIBUTING.md', '.gitignore', '.env.example',
    'bootstrap.php', 'config/app.php', 'config/database.php', 'routes/web.php',
    'database/schema.sql', 'database/seed.sql', 'database/install.php',
    'public/index.php', 'public/.htaccess', 'public/assets/css/app.css',
    'public/assets/js/app.js', 'public/assets/js/charts.js', 'public/assets/vendor/chart.umd.min.js',
    'docs/ARCHITECTURE.md', 'docs/DATABASE.md', 'docs/ADDING_A_MODULE.md',
    'storage/logs/.gitkeep', 'tests/TestCase.php', 'tests/Browser.php', 'tests/run.php',
    'tests/http_flow.php', 'tests/page_check.php', 'tests/structure_check.php',
];
test('all required files exist', function () use ($requiredFiles) {
    $missing = array_filter($requiredFiles, fn ($file) => !is_file(BASE_PATH . '/' . $file));
    check($missing === [], 'missing: ' . implode(', ', $missing));
});

test('.env is ignored by git', function () {
    check(str_contains(file_get_contents(BASE_PATH . '/.gitignore'), "\n.env\n") || str_starts_with(file_get_contents(BASE_PATH . '/.gitignore'), ".env\n")
        || preg_match('/^\.env$/m', file_get_contents(BASE_PATH . '/.gitignore')) === 1, '.env not in .gitignore');
});

test('.env.example declares every setting read by the code', function () {
    preg_match_all("/Env::get\('([A-Z_]+)'/", file_get_contents(BASE_PATH . '/config/app.php') . file_get_contents(BASE_PATH . '/config/database.php'), $matches);
    $example = file_get_contents(BASE_PATH . '/.env.example');
    foreach (array_unique($matches[1]) as $key) {
        check(str_contains($example, $key . '='), "$key missing from .env.example");
    }
});

section('Routes');

// Record routes without dispatching them.
$routeRecorder = new class {
    public array $routes = [];
    public function get(string $path, array $handler, array $options = []): void { $this->routes[] = ['GET', $path, $handler]; }
    public function post(string $path, array $handler, array $options = []): void { $this->routes[] = ['POST', $path, $handler]; }
};
(function ($router) { require BASE_PATH . '/routes/web.php'; })($routeRecorder);

test('every route points to an existing public controller method', function () use ($routeRecorder) {
    check(count($routeRecorder->routes) > 30, 'routes not loaded');
    foreach ($routeRecorder->routes as [$method, $path, [$class, $action]]) {
        check(class_exists($class), "$method $path: class $class not found");
        check(method_exists($class, $action) && (new ReflectionMethod($class, $action))->isPublic(), "$method $path: $class::$action missing");
        // The number of {placeholders} must match the method's parameters.
        $placeholders = preg_match_all('/\{[A-Za-z_]+\}/', $path);
        checkEquals($placeholders, (new ReflectionMethod($class, $action))->getNumberOfParameters(), "$method $path parameters");
    }
});

test('no two routes share the same method and path', function () use ($routeRecorder) {
    $keys = array_map(fn ($route) => $route[0] . ' ' . $route[1], $routeRecorder->routes);
    checkEquals([], array_values(array_diff_assoc($keys, array_unique($keys))));
});

test('every POST route is reachable by a form in the views', function () use ($routeRecorder) {
    $views = '';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/app/Views')) as $file) {
        if ($file->isFile()) {
            $views .= file_get_contents($file->getPathname());
        }
    }
    foreach ($routeRecorder->routes as [$method, $path]) {
        if ($method !== 'POST') {
            continue;
        }
        // "/logs/{id}/status" must appear as "/status')" or similar in some form action.
        $lastSegment = preg_replace('#.*/#', '/', preg_replace('#/\{[A-Za-z]+\}#', '', $path));
        check(str_contains($views, "method=\"post\"") && str_contains($views, $lastSegment), "no form found for POST $path");
    }
});

section('Views and classes');

$phpSource = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/app')) as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $phpSource[$file->getPathname()] = file_get_contents($file->getPathname());
    }
}

test('every rendered view and partial exists', function () use ($phpSource) {
    foreach ($phpSource as $path => $code) {
        preg_match_all("/(?:render|partial)\('([a-z\/\-]+)'/", $code, $matches);
        foreach ($matches[1] as $view) {
            check(is_file(BASE_PATH . "/app/Views/$view.php"), "view $view used in " . basename($path) . ' does not exist');
        }
    }
});

test('every App\\ class imported with "use" exists', function () use ($phpSource) {
    foreach ($phpSource as $path => $code) {
        preg_match_all('/^use (App\\\\[A-Za-z\\\\]+);/m', $code, $matches);
        foreach ($matches[1] as $class) {
            check(class_exists($class), "$class used in " . basename($path) . ' does not exist');
        }
    }
});

test('the current path helper works in a sub-folder install', function () {
    $_SERVER['SCRIPT_NAME'] = '/logwatch/public/index.php';
    $_SERVER['REQUEST_URI'] = '/logwatch/public/incidents/3?view=all';
    checkEquals('/incidents/3', Router::currentPath());
    checkEquals('/logwatch/public/logs?severity=critical', url('/logs', ['severity' => 'critical']));
});

finishTests();
