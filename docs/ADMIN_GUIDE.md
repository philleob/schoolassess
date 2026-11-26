# School administrator guide

## Roles

- **School administrator:** manages the school profile, staff, learners, classes, streams, subjects, academic years, terms and announcements; has broad school-level access.
- **Headteacher:** school leadership access, assessment approvals and school oversight.
- **Deputy headteacher / Director of studies:** academic review and return workflows.
- **Teacher / Class teacher:** assessment creation and assigned assessment marks; attendance and reports within the current school tenant.
- **Learner / Parent:** account roles are represented in the schema; dedicated self-service portals and guardian linking are not yet complete in this development release.
- **Platform super administrator:** global platform dashboard, school onboarding, activation/suspension, plan setup, pending invoice creation and platform audit access.

## Academic setup sequence

1. Add an academic year with start/end dates.
2. Add terms that belong to that academic year.
3. Add departments, class levels and streams.
4. Add subjects and staff accounts.
5. Create teacher allocations for class, subject and academic year.
6. Configure the school's approved curriculum framework, competencies, strands, sub-strands, outcomes, criteria and grading scales.
7. Add learners and guardian records with unique admission numbers and class/stream placement.

## Assessment lifecycle

Create an assessment with a term, class, subject, type and maximum score. Teacher and class-teacher accounts must have a matching teacher allocation for the selected academic year. Enter a score for each learner. Leave a field blank if no mark has been entered; enter `0` for a genuine zero. Save marks, then submit. Depending on the user's role, the assessment can be reviewed, returned for correction, approved, locked and published. Each state transition is recorded in workflow history and the audit log.

## Report cards

The report generator currently produces a printable snapshot from published assessment marks for one learner and term. Use the browser print dialog and choose **Save as PDF**. Competency narrative summaries, attendance rollups, branded PDF templates and bulk generation remain planned work.

## Data protection

Use individual accounts. Never share administrator credentials. Disable accounts when staff leave. Export and protect backups. Do not expose the application publicly until the outstanding security and privacy work in the acceptance report is complete.
