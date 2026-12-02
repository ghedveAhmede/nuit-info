# Database

Schema: [`database/schema.sql`](../database/schema.sql). Sample data: [`database/seed.sql`](../database/seed.sql).
Engine InnoDB, charset `utf8mb4`. Tested on MariaDB 10.4 (XAMPP), and the schema is compatible with MySQL 8.

## Relations

```
users 1───n components.owner_id
users 1───n logs.created_by
users 1───n incidents.assigned_to / incidents.reported_by
users 1───n actions.user_id

components 1───n logs            (ON DELETE RESTRICT: logs keep their history)
components 1───n incidents       (ON DELETE SET NULL)

incidents n───n logs  through incident_logs  (ON DELETE CASCADE on both sides)
incidents 1───n actions          (timeline, ON DELETE CASCADE)
```

## Tables

| Table | Purpose | Key columns |
|---|---|---|
| `users` | people using LogWatch | `email` unique, `password_hash` (bcrypt), `role` admin/operator/developer |
| `components` | servers, databases, services... | `name` unique, `type`, `environment`, `status` operational/degraded/down/maintenance, `owner_id` |
| `logs` | one observed error or event | `component_id`, `severity` debug→critical, `status` new/acknowledged/resolved, `message`, `error_code`, `details`, `probable_cause`, `fingerprint`, `occurred_at` |
| `incidents` | a problem being handled | `severity` low→critical, `status` open/investigating/resolved/closed, `assigned_to`, `root_cause`, `opened_at`, `resolved_at` |
| `incident_logs` | which logs belong to which incident | composite primary key (`incident_id`, `log_id`) |
| `actions` | incident timeline | `type` note/investigation/fix/status_change/assignment, `description` |

### Indexes

- `logs (occurred_at)`, `(component_id, occurred_at)`, `(severity, occurred_at)` cover the list, the filters and the date-range statistics.
- `logs (fingerprint)` makes recurrence lookups and the "recurring errors" report fast.
- `logs (status)`, `incidents (status)` and `components (status)` support the counters in the navigation and on the dashboard.

## Recurring errors: the fingerprint

Two logs describe "the same error" when they come from the same component and their messages are equal once numbers are ignored:

```
fingerprint = SHA1( component_id + "|" + lowercase(message with every number replaced by "#") )
```

`Timeout after 30000 ms (attempt 2)` and `Timeout after 31250 ms (attempt 3)` therefore share a fingerprint.

The formula exists twice and **must stay identical**:

- PHP: `App\Services\LogFingerprint::make()` is used when a log is recorded;
- SQL: the `UPDATE logs SET fingerprint = ...` statement at the end of `seed.sql`.

`tests/run.php` checks that both give the same result.

## Status rules

- A new log starts as `new`. Linking it to an incident moves it to `acknowledged`.
- Setting an incident to `resolved` or `closed` sets `resolved_at` and marks every linked log `resolved`.
- Reopening an incident clears `resolved_at`.

## Sample data

`seed.sql` uses dates relative to `NOW()`, so the dashboard always shows recent activity after an import. It contains 4 users, 11 components, 133 logs over 14 days, 7 incidents and their timelines. The data covers an exhausted connection pool on the payment API, an SMTP relay outage, backup failures and slow queries.
