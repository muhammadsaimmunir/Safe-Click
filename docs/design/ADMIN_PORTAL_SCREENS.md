# SafeClick — Administrator Portal UI/UX Specification

**Design System Baseline**: [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | [safeclick-tokens.css](safeclick-tokens.css)  
**Stitch Catalog**: [ADMIN_CATALOG.md](../../design/stitch/ADMIN_CATALOG.md)  
**Architecture Binding**: All tables, KPIs, and forms bind directly to real Laravel/MySQL endpoints defined in [ROUTE_AND_API_CONTRACTS.md](../architecture/ROUTE_AND_API_CONTRACTS.md) — zero hardcoded analytics or stubbed controls.

---

## 1. Shared Admin Portal Shell
- **Left Sidebar (`240px`, collapsible to `64px` icon rail on desktop; slide-over drawer on `< 1200px`)**:
  - Header: `safeclick-logo.svg` (`safeclick-icon.svg` when collapsed) + collapse toggle (`panel-left-close` / `panel-left-open`).
  - Navigation Items (Lucide outline icons):
    1. `Overview` (`layout-dashboard`) -> `/admin/dashboard`
    2. `Users` (`users`) -> `/admin/users`
    3. `Roles & Permissions` (`shield-check`) -> `/admin/roles`
    4. `Subjects` (`book-open`) -> `/admin/subjects`
    5. `Domains & Topics` (`folder-tree`) -> `/admin/academic`
    6. `Classes & Groups` (`graduation-cap`) -> `/admin/classes`
    7. `Examinations` (`file-text`) -> `/admin/exams`
    8. `Reports` (`bar-chart-3`) -> `/admin/reports`
    9. `Audit Logs` (`scroll-text`) -> `/admin/audit-logs`
    10. `System Settings` (`settings`) -> `/admin/settings`
- **Topbar (`60px`, `#FFFFFF`, `1px solid #E2E8F0` bottom)**:
  - Left: Mobile menu button (`menu`) + Breadcrumbs (`Admin / Section / Sub-view`).
  - Right: Quick filter/search trigger + Account Menu dropdown (`Name • Admin`, `Settings`, `Sign Out` `POST /logout`).

---

## 2. Page-by-Page Specifications (Lists, Details, Forms, Filters, Dialogs & Empty States)

### 2.1 Overview (`/admin/dashboard`, Stitch: `b9a7b69d83f64d60b5ea3a39abffcd7c`)
- **Summary Metrics (4 compact cards)**: Total Users (`users`), Active Examinations (`activity`), Submitted Attempts (`check-square`), Pending Written Reviews (`clock`).
- **Analytics Row (Chart.js)**:
  - Left: *Attempts Over Last 14 Days* (`#0F766E` / `#2DD4BF` bar/line chart).
  - Right: *Role Distribution & System Summaries* (Admin / Teacher / Student active counts + storage/queue status).
- **Recent System Activity Table**: Timestamp (UTC), Actor, Action pill, Target Entity, Status, pagination footer.
- **Empty State**: If zero activity exists on fresh install, shows `No recorded activity yet` with `activity` icon.

### 2.2 Users (`/admin/users`, Stitch: `e9b3586ff87e496b9d91c33a96bfa9e2`)
- **Toolbar**: Search (`name` / `email`), Role filter (`All`, `Admin`, `Teacher`, `Student`), Status filter (`All`, `Active`, `Inactive`), **+ Create User** primary button.
- **List View**: Name, Email, Role badge (icon + label), Status pill (`Active` / `Inactive`), Last Login (UTC), Row Action menu (`Edit`, `Assign Role`, `Deactivate` / `Reactivate`), pagination.
- **Detail / Create / Edit Slide-Over Drawer**: Full Name, Unique Email, Role select, Status toggle, Initial/Reset Password (optional on edit). Server enforces self-demotion/last-active-admin protection.
- **Confirmation Dialog**: *Deactivate User Account* modal explaining that active sessions end while historical exam records remain preserved (`Cancel` / `Deactivate`).
- **Empty State**: `No users match your filters` + `Clear filters` button.

### 2.3 Roles and Permissions (`/admin/roles`, Stitch: `1aae46f3b9aa42f5b9c710fcb3621e8a`)
- **Role Summary Cards**: Administrator, Teacher, Student active counts and data-access scope.
- **Capability Matrix Table**: Maps all 8 platform capabilities (`Manage Users & Roles`, `Manage Academic Structure`, `Manage Question Bank`, `Create & Schedule Exams`, `Monitor Live Attempts & Logs`, `Grade Written Answers`, `Release & Export Results`, `View Audit Trail`) with `check-circle` (Full Access), `shield` (`Own/Assigned`), and `minus` (No Access) indicators.

### 2.4 Subjects (`/admin/subjects`, Stitch: `fed8aa44b7ff45ba8574203486db559e`)
- **Toolbar**: Search (`search`), Status filter (`All`, `Active`, `Archived`), **+ Create Subject** button.
- **List View**: Subject Code/Name, Domains Count, Topics Count, Questions Count, Status badge, Edit/Archive actions, pagination.
- **Create/Edit Modal & Archive Confirmation**: Name, Code, Description, Status; blocks hard deletion if linked to topics/questions (guides Admin to Archive).
- **Empty State**: `No subjects found` / `No archived subjects found` with `folder-open` icon and `Clear filters` / `Create Subject` CTA.

### 2.5 Domains and Topics (`/admin/academic`, Stitch: `7daa3c9af9744a72b73d9267d06d48b0`)
- **Two-Panel Hierarchy**: Left panel shows Subjects -> Domains tree (`+ Add Domain`); Right panel shows filtered Topics table (`Topic Name`, `Domain`, `Subject`, `Linked Questions`, `Status`, `Edit`/`Archive` + pagination).
- **Toolbar**: Subject filter, Search input, Status filter, **+ Add Domain / Topic** button.
- **Create/Edit Modal**: Subject select, Domain select, Topic Name, Status toggle.

### 2.6 Classes and Groups (`/admin/classes`, Stitch: `a8225d48edf94e6893d9c9dde1b4d616`)
- **Tabs**: `Classes` | `Student Groups`.
- **Master-Detail Layout**:
  - **Left Master List**: Classes (`Class Name`, `Assigned Teacher`, `Students`, `Groups`, `Status`) with search, Teacher filter, and **+ Create Class**.
  - **Right Detail Panel**: Selected class header + sub-tabs (`Enrolled Students` | `Subgroups`), search bar, **+ Enroll Students** multi-select modal, and Student Membership table (`Name`, `Email`, `Group`, `Enrolled Date`, `Remove` with confirmation dialog).

### 2.7 Examinations (`/admin/exams`, Stitch: `4735fc15a36b4e62943d850c07d18367`)
- **Toolbar**: Search (`title` / `teacher`), Status filter (`Draft`, `Published`, `Active`, `Closed`, `Archived`), Subject filter, Date range.
- **List View**: Exam Title, Teacher, Subject, Scheduled UTC Window, Duration, Assigned / Submitted Attempts, Secure Mode badge, Status pill, **View Details** action, pagination.
- **Detail Drawer**: Shows full exam policy configuration (`Attempt Limit`, `Pass Threshold`, `Negative Marking`, `Release Mode`, `Shuffle Flags`) and assigned classes/attempts progress summary.

### 2.8 Reports (`/admin/reports`, Stitch: `96955e61f52945d3a6d8a190594531b1`)
- **Toolbar**: Subject filter, Date Range, Exam Status, **Export CSV** button (`GET /admin/reports/export.csv`, formula-safe).
- **KPI Row & Chart.js Visuals**: Evaluated Exams, Graded Attempts, Institution Avg Score, Overall Pass Rate; *Score Distribution* bar chart + *Subject Average & Participation* grouped chart (`#0F766E` / `#2DD4BF`).
- **Summary Table**: Subject-level rows with per-subject CSV export action.

### 2.9 Audit Logs (`/admin/audit-logs`, Stitch: `b556c589960e49bbaf7fcc83178d19f4`)
- **Toolbar**: Search (`actor`, `entity`, `IP`), Event Type select (`user_created`, `user_role_changed`, `results_released`, `export_generated`, `import_committed`, `login_failed_lockout`), Actor filter, Date range, **Export Audit CSV**.
- **List View**: Timestamp (UTC), Actor (Name + Role), Event Type pill, Entity/Target, IP Address, Details summary, **Inspect** action, pagination.
- **Detail Drawer**: Shows immutable event metadata and formatted JSON payload (`before` / `after` values).

### 2.10 System Settings (`/admin/settings`, Stitch: `d14b373f70eb4343b42be2490b0e1069`)
- **Grouped Cards**:
  1. *Institutional Preferences*: Institution Name, Display Timezone (with explicit UTC DB storage note), Academic Term label.
  2. *Examination Defaults*: Pass Threshold %, Attempt Limit, Negative Marking default toggle, Result Release Mode default.
  3. *Secure Exam & Interruption Policies*: Secure Exam Mode default toggle, locked `10 seconds` Interruption Countdown, Server Timer Continuation policy, Teacher Review Flag Threshold (e.g., `3` fullscreen exits).
  4. *Data Retention & Privacy Rules*: `activity_logs` retention days, `audit_logs` retention days, explicit policy banner confirming webcam/biometric proctoring is disabled by policy.
- **Save Confirmation**: Confirmation dialog / toast confirming `settings_updated` audit log entry recorded.
