<?php

declare(strict_types=1);

/**
 * A deliberately tiny test helper, so the project needs no external dependency.
 *
 *   test('description', function () { check(1 + 1 === 2, 'maths still work'); });
 *
 * Run all tests with: php tests/run.php
 */

$GLOBALS['testResults'] = ['passed' => 0, 'failed' => 0];

function test(string $description, callable $body): void
{
    try {
        $body();
        $GLOBALS['testResults']['passed']++;
        echo "  ok    $description\n";
    } catch (Throwable $exception) {
        $GLOBALS['testResults']['failed']++;
        echo "  FAIL  $description\n        " . $exception->getMessage() . "\n";
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function checkEquals(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(trim($message . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)));
    }
}

function section(string $title): void
{
    echo "\n$title\n";
}

function finishTests(): never
{
    $results = $GLOBALS['testResults'];
    echo "\n{$results['passed']} passed, {$results['failed']} failed\n";
    exit($results['failed'] > 0 ? 1 : 0);
}
