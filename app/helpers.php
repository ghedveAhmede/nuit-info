<?php

declare(strict_types=1);

/**
 * Small global helper functions used by controllers and views.
 */

use App\Core\HttpException;
use App\Core\View;

/** Escapes text for HTML output. Use it for every value printed in a view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Reads a configuration value with "file.key" notation: config('app.name').
 * config('database') returns the whole file.
 */
function config(string $key): mixed
{
    static $loaded = [];

    $parts = explode('.', $key, 2);
    $file = $parts[0];
    if (!isset($loaded[$file])) {
        $loaded[$file] = require BASE_PATH . "/config/$file.php";
    }

    return isset($parts[1]) ? ($loaded[$file][$parts[1]] ?? null) : $loaded[$file];
}

/**
 * URL prefix when the app is served from a sub-folder. Three cases:
 *   php -S, or a virtual host on public/   => ""
 *   http://localhost/logwatch/public/...   => "/logwatch/public"
 *   http://localhost/logwatch/...          => "/logwatch"  (the root .htaccess forwards to public/)
 */
function base_path_url(): string
{
    $scriptDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $requestPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

    // Last case: the visitor never typed "/public", so it must not appear in our URLs either.
    $isRequestedThroughPublic = $requestPath === $scriptDirectory || str_starts_with($requestPath, $scriptDirectory . '/');
    if (!$isRequestedThroughPublic && str_ends_with($scriptDirectory, '/public')) {
        return substr($scriptDirectory, 0, -strlen('/public'));
    }
    return $scriptDirectory;
}

/** Builds an application URL: url('/logs', ['severity' => 'critical']). */
function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, fn ($value) => $value !== null && $value !== '');
    $queryString = $query ? '?' . http_build_query($query) : '';
    return base_path_url() . $path . $queryString;
}

function asset(string $path): string
{
    return base_path_url() . '/assets/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function abort(int $statusCode, string $message): never
{
    throw new HttpException($statusCode, $message);
}

function partial(string $view, array $data = []): string
{
    return View::partial($view, $data);
}

/** Returns the old form value after a failed validation, or the default. */
function old(array $old, string $field, mixed $default = ''): string
{
    return (string) ($old[$field] ?? $default);
}

/** True when the current page belongs to the given navigation section. */
function is_active_section(string $prefix): bool
{
    $path = App\Core\Router::currentPath();
    return $prefix === '/' ? $path === '/' : str_starts_with($path, $prefix);
}

/** "03/12 22:14" style date for tables. */
function format_datetime(?string $value, string $format = 'd/m/Y H:i'): string
{
    return $value ? date($format, strtotime($value)) : '—';
}

/** Human readable elapsed time in French: "il y a 5 min". */
function time_ago(?string $value): string
{
    if ($value === null) {
        return '—';
    }
    $seconds = time() - strtotime($value);
    return match (true) {
        $seconds < 60     => "à l'instant",
        $seconds < 3600   => 'il y a ' . intdiv($seconds, 60) . ' min',
        $seconds < 86400  => 'il y a ' . intdiv($seconds, 3600) . ' h',
        $seconds < 172800 => 'hier',
        default           => 'il y a ' . intdiv($seconds, 86400) . ' j',
    };
}

/** Duration between two dates as "2 h 15 min" or "3 j 4 h". */
function format_duration(int $minutes): string
{
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    if ($minutes < 1440) {
        return intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    }
    return intdiv($minutes, 1440) . ' j ' . intdiv($minutes % 1440, 60) . ' h';
}

/**
 * Coloured label for a severity or a status: badge('sev', 'critical', 'Critique').
 * The CSS class badge--sev-critical holds the colours (see public/assets/css/app.css).
 */
function badge(string $group, string $value, string $label): string
{
    return '<span class="badge badge--' . e($group) . '-' . e($value) . '">' . e($label) . '</span>';
}

/** Error message under a form field, linked to the field for screen readers. */
function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field__error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>';
}

/** Attributes that mark a field as invalid: aria-invalid + aria-describedby. */
function invalid_attributes(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"' : '';
}

/** Renders <option> tags; $options is value => label. */
function select_options(array $options, string $selected, ?string $emptyLabel = null): string
{
    $html = $emptyLabel !== null ? '<option value="">' . e($emptyLabel) . '</option>' : '';
    foreach ($options as $value => $label) {
        $isSelected = (string) $value === $selected ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $isSelected . '>' . e($label) . '</option>';
    }
    return $html;
}

/** French plural helper: plural(3, 'erreur', 'erreurs') => "3 erreurs". */
function plural(int $count, string $singular, string $pluralForm): string
{
    return $count . ' ' . ($count > 1 ? $pluralForm : $singular);
}
