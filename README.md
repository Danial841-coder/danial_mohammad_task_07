# Dental Clinic & Appointments Management System — RESTful API

Laravel 13 / PHP 8.3+ API project. There is no Blade, Filament, or graphical dashboard. All application endpoints are JSON under `/api/v1`.

## Requirements
- PHP 8.3+ with OpenSSL, PDO, Mbstring, Tokenizer, XML, Ctype, JSON and BCMath extensions.
- Composer 2.
- MySQL 8+ (or a compatible MySQL/MariaDB version supporting transactions and row-level locks).

## Installation

See [`RUNBOOK.md`](RUNBOOK.md) for the complete Windows/XAMPP setup and Postman walkthrough. See [`GIT_WORKFLOW.md`](GIT_WORKFLOW.md) for the four-stage GitHub push plan.
1. Clone or extract this repository and open a terminal in its root directory.
2. Install PHP dependencies:
   ```bash
   composer install
   ```
3. Create the local environment file:
   ```bash
   cp .env.example .env
   ```
   On Windows Command Prompt use `copy .env.example .env`.
4. Create an empty MySQL database named `dental_clinic` (or change `DB_DATABASE` in `.env`). Set `DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` to your local database values. Appointment dates and times are interpreted in `APP_TIMEZONE` (default: `Asia/Damascus`); change it if the clinic operates in another timezone.
5. Generate Laravel and JWT secrets:
   ```bash
   php artisan key:generate
   php artisan jwt:secret
   ```
6. Run migrations and seed demo data:
   ```bash
   php artisan migrate --seed
   ```
7. Start the API:
   ```bash
   php artisan serve
   ```
8. Import `Postman/Dental_Clinic_API.postman_collection.json` into Postman. Set `base_url` to `http://127.0.0.1:8000`, run the Login request, and the collection will save the returned JWT in its `token` variable. Use the correct role account for each protected request.

## Demo accounts
All demo accounts use the password `Password123!`.

| Email | Role | Notes |
|---|---|---|
| admin@dental.test | super-admin | Full access; protected primary role |
| reception@dental.test | receptionist | Appointment and front-desk operations |
| doctor1@dental.test | doctor | Orthodontics and Endodontics; 30-minute slots |
| doctor2@dental.test | doctor | Oral Surgery; 45-minute slots |
| patient1@dental.test | patient | Normal patient |
| patient2@dental.test | patient | Normal patient |
| patient3@dental.test | patient | Seeded with active 14-day restriction |

## Main endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/v1/register` | Patient self-registration |
| POST | `/api/v1/login` | JWT login |
| POST | `/api/v1/logout` | Revoke current token |
| POST | `/api/v1/refresh` | Refresh JWT |
| GET | `/api/v1/me` | Current user, roles and permissions |
| GET/POST/PUT/DELETE | `/api/v1/specialties` | Browse/manage specialties |
| GET/POST/PUT | `/api/v1/doctors` | Browse/create/update doctors |
| PUT | `/api/v1/doctors/{doctor}/specialties` | Assign doctor specialties |
| PUT | `/api/v1/doctors/{doctor}/schedules` | Set weekly schedule |
| GET | `/api/v1/doctors/{doctor}/available-slots?date=YYYY-MM-DD` | Generate available slots |
| POST | `/api/v1/patients` | Reception creates a patient |
| GET | `/api/v1/patients` | Search patients |
| POST | `/api/v1/appointments` | Book an appointment |
| GET | `/api/v1/patients/me/appointments` | Patient's own appointments |
| GET | `/api/v1/doctors/me/appointments?date=YYYY-MM-DD` | Current doctor's schedule |
| POST | `/api/v1/appointments/{id}/confirm` | Confirm a pending appointment (reception/manager) |
| POST | `/api/v1/appointments/{id}/cancel` | Cancel appointment |
| POST | `/api/v1/appointments/{id}/check-in` | Register patient arrival |
| POST | `/api/v1/appointments/{id}/no-show` | Mark absence and evaluate restriction |
| GET/PUT | `/api/v1/appointments/{id}/medical-record` | Read/write protected clinical record |
| POST | `/api/v1/patients/{id}/unrestrict` | Manager removes restriction |
| GET/POST/PUT/DELETE | `/api/v1/roles` | Dynamic role management |
| GET | `/api/v1/permissions` | Browse permissions |
| POST | `/api/v1/users/{id}/roles` | Assign a role to a user |

## Booking request example
```json
{
  "doctor_id": 1,
  "starts_at": "2027-01-04 10:00:00"
}
```
A receptionist or manager must also send `patient_id`. A patient booking for themselves must not send another patient's ID. Patient self-registration requires a phone number; email is optional. If omitted, the API creates a unique local placeholder email. Login accepts either email or phone plus password.

## Weekly schedule request example
```json
{
  "schedules": [
    {"day_of_week": 1, "start_time": "10:00", "end_time": "16:00", "is_working": true},
    {"day_of_week": 2, "start_time": "00:00", "end_time": "00:00", "is_working": false}
  ]
}
```
Day numbering follows ISO-like Carbon numbering used by the API: Sunday `0`, Monday `1`, ..., Saturday `6`.

## Response contract
Every API response has the same top-level keys:
```json
{
  "success": true,
  "message": "Appointment booked.",
  "data": {},
  "errors": null
}
```
Validation errors use `422`, unauthenticated requests `401`, forbidden actions `403`, missing resources `404`, and business conflicts `409`.

## Tests
Run the included automated test suite after installing dependencies:
```bash
php artisan test
```
The Postman collection also includes organized request examples and expected JSON response examples.

## Important implementation notes
- API authentication uses JWT (`tymon/jwt-auth 2.3+ (Laravel 13 compatible)`).
- Roles and permissions use `spatie/laravel-permission`; all routes use explicit permissions and protected records use policies.
- Appointment booking uses database transactions and row locks. Use InnoDB tables in MySQL for reliable locking.
- The schedule is one continuous interval per weekday per doctor. Changing a doctor's consultation duration is rejected while future active appointments exist.
- Run `php artisan permission:cache-reset` after manual permission-table edits if cached authorization data appears stale. The repository intentionally excludes `.env`, `vendor`, and generated secrets. Generate them locally as shown above.

## Repository submission reminder
The assignment specification requires a hosted repository URL with a staged commit history and explicitly says that a compressed archive is not an accepted final submission. This ZIP is provided as a convenient local project handoff. After extracting it, create a remote repository under the exact naming convention requested by your instructor, push the project and its commit history, and submit the repository URL rather than this ZIP.
