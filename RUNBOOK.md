# Installation and Runbook

## Supported environment

- Windows 10/11 with XAMPP or another PHP environment.
- PHP 8.3 or newer (Laravel 13 requires PHP 8.3+).
- Composer 2.
- MySQL 8+ / compatible MariaDB with InnoDB transactions.
- Postman for API requests.

## 1. Extract and open the project

1. Extract the ZIP into a new folder, for example `C:\\xampp\\htdocs\\dental_api_task07`.
2. Open that exact folder in Visual Studio Code (`File > Open Folder`).
3. Open `Terminal > New Terminal` and confirm that the terminal is at the folder containing `artisan` and `composer.json`.
4. Check the runtime:

```bash
php -v
composer --version
```

PHP must report 8.3 or newer.

## 2. Install PHP dependencies

```bash
composer install
```

If Composer reports a missing PHP extension, enable that extension in the `php.ini` used by the terminal, restart the terminal, and rerun `composer install`. Do not delete the source files. Do not upload `vendor/` to GitHub.

## 3. Create local environment settings

In Windows Command Prompt:

```bat
copy .env.example .env
```

In PowerShell:

```powershell
Copy-Item .env.example .env
```

Then generate the application key:

```bash
php artisan key:generate
```

Do not commit `.env`. Database creation and the exact `DB_*` values are intentionally handled as a separate guided step before migrations.

## 4. Database preparation

Create an empty MySQL database named `dental_clinic` in phpMyAdmin. Set the connection values in `.env` to match the local MySQL service. The example defaults assume XAMPP's usual local MySQL configuration (`127.0.0.1:3306`, user `root`, empty password); change them if your installation differs.

After the database is ready, generate the JWT secret and run migrations plus demo seed data:

```bash
php artisan jwt:secret
php artisan migrate --seed
```

The migrations create the clinic tables and Spatie role/permission tables. The seeders create the manager, receptionist, two doctors, three patients (one restricted), specialties and weekly schedules.

## 5. Start the API

```bash
php artisan serve
```

Base URL: `http://127.0.0.1:8000`

Health endpoint: `GET http://127.0.0.1:8000/up`

All business endpoints are JSON under `/api/v1`. There is no Blade or Filament interface, as required by the task.

## 6. Import Postman requests

1. Open Postman.
2. Select `Import`.
3. Select `Postman/Dental_Clinic_API.postman_collection.json` from the extracted project.
4. Open the imported collection variables and set `base_url` to `http://127.0.0.1:8000`.
5. Send the Login request in `01 Authentication` using one of the demo accounts below.
6. The login request's test script stores the returned JWT in the collection variable named `token`.
7. Protected requests use `Authorization: Bearer {{token}}`.

## Demo accounts

All seeded accounts use `Password123!`.

| Email | Role |
|---|---|
| admin@dental.test | super-admin |
| reception@dental.test | receptionist |
| doctor1@dental.test | doctor |
| doctor2@dental.test | doctor |
| patient1@dental.test | patient |
| patient2@dental.test | patient |
| patient3@dental.test | patient (active 14-day restriction) |

Use these only in a local development database. Change or remove demo credentials before any real deployment.

## 7. Automated tests

```bash
php artisan test
```

The current included automated suite contains a health endpoint smoke test. Use the Postman collection to exercise the API workflows and verify the expected status codes and common JSON envelope. Do not treat the smoke test alone as proof that every business scenario has been covered.

## 8. Common maintenance commands

```bash
php artisan route:list --path=api
php artisan migrate:status
php artisan permission:cache-reset
php artisan config:clear
php artisan cache:clear
```

If permissions were changed directly in the database, clear Spatie's permission cache with `php artisan permission:cache-reset`.

## Important data and concurrency notes

- MySQL tables must use InnoDB for row-level locking.
- Appointment creation uses a transaction and locks the doctor and patient rows before checking overlap.
- Availability is a read-only list; booking revalidates the requested slot inside the transaction. A slot displayed as free can be taken by another request before the user books it; the second booking is rejected with HTTP 409.
- The default timezone is `Asia/Damascus`; set `APP_TIMEZONE` to the clinic's actual timezone before production use.
