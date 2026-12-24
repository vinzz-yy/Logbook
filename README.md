# DMW San Fernando City, La Union — Digital Logbook Management System

A complete Laravel MVC application for the Department of Migrant Workers (DMW) San Fernando City, La Union office. Clients save their personal information through a public form or kiosk, then view and edit their own logbook record; staff monitor entries and generate official reports.

## Project structure

The project is split so that the **frontend is a single source of truth** and Laravel serves it directly.

```text
Logbook/
├─ Backend/                     Laravel application (controllers, models, migrations, services)
│  ├─ app/                      MVC logic, middleware, services
│  ├─ database/                 Migrations, seeders, factories
│  ├─ routes/web.php            Web routes
│  ├─ public/                   Entry point + third-party vendor assets + uploaded logos
│  └─ storage/                  Logs and compiled views
└─ Frontend/                    Authored frontend files
   ├─ views/                    All Blade templates (layouts, admin, client, errors)
   ├─ css/                      app.css, auth.css, dashboard.css, forms.css, logbook.css, reports.css, responsive.css
   ├─ function/                 app.js, auth.js, client.js, dashboard.js, logbook.js, notifications.js, reports.js, validation.js
   └─ ui/logo/                  Official DMW seal (PNG)
```

- Blade templates live in `Frontend/views`. `AppServiceProvider` adds that folder to Laravel's view finder, so `view('admin.dashboard')` resolves to `Frontend/views/admin/dashboard.blade.php`.
- Authored CSS and JS live in `Frontend/css` and `Frontend/function`. They are streamed through Laravel at `/assets/css/...` and `/assets/js/...` by `FrontendAssetController`, so no build step or duplication is required.
- Third-party libraries (Bootstrap 5, Bootstrap Icons, Chart.js) stay in `Backend/public/assets/vendor`.
- Uploaded replacement logos are stored in `Backend/public/uploads`; the official DMW seal is at `Frontend/ui/logo/dmw-logo.png` and is served through `/assets/ui/logo/dmw-logo.png`.

## Requirements

- PHP 8.2+ with the `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `gd`/`zip` extensions
- Composer
- MySQL 8 or MariaDB 10.4+

## Local setup

1. Start MySQL (for XAMPP: run `C:\xamp\mysql_start.bat`).
2. Create the database:

   ```sql
   CREATE DATABASE dmw_logbook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Configure `Backend/.env` (already present in this project):

   ```dotenv
   APP_TIMEZONE=Asia/Manila
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dmw_logbook
   DB_USERNAME=dmw_app
   DB_PASSWORD=<strong-database-password>
   SESSION_DRIVER=database
   SEED_SUPERADMIN_PASSWORD=<strong-super-admin-password>
   SEED_ADMIN_PASSWORD=<strong-admin-password>
   ```

   Use a dedicated MySQL/MariaDB account limited to `dmw_logbook`; do not run the application as `root`. This local installation uses `dmw_app` with a generated password.

   The two `SEED_*` values are used only when the seeder creates the first accounts. If they are left blank, the seeder generates random temporary passwords and prints them in the console.

4. Install and initialise from the `Backend` folder:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan optimize:clear
   ```

5. Run the application:

   ```powershell
   php artisan serve
   ```

6. Open <http://127.0.0.1:8000>.

## Seeded accounts

| Role | Email | Username |
| --- | --- | --- |
| Super Admin | `superadmin@dmw.gov.ph` | `superadmin` |
| Admin | `admin@dmw.gov.ph` | `admin` |

You can sign in with either the email address or the username.

Set the initial passwords through `SEED_SUPERADMIN_PASSWORD` and `SEED_ADMIN_PASSWORD` before seeding, or use the temporary passwords printed by the seeder. Change both passwords immediately after the first sign-in. Passwords are hashed with bcrypt and are never stored in plain text.

## Main URLs

| Page | URL |
| --- | --- |
| Public home | `/` |
| Personal Logbook | `/register` |
| Saved record | `/my-logbook/{reference}` |
| Edit saved record | `/my-logbook/{reference}/edit` |
| Find my record | `/find-logbook` |
| Kiosk mode | `/kiosk` |
| Privacy notice | `/privacy-notice` |
| Administrator sign in | `/login` |
| Staff dashboard | `/dashboard` |
| Super Admin modules | `/super-admin/users`, `/super-admin/settings` |

## Features

- **Public Personal Logbook** that collects only personal information: name, sex, age, and contact number, with privacy consent, validation, a save-confirmation modal, and duplicate-submission prevention. Entries are saved immediately as logbook records.
- **View and edit your record** after saving. A reference number plus surname opens the saved record through `/find-logbook`; editing updates the same entry instead of creating a duplicate.
- **Reference numbers** generated safely through the locked `reference_sequences` table using the format `DMW-SFLU-{Y}{m}{d}-{seq}`.
- **Role-based access control**: Admin and Super Admin share the operational logbook; Super Admin additionally manages users and settings.
- **Logbook management** with personal-information columns, search and date filters, client name A–Z/Z–A sorting, record details, archive/restore, and print views.
- **Dashboards and reports** powered by live database queries: daily and monthly totals, sex distribution, age groups, and custom date-range reports with Chart.js visualisations and PDF/Excel/print exports.
- **Audit trail** for sign-ins, logbook saves, edits, and administrative changes.
- **Smooth module navigation** for staff pages without full-page reloads, with a normal page-load fallback.
- **System settings** for office information, logo, reference format, privacy notice, kiosk timeout, date/time formats, and retention period.
- **Security**: CSRF protection, validation, login and logbook-submission throttling, session regeneration, no-cache headers for authenticated pages, and custom 403/404/419/500/503 pages.
- **Timezone**: all timestamps are handled in `Asia/Manila`.

## Demo data

When `APP_ENV=local`, `php artisan migrate:fresh --seed` automatically loads the walkthrough data (55 clients, personal logbook records, and reference sequences). In other environments only the base accounts and settings are seeded.

To load demo data into an already-migrated database:

```powershell
cd Backend
php artisan db:seed --class=DemoDataSeeder
```

The demo seeder refuses to run when client records already exist, so it is safe to call repeatedly. To return to a clean production-ready database:

```powershell
php artisan migrate:fresh --seed
```

## Updating frontend files

Edit CSS/JS/templates in `Frontend`, then refresh the browser. Laravel reads the files directly; only run `php artisan view:clear` after renaming or deleting a Blade template. PHP's built-in server may cache static responses briefly, so restart `php artisan serve` if a change does not appear immediately.

## Troubleshooting

- **Connection refused**: MySQL is not running. Start it, then retry.
- **`419 Page Expired`**: the session expired; reload the form and submit again.
- **Styles not loading**: confirm `Frontend/css/app.css` and `Frontend/function/app.js` exist and that no `public/assets/css` or `public/assets/js` folders shadow them.
- **Blank page after editing a view**: run `php artisan view:clear` and check `Backend/storage/logs/laravel.log`.
