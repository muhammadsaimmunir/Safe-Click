# SafeClick — Design Consistency Audit & Implementation Handoff

**Audit Scope**: All 39 Google Stitch screens (`projects/17400519687496333306`) and 14 exported HTML reference prototypes across Public/Auth, Administrator Portal, Teacher Portal, Student Portal, and Secure Examination Room.  
**Target Implementation Stack**: Laravel Blade + Customized Bootstrap 5 + [safeclick-tokens.css](safeclick-tokens.css) + Vanilla JS + Lucide SVG icons + Chart.js (Stitch's Tailwind CDN HTML exports are visual references only).

---

## 1. Design Consistency Audit Findings

Automated static inspection of all 14 local HTML exports (`design/stitch/**/*.html`) plus manual alignment review against [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) yielded the following exact audit results:

| Audit Dimension | Observed Result Across Screens | Remediation / Blade Implementation Rule |
| :--- | :--- | :--- |
| **Typography** | `Inter` present in `14/14` exports (`JetBrains Mono` in `live-attempts-desktop.html`). | Load `Inter` (plus `JetBrains Mono` / `tabular-nums`) globally in base Blade layouts. |
| **Color Palette** | `#0F766E` and `#FFFFFF` present in `14/14` exports; Stitch Theme Material tokens occasionally map `#F8FAFC` to `#F7F9FB`. | Enforce exact CSS variables from [safeclick-tokens.css](safeclick-tokens.css) (`--sc-bg: #F8FAFC`, `--sc-border: #E2E8F0`, `--sc-navy: #101828`, `--sc-primary: #0F766E`, `--sc-accent: #2DD4BF`). |
| **Zero Emojis** | `0` emojis detected across `14/14` HTML exports. | Maintain `0` emojis in all Blade templates, JS strings, and validation messages. |
| **SVG Iconography** | **Drift Found**: `5/14` exports (`student/overview`, `student/results`, `teacher/live-attempts`, `teacher/question-bank`, `teacher/written-evaluation`) included Google `material-symbols-outlined` font icons, and SVG sizes varied (`14px`–`32px`). | **Mandatory Fix in Blade**: Replace all Material Symbols with standardized inline Lucide outline SVG Blade components (`16px` inline/table, `18px` sidebar/buttons, `20px` alerts, `24px` empty states, `32px` auth brand). |
| **Navigation Shell** | Consistent `240px` collapsible left sidebar + `60px` topbar with breadcrumbs & account menu across Admin (`10` items), Teacher (`10` items), and Student (`7` items); Exam Room correctly removes sidebar for a `56px` `#101828` header. | Implement 3 clean Blade layouts: `layouts/public.blade.php`, `layouts/portal.blade.php` (role-driven sidebar partial), and `layouts/exam-room.blade.php`. |
| **Buttons & Forms** | Consistent `8px` radius, `#0F766E` primary, `#FFFFFF` outline secondary, `#991B1B` destructive. **A11y Drift Found**: Some Stitch search/filter inputs omitted explicit `<label>` elements. | Bind every `<input>`, `<select>`, and `<textarea>` in Blade to `<label for="...">` (or `.visually-hidden` label) and `aria-describedby` for validation errors. |
| **Tables & Pagination** | Consistent `.sc-card` wrapper, uppercase `12px` headers, status badges, and pagination footers. | Standardize on Bootstrap `.table` + `.sc-card` + responsive `.table-responsive` wrapper. |
| **Responsiveness** | **Drift Found**: Stitch HTML canvas fragments omit `<meta name="viewport">`. | Add `<meta name="viewport" content="width=device-width, initial-scale=1">` in all Blade `<head>` layouts; verify `1440px` desktop, `768px` tablet drawer collapse, and `390px` mobile stacking. |
| **Accessibility & States** | Semantic badges combine color + icon + text; Exam Room defines `aria-live` autosave & timer updates, plus Loading/Empty/Error/Confirmation states. | Enforce `:focus-visible` (`2px solid #0F766E` + halo), focus-trapped Bootstrap modals, and `prefers-reduced-motion` on `.sc-skeleton`. |

---

## 2. Requirements-to-Screen Coverage Verification (`FR-01` – `FR-20`)

Every documented functional requirement maps directly to verified Phase 3 screens and states (zero unapproved features added):

| FR | Requirement | Primary Screen(s) & Supporting States |
| :--- | :--- | :--- |
| `FR-01` | Authentication | Institution Login (Desktop & Mobile), Forgot Password, Set New Password, Access Denied / Rate Limit (`429`) |
| `FR-02` | Role-based access | Admin Roles & Permissions Matrix, Role-scoped Sidebars, Access Denied (`403`) |
| `FR-03` | User management | Admin Users Directory, Create/Edit User Drawer, Deactivate Confirmation Modal, Empty State |
| `FR-04` | Academic structure | Admin Subjects (+ Empty/Dialog), Domains & Topics Hierarchy, Classes & Groups Master-Detail |
| `FR-05` | Question management | Teacher Question Bank + Preview Drawer + Archive Modal, Question Editor (+ Versioning Banner) |
| `FR-06` | Bulk import | Teacher Bulk Question Import Wizard (Template Download -> Upload -> Validation Preview -> Errors -> Summary) |
| `FR-07` | Exam creation | Teacher Multi-Step Exam Builder (Steps 1–4: Setup, Pool Rules, Marks, Schedule; Steps 5–7: Secure Mode, Publish) |
| `FR-08` | Assignment | Teacher Exam Builder Step 6 (Classes, Groups, Individual Students) & My Examinations |
| `FR-09` | Exam attempt | Student Overview, Exam Instructions & Readiness Gate, Secure Exam Room (Question/Option Display) |
| `FR-10` | Autosave | Secure Exam Room Header (`Saved` / `Saving...`), Recovery Gallery (Offline Queue & Reconnect Sync) |
| `FR-11` | Secure exam controls | Exam Instructions Disclosure, Secure Exam Room, Recovery Gallery (`Fullscreen Permission Denied`) |
| `FR-12` | Activity logging | Teacher Live Attempts & Attempt Observation Log Drawer (`BR-08` honest review banner) |
| `FR-13` | Interruption handling | Fullscreen Interruption Overlay (`10s` locked countdown, continuing server timer note, user-click Return) |
| `FR-14` | Timer & submission | Secure Exam Room Header Timer, Submit Confirmation Modal, Time-Expired Auto-Submit State |
| `FR-15` | MCQ evaluation | Teacher Results & Analytics (`Objective` column, `Recalculate Results`), Student Released Result Breakdown |
| `FR-16` | Written evaluation | Teacher Written Evaluation Workspace (Queue, Rubric, Marks, Feedback, Progress Bar) |
| `FR-17` | Results | Student Submission Confirmation, Pending Evaluation State, Released Result Detail, Attempt History |
| `FR-18` | Export | Admin Reports Export CSV, Admin Audit Export CSV, Teacher Exports Generator & Recent Exports |
| `FR-19` | Analytics | Admin Overview & Reports (Chart.js), Teacher Overview & Results/Analytics (Chart.js) |
| `FR-20` | Audit trail | Admin Overview Recent Activity, Admin Audit Logs + Event JSON Inspector Drawer |

---

## 3. Exported Design Package & Clickable Prototype

| Asset Type | Location |
| :--- | :--- |
| **Clickable Prototype Hub** | [design/stitch/prototype/index.html](../../design/stitch/prototype/index.html) |
| **Design Tokens (JSON & CSS)** | [DESIGN_TOKENS.json](DESIGN_TOKENS.json) & [safeclick-tokens.css](safeclick-tokens.css) |
| **Brand SVG Assets** | [safeclick-icon.svg](../../design/brand/safeclick-icon.svg), [safeclick-logo.svg](../../design/brand/safeclick-logo.svg), [safeclick-logo-dark.svg](../../design/brand/safeclick-logo-dark.svg) |
| **Screen Specifications** | [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md), [PUBLIC_AND_AUTH_SCREENS.md](PUBLIC_AND_AUTH_SCREENS.md), [ADMIN_PORTAL_SCREENS.md](ADMIN_PORTAL_SCREENS.md), [TEACHER_PORTAL_SCREENS.md](TEACHER_PORTAL_SCREENS.md), [STUDENT_AND_EXAM_ROOM_SCREENS.md](STUDENT_AND_EXAM_ROOM_SCREENS.md) |
| **Stitch Screen Catalogs** | [PUBLIC_AUTH_CATALOG.md](../../design/stitch/PUBLIC_AUTH_CATALOG.md), [ADMIN_CATALOG.md](../../design/stitch/ADMIN_CATALOG.md), [TEACHER_CATALOG.md](../../design/stitch/TEACHER_CATALOG.md), [STUDENT_EXAM_CATALOG.md](../../design/stitch/STUDENT_EXAM_CATALOG.md) |
| **Exported Stitch HTML References (14)** | `design/stitch/public-auth/*.html`, `design/stitch/admin/*.html`, `design/stitch/teacher/*.html`, `design/stitch/student/*.html` |

---

## 4. Laravel Blade & Bootstrap 5 Implementation Handoff Matrix

> **Stack Rule**: Convert Stitch's Tailwind utility classes to **Bootstrap 5 grid/utilities + `safeclick-tokens.css` custom classes** (`sc-card`, `sc-badge-*`, `sc-sidebar`, `sc-topbar`, `sc-exam-header`). Do **not** install Tailwind CSS or Node runtime dependencies into production.

### 4.1 Reusable Blade Component Mapping
- `resources/views/layouts/public.blade.php` — Minimal navbar + content + footer (`viewport` meta, Bootstrap 5, `safeclick-tokens.css`).
- `resources/views/layouts/portal.blade.php` — `240px` collapsible role sidebar + `60px` breadcrumb/account topbar + flash alerts.
- `resources/views/layouts/exam-room.blade.php` — Distraction-free `56px` `#101828` header + exam canvas + interruption overlay slot.
- `resources/views/components/sc/` — `card.blade.php`, `badge.blade.php`, `icon.blade.php` (Lucide outline SVG sprite/partials), `pagination.blade.php`, `empty-state.blade.php`, `confirm-modal.blade.php`, `skeleton.blade.php`.

### 4.2 Screen-to-Role, Route & Interaction Handoff Table

| Screen | Role | Route (`ROUTE_AND_API_CONTRACTS.md`) | Blade Layout & Key Components | Required Interaction Behavior |
| :--- | :--- | :--- | :--- | :--- |
| Landing / Features / Workflow / FAQ | Public | `GET /` | `layouts/public`, `sc-card`, `accordion`, `sc-icon` | Smooth anchor scroll, accessible FAQ `aria-expanded` toggle, responsive drawer nav. |
| Technical Requirements & Help | Public | `GET /help/technical-requirements` | `layouts/public`, `sc-card`, `accordion` | Interactive readiness checklist + troubleshooting accordion. |
| Privacy Policy & Terms | Public | `GET /privacy`, `GET /terms` | `layouts/public`, sticky TOC, `nav-tabs` | Tab switch / route switch between Privacy and Terms; anchor scroll. |
| Login / Forgot / Reset Password | Guest | `GET/POST /login`, `/forgot-password`, `/reset-password` | `layouts/public` (auth variant), `sc-card` | CSRF token, show-password toggle (`eye`/`eye-off`), client disable-on-submit, non-enumerating reset banner. |
| Access Denied & Error Pages | Any | `403`, `404`, `429`, `500` views | `layouts/public`, `sc-badge-danger` | Safe dashboard/login redirect; zero stack traces. |
| Admin Overview | Admin | `GET /admin/dashboard` | `layouts/portal`, KPI cards, Chart.js canvas, table | Real SQL counts & Chart.js JSON hydration; sidebar collapse persisted in `localStorage`. |
| Admin Users | Admin | `GET/POST/PUT /admin/users` | `layouts/portal`, `offcanvas` drawer, `confirm-modal` | Debounced search, role/status filters, slide-over create/edit, deactivate confirmation. |
| Admin Roles & Permissions | Admin | `GET /admin/roles` | `layouts/portal`, `sc-card`, matrix table | Read-only RBAC summary & live user counts per role. |
| Admin Subjects / Domains & Topics | Admin | `GET/POST/PUT /admin/subjects`, `/admin/academic` | `layouts/portal`, tree + table, `modal`, `empty-state` | Hierarchy filtering, create/edit modals, archive protection check. |
| Admin Classes & Groups | Admin | `GET/POST /admin/classes`, `/admin/groups` | `layouts/portal`, split master-detail, `nav-tabs` | Select class to load enrolled students/subgroups; enroll/remove confirmation. |
| Admin Examinations & Reports | Admin | `GET /admin/exams`, `/admin/reports` | `layouts/portal`, `offcanvas` detail, Chart.js | Inspect exam rules/cohorts; filter & stream formula-safe CSV export. |
| Admin Audit Logs & Settings | Admin | `GET /admin/audit-logs`, `GET/PUT /admin/settings` | `layouts/portal`, `offcanvas` JSON viewer, form cards | Filterable audit log inspection; settings save confirmation + audit entry. |
| Teacher Overview | Teacher | `GET /teacher/dashboard` | `layouts/portal`, KPI cards, Chart.js, queue list | Live SQL metrics linking directly to grading & live monitoring. |
| Teacher Question Bank & Editor | Teacher | `GET/POST/PUT /teacher/questions` | `layouts/portal`, `offcanvas` preview, type tabs | 5-facet filters, preview drawer, dynamic MCQ options, immutable version notice. |
| Teacher Bulk Import Wizard | Teacher | `GET/POST /teacher/questions/import` | `layouts/portal`, 4-step stepper, preview tables | Template download, upload validation, error table, atomic valid-row commit. |
| Teacher Exam Builder (Steps 1–7) | Teacher | `GET/POST/PUT /teacher/exams` | `layouts/portal`, 7-step stepper, pool builder, `modal` | Resumable draft save, live pool sufficiency check, assign cohorts, publish confirmation. |
| Teacher Live Attempts | Teacher | `GET /teacher/exams/{id}/attempts` | `layouts/portal`, `alert-info` (`BR-08`), `offcanvas` | Poll/refresh attempts, inspect chronological `activity_logs`, save review note. |
| Teacher Written Evaluation | Teacher | `GET /teacher/evaluation`, `POST /teacher/answers/{id}/grade` | `layouts/portal`, split queue + workspace | Bounded marks validation (`0..max`), rubric toggle, Save & Next Pending. |
| Teacher Results, Analytics & Exports | Teacher | `GET /teacher/results`, `/teacher/exports` | `layouts/portal`, Chart.js, `confirm-modal` | Recalculate results, manual Release confirmation, formula-safe CSV / optional XLSX stream. |
| Student Overview & History | Student | `GET /student/dashboard`, `/student/exams`, `/student/attempts` | `layouts/portal`, KPI cards, exam cards, table | Server-computed availability badges (`Open Now`, `Upcoming`, `Closed`), resume vs. start. |
| Exam Instructions & Readiness | Student | `GET /student/exams/{id}/instructions` | `layouts/public` (minimal header), policy cards | Readiness checkbox unlocks `Start Exam`; submit triggers Fullscreen API user gesture. |
| Secure Examination Room | Student | `GET /attempts/{id}` + JSON endpoints | `layouts/exam-room`, `56px` navy header, navigator | Fetch `/questions` (no keys), sync server timer, debounced+periodic autosave + offline `sessionStorage` queue, `Mark for Review`, keyboard nav, Submit confirmation modal. |
| Fullscreen Interruption & Recovery | Student | `POST /attempts/{id}/events` | `exam-room` overlay (`z-9999`), status banners | `fullscreenchange` locks UI for 10s countdown (server timer continues), user clicks Return to Fullscreen; handles offline, fullscreen denial, session expiry, and `00:00` auto-submit. |
| Student Results & Feedback | Student | `GET /student/results` | `layouts/portal`, status banners, score cards | Distinguishes `Submitted`, `Pending Teacher Review`, and `Released` with feedback. |
