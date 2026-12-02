<?php

declare(strict_types=1);

/**
 * Crawls every page reachable by links, for each role, and checks the HTML.
 *
 *   php tests/page_check.php http://127.0.0.1:8000
 *
 * Only GET requests are made, so no data is changed (the logout form is a POST).
 * For every page: HTTP 200, no PHP warning in the output, unique ids, one <h1>,
 * a label for every form field, a text for every button and link.
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/Browser.php';

if (defined('PAGE_CHECK_LIBRARY_ONLY')) {
    return;
}

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
requireRunningApplication($baseUrl);
$basePath = (string) parse_url($baseUrl, PHP_URL_PATH);

/** Problems found in one HTML page. */
function inspectHtml(string $html): array
{
    $problems = [];

    // With display_errors on, PHP prints messages like "<b>Warning</b>: ...".
    if (preg_match('/<b>(Fatal error|Warning|Notice|Deprecated|Parse error)<\/b>/', $html, $match)) {
        $problems[] = 'PHP ' . $match[1] . ' in output';
    }

    $document = new DOMDocument();
    libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8"?>' . $html);
    libxml_clear_errors();
    $xpath = new DOMXPath($document);

    $ids = [];
    foreach ($xpath->query('//*[@id]') as $element) {
        $id = $element->getAttribute('id');
        if (isset($ids[$id])) {
            $problems[] = "duplicate id \"$id\"";
        }
        $ids[$id] = true;
    }

    $h1Count = $xpath->query('//h1')->length;
    if ($h1Count !== 1) {
        $problems[] = "$h1Count <h1> elements";
    }

    // Every visible field needs a <label for>, a wrapping <label> or an aria-label.
    foreach ($xpath->query('//input[not(@type="hidden")] | //select | //textarea') as $field) {
        $id = $field->getAttribute('id');
        $hasLabel = ($id !== '' && $xpath->query("//label[@for='$id']")->length > 0)
            || $xpath->query('ancestor::label', $field)->length > 0
            || $field->hasAttribute('aria-label');
        if (!$hasLabel) {
            $problems[] = 'field without label: ' . ($field->getAttribute('name') ?: $field->nodeName);
        }
    }

    foreach ($xpath->query('//button | //a[@href]') as $control) {
        if (trim($control->textContent) === '' && !$control->hasAttribute('aria-label')) {
            $problems[] = 'empty ' . $control->nodeName . ' ' . $control->getAttribute('href');
        }
    }

    foreach ($xpath->query('//img[not(@alt)]') as $image) {
        $problems[] = 'image without alt';
    }

    if ($xpath->query('//html[@lang]')->length !== 1) {
        $problems[] = 'missing <html lang>';
    }

    return $problems;
}

/** Internal links of a page, relative to the application. */
function internalLinks(string $html, string $basePath): array
{
    preg_match_all('/href="([^"#]+)"/', $html, $matches);
    $links = [];
    foreach ($matches[1] as $href) {
        $href = html_entity_decode($href);
        if (str_starts_with($href, 'http') || str_starts_with($href, 'javascript:') || str_contains($href, '/assets/')) {
            continue;
        }
        if ($basePath !== '' && str_starts_with($href, $basePath)) {
            $href = substr($href, strlen($basePath));
        }
        $links[] = $href;
    }
    return $links;
}

foreach (['admin@logwatch.local', 'yanis@logwatch.local', 'hugo@logwatch.local'] as $email) {
    section("Crawl as $email");

    $browser = new Browser($baseUrl);
    $browser->login($email);

    $queue = ['/'];
    $visited = [];
    $problemsByPage = [];
    $statusErrors = [];

    while ($queue !== [] && count($visited) < 400) {
        $path = array_shift($queue);
        if (isset($visited[$path])) {
            continue;
        }
        $visited[$path] = true;

        $response = $browser->get($path);
        $isCsv = str_contains($path, 'export');
        $allowedStatus = ($email === 'hugo@logwatch.local' && preg_match('#/(create|edit)#', $path)) ? 403 : 200;
        if ($response['status'] !== $allowedStatus) {
            $statusErrors[] = "$path => HTTP {$response['status']}";
            continue;
        }
        if ($isCsv || $response['status'] !== 200) {
            continue;
        }

        $problems = inspectHtml($response['body']);
        if ($problems !== []) {
            $problemsByPage[$path] = array_unique($problems);
        }
        foreach (internalLinks($response['body'], $basePath) as $link) {
            if (!isset($visited[$link])) {
                $queue[] = $link;
            }
        }
    }

    test(count($visited) . ' pages reached, all with the expected HTTP status', function () use ($statusErrors) {
        check($statusErrors === [], implode("\n        ", $statusErrors));
    });

    test('no PHP messages, duplicate ids, unlabeled fields or empty controls', function () use ($problemsByPage) {
        $lines = [];
        foreach ($problemsByPage as $page => $problems) {
            $lines[] = "$page: " . implode('; ', $problems);
        }
        check($lines === [], implode("\n        ", array_slice($lines, 0, 15)));
    });
}

finishTests();
