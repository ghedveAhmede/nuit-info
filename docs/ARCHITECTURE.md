# Architecture

LogWatch follows a simple MVC-inspired structure written in plain PHP. The goal is that any team member can open a file and understand it without learning a framework first.

## How a request is handled

```
Browser ──> public/index.php ──> Router ──> Controller ──> Model / Service ──> MySQL
                                                │
                                                └──> View (app/Views/...) inside layouts/app.php ──> HTML
```

1. **`public/index.php`** is the only PHP file reachable from the web. It loads `bootstrap.php`, which sets up autoloading, `.env`, the timezone and error settings. It then starts the session and dispatches the request.
2. **`App\Core\Router`** matches the URL against `routes/web.php`. Before calling the controller it:
   - redirects to `/login` if the route needs a logged-in user (every route except `/login`);
   - rejects any `POST` without a valid CSRF token (HTTP 400).
3. A **controller** method checks permissions (`$this->authorize('logs.write')`) and validates input with `App\Core\Validator`. It calls models or services, then renders a view or redirects.
4. **Models** (`app/Models`) contain the SQL of one table, always through prepared statements.
5. **Services** (`app/Services`) hold rules that involve several tables or that are reused:
   - `IncidentService`: opening, status changes, assignment, linking logs. Each change is written to the timeline, and resolving an incident resolves its logs (in a transaction).
   - `StatsService`: every aggregate query for the dashboard and the reports.
   - `LogFingerprint`: identifies recurring errors.
   - `CsvExporter`, `DeveloperReport`: output formats.
6. **Views** are plain PHP templates. Every dynamic value is printed through `e()` (HTML escaping).

Errors: `App\Core\HttpException` (thrown by `abort(404, '...')`) shows a clean error page. Any other exception is written to `storage/logs/app.log`, and the visitor sees a neutral 500 page. The real message is shown only when `APP_DEBUG=true`.

## Security measures

| Risk | Protection | Where |
|---|---|---|
| SQL injection | PDO prepared statements, real (non-emulated) prepares; identifiers never come from input | `app/Models/*`, `Database.php` |
| XSS | `e()` on every output; `htmlspecialchars` with `ENT_QUOTES` | views, `helpers.php` |
| CSRF | Per-session token in every POST form, checked by the router with `hash_equals` | `Csrf.php`, `Router.php` |
| Session theft or fixation | `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, new id on login | `Session.php`, `Auth.php` |
| Passwords | `password_hash` / `password_verify` (bcrypt). The login message is neutral, and unknown e-mails take the same time to check | `Auth.php`, `AuthController.php` |
| Authorization | Role → permission map, checked in every write action, not only hidden in the UI | `Auth::PERMISSIONS`, controllers |
| CSV injection | Cells starting with `= + - @` are prefixed with `'` | `CsvExporter.php` |
| Information leaks | Generic error pages, credentials only in `.env` (git-ignored), `X-Frame-Options`, `nosniff` | `index.php`, `.gitignore` |

### Roles

| Permission | admin | operator | developer |
|---|:-:|:-:|:-:|
| read everything | ✓ | ✓ | ✓ |
| `logs.write` record logs, change their status | ✓ | ✓ | |
| `logs.delete` | ✓ | | |
| `incidents.write` open, edit, assign, change status, link logs | ✓ | ✓ | |
| `incidents.comment` add notes, analyses and fixes to the timeline | ✓ | ✓ | ✓ |
| `components.write` | ✓ | ✓ | |
| `components.delete` (only when no log references the component) | ✓ | | |

## Notable design decisions

- **No framework, no Composer.** The challenge asks for maintainable code students can read, and it must run on a fresh XAMPP during the night. The `Core` folder is about 500 lines and covers what a small app needs.
- **Static model methods** (`Log::find(12)`). They are less flexible than repositories with dependency injection, but much easier to follow for beginners. Tests can still swap the connection (`Database::setConnection`).
- **Recurring errors through a fingerprint** stored on each log. Grouping is a fast `GROUP BY fingerprint` instead of text comparison at query time. See [DATABASE.md](DATABASE.md).
- **Resolving an incident requires a cause.** A history of "fixed" with no reason is useless for the next person on call.
- **Charts are progressive enhancement.** Every number shown in a chart is also available in a table on the reports page or through CSV export.
- **Chart.js is bundled** in `public/assets/vendor`, so the app works without internet access.

## Front-end

- `public/assets/css/app.css` is one stylesheet organised in numbered sections. Design tokens (colours, type scale, spacing) are CSS variables at the top. Severity colours are used only to convey meaning.
- `public/assets/js/app.js` holds small behaviours attached through `data-` attributes (`data-confirm`, `data-copy`, `data-href`...). Each one is documented at the top of the file.
- `public/assets/js/charts.js` draws every `<canvas data-chart="...">`. Views pass their data as JSON in `data-source`.

Visual identity: cool grey paper, white work surfaces and slate ink, with pine green reserved for actions. Public Sans is used for the interface. IBM Plex Mono is used only for real log content (messages, codes, stack traces). The dashboard opens with a written shift summary instead of a grid of KPI cards.
