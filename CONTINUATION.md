# SchoolAssess UG continuation report

Canonical project directory: `schoolassess_ug/`
Application version: `0.2.0` (integration-hardening development build)
Package rebuild: 16 November 2026

## Preserved project

This package consolidates the current canonical source tree. It does not start a second application or replace the database design. It includes the native PHP application, browser installer, current MySQL schema, versioned SQL migrations, application views/assets, documentation and test scripts.

## Current implemented areas

- Native PHP 8.4 application using PDO and MySQL/MariaDB.
- Browser installer that creates the database and initial platform/school administrator accounts.
- Authentication, session regeneration, password hashing, login throttling, CSRF checks and output escaping.
- Platform school onboarding, activation/suspension, plan records and pending invoices.
- School academic setup, classes, streams, subjects, departments, staff, learners, guardians and teacher allocations.
- Configurable curriculum framework, competency/outcome and grading-scale records.
- Assessment creation, mark entry, NULL-versus-zero handling, teacher allocation checks and workflow history.
- Attendance registers and published assessment report snapshots.
- Audit records, CSV exports, school settings and role-aware navigation.
- Guardian-link migration and parent/learner portal presentation templates are included as development artifacts; the corresponding complete authenticated portal workflows are not yet wired and accepted.

## Verification performed for this package rebuild

- PHP CLI 8.4.24: `php tests/run_static_checks.php` passed; 34 PHP files passed syntax checks, assessment score-rule tests passed, and static schema assertions passed.
- PHP built-in HTTP smoke test: root returned HTTP 302 to `public/index.php`; installer returned HTTP 200 and rendered its installation form.
- No generated installation credentials, `config/installed.php`, log files or live database contents are included.
- ZIP integrity and archive contents were checked after packaging.

## Not verified / outstanding before commercial acceptance

- This environment has no `pdo_mysql`, `pdo_sqlite` or MySQL/MariaDB server. SQL installation, migrations, foreign keys, real login, CRUD, transaction behavior and database-backed workflows have not been executed here.
- Formal two-school runtime tenant-isolation and penetration tests remain outstanding; database-level tenant-aware composite foreign keys need review and testing.
- Learner and parent portals and guardian account linking are not complete end-to-end features. Portal templates and a migration are included but must not be treated as fully functional.
- Full CBC rubric assessment, achievement calculations, moderation, complete report-card generation, branded PDF and bulk Excel exports remain outstanding.
- Payment gateway callbacks, signature verification, idempotent renewal and verified payment status updates remain outstanding. Invoices created by this build are pending only.
- Password reset delivery, notification centre, automated backup/restore, update/uninstall safeguards, accessibility, load testing and independent security review remain outstanding.

## Next implementation order

1. Run the installer and migrations against MySQL/MariaDB with `pdo_mysql`; fix actual database errors.
2. Complete tenant-aware integrity constraints and two-school authorization tests.
3. Finish guardian account linking and authenticated learner/parent portals.
4. Implement CBC rubric capture, achievement calculations and moderation.
5. Complete report cards, snapshot history, attendance aggregation, PDF and spreadsheet exports.
6. Integrate payment sandbox/webhooks with signature verification and idempotent renewal.
7. Add secure password reset, notifications, backup/restore, updater and uninstall safeguards.
8. Execute full role, security, browser, backup/restore and deployment acceptance tests.

Continue in this project directory. Preserve existing modules and use versioned migrations for schema changes. Do not claim production or commercial readiness until the outstanding tests and features have passed acceptance.
