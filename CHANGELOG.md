# Changelog

## 0.1.0 — 2026-11-16

- Created a fresh native PHP 8.4 / PDO / MySQL project for XAMPP.
- Added browser installer, database connection setup, schema installation and initial platform/school administrator creation.
- Added school-scoped users, learners, staff, classes, streams, subjects, academic years, terms and announcements.
- Added school-configurable departments, teacher allocations, curriculum frameworks, competency/outcome records and grading scales.
- Added platform subscription plan creation, pending invoice creation, 30-day trial expiry checks and school activation/suspension.
- Added CSV exports for configured record lists.
- Added assessment creation, marks entry with NULL-versus-zero semantics, workflow history and guarded state transitions.
- Added class attendance, published-assessment report snapshots, audit trail, school profile settings and platform school onboarding.
- Added tenant scoping in application queries and linked-record validation in the implemented school modules.
- Added documentation, static syntax check and manual QA plan.
- Known outstanding work is listed in `docs/ACCEPTANCE_REPORT.md`.

## 0.2.0 — 2026-11-16 (integration hardening)

- Added a reusable assessment domain service for score validation, teacher allocation checks and atomic workflow transitions with transaction-safe history records.
- Preserved the critical distinction between an unentered `NULL` mark, a valid numeric zero and invalid/out-of-range scores.
- Restricted teacher assessment lists to assessments assigned to the signed-in teacher and made assessment controls role-aware.
- Made marks read-only after submission; corrections require the assessment to be returned through the workflow.
- Restricted teacher attendance class lists and roster access to classes allocated in the current academic year; validated attendance dates and made attendance batch saves transactional.
- Restricted teacher report-card generation to allocated classes and rechecked class allocation against the selected term's academic year on submission.
- Removed platform administrator access to school-scoped assessment routes where no tenant context exists.
- Hardened installer validation for database identifiers, host/port values and distinct platform/school administrator email addresses; technical exceptions are logged rather than shown to installer users.
- Added executable unit checks for score parsing and expanded static checks. MySQL-backed integration remains unavailable in this environment.

## 0.2.0 source-package rebuild — 2026-11-16

- Rebuilt the distributable ZIP from the complete current canonical source directory rather than relying on an earlier archive snapshot.
- Included all current application, migration, view, asset, documentation and test files, including the newer guardian-link migration and portal presentation templates.
- Refreshed the continuation report and acceptance evidence. This is a packaging consolidation only; it does not claim that the remaining commercial features are complete.
