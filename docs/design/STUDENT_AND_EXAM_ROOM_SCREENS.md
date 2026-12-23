# SafeClick — Student Portal & Secure Examination Room Specification

**Design System Baseline**: [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | [safeclick-tokens.css](safeclick-tokens.css)  
**Stitch Catalog**: [STUDENT_EXAM_CATALOG.md](../../design/stitch/STUDENT_EXAM_CATALOG.md)  
**Honesty & Accessibility Rules**: Zero emojis, Lucide outline SVG icons only, non-color-only status indicators, and realistic browser-security framing (never claiming OS-level blocking or absolute cheating prevention).

---

## 1. Student Portal Navigation Shell
- **Collapsible `240px` Left Sidebar (`#FFFFFF`, `1px solid #E2E8F0`)**:
  1. `Overview` (`layout-dashboard`) -> `/student/dashboard`
  2. `My Examinations` (`file-text`) -> `/student/exams`
  3. `Upcoming Exams` (`calendar-clock`) -> `/student/exams?filter=upcoming`
  4. `Results` (`award`) -> `/student/results`
  5. `Attempt History` (`history`) -> `/student/attempts`
  6. `Profile` (`user`) -> `/student/profile`
  7. `Help` (`help-circle`) -> `/help/technical-requirements`
- **Topbar (`60px`)**: Breadcrumbs (`Student / Section`) and Account Menu (`Name • Student`, `Sign Out`).

---

## 2. Student Portal Screens

### 2.1 Student Overview, My Examinations & Upcoming Exams (Stitch: `8f7d538f9f254d3dad0f02fcd4bd0248`)
- **KPIs**: Assigned Active Exams, Upcoming Scheduled, Released Results.
- **Assigned & Active Examinations**: Exam Title, Teacher, Availability Window (UTC & localized hint), Duration, Attempts Used (`0 / 1`), Status pill (`Open Now`, `Upcoming`, `Closed`, `Attempts Exhausted`), and `View Instructions` / `Resume Attempt` CTA.
- **Recent Released Results**: Quick summary table linking to full result details.

### 2.2 Examination Instructions & Readiness Page (Stitch: `30d36296d4bd46668d32f1e8a818aace`)
Displays all mandatory pre-exam disclosures prior to attempt creation (`FR-09`, `BR-01`):
1. **Header Card**: Exam Title, Teacher name, Duration, Total Marks, Number of Questions, Attempt Limit.
2. **Marking & Negative Marking Rules**: Exact MCQ/Written split, negative marking penalty (e.g., `-0.25` or `Disabled`), unanswered = `0`, Pass Threshold (`50%`).
3. **Browser Compatibility Information**: Desktop Chrome, Edge, or Firefox recommended.
4. **Secure Exam Mode & Honest Monitoring Disclosure**: Explains fullscreen request on Start, exam-page copy/paste/right-click restrictions, and event logging (`fullscreen_exited`, `visibility_hidden`, `window_blur`) for teacher review—explicitly stating browser controls cannot block all OS actions or guarantee cheating prevention.
5. **Interruption & Reconnection Policy**: 10-second locked overlay on fullscreen exit; server timer continues running per policy; autosaved answers preserved on reconnect.
6. **Readiness Gate**: Required confirmation checkbox enabling the primary `#0F766E` **Start Exam** button (which triggers the user-gesture Fullscreen API request).

### 2.3 Results, Submission Confirmation & Pending Evaluation (Stitch: `5ffc1db997ce48b89d2e439b8a4754fb`)
- **Successful Submission Confirmation**: Green status card (`#ECFDF5` / `#A7F3D0`, `check-circle`) with Exam Title, UTC submission timestamp, and attempt reference ID.
- **Pending Teacher Evaluation**: Amber status card (`#FFFBEB` / `#FDE68A`, `clock`) shown when written questions await grading (`BR-07`), separating pending written marks from any auto-graded objective marks (hidden until release if `release_mode = manual`).
- **Released Examination Result Detail**: Displays Objective Score, Written Score, Total Score, Percentage, Pass/Fail pill, release timestamp, and per-question Teacher Feedback (plus answer review only if enabled by teacher).

### 2.4 Attempt History, Upcoming Exams, Profile & Help (Stitch: `a4b44da13bd144b48ae7f374b18bc3b0`)
- Searchable, filterable Attempt History table (`Exam`, `Attempt #`, `Started UTC`, `Submitted UTC`, `Status`, `Total Score`, `View Result`), Upcoming Scheduled Exams strip, Student Profile (`ID`, enrolled classes/groups), and Technical Help link.

---

## 3. Secure Examination Room (Desktop-First Distraction-Free Shell)

### 3.1 Main Exam Room Interface (Stitch: `32cf1bb4ebb2461c855d62a109b1ed8b` & `7f5b93e7fe664c178c79f7965c62d348`)
- **Zero Dashboard Sidebar**: Entire viewport dedicated to assessment focus.
- **Header (`56px`, `#101828` Midnight Navy)**:
  - Left: `safeclick-logo-dark.svg` (or `safeclick-icon.svg` on narrow screens) + Exam Title.
  - Center: Server-synced **Remaining Time** (`tabular-nums`, switches to warning styling `< 5:00`), **Autosave Status** (`Saved at HH:MM UTC` / `Saving...` / `Offline — Queued`), **Network Status** (`Online` / `Offline`).
  - Right: Primary `#0F766E` **Submit Exam** button.
- **Main Question Area (`max-width: 860px`)**:
  - Header strip: `Question X of N • Marks • Question Type` + Question Progress indicator.
  - `16px` readable Question Text (`user-select: none` when Secure Mode enabled).
  - **MCQ Radio Option Cards** (single-select or multi-select checkboxes when enabled) OR **Written-Answer Textarea** (with live word count, editable while copy/paste restrictions apply per policy).
  - Footer controls: **Mark for Review** toggle (`bookmark`), **Previous**, and **Next**.
- **Question Navigator (`280px` side rail on desktop; collapsible drawer on tablet/mobile)**:
  - Progress bar (`14 of 25 answered`).
  - Numbered grid with **non-color-only** indicators:
    - *Answered*: `#0F766E` solid fill + bold/check indicator.
    - *Current Question*: `#101828` `2px` outline ring.
    - *Marked for Review*: Amber border + bookmark corner dot.
    - *Unanswered*: `#FFFFFF` surface + `1px solid #E2E8F0` border.

### 3.2 Fullscreen Interruption Overlay (Stitch: `8dd16c8a67284cf7b47a42a75c3fc081`)
- Triggered immediately on `fullscreenchange` exit during an active Secure Exam Mode attempt:
  - Full-viewport `#101828` (96% opacity, `z-index: 9999`) backdrop locking all question text and inputs.
  - Centered `480px` `#FFFFFF` modal (`shield-alert` icon): Explains fullscreen was exited and logged for teacher review (`BR-08`).
  - Prominent **`10`-second `tabular-nums` countdown**.
  - Explicit notice: *"Your authoritative server exam timer continues running during this interruption per institutional policy."*
  - **Return to Fullscreen** button remains disabled until countdown hits `00:00`, then enables for **user-triggered click restoration** (never automatic fullscreen restoration).

### 3.3 Recovery, Confirmation & Edge States (Stitch: `73270710d1aa487da84d54a3e0c81d83` & `7f5b93e7fe664c178c79f7965c62d348`)
1. **Network Interruption & Reconnection**: Topbar switches to `Offline` (`wifi-off`, `#FFFBEB`/`#92400E`), queues unsaved edits locally in `sessionStorage`, and automatically flushes + shows `Reconnected • All answers synced` upon `online`.
2. **Fullscreen Permission Denied**: Shown if browser blocks fullscreen on start; provides clear explanation and **Enable Fullscreen & Continue** user-gesture button.
3. **Session-Expiry Recovery**: Calm modal prompting re-authentication while reassuring the student that server-saved answers and remaining time remain preserved.
4. **Time-Expired Auto-Submit**: Locked `00:00:00` modal with `loader-2` spinner finalizing saved answers via `POST /attempts/{id}/submit`.
5. **Submission Confirmation Modal**: Displays Answered, Unanswered, and Marked for Review counts, states submission is final, and offers `Return to Exam` or `Confirm & Submit Exam`.
