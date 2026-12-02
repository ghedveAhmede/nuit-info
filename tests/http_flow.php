<?php

declare(strict_types=1);

/**
 * End-to-end test: drives the running application over HTTP like a browser.
 *
 *   php -S 127.0.0.1:8000 -t public public/index.php     (in another terminal)
 *   php tests/http_flow.php http://127.0.0.1:8000
 *
 * It creates real records (a component, logs, an incident) and removes the
 * component and log it created at the end. Reinstall the sample data afterwards
 * if you want a pristine demo: php database/install.php
 */

require_once __DIR__ . '/TestCase.php';
require_once __DIR__ . '/Browser.php';

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
requireRunningApplication($baseUrl);

function idFromLocation(array $response, string $prefix): int
{
    check($response['status'] === 302, 'expected a redirect, got HTTP ' . $response['status']);
    check((bool) preg_match('#' . preg_quote($prefix, '#') . '/(\d+)#', (string) $response['location'], $match), 'unexpected redirect ' . $response['location']);
    return (int) $match[1];
}

$operator = new Browser($baseUrl);
$state = [];

section('Authentication');

test('pages require a login', function () use ($operator) {
    $response = $operator->get('/logs');
    checkEquals(302, $response['status']);
    check(str_ends_with((string) $response['location'], '/login'), 'should redirect to /login');
});

test('wrong password is refused with a neutral message', function () use ($operator) {
    $operator->submit('/login', '/login', ['email' => 'yanis@logwatch.local', 'password' => 'nope']);
    $page = $operator->get('/login');
    check(str_contains($page['body'], 'E-mail ou mot de passe incorrect.'), 'error message missing');
});

test('a POST without CSRF token is rejected', function () use ($operator) {
    checkEquals(400, $operator->request('POST', '/login', ['email' => 'x', 'password' => 'y'])['status']);
});

test('operator can log in', fn () => $operator->login('yanis@logwatch.local'));

section('Components');

test('create a component', function () use ($operator, &$state) {
    $state['componentName'] = 'test-e2e-' . bin2hex(random_bytes(3));
    $response = $operator->submit('/components/create', '/components', [
        'name' => $state['componentName'], 'type' => 'service', 'environment' => 'staging',
        'status' => 'operational', 'host' => 'e2e.local', 'description' => 'Créé par tests/http_flow.php', 'owner_id' => '',
    ]);
    $state['component'] = idFromLocation($response, '/components');
});

test('duplicate component names are refused', function () use ($operator, &$state) {
    $operator->submit('/components/create', '/components', [
        'name' => $state['componentName'], 'type' => 'service', 'environment' => 'production', 'status' => 'operational',
    ]);
    $page = $operator->get('/components/create');
    check(str_contains($page['body'], 'Un composant porte déjà ce nom.'), 'duplicate error not shown');
});

test('change the component status', function () use ($operator, &$state) {
    $id = $state['component'];
    $operator->submit("/components/$id", "/components/$id/status", ['status' => 'degraded']);
    check(str_contains($operator->get("/components/$id")['body'], 'badge--comp-degraded'), 'status not updated');
});

section('Logs');

test('validation errors are shown and input is kept', function () use ($operator) {
    $operator->submit('/logs/create', '/logs', ['component_id' => '', 'severity' => 'error', 'message' => 'kept message']);
    $page = $operator->get('/logs/create');
    check(str_contains($page['body'], 'Le composant est obligatoire.'), 'error missing');
    check(str_contains($page['body'], 'value="kept message"'), 'input not kept');
});

test('record an error, HTML is escaped', function () use ($operator, &$state) {
    $response = $operator->submit('/logs/create', '/logs', [
        'component_id' => (string) $state['component'], 'severity' => 'critical',
        'message' => 'Disk full on /data <script>alert(1)</script>', 'error_code' => 'ENOSPC',
        'details' => "line 1\nline 2", 'probable_cause' => 'Logs not rotated', 'occurred_at' => '',
    ]);
    $state['log'] = idFromLocation($response, '/logs');
    $page = $operator->get('/logs/' . $state['log']);
    check(str_contains($page['body'], '&lt;script&gt;alert(1)&lt;/script&gt;'), 'message not escaped');
    check(!str_contains($page['body'], '<script>alert(1)</script>'), 'raw script found in page');
});

test('a second identical error is detected as a recurrence', function () use ($operator, &$state) {
    $response = $operator->submit('/logs/create', '/logs', [
        'component_id' => (string) $state['component'], 'severity' => 'critical',
        'message' => 'Disk full on /data <script>alert(1)</script>',
    ]);
    $state['log2'] = idFromLocation($response, '/logs');
    check(str_contains($operator->get('/logs/' . $state['log2'])['body'], '2 <small>occurrences'), 'recurrence count missing');
});

test('search finds the new log', function () use ($operator) {
    check(str_contains($operator->get('/logs?q=ENOSPC&severity=critical')['body'], 'Disk full on /data'), 'not found');
});

test('change the log status', function () use ($operator, &$state) {
    $id = $state['log2'];
    $operator->submit("/logs/$id", "/logs/$id/status", ['status' => 'acknowledged']);
    check(str_contains($operator->get("/logs/$id")['body'], 'badge--status-acknowledged'), 'status not updated');
});

