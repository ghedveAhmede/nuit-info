<?php

declare(strict_types=1);

/**
 * Unit and database tests.
 *
 *   php tests/run.php
 *
 * Database tests run on the database configured in .env and need the sample
 * data (php database/install.php). They write inside a transaction that is
 * rolled back at the end, so the data is left unchanged.
 */

require dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/TestCase.php';

use App\Core\Database;
use App\Core\Router;
use App\Core\Validator;
use App\Models\Incident;
use App\Models\Log;
use App\Services\CsvExporter;
use App\Services\IncidentService;
use App\Services\LogFingerprint;
use App\Services\StatsService;

section('Validator');

test('required fields are reported', function () {
    $validator = new Validator(['title' => '   ']);
    $validator->required('title', 'Le titre');
    check($validator->fails(), 'a blank title should fail');
    checkEquals('Le titre est obligatoire.', $validator->errors()['title']);
});

test('only the first error of a field is kept', function () {
    $validator = new Validator(['severity' => '']);
    $validator->required('severity', 'La gravité')->in('severity', ['error'], 'La gravité');
    checkEquals(1, count($validator->errors()));
});

test('in() rejects unknown values', function () {
    $validator = new Validator(['severity' => 'catastrophic']);
    $validator->in('severity', array_keys(Log::SEVERITIES), 'La gravité');
    check($validator->fails(), 'unknown severity accepted');
});

test('maxLength counts characters, not bytes', function () {
    $validator = new Validator(['name' => str_repeat('é', 10)]);
    $validator->maxLength('name', 10, 'Le nom');
    check(!$validator->fails(), '10 accented characters should fit in 10');
});

test('integer() refuses zero, negatives and text', function () {
    foreach (['0', '-3', 'abc', '1.5'] as $value) {
        $validator = new Validator(['id' => $value]);
        $validator->integer('id', 'ID');
        check($validator->fails(), "'$value' should be refused");
    }
});

test('datetime-local values are converted to MySQL format', function () {
    checkEquals('2026-12-03 22:15:00', Validator::parseDateTime('2026-12-03T22:15'));
    checkEquals(null, Validator::parseDateTime('2026-13-45T99:99'));
    checkEquals(null, Validator::parseDateTime('hier soir'));
});

section('LogFingerprint');

test('numbers are ignored when comparing messages', function () {
    checkEquals(
        LogFingerprint::make(1, 'Timeout after 30000 ms (attempt 2)'),
        LogFingerprint::make(1, 'Timeout after 31250 ms (attempt 3)')
    );
});

test('the same message on another component is another error', function () {
    check(LogFingerprint::make(1, 'Disk full') !== LogFingerprint::make(2, 'Disk full'), 'components should differ');
});

test('case and surrounding spaces do not matter', function () {
    checkEquals(LogFingerprint::make(3, 'Disk FULL'), LogFingerprint::make(3, '  disk full '));
});

section('CsvExporter');

test('values that Excel would run as formulas are neutralised', function () {
    checkEquals("'=HYPERLINK(\"x\")", CsvExporter::protectFormula('=HYPERLINK("x")'));
    checkEquals("'+33 cmd", CsvExporter::protectFormula('+33 cmd'));
    checkEquals('Connection refused', CsvExporter::protectFormula('Connection refused'));
});

section('Helpers');

test('e() escapes HTML', function () {
    checkEquals('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', e("<script>alert('x')</script>"));
});

test('format_duration() is readable', function () {
    checkEquals('45 min', format_duration(45));
    checkEquals('2 h 05', format_duration(125));
    checkEquals('3 j 2 h', format_duration(3 * 1440 + 130));
});

test('router path ignores the query string and trailing slash', function () {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['REQUEST_URI'] = '/logs/12/?tab=details';
    checkEquals('/logs/12', Router::currentPath());
});

section('Database');

try {
    $pdo = Database::connection();
} catch (PDOException $exception) {
    echo "  skipped: cannot connect to the database (" . $exception->getMessage() . ")\n";
    finishTests();
}

test('PHP fingerprints match the ones computed in seed.sql', function () use ($pdo) {
    $rows = $pdo->query('SELECT component_id, message, fingerprint FROM logs LIMIT 50')->fetchAll();
    check($rows !== [], 'no sample data: run php database/install.php');
    foreach ($rows as $row) {
        checkEquals($row['fingerprint'], LogFingerprint::make((int) $row['component_id'], $row['message']), "log message '{$row['message']}'");
    }
});

test('log search filters by severity and text', function () {
    $result = Log::search(['severity' => 'critical', 'q' => 'pool'], 1, 100);
    check($result['total'] > 0, 'sample data should contain critical pool errors');
    foreach ($result['rows'] as $row) {
        checkEquals('critical', $row['severity']);
        check(stripos($row['message'], 'pool') !== false, 'message should contain "pool"');
    }
});

test('search text is passed as data, not SQL', function () {
    $result = Log::search(['q' => "' OR 1=1 -- "], 1, 10);
    checkEquals(0, $result['total']);
});

test('recurring errors respect the threshold', function () {
    $rows = StatsService::recurringErrors(date('Y-m-d', strtotime('-30 days')), date('Y-m-d'), 3);
    check($rows !== [], 'sample data should contain recurring errors');
    foreach ($rows as $row) {
        check((int) $row['occurrences'] >= 3, 'occurrences below threshold');
    }
});

test('daily chart data has one value per day, zeros included', function () {
    $chart = StatsService::dailySeverity(date('Y-m-d', strtotime('-13 days')), date('Y-m-d'));
    checkEquals(14, count($chart['labels']));
    foreach ($chart['datasets'] as $dataset) {
        checkEquals(14, count($dataset['data']));
    }
});

test('resolving an incident resolves its logs and writes the timeline', function () use ($pdo) {
    $pdo->beginTransaction();
    try {
        $logId = (int) $pdo->query("SELECT id FROM logs WHERE status = 'new' LIMIT 1")->fetchColumn();
        $incidentId = IncidentService::open(
            ['title' => 'Test', 'description' => null, 'severity' => 'low', 'component_id' => null, 'assigned_to' => null],
            $logId,
            1
        );
        checkEquals('acknowledged', Log::find($logId)['status'], 'linked log');

        IncidentService::changeStatus(Incident::find($incidentId), 'resolved', 'Cause de test', 1);

        $incident = Incident::find($incidentId);
        checkEquals('resolved', $incident['status']);
        check($incident['resolved_at'] !== null, 'resolved_at should be set');
        checkEquals('resolved', Log::find($logId)['status'], 'linked log after resolution');

        $timeline = $pdo->query("SELECT COUNT(*) FROM actions WHERE incident_id = $incidentId AND type = 'status_change'")->fetchColumn();
        checkEquals(1, (int) $timeline);
    } finally {
        $pdo->rollBack();
    }
});

finishTests();
