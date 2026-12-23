# SafeClick — Teacher User Guide

## 1. Dashboard Overview (`/teacher/dashboard`)
- Sign in at `/login` using your instructor account to access active exams, pending written grading counts, and quick actions.

## 2. Managing the Question Bank (`/teacher/questions`)
- Create questions across supported types: **Single-Answer MCQ**, **Multi-Select MCQ**, **Short Answer**, and **Long / Descriptive Answer**.
- Assign Subject/Topic, difficulty, marks, optional explanation, grading rubric (for written questions), tags, and source attribution.
- Filter, search, preview, edit, or archive items. Editing creates a new immutable **question version** so active or historical student attempts are never corrupted.

## 3. Bulk CSV Question Import (`/teacher/questions/import`)
1. Download the official template (`/teacher/questions/template.csv`).
2. Fill rows with UTF-8 encoding (maximum 5 MB).
3. Upload the file to run validation and **preview** valid items alongside row-level error messages.
4. Click **Confirm Import** to commit valid questions atomically. Duplicate items are flagged and skipped safely.
   *Note: XLSX upload is supported only when optional `phpoffice/phpspreadsheet` is installed on the server.*

## 4. Building & Publishing Examinations (`/teacher/exams`)
Follow the 7-step resumable Examination Builder:
1. **Basic Info**: Title, subject context, internal description, and student instructions.
2. **Question Pool**: Select manual questions or configure randomized topic/difficulty pool rules (validated for sufficiency).
3. **Marks & Penalty**: Duration, total marks, pass threshold percentage, and optional negative marking.
4. **Schedule & Rules**: UTC availability window (`start_at` to `end_at`), attempt limits, and question/option shuffling.
5. **Secure Mode**: Fullscreen requirement, 10-second exit interruption notice, copy/paste/context-menu restrictions, and timer continuation policy.
6. **Assignments**: Assign to your classes, groups, or individual students (overlapping targets are deduplicated).
7. **Review & Publish**: Inspect the non-persisting preview before publishing. Published exams lock structural edits to protect student attempts.

## 5. Live Attempt Monitoring (`/teacher/attempts`)
- View attempt status, saved answer counts, start timestamps (UTC), and recorded browser interruption events (`fullscreen_exited`, `visibility_hidden`, `window_blur`, `network_offline`).
- Toggle **Auto-Refresh** polling on or off.
- Click **Inspect Log** to review the event timeline and add contextual **Review Notes**. Telemetry events are observations requiring human review, **not** automatic proof of misconduct.

## 6. Written Evaluation & Result Release (`/teacher/evaluation`, `/teacher/results`)
- Grade pending short-answer and descriptive responses (including blank unanswered items) against the displayed rubric and max-mark bounds, with optional student feedback.
- Exams containing written questions remain **Pending Review** until all written items are graded.
- Use **Preview Results** to verify totals before clicking **Release Results**. Grade changes are audited and recalculate totals safely.

## 7. Analytics & Exports (`/teacher/analytics`, `/teacher/exports`)
- Review class average, highest/lowest score, pass rate, participation rate, score distribution histogram, question-level accuracy, and interruption counts.
- Export exam results, attempt summaries, and class progress as formula-safe UTF-8 CSV reports.
