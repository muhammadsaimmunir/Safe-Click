# SafeClick — Student User Guide

## 1. Before You Begin
- Review [Technical Requirements & Help](/help/technical-requirements) before exam day.
- Use an updated desktop browser (**Chrome**, **Edge**, or **Firefox** recommended) with JavaScript and cookies enabled and a stable internet connection.
- SafeClick does **not** require webcam/microphone access, biometric software, or native desktop installers.

## 2. Signing In & Finding Your Exams
- Sign in at `/login` with the account issued by your institution administrator.
- Open **My Examinations** (`/student/exams`) or **Upcoming Exams** to view assigned assessments, UTC availability windows, durations, and remaining attempts.

## 3. Reading Instructions & Starting an Exam
- Click **Instructions** on an open examination to verify:
  - Total duration, number of questions, total marks, and pass threshold.
  - Negative marking rules and attempt limit.
  - UTC hard cutoff window and Secure Exam Mode requirements.
- Check the readiness confirmation box and click **Start Exam**.

## 4. Using the Secure Examination Room (`/attempts/{id}`)
- **Fullscreen Gate**: Click **Enter Fullscreen & Begin** to start in fullscreen mode. If your browser blocks or does not support fullscreen, SafeClick notifies you transparently and logs the condition.
- **Header Indicators**: Monitor the server-synced countdown timer, autosave badge (`All changes saved` / `Saving...` / `Unsaved`), network indicator (`Online` / `Offline`), and **Submit Exam** button.
- **Navigation**: Move between items with **Previous** / **Next** or the right-hand **Question Navigator** (teal = answered, amber border = marked for review, white = unanswered).
- **Autosave & Recovery**: Answers save automatically after changes and periodically. If you briefly lose Wi-Fi or refresh the page before your deadline expires, re-open the exam to recover your server-saved responses.

## 5. Fullscreen Interruption Overlay
- Exiting fullscreen pauses question interaction and logs a `fullscreen_exited` event for your instructor to review.
- Wait for the **10-second countdown** to complete, then click **Return to Fullscreen** to resume.
- Under default policy, the authoritative server exam timer **continues running** during interruptions.

## 6. Submitting Your Exam & Viewing Results
- Click **Submit Exam**, verify your answered/unanswered/review counts in the confirmation modal, and click **Confirm & Submit Exam**.
- Objective answers are evaluated on the server automatically. Exams with written questions remain **Pending Evaluation** until your instructor finishes grading and releases results.
- View released scores, pass/fail outcomes, and teacher feedback under **Results** (`/student/results`) and past attempts under **Attempt History** (`/student/attempts`).
