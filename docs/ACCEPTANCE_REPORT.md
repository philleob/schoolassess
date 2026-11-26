# Acceptance report — SchoolAssess UG v0.2.0

## Release decision

**Development build / integration-hardening release. Final commercial acceptance has NOT been achieved.** This update continues the canonical v0.1.0 codebase; it is not a replacement project and is not certified for production sale.

## Implemented capabilities

- Native PHP 8.4 / PDO application, XAMPP browser installer and MySQL/MariaDB schema.
- Platform administrator and school administrator creation, authentication, session regeneration, password hashing, login throttling, CSRF checks, output escaping and security headers.
- Tenant-aware school records and platform school onboarding, activation/suspension, plans and pending invoices.
- Learners, guardians, staff, departments, classes, streams, subjects, teacher allocations, academic years, terms and announcements.
- Configurable curriculum frameworks, competencies/outcomes and grading scales.
- Assessment creation, score capture, missing-versus-zero semantics, workflow history, role checks, allocation checks and atomic workflow transitions.
- Attendance with class allocation checks for teachers, date validation and transactional batch save.
- Published-results report snapshots and audit records.
- Guardian-link database migration and parent/learner portal presentation templates are present in the source package; complete authenticated portal workflows are not yet wired or accepted.
- Documentation, static checks and score-rule unit tests.

## v0.2.0 integration hardening

- Teachers only see their own assessments and allocated class rosters.
- Teacher report generation is checked against class allocation and the selected term's academic year.
- Marks cannot be changed after submission; correction requires a return workflow.
- Workflow state and history writes are atomic and guarded against concurrent status changes.
- Installer input validation is stricter and technical exceptions are logged rather than exposed in the installer page.

## Checks performed

- PHP 8.4.24 syntax lint: **PASS — 34 PHP files**.
- Score parsing unit checks: **PASS — blank NULL, valid zero, decimals, invalid text, negative, above-maximum and zero-maximum cases**.
- Core schema static assertions: **PASS**.
- PHP built-in HTTP smoke test: **PASS** — root redirects to the public entry point, installer renders with HTTP 200, and pre-install public entry redirects to the installer.
- PHP built-in HTTP smoke test: **PASS** — root returned HTTP 302 to `public/index.php`; installer returned HTTP 200 and rendered its installation form.
- ZIP integrity: **verified after this package rebuild**; archive file count and CRC checks are recorded in the delivery message. Generated installer secrets/lock files are excluded.

## Tests not run / limitations

- PDO core is present, but `pdo_mysql` and `pdo_sqlite` are unavailable; no MySQL/MariaDB server is available. The installer, SQL DDL, foreign keys, transactions and live application workflows have not been executed against a database in this environment.
- Formal two-tenant runtime/penetration tests are not yet complete. Tenant-aware application checks exist, but database-level composite tenant foreign keys still need a versioned migration.
- Learner and parent portals and guardian account linking remain incomplete end-to-end; portal view templates and a migration are included but are not fully wired. Secure password reset delivery, complete rubric assessment, achievement calculation, full moderation, branded PDF and bulk Excel exports remain incomplete.
- Payment provider callbacks, webhook signature verification, idempotent renewal, notifications, backup/restore UI, updater and uninstall safeguards remain incomplete.
- Browser automation, accessibility, load testing, independent security review and production deployment validation remain outstanding.

## Release suitability

Suitable for continued development and controlled code review. A local XAMPP installation should be tested with a disposable database before real school data is entered. **Not yet suitable for sale or production deployment as a finished commercial SaaS.**
