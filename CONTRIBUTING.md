# Contributing

## Getting started

1. Clone the repository and follow the *Quick start* in [README.md](README.md).
2. Never commit `.env`: it is git-ignored on purpose. Change `.env.example` when you add a new setting.
3. Run `php tests/run.php` before every push.

## Git workflow

- `main` must always work: never push broken code to it.
- Create one branch per task, named after what it does:
  `feature/maintenance-windows`, `fix/log-search-dates`, `docs/install-wamp`.
- Make small commits with a clear message in the imperative mood:
  `Add maintenance windows module`, `Fix date filter on log list`.
- Open a pull request into `main` and ask a teammate to review it. Describe what changed and how you tested it.
- Before merging: the tests pass, the page works in the browser, and no PHP warning appears.

```bash
git checkout main && git pull
git checkout -b feature/my-task
# ... work ...
php tests/run.php
git add -A && git commit -m "Add my task"
git push -u origin feature/my-task
```

## Code conventions

- **PHP**: `declare(strict_types=1);` in classes, 4-space indentation, PSR-12 style.
  Classes use `PascalCase`, methods and variables `camelCase`, database columns `snake_case`.
- **Names say what things are**: `$activeIncidents`, not `$data2` or `$ai`. Avoid unexplained abbreviations.
- **Where code goes**:
  - SQL lives only in `app/Models` or `app/Services`;
  - controllers stay short: authorize, validate, call a model or service, render or redirect;
  - views contain display logic only;
  - a rule shared by two controllers goes into a service.
- **Security is not optional**: prepared statements, `e()` on output, `Csrf::field()` in POST forms, `authorize()` in write actions.
- **Comments** explain *why* something is done, not what the next line obviously does.
- **Interface text** is in French and addressed to the user ("Enregistrer l'erreur", not "Submit"). Code, comments and docs are in English.

## Front-end conventions

- Use the existing tokens in `app.css` (colours, `--space-*`, `--text-*`) instead of new raw values.
- Severity colours carry meaning: never use them for decoration.
- Every interactive element must be reachable with the keyboard and have a visible label.
- JavaScript behaviours are attached with `data-` attributes and documented at the top of `app.js`.
