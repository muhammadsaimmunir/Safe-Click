# SafeClick — Administrator User Guide

## 1. Signing In & Account Security
- Open `/login` and sign in with your institution-provisioned Administrator email and password.
- Public self-registration is disabled. All accounts are created and managed inside the Admin Portal.
- Rotate your password anytime via **Profile & Password** (`/profile`).

## 2. Dashboard Overview (`/admin/dashboard`)
- Displays live database counts for Total Users, Active Examinations, Active Subjects, and Active Classes.
- Inspect the 14-day Audit Events chart, Role Distribution summary, and recent security/governance log entries.

## 3. Managing Users & Roles (`/admin/users`, `/admin/roles`)
- Filter users by role (`admin`, `teacher`, `student`), status (`active`, `inactive`), or search term.
- Create new accounts, edit user details, assign roles, and toggle account status (`Active` / `Inactive`).
- **Safety Guard**: SafeClick prevents removing or deactivating the final active Administrator account.
- Deactivated users are immediately blocked from logging in and terminated mid-session on their next request.

## 4. Academic Structure (`/admin/subjects`, `/admin/academic`, `/admin/classes`)
- **Subjects**: Create and toggle active academic subjects (e.g., `CS-101 Computer Science`).
- **Domains & Topics**: Organize hierarchical domains and topics under each subject for Question Bank tagging and randomized exam selection rules.
- **Classes & Student Groups**: Create classes, assign an owning Teacher, enroll/remove students, and organize optional Student Groups for targeted exam assignments.

## 5. Examinations Overview (`/admin/exams`)
- Review system-wide draft, published, closed, and archived examinations across all instructors.

## 6. Reports & Formula-Safe Exports (`/admin/reports`)
- View examination status distributions and audit-event trend charts.
- Export user summaries, examination summaries, and filtered audit logs as formula-safe UTF-8 CSV files.

## 7. Audit Logs & System Settings (`/admin/audit-logs`, `/admin/settings`)
- Filter administrative, authentication, import, grading, release, and export events by action, actor, or date.
- Configure examination defaults (display timezone, interruption wait countdown, timer continuation policy) and `log_retention_days`.
- Use **Prune Expired Logs** (or daily scheduled `logs:prune-expired` cron) to enforce institutional data-retention rules.
