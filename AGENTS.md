# Salvia Apartment Management System

## Project

- PHP 8 MVC application for apartment management.
- Entry pages live in the project root; shared code is under `app/`.
- Database: MariaDB `salviaapartment`, accessed through the `Database` singleton.
- UI uses the blue theme (`#1565c0`) across owner, staff, admin, and login pages. The legacy `css/admin-pink.css` filename remains for compatibility but its palette is blue.

## Commands

- PHP: `C:\xampp\php\php.exe`
- MySQL: `C:\xampp\mysql\bin\mysql.exe`
- Lint: `C:\xampp\php\php.exe -l <file>`
- Tests: run scripts from `C:\Users\razin\AppData\Local\Temp\opencode`
- Start test with: `C:\xampp\php\php.exe "C:\Users\razin\AppData\Local\Temp\opencode\<test>.php"`

## Conventions

- Keep the existing MVC structure and singleton `Database`.
- Use prepared statements for database queries.
- Use CSRF protection on all state-changing POST requests.
- Mail: set `SMTP_HOST/USER/PASS/PORT/ENCRYPTION` and `MAIL_FROM_EMAIL` env vars to send real email. Copy `.env.example` to `.env` and fill in `SMTP_USER`/`SMTP_PASS` (loaded by `config/bootstrap.php`, web-denied via `.htaccess`). When unset, `MailService` writes the message to `storage/mail.log` and reports success (dev fallback).
- Enforce role-based authorization with `Auth`.
- Migrations must be additive and idempotent.
- Do not rewrite or delete real application data.
- Follow existing page and service patterns before introducing new abstractions.

## Migrations

- `database/migrations/001` through `003`: accounts, maintenance, facility booking.
- `004_notifications.sql`: base notifications table (retained for existing data; notification feature disabled in application code).
- `005`, `006`, `007`: Phase 4 maintenance and Phase 5 facility enhancements.
- `008_remove_gym_and_pool_facilities.sql`: permanently removes Gym and Swimming Pool.
- `009_notification_enhancements.sql`: notification deduplication and read tracking (retained for existing data).

## Phase Status

- Phase 3 complete. Regression: 84 checks passed.
- Phase 4 complete. Regression: 107 checks passed.
- Phase 5 complete. Regression: 193 checks passed, including 11 concurrency checks.
- Proposal alignment: 46 checks passed. The system implements only MVC and Singleton patterns. Notification/observer features are disabled in application code; database tables and existing records are preserved.

## Approved Scope

- Existing improved modules: User and Staff Management, Parking Management, Maintenance Request Management, Payment Management, Notice Management, Admin and Staff Dashboard.
- New modules: Maintenance Tracking Timeline and Facility Booking.
- Facility status is checked manually on `my_facility_bookings.php`; no notification, popup, email, or SMS delivery is performed.

## Test Coverage

- Phase 6 notification tests are not run because that behavior is outside the approved proposal.
- Proposal alignment tests: `proposal_alignment.php` (46 checks).
- Phase 5 tests: `phase5_test.php`, `phase5_render.php`, `phase5_e2e.php`, `phase5_concurrency.php`.
- Phase 4 tests: `phase4_test.php`, `phase4_render.php`, `phase4_e2e.php`.
- Phase 3 tests: `phase3_test.php`, `render_all.php`, `page_flow_test.php`, `staff_e2e.php`, `payment_e2e.php`, `parking_e2e.php`.
- All test data must be cleaned up after each run.

## Current Data Invariants

- Users: 9.
- Maintenance requests: 3.
- Maintenance history: 3.
- Facilities: 3 (Multipurpose Hall, Badminton Court, BBQ Area).
- Facility bookings: 1 real booking, id 41, owner 5, Badminton Court, `2026-12-09 08:00-10:00`, Approved.
- Notifications: 1 real notification, id 2, user 5, approved booking 41.
- News notices: 1.
- Payments: 5.
- Visitor bookings: 3 (ids 3, 5, 31; 31 is real owner-entered data, preserve).
- Preserve the real booking and its notification during tests.
