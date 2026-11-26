# Manual QA checklist

Run these tests on a disposable MySQL database and two test schools. Record the tester, date, result and evidence for each case.

## Installation and accounts

- [ ] Fresh install creates database, schema, first school, school administrator and platform super-administrator.
- [ ] Reopening installer after successful install is blocked.
- [ ] Invalid database credentials produce a safe error without leaking secrets.
- [ ] Correct credentials allow login; wrong password is rejected.
- [ ] Five failed logins trigger temporary account lock; lock expires after 15 minutes.
- [ ] Session ID changes after login; logout destroys the session.
- [ ] Missing/invalid CSRF token rejects a POST request.

## Tenant isolation

- [ ] Create School A and School B with separate administrators.
- [ ] School A cannot list, view, edit or modify School B learners, staff, classes, subjects, terms, assessments, marks, attendance, reports or announcements by changing IDs or POST payloads.
- [ ] A School A learner ID combined with a School B class/stream ID is rejected.
- [ ] A School A assessment cannot accept a School B learner mark.
- [ ] School administrator cannot access platform school onboarding or invoice pages.
- [ ] Platform administrator can onboard School C and cannot accidentally create school-owned records without selecting a school context.

## Assessment and results

- [ ] Assessment maximum score must be positive.
- [ ] Score below zero or above maximum is rejected.
- [ ] Blank mark persists as SQL NULL; a zero score persists as numeric 0.
- [ ] Teacher can enter marks only for own assessment; school administrator can administer school assessments.
- [ ] Invalid workflow transitions are rejected.
- [ ] Only permitted roles can review, return, approve, lock and publish.
- [ ] Locked/published assessment marks cannot be changed.
- [ ] Report snapshot includes only published assessment marks.
- [ ] Generating a second report snapshot does not overwrite the earlier snapshot.

## Attendance, audit and operations

- [ ] Attendance is unique per learner per date and can be corrected by authorized staff.
- [ ] Attendance statuses are limited to present, absent, late and excused.
- [ ] Create/update/login/workflow actions are recorded in audit logs.
- [ ] School users see only their school's audit records.
- [ ] Platform administrator sees global audit records.
- [ ] Backup and restore are tested on a separate database using phpMyAdmin.
- [ ] Print-to-PDF report is readable on A4 paper.

## Security and non-functional

- [ ] Test stored/reflected XSS payloads in all text fields.
- [ ] Test SQL injection strings in login, search and record forms.
- [ ] Test IDOR by changing record IDs in URLs and POST bodies.
- [ ] Verify HTTPS and secure cookies on deployment.
- [ ] Verify uploaded files cannot execute PHP (uploads are not yet implemented in the application).
- [ ] Test keyboard navigation, contrast, mobile layout and screen-reader labels.
- [ ] Conduct load test and independent security review before production.