test('CSV export contains the log', function () use ($operator) {
    $response = $operator->get('/logs/export?q=ENOSPC');
    check(str_contains($response['body'], 'ENOSPC'), 'log missing from export');
    check(str_starts_with($response['body'], "\xEF\xBB\xBF"), 'UTF-8 BOM missing');
});

section('Incidents');

test('open an incident from a log', function () use ($operator, &$state) {
    $response = $operator->submit('/incidents/create?log=' . $state['log'], '/incidents', [
        'title' => 'Disque plein sur e2e', 'severity' => 'high', 'component_id' => (string) $state['component'],
        'assigned_to' => '', 'description' => 'Test', 'source_log_id' => (string) $state['log'],
    ]);
    $state['incident'] = idFromLocation($response, '/incidents');
    check(str_contains($operator->get('/incidents/' . $state['incident'])['body'], '/logs/' . $state['log']), 'source log not linked');
});

test('link another log to the incident', function () use ($operator, &$state) {
    $id = $state['incident'];
    $operator->submit("/incidents/$id", "/incidents/$id/logs", ['log_id' => (string) $state['log2']]);
    check(str_contains($operator->get("/incidents/$id")['body'], 'Journaux rattachés <span class="muted">(2)'), 'second log not linked');
});

test('assign the incident', function () use ($operator, &$state) {
    $id = $state['incident'];
    // Read Hugo's user id from the "Responsable" list instead of assuming it.
    $page = $operator->get("/incidents/$id")['body'];
    check((bool) preg_match('/<option value="(\d+)"[^>]*>Hugo Martin/', $page, $match), 'Hugo Martin not in the assignee list');
    $operator->submit("/incidents/$id", "/incidents/$id/assign", ['assigned_to' => $match[1]]);
    check(str_contains($operator->get("/incidents/$id")['body'], 'Incident assigné à Hugo Martin'), 'assignment not in timeline');
});

test('resolving without a cause is refused', function () use ($operator, &$state) {
    $id = $state['incident'];
    $operator->submit("/incidents/$id", "/incidents/$id/status", ['status' => 'resolved', 'root_cause' => '']);
    check(str_contains($operator->get("/incidents/$id")['body'], 'Indiquez la cause'), 'missing cause accepted');
});

test('resolve with a cause: linked logs become resolved', function () use ($operator, &$state) {
    $id = $state['incident'];
    $operator->submit("/incidents/$id", "/incidents/$id/status", ['status' => 'resolved', 'root_cause' => 'Rotation des logs réactivée']);
    check(str_contains($operator->get("/incidents/$id")['body'], 'badge--istatus-resolved'), 'incident not resolved');
    check(str_contains($operator->get('/logs/' . $state['log'])['body'], 'badge--status-resolved'), 'log not resolved');
});

test('unlink a log', function () use ($operator, &$state) {
    $id = $state['incident'];
    $logId = $state['log2'];
    $operator->submit("/incidents/$id", "/incidents/$id/logs/$logId/unlink", []);
    check(str_contains($operator->get("/incidents/$id")['body'], 'Journaux rattachés <span class="muted">(1)'), 'log not unlinked');
});

section('Roles');

$developer = new Browser($baseUrl);

test('developer can read but not record logs', function () use ($developer) {
    $developer->login('hugo@logwatch.local');
    checkEquals(200, $developer->get('/logs')['status']);
    checkEquals(403, $developer->get('/logs/create')['status']);
});

test('developer can add a note to an incident', function () use ($developer, &$state) {
    $id = $state['incident'];
    $developer->submit("/incidents/$id", "/incidents/$id/actions", ['type' => 'note', 'description' => 'Note du développeur e2e']);
    check(str_contains($developer->get("/incidents/$id")['body'], 'Note du développeur e2e'), 'note missing');
});

test('developer cannot change an incident status', function () use ($developer, &$state) {
    $id = $state['incident'];
    checkEquals(403, $developer->submit("/incidents/$id", "/incidents/$id/status", ['status' => 'closed'])['status']);
});

test('operator cannot delete logs', function () use ($operator, &$state) {
    $id = $state['log'];
    checkEquals(403, $operator->submit("/logs/$id", "/logs/$id/delete", [])['status']);
});

section('Clean-up (admin)');

$admin = new Browser($baseUrl);

test('a component with logs cannot be deleted', function () use ($admin, &$state) {
    $admin->login('admin@logwatch.local');
    $id = $state['component'];
    $admin->submit("/components/$id", "/components/$id/delete", []);
    check(str_contains($admin->get("/components/$id")['body'], 'des journaux y sont rattachés'), 'deletion not blocked');
});

test('admin deletes the test logs, then the component', function () use ($admin, &$state) {
    foreach ([$state['log'], $state['log2']] as $logId) {
        checkEquals(302, $admin->submit("/logs/$logId", "/logs/$logId/delete", [])['status']);
        checkEquals(404, $admin->get("/logs/$logId")['status']);
    }
    $id = $state['component'];
    $admin->submit("/components/$id", "/components/$id/delete", []);
    checkEquals(404, $admin->get("/components/$id")['status']);
});

test('logout ends the session', function () use ($admin) {
    $admin->submit('/', '/logout', []);
    checkEquals(302, $admin->get('/')['status']);
});

finishTests();
