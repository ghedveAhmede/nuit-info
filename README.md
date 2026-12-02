# LogWatch

**Un café, deux sucres, trois erreurs dans les logs.**
La Nuit de l'Info 2026, thème *Exploitation*.

LogWatch is an operations log book for system administrators. It is used to:

- **record** system errors with their component, severity, technical details and probable cause;
- **search** past logs by text, severity, component, status and date;
- **detect recurring errors** automatically (the same error coming back on the same component);
- **track incidents**: group logs, assign a person, follow the status, record every investigation and fix in a timeline;
- **share** a ready-to-paste technical summary with developers;
- **analyse** the period: errors per day, per component, per hour, recurring errors and resolution times, with CSV export and a printable report.

Stack: PHP 8, MySQL/MariaDB (PDO), HTML5, CSS3, vanilla JavaScript, Chart.js (bundled locally). There is no framework and no Composer dependency.

---

## Quick start

### Requirements

- PHP **8.0 or newer** (tested on 8.0, 8.1, 8.2, 8.4 and 8.5) with the `pdo_mysql` and `mbstring` extensions (XAMPP and WAMP include them)
- MySQL 8 or MariaDB 10.4+
- `curl` extension, only for the end-to-end test

### 1. Configure

```bash
cp .env.example .env        # Windows: copy .env.example .env
```

Edit `.env` if your MySQL user or password is not `root` with an empty password.

### 2. Create the database

Start MySQL (XAMPP control panel, WAMP, or your service), then:

```bash
php database/install.php
```

This creates the `logwatch` database, the tables and realistic sample data covering the last 14 days.
Use `--no-seed` for empty tables. You can also import `database/schema.sql` and then `database/seed.sql` in phpMyAdmin.

> On Windows with XAMPP, if `php` is not recognised, use the full path: `C:\xampp\php\php.exe database/install.php`.

### 3. Run

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Open <http://127.0.0.1:8000>.

**With Apache (XAMPP/WAMP):** `mod_rewrite` must be enabled (it is by default in XAMPP). Copy or clone the project into `htdocs/`, then any of these works:

| Setup | URL |
|---|---|
| Project folder in `htdocs/` | `http://localhost/<project-folder>/` (the root `.htaccess` forwards to `public/`) |
| Same, explicit | `http://localhost/<project-folder>/public/` |
| Virtual host whose DocumentRoot is `public/` (cleanest) | `http://logwatch.local/` |

In every case, `.env`, the source code and the SQL files cannot be reached from the browser.

### Demo accounts

All accounts use the password `LogWatch2026!`.

| E-mail                  | Role        | Can do                                                        |
|-------------------------|-------------|---------------------------------------------------------------|
| `admin@logwatch.local`  | Admin       | everything, including deleting logs and components            |
| `yanis@logwatch.local`  | Operator    | record logs, manage components and incidents                  |
| `ines@logwatch.local`   | Operator    | same as above                                                 |
| `hugo@logwatch.local`   | Developer   | read everything, add notes to incident timelines              |

---

## Tests

```bash
php tests/structure_check.php                       # files, routes, views, classes: no server or DB needed
php tests/run.php                                   # unit + database tests (data left unchanged)
php tests/http_flow.php http://127.0.0.1:8000       # end-to-end: needs the server running
php tests/page_check.php http://127.0.0.1:8000      # crawls every page for each role, checks HTML and accessibility basics
```

`http_flow.php` logs in with the demo accounts and exercises every form: create, validate, search, link, resolve, roles, CSRF and deletion. It deletes the records it created, but the incident it opened stays. Run `php database/install.php` afterwards for a pristine demo.

---

## Project structure

```
app/
  Core/          framework-like basics: router, views, session, CSRF, auth, validation, database
  Controllers/   one controller per module; reads the request, calls models/services, renders a view
  Models/        SQL queries, one class per table
  Services/      business rules shared by several controllers (incident workflow, statistics, CSV...)
  Views/         PHP templates (layouts/, partials/, one folder per module)
  helpers.php    small global functions: e(), url(), badge()...
config/          app.php and database.php (values come from .env)
database/        schema.sql, seed.sql, install.php
docs/            architecture, database, adding a module
public/          web root: index.php (front controller) and assets/
routes/web.php   every URL of the application
storage/logs/    server error log (not committed)
tests/           test runner, unit/database tests, end-to-end test
```

More detail:

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): how a request flows, security measures, design choices
- [docs/DATABASE.md](docs/DATABASE.md): tables, relations, the fingerprint for recurring errors
- [docs/ADDING_A_MODULE.md](docs/ADDING_A_MODULE.md): step-by-step recipe for a new feature
- [CONTRIBUTING.md](CONTRIBUTING.md): Git workflow and code conventions for the team

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| `SQLSTATE[HY000] [2002]` | MySQL is not running, or `DB_HOST`/`DB_PORT` is wrong in `.env`. |
| `Access denied for user` | Check `DB_USER` / `DB_PASSWORD` in `.env`. |
| "Le formulaire a expiré" (HTTP 400) | The session expired or cookies are blocked: reload the page. |
| Unstyled page or 404 under Apache | Check that `mod_rewrite` is enabled and that `AllowOverride All` is set for `htdocs`. |
| Fonts look different offline | Public Sans and IBM Plex Mono come from Google Fonts. Offline, system fonts are used and everything still works. |
