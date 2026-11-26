# SchoolAssess UG

**Current development build: v0.2.0 (16 November 2026).** This is the same canonical project as v0.1.0, extended in place with assessment-service integration and access-control hardening. See `CHANGELOG.md` and `CONTINUATION.md`.

SchoolAssess UG is a PHP 8.4 / MySQL-MariaDB web application foundation for multi-school administration and competency-based assessment in Ugandan primary and secondary schools. It is designed for Windows XAMPP and uses native PHP, PDO prepared statements, Bootstrap 5 and a modular MVC-inspired folder layout.

> **Release status: development build / controlled pilot.** This package contains a working installer, authentication, tenant-aware school records, academic setup, learner and staff management, assessments and marks, workflow transitions, teacher allocation checks, attendance, report snapshots, school onboarding, audit records and documentation. It is **not yet certified as a production-ready commercial SaaS**. Payment-provider callbacks, full learner/guardian portals, complete CBC rubric authoring, messaging, automated backups/restores, subscription enforcement, broad automated integration tests and formal security review remain outstanding. See `CHANGELOG.md` and `docs/ACCEPTANCE_REPORT.md`.

## 1. Requirements

- Windows 10/11 with XAMPP (Apache + MySQL/MariaDB)
- PHP 8.4 (PHP 8.2+ may work, but PHP 8.4 is the target)
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`
- Modern browser
- Internet connection for Bootstrap/font CDN assets (the application itself does not require Node.js or Composer)

## 2. Install on XAMPP

1. Extract the ZIP into `C:\xampp\htdocs\schoolassess_ug`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Visit `http://localhost/schoolassess_ug/` or `http://localhost/schoolassess_ug/install.php`.
4. Enter database host `localhost`, port `3306`, database `schoolassess_ug`, username `root`, and your MySQL password. The installer creates the database if it does not exist.
5. Enter the first school's name and unique school code.
6. Create the platform super-administrator account (global platform access) and the first school-administrator account (school-scoped access). Use separate email addresses and strong passwords of at least 12 characters.
7. Click **Install SchoolAssess UG**. When successful, sign in using either account at `http://localhost/schoolassess_ug/public/`.
8. After verifying the installation, remove or rename `install.php`. The installation lock at `storage/installed.lock` and database config at `config/installed.php` prevent accidental reinstall. The `app`, `config`, `database`, `docs`, `storage` and `tests` folders are denied by Apache `.htaccess` rules.

If the installer reports a database connection failure, confirm that MySQL is running, the port is correct and the credentials are valid. If the installer cannot write `config/installed.php`, grant the Windows account running Apache write access to the `config` and `storage` folders for installation, then remove write access after setup.

## 3. First-use setup

1. Sign in as school administrator.
2. Update the school profile under **Settings**.
3. Create an academic year, then its terms.
4. Create classes and streams; create subjects.
5. Add departments, staff accounts and teacher allocations. Assign each teacher to the appropriate class, subject and academic year. Set a strong temporary password and communicate it securely.
6. Configure the school's curriculum framework, competencies, strands, sub-strands, learning outcomes, assessment criteria and grading scales using current school-approved references.
7. Add learners and place them in the correct class and stream.
8. Create assessments, enter marks, and use the workflow actions to submit, review, return, approve, lock and publish.
9. Record attendance and generate report-card snapshots from published assessments.

The platform administrator can onboard additional schools under **Platform schools**, activate or suspend schools, configure plans under **Plans**, and create pending invoices under **Subscriptions**. New schools receive a 30-day trial expiry and their own school administrator and tenant identifier. Payment confirmation and renewal extension are not integrated yet.

## 4. Important data rules

- All school-owned tables carry `school_id`; application queries scope records to the signed-in school and validate linked class/term/subject ownership before writes.
- Platform administrators are global accounts with `school_id = NULL`.
- A blank assessment score is stored as SQL `NULL`; a score of `0` is valid.
- Published report snapshots are stored as JSON records. Generating another snapshot creates another record; prior snapshots are not overwritten.
- Payment status is not manually set to paid. A verified payment-provider callback is required; no live provider is configured in this build.
- Curriculum frameworks and grading scales are schema-ready and must be configured against the current school-approved curriculum policy before operational use. Do not treat sample or locally configured descriptors as official NCDC content without verification.

## 5. Backup and restore

Use phpMyAdmin (`http://localhost/phpmyadmin`) to select the `schoolassess_ug` database, choose **Export**, select **Custom** or **Quick / SQL**, and download the SQL file. Store backups outside the web root on encrypted storage. To restore, create/select the target database in phpMyAdmin and import the SQL backup. Take a fresh backup before upgrades. Test restoration on a separate database before relying on a backup. Also back up `config/installed.php` securely; it contains database credentials and must never be shared.

## 6. Deployment notes

- Use HTTPS and set `session_secure` to `true` in `config/app.php` before production deployment.
- Use a dedicated least-privilege database account instead of the XAMPP `root` account.
- Keep PHP, MariaDB, Apache and the operating system patched.
- Keep `app`, `config`, `database`, `storage`, `docs` and `tests` outside the public document root in a hardened production deployment; this XAMPP package includes `.htaccess` protections for local convenience.
- Configure off-site backups, monitoring, mail delivery, payment webhooks and a formal privacy/data-retention policy before onboarding real learners.
- Do not upload real learner records to a public demo or development server.

## 7. Project structure

```text
schoolassess_ug/
  app/Core/             Database, security, audit, routing and view helpers
  app/Services/         Assessment rules and transactional workflow service
  app/Views/            PHP presentation templates
  config/               Application defaults and generated local DB config
  database/schema.sql   Versioned relational schema
  database/migrations/  Initial schema migration
  docs/                 Admin, deployment and acceptance documentation
  public/index.php      Application entry point
  public/assets/        CSS and JavaScript
  storage/              Installation lock, logs and backup directory
  tests/                Static checks, score-rule unit tests and manual QA plan
  install.php           Browser installation wizard
```

## 8. Troubleshooting

- **404 / directory listing:** confirm the folder name and Apache is running; open `/schoolassess_ug/`.
- **Database driver missing:** enable `pdo_mysql` in `C:\xampp\php\php.ini`, restart Apache.
- **Database access denied:** verify MySQL username/password in the installer; do not edit source files.
- **Blank page:** check `C:\xampp\apache\logs\error.log` and PHP error log; do not expose errors on a public server.
- **Cannot install again:** this is intentional after `config/installed.php` is created. Reinstall only after a full backup and controlled removal of the install lock/config.

## 9. QA

Run `tests\php_syntax_check.bat` from Command Prompt where PHP is on PATH. Follow `tests/MANUAL_QA.md` for database-backed test cases. This development environment did not include a MySQL server or the PHP `pdo_mysql` extension, so installation, SQL execution, cross-tenant runtime tests and browser workflows could not be executed here. Do not treat static lint as end-to-end acceptance.
