# Management Daily Report (MDR) — Copy to Another Software

This package is for **same Laravel / UltimatePOS-style** projects (PHP 8+, Laravel, Spatie Permission, Yajra DataTables, AdminLTE layout).

## Package contents

| Path | Purpose |
|------|---------|
| `app/ManagementDailyReport.php` | Model |
| `app/Http/Controllers/ManagementDailyReportController.php` | CRUD + list |
| `resources/views/management_daily_reports/` | Add, Edit, View, List, Form |
| `database/migration/` | Laravel migration file |
| `database/management_daily_reports.sql` | Direct MySQL import (table + permission) |
| `patches/` | Snippets for routes, sidebar, user permission |

## Step 1 — Copy files

Copy folders into the **target project root** (merge, do not replace whole app):

```
app/ManagementDailyReport.php
  → TARGET/app/ManagementDailyReport.php

app/Http/Controllers/ManagementDailyReportController.php
  → TARGET/app/Http/Controllers/ManagementDailyReportController.php

resources/views/management_daily_reports/
  → TARGET/resources/views/management_daily_reports/
```

Optional migration copy:

```
database/migration/2026_04_14_000006_create_management_daily_reports_table.php
  → TARGET/database/migrations/
```

## Step 2 — Database

**Option A — SQL (fastest)**  
Import `database/management_daily_reports.sql` in phpMyAdmin on the target database.

**Option B — Artisan**

```bash
php artisan migrate
```

## Step 3 — Routes (`routes/web.php`)

1. Add: `use App\Http\Controllers\ManagementDailyReportController;`
2. Inside the **authenticated** middleware group, add:

```php
Route::resource('management-daily-reports', ManagementDailyReportController::class);
```

See `patches/routes_web.snippet.txt`.

## Step 4 — Sidebar menu

In `app/Http/Middleware/AdminSidebarMenu.php`, paste the block from `patches/AdminSidebarMenu.snippet.txt` (Reports area).

## Step 5 — User permission checkbox

1. `resources/views/manage_user/create.blade.php` — paste `patches/manage_user_create.blade.snippet.txt` after Role field.
2. `resources/views/manage_user/edit.blade.php` — paste `patches/manage_user_edit.blade.snippet.txt` after Role field.
3. `app/Http/Controllers/ManageUserController.php` — add methods from `patches/ManageUserController.snippet.txt` and call `syncMdrUserPermission` on store/update.

Admins always have access. Other users need the checkbox **Management Daily Report Access**.

## Step 6 — Clear cache

```bash
php artisan optimize:clear
php artisan config:clear
php artisan view:clear
```

## Step 7 — Test URLs

Replace `{base}` with your app URL (e.g. `http://localhost:8080/accounts/public` or subdomain path):

- List: `{base}/management-daily-reports`
- Add: `{base}/management-daily-reports/create`

## Requirements on target server

- MySQL 5.7+ / MariaDB with **JSON** column support
- `users` table with `id` INT UNSIGNED
- Spatie `permissions` table
- Packages already used by main app: `yajra/laravel-datatables`, `laravelcollective/html` (Form facade)

## Notes

- If views are not found on Linux hosting, folder name must be exactly `management_daily_reports` (lowercase).
- `APP_URL` in `.env` must match how users open the site (subfolder or domain).
- This module does **not** copy business data — only structure. Export old MDR rows separately if needed.

## Version

Packaged from project: accounts (May 2026).
