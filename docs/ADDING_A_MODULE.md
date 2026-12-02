# Adding a module

The challenge may introduce new requirements during the night. Each module is independent: it needs a controller, its views, its routes and, if needed, a model and a table. Nothing else has to change.

Example: a **"Maintenance windows"** module (planned interventions on a component).

## 1. Table

Add the table at the end of `database/schema.sql`, plus its `DROP TABLE IF EXISTS` at the top:

```sql
CREATE TABLE maintenance_windows (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    component_id INT UNSIGNED NOT NULL,
    starts_at    DATETIME NOT NULL,
    ends_at      DATETIME NOT NULL,
    reason       VARCHAR(255) NOT NULL,
    CONSTRAINT fk_maintenance_component FOREIGN KEY (component_id) REFERENCES components (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Run `php database/install.php` again. Warning: this resets the data.

## 2. Model: `app/Models/MaintenanceWindow.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

class MaintenanceWindow extends Model
{
    public static function upcoming(): array
    {
        return self::fetchAll('
            SELECT m.*, c.name AS component_name
            FROM maintenance_windows m JOIN components c ON c.id = m.component_id
            WHERE m.ends_at >= NOW()
            ORDER BY m.starts_at
        ');
    }

    public static function create(array $data): int
    {
        self::execute('
            INSERT INTO maintenance_windows (component_id, starts_at, ends_at, reason)
            VALUES (:component_id, :starts_at, :ends_at, :reason)
        ', $data);
        return self::lastInsertId();
    }
}
```

## 3. Controller: `app/Controllers/MaintenanceController.php`

```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Component;
use App\Models\MaintenanceWindow;

class MaintenanceController extends Controller
{
    public function index(): void
    {
        $this->render('maintenance/index', [
            'pageTitle'  => 'Maintenances',
            'windows'    => MaintenanceWindow::upcoming(),
            'components' => Component::options(),
        ]);
    }

    public function store(): void
    {
        $this->authorize('components.write');

        $validator = new Validator($_POST);
        $validator->required('component_id', 'Le composant')->integer('component_id', 'Le composant')
                  ->required('starts_at', 'Le début')->dateTime('starts_at', 'Le début')
                  ->required('ends_at', 'La fin')->dateTime('ends_at', 'La fin')
                  ->required('reason', 'Le motif')->maxLength('reason', 255, 'Le motif');
        if ($validator->fails()) {
            $this->backWithErrors('/maintenance', $validator);
        }

        MaintenanceWindow::create([
            'component_id' => (int) $validator->value('component_id'),
            'starts_at'    => Validator::parseDateTime($validator->value('starts_at')),
            'ends_at'      => Validator::parseDateTime($validator->value('ends_at')),
            'reason'       => $validator->value('reason'),
        ]);
        Session::flash('success', 'Maintenance planifiée.');
        redirect('/maintenance');
    }
}
```

## 4. Routes: `routes/web.php`

```php
use App\Controllers\MaintenanceController;

$router->get('/maintenance', [MaintenanceController::class, 'index']);
$router->post('/maintenance', [MaintenanceController::class, 'store']);
```

Login is required automatically, and CSRF is checked automatically on the POST route.

## 5. View: `app/Views/maintenance/index.php`

Reuse the existing building blocks so the page matches the rest of the product:

- `.page-head` with `h1` and `.page-actions`;
- `.panel`, `.panel__head`, `.panel__body`;
- `.table` inside `.table-wrap`;
- forms: `.field`, `.input`, `.select`, `field_error($errors, 'name')`, `invalid_attributes(...)`, `Csrf::field()`;
- `badge('comp', $status, $label)` for statuses;
- `e()` around **every** value you print.

## 6. Navigation

Add an entry to `$navigation` in `app/Views/layouts/app.php`.

## 7. Permissions (if needed)

Add a permission to `Auth::PERMISSIONS` (`app/Core/Auth.php`) for the roles that need it, and call `$this->authorize('maintenance.write')` in the controller.

## 8. Tests

Add unit or database tests to `tests/run.php`, and a short flow to `tests/http_flow.php`.

## Checklist

- [ ] every SQL query uses parameters (`:name`), never string concatenation of user input
- [ ] every write action calls `authorize()`
- [ ] every POST form contains `<?= Csrf::field() ?>`
- [ ] every printed value goes through `e()`
- [ ] validation errors are shown next to their field
- [ ] empty states say what to do next
- [ ] `php tests/run.php` passes
