# SafeClick — Teacher Portal UI/UX Specification

**Design System Baseline**: [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | [safeclick-tokens.css](safeclick-tokens.css)  
**Stitch Catalog**: [TEACHER_CATALOG.md](../../design/stitch/TEACHER_CATALOG.md)  
**Security & Integrity Rules**: Zero emojis, Lucide outline SVG icons only, zero business logic in Blade/JS, and all activity logs framed strictly as teacher-review observations (`BR-08`).

---

## 1. Shared Teacher Portal Navigation Shell
- **Collapsible `240px` Sidebar (`#FFFFFF`, `1px solid #E2E8F0`)**:
  1. `Overview` (`layout-dashboard`) -> `/teacher/dashboard`
  2. `Question Bank` (`database`) -> `/teacher/questions`
  3. `Import Questions` (`upload`) -> `/teacher/questions/import`
  4. `My Examinations` (`file-text`) -> `/teacher/exams`
  5. `Classes` (`graduation-cap`) -> `/teacher/classes`
  6. `Live Attempts` (`activity`) -> `/teacher/attempts`
  7. `Written Evaluation` (`pen-tool`) -> `/teacher/evaluation`
  8. `Results & Analytics` (`bar-chart-3`) -> `/teacher/results`
  9. `Exports` (`download`) -> `/teacher/exports`
  10. `Settings` (`settings`) -> `/teacher/settings`
- **Topbar (`60px`)**: Breadcrumbs (`Teacher / Section`), global exam/question quick-search hint, and account menu (`Name • Teacher`, `Sign Out`).

---

## 2. Screen & Workflow Specifications

### 2.1 Overview (`/teacher/dashboard`, Stitch: `085694506ebf40c4b80ab3a4f1c463d3`)
- **4 Compact KPIs**: Active Examinations, Upcoming Exams, Pending Written Grading, Participation Rate (%).
- **Active & Upcoming Examinations Table**: Exam Title, Class, Window (UTC), Participation (`submitted/assigned`), Status badge, quick `Monitor` action.
- **Participation & Grading Progress Chart (Chart.js)**: `#0F766E` / `#2DD4BF` breakdown.
- **Pending Grading Queue & Recent Teacher Activity**: Direct deep links into `/teacher/evaluation` and `/teacher/attempts`.
- **Empty State**: If teacher has no exams yet, shows `No examinations scheduled` with `Create Examination` CTA.

### 2.2 Question Bank (`/teacher/questions`, Stitch: `cac3210c36b04f7d8dd30362695d3903`)
- **Filters & Search**: Keyword/tag search, Subject, Domain, Topic, Difficulty (`Easy`, `Medium`, `Hard`), Type (`Single MCQ`, `Multi-Select MCQ`, `Short Answer`, `Descriptive`), Status (`Active`, `Archived`).
- **Table & Actions**: Stem snippet, Topic, Type badge, Difficulty pill, Marks, Version (`v1`/`v2`), Status pill, Preview / Edit / Archive actions, pagination.
- **Question Preview Drawer**: Shows full stem, MCQ options (with teacher-only correct option checkmark), explanation, tags, and source attribution.
- **States**: Archive Confirmation modal, Loading skeleton rows, and Empty State (`No questions match your filters`).

### 2.3 Question Editor (`/teacher/questions/create`, `/teacher/questions/{id}/edit`, Stitch: `c5670ab5492d4333aee07f2896e23bef`)
- **Versioning Banner (`SRS §5.9`)**: When editing a question referenced by attempted exams, displays subtle info banner explaining that saving creates a new immutable version without modifying historical student attempts.
- **Type Selector Tabs**: `Single-Answer MCQ` | `Multi-Select MCQ` (optional) | `Short Answer` | `Descriptive`.
- **Form Fields**: Question Stem, Dynamic Answer Options (`A..F`, radio/checkbox correct-answer selector, add/remove option), Explanation, Subject/Domain/Topic, Difficulty, Marks (`> 0`), Tags, Source Attribution (`Teacher-authored / Open-licensed`).

### 2.4 Bulk Question Import Wizard (`/teacher/questions/import`, Stitch: `79ca43a039754fd9b9166a04c63f7f75`)
- **4-Step Stepper**: `1. Upload File` -> `2. Validate & Preview` -> `3. Confirm Import` -> `4. Summary`.
- **Capabilities**:
  - **Download CSV Template** (`GET /teacher/questions/template.csv`).
  - **Upload File**: CSV (mandatory) or optional XLSX (`<= 5 MB`), validated server-side before parsing.
  - **Validation Preview**: Displays valid count pill (`#ECFDF5`/`#065F46`) and error count pill (`#FEF2F2`/`#991B1B`), **Row-Level Error Table** (Row #, column, exact error), and **Valid Rows Preview Table**.
  - **Confirm & Summary**: Transactional commit of valid rows + success summary card linking to Question Bank.

### 2.5 Multi-Step Exam Builder (`/teacher/exams/create`, Stitch: `588e4418b3824118abd99d79ddee44b7` & `cac55e525f0e4f78b2688ad70d6ee48d`)
7 sequential, resumable steps (`Save Draft` available at every step):
1. **Step 1 — Basic Information & Instructions**: Exam title, subject context, student instructions, technical requirements summary.
2. **Step 2 — Question Selection & Question-Pool Rules**: Manual Question Bank picker and/or Rule-Based Random Selection (`exam_selection_rules`: topic, difficulty, type, count) with live pool sufficiency indicator.
3. **Step 3 — Duration, Marks, Pass Threshold & Negative Marking**: Duration (minutes), calculated total marks, pass threshold `%` (default `50%`), optional negative marking penalty ratio (`0` default, unanswered = `0`, total floored at `0`).
4. **Step 4 — Scheduling, Attempt Limits & Randomization**: UTC `start_at` and `end_at` window, `attempt_limit` (default `1`), `shuffle_questions` toggle, `shuffle_options` toggle, result release mode (`Manual Teacher Release` vs. `Immediate Objective`).
5. **Step 5 — Secure Exam Mode & Interruption Policy**: Enable Secure Exam Mode toggle, fullscreen request + clipboard/context-menu restriction toggles, locked `10s` interruption overlay notice, server timer continuation rule, teacher review flag threshold (default `3` exits).
6. **Step 6 — Assign Classes, Groups or Individual Students**: Multi-select classes, student groups, and individual student search chips (`exam_assignments`).
7. **Step 7 — Review & Publish**: Read-only verification summary + **Publish Examination** confirmation dialog.

### 2.6 Live Attempts & Observation Logs (`/teacher/attempts`, Stitch: `eff14369fe1c464a83b2ad8a9b057b15`)
- **Mandatory Non-Accusatory Disclaimer (`BR-08`)**: Prominent info banner: *"Recorded browser events are observations requiring teacher review, not automatic proof of misconduct."*
- **4 KPIs**: Assigned, In Progress, Submitted, Flagged for Review.
- **Attempts Table**: Student Name, Attempt Status (`In Progress`, `Submitted`, `Auto-Submitted`), Start Time (UTC), Last Activity (UTC), Saved Answers (`18/25`), Interruption Events badge, `Inspect Log`.
- **Observation Log Drawer**: Chronological event timeline (`fullscreen_exited`, `fullscreen_restored`, `visibility_hidden`, `window_blur`, `network_reconnected`, `prohibited_shortcut`) with UTC timestamps and Teacher Review Note input.

### 2.7 Written Evaluation (`/teacher/evaluation`, Stitch: `3f063d2b21d54b0b869fc8e9a4f621de`)
- **Progress Header**: Exam selector + live progress bar (`14 of 28 written responses graded • 50%`).
- **Master-Detail Grading**: Left `280px` queue (`Pending Only` filter, Student + Question # + status pill); Right workspace showing Question Stem, `Max Marks` badge, Reference Rubric panel, read-only Student Written Response, `Awarded Marks` input (validated `0 <= marks <= max`), `Teacher Feedback` textarea, `Save Draft`, and `Save & Next Pending`.

### 2.8 Results, Analytics & Exports (`/teacher/results`, `/teacher/exports`, Stitch: `254a380006c7435fb364a3a839592e7a` & `dc0262bb041f4ae995400c7121402d8b`)
- **Results & Analytics**: Exam/Class filters, **Recalculate Results** (`SRS §5.10`), **Release Results** with confirmation dialog, 4 KPIs (Class Average, Pass Rate, Participation, Pending Review), Chart.js *Score Distribution* & *Per-Question Accuracy* charts, Student Results table with pagination.
- **Exports**: Format selector (**CSV** mandatory formula-injection sanitized; **XLSX** optional if enabled), column checkboxes, Recent Exports table (`Ready`/`Failed`), and scope security notice (`BR-09`).

### 2.9 My Examinations, Classes & Settings (`/teacher/exams`, `/teacher/classes`, `/teacher/settings`, Stitch: `33dbad56608e46fe8d8df2673f9c2ec4`)
- **My Examinations**: Filterable table with quick actions (`Edit`, `Assign`, `Monitor`, `Grade`, `Results`).
- **Classes & Settings**: Teacher's assigned classes/rosters + compact preferences (rubric display default, grading notifications, display timezone).
