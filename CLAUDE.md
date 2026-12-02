# CLAUDE.md

Guidance for AI assistants (and humans) working on this repository.

## Project

LogWatch: an operations log book built for La Nuit de l'Info 2026 (challenge "Un café, deux sucres, trois erreurs dans les logs", theme *Exploitation*). Plain PHP 8.0+ (no 8.1-only syntax: no `readonly`, no enums) + MySQL/MariaDB through PDO, vanilla JS, Chart.js bundled locally. There is no framework and no Composer; do not add any without the team's agreement.

## Commands

```bash
php database/install.php                          # (re)create DB + sample data  (WARNING: resets data)
php -S 127.0.0.1:8000 -t public public/index.php  # run the app
php tests/structure_check.php                     # routes/views/classes consistency, no DB needed
php tests/run.php                                 # unit + DB tests
php tests/http_flow.php http://127.0.0.1:8000     # end-to-end, server must be running
php tests/page_check.php http://127.0.0.1:8000    # crawl all pages per role: status, PHP warnings, a11y basics
```

On the development machine (Windows), PHP and MariaDB come from XAMPP: `C:\xampp\php\php.exe`, `C:\xampp\mysql\bin\mysqld.exe`.

## Architecture

- `public/index.php` is the front controller. Routes live in `routes/web.php`, and `{id}` placeholders match digits only.
- `app/Core`: Router (auth redirect + CSRF check on every POST), Controller base, View, Session, Csrf, Auth (role → permission map), Validator, Database.
- `app/Controllers`: one per module (Dashboard, Log, Component, Incident, Report, Auth).
- `app/Models`: static methods with prepared statements. Label maps (`Log::SEVERITIES`, `Incident::STATUSES`...) are the single source of allowed values *and* French labels.
- `app/Services`: `IncidentService` (workflow + timeline + transactions), `StatsService` (all aggregates), `LogFingerprint`, `CsvExporter`, `DeveloperReport`.
- Views: `app/Views/<module>/`, shared pieces in `partials/`, layouts in `layouts/`.

## Rules

- Every value printed in a view goes through `e()`. Every POST form includes `Csrf::field()`. Every write action calls `$this->authorize(...)`.
- SQL only in models and services, always with bound parameters. Do not reuse the same named parameter twice in one query (native prepares are on).
- The fingerprint formula exists in PHP (`LogFingerprint`) and in SQL (end of `database/seed.sql`). Keep them identical; `tests/run.php` checks this.
- Interface copy is in French, sentence case, with action verbs ("Ouvrir un incident"). Code, comments and docs are in English.
- Design system: tokens at the top of `public/assets/css/app.css`. Severity colours carry meaning only. IBM Plex Mono is only for real log content. Panels use borders, not shadows. Do not introduce card grids, gradients or decorative icons.
- New features follow `docs/ADDING_A_MODULE.md`.
- Do not commit `.env`. Do not push to GitHub without the team's explicit approval.
