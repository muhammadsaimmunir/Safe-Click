# SafeClick — Secure Exam Mode Browser Compatibility & Limitations

**Applies to**: Phase 9 (`FR-11`, `FR-12`, `FR-13`, `BR-08`)  
**Policy Baseline**: Deterrence and instructor-review telemetry only — SafeClick makes **zero** claims of complete operating-system lockdown or absolute cheating prevention.

---

## 1. Browser Compatibility Matrix

| Browser / Platform | Fullscreen API (`requestFullscreen`) | `visibilitychange` | `blur` / `focus` | Clipboard & Context Restrictions | Supported Notes |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Desktop Google Chrome** (110+) | Fully supported (requires user gesture click) | Reliable on tab switch / minimize | Reliable on OS focus change | Supported on exam DOM; OS PrintScreen cannot be intercepted | Primary supported desktop target |
| **Desktop Microsoft Edge** (110+) | Fully supported (Chromium engine) | Reliable | Reliable | Supported on exam DOM | Primary supported desktop target |
| **Desktop Mozilla Firefox** (110+) | Supported (`fullscreenchange` fires cleanly; strict user-gesture requirement) | Reliable | Reliable | Supported on exam DOM; `Ctrl+C/V` blocked on protected stems | Primary supported desktop target |
| **Desktop Safari (macOS)** | Supported with webkit nuances; Safari blocks non-gesture transitions strictly | Reliable | Fires on external app focus | Clipboard API behavior varies by macOS permission | Supported with user-gesture gate |
| **iPadOS / iOS Safari & Mobile Web** | **Restricted / Unsupported** (`document.fullscreenEnabled === false` on iPhone) | Reliable | Limited | OS long-press callouts differ | Gate falls back transparently and logs `fullscreen_unsupported` |
| **Headless / Restricted Containers / Embedded Iframes** | May fail (`fullscreen_unsupported` or `fullscreen_denied`) | Supported | Supported | Supported | Logged transparently without trapping user |

---

## 2. Explicit Scope, Privacy & Security Limitations
1. **No OS-Level Lockdown**: Web browsers cannot block `Alt+Tab`, `Win+Tab`, Mission Control, hardware screenshots, virtual machines, browser extensions installed by the user, or secondary external devices (phones/tablets/second monitors).
2. **Untrusted Browser Telemetry**: Client events (`POST /attempts/{attempt}/events`) are treated strictly as untrusted browser signals:
   - Validated against an allow-listed `ActivityEventType` enum.
   - Rate-limited (`60/min` per user/attempt via `throttle:attempt-events`).
   - Deduplicated by `client_event_id` and 2-second burst windows on the server.
   - Stored exclusively with authoritative server UTC `event_time`.
3. **Privacy Commitment (`NFR-07`)**: SafeClick collects **zero** webcam video, microphone audio, biometric data, keystroke timings, or invasive host device telemetry.
4. **Non-Accusatory Review (`BR-08`)**: Focus changes or fullscreen exits can result from OS updates, battery alerts, screen readers, or network hiccups. Activity timelines serve only as cues for instructor inspection and review notes—never automated misconduct verdicts.
5. **Authoritative Timer Policy**: By default (`timer_continues_during_interruption = true`), the authoritative server deadline (`effective_end_at`) keeps counting during fullscreen interruptions so exiting fullscreen cannot grant extra time. If an institution explicitly sets `timer_continues_during_interruption = false`, paused time is tracked server-side upon `fullscreen_restored` and remains strictly capped at `exam.end_at`.
6. **Accessibility Preservation**: Scoped copy/paste restrictions apply only to exam question stems/options (`.sc-stem-protected`) while keeping written textareas editable, keyboard focus (`Tab`/`Shift+Tab`, radio arrows), ARIA live announcements, and assistive reader navigation fully functional.
