# SafeClick — Public Website & Authentication Screens Specification

**Design System Baseline**: [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) | [safeclick-tokens.css](safeclick-tokens.css)  
**Stitch Project**: [PUBLIC_AUTH_CATALOG.md](../../design/stitch/PUBLIC_AUTH_CATALOG.md)  
**Iconography**: Lucide outline SVG icons only; **zero emojis**.  
**Content Integrity**: Zero fabricated testimonials, fictional institutions, unsupported statistics, exaggerated anti-cheating claims, or unapproved public self-registration.

---

## 1. Landing Page (`GET /`)
- **Desktop (`1440px`) & Mobile (`390px`)**: Generated in Stitch (`e76d5961e6194436a9be793dfef64346` & `5772c7ee31974b109f6cd2ab6c698ce7`).
- **Structure**:
  1. **Minimal Top Navbar (`60px`)**: `safeclick-logo.svg` on left; anchor links (`Features`, `How It Works`, `Security`, `Help`) in center/right; primary `#0F766E` **Sign In** CTA on right (collapses to Sign In + hamburger drawer on `< 768px`).
  2. **Hero Section**:
     - Headline: `Secure assessments. Simplified.`
     - Subtitle: Concise academic overview covering role-based MCQ and written assessments, autosave, and transparent browser monitoring.
     - Primary CTA: **Sign In** (`/login`) + Secondary link: **View Technical Requirements** (`/help/technical-requirements`).
     - **Product Dashboard Preview Card**: Crisp `#FFFFFF` (`1px solid #E2E8F0`, `12px` radius) preview of a teacher's live assessment overview (`CS-204 Midterm Examination`) with realistic status badges and tabular attempt monitoring rows.
  3. **Key Features Section (`#features`)**: 5 structured cards with Lucide icons (`database`, `shuffle`, `check-square`, `shield-alert`, `bar-chart-3`) covering Question Bank & CSV Import, Randomized Timed Exams, MCQ Auto-Scoring & Written Grading, Secure Exam Mode & Activity Logs, and CSV Exports & Analytics.
  4. **How SafeClick Works (`#how-it-works`)**: 4-step workflow (`01 Prepare Question Bank` -> `02 Schedule & Assign` -> `03 Monitor Secure Attempt` -> `04 Evaluate & Export`), horizontal 4-column on desktop, 2x2 on tablet, vertical stack on mobile.
  5. **Transparent Security Scope & Browser Limitations (`#security`)**: Two side-by-side cards contrasting *What Browser Secure Mode Supports* (fullscreen request, clipboard/context-menu restrictions, focus/visibility/fullscreen event logging, 10s interruption overlay) vs. *Inherent Browser Boundaries* (external devices, OS-level shortcuts, non-guaranteed screenshot blocking, user-required fullscreen restoration).
  6. **FAQ Accordion (`#faq`)**: Accessible `<button aria-expanded>` accordion covering role-based accounts, desktop browser recommendations, offline/reconnection autosave recovery, and CSV/XLSX exports.
  7. **Footer**: `safeclick-logo.svg`, copyright, and links to `/help/technical-requirements`, `/privacy`, `/terms`, and `/login`.

---

## 2. Features & How SafeClick Works (Dedicated Sections / Anchor Routes)
- Accessible directly via `#features` and `#how-it-works` on Landing (and optionally dedicated Blade partial routes if linked separately), sharing identical `.sc-card` geometry, `1px solid #E2E8F0` borders, and Lucide icon badges (`36x36px` `#F0FDFA` square with `#0F766E` Lucide outline SVG).

---

## 3. Technical Requirements & Help (`GET /help/technical-requirements`)
- **Stitch Screen**: `46a67bf3037045889dbbf7da4f96bd65`.
- **Layout**: Minimal navbar (`Back to Home`, `Sign In`), restrained `24px` page header, 2-column desktop card grid (1-column on mobile):
  - **Supported Desktop Browsers**: Chrome, Edge, Firefox (current desktop versions; explicit note that desktop browsers provide the best Secure Exam Mode experience). Icons: `monitor`, `globe`.
  - **Connectivity & Autosave**: Periodic & on-change autosave, client queue retry during brief drops, server-authoritative UTC timer. Icons: `wifi`, `save`.
  - **Secure Exam Mode Behavior**: User-gesture fullscreen entry, 10-second interruption overlay, user-clicked Return to Fullscreen, and honest browser boundary notice. Icons: `maximize-2`, `shield`.
  - **Pre-Exam Readiness Checklist & Troubleshooting Accordion**: Interactive checklist (`Stable power/network`, `Close extra tabs`, `Allow fullscreen prompt`) + expandable troubleshooting items (`Fullscreen exited accidentally`, `Temporary network drop`, `Forgot institution password`).

---

## 4. Institution Login (`GET /login`)
- **Desktop (`1440px`) & Mobile (`390px`)**: Stitch screens `afb265df5298473e8aefd4d8c6118e1f` & `7da93e95848c448a87d511011cc3115e`.
- **Layout**: Centered `420px` `#FFFFFF` card (`1px solid #E2E8F0`, `12px` radius, `32px` desktop / `20px` mobile padding) on `#F8FAFC` canvas.
- **Elements**:
  - `safeclick-logo.svg` centered above `Sign in to your institution account`.
  - **Email address** input (`type="email"`, `autocomplete="email"`, required).
  - **Password** input (`type="password"`, `autocomplete="current-password"`) with accessible trailing **Show/Hide Password** toggle button (`aria-label="Show password"`, Lucide `eye` / `eye-off`).
  - Row with **Remember me** checkbox (`18x18px`) on left and **Forgot password?** link (`/forgot-password`) on right.
  - Full-width `#0F766E` **Sign in** button (`44px` height, disables with loading spinner on submit).
  - Subtle `#F8FAFC` footer notice inside card: *"Accounts are provisioned by your institution administrator."* + link to **Technical Requirements & Help**.
  - **Strict Rule**: Zero public sign-up / register button or social login providers.

---

## 5. Forgot Password (`GET /forgot-password`)
- **Stitch Screen**: `aa0e0e7a590543fca88a0b91c48c16ec`.
- **Layout**: Identical `420px` centered auth card with `safeclick-logo.svg`, Lucide `key-round` badge, heading `Reset your password`, email input, full-width `#0F766E` **Send reset link** button, and **Back to Sign In** (`arrow-left`) link.
- **Security UX**: On submit, always displays non-enumerating confirmation banner: *"If an active account exists for this email, a reset link has been sent."*

---

## 6. Reset Password (`GET /reset-password/{token}`)
- **Stitch Screen**: `a33a96d578824cdba5a66dd632c8db4e`.
- **Layout**: Centered `420px` `#FFFFFF` card with `safeclick-logo.svg`, Lucide `shield-check` icon, heading `Set a new password`, read-only muted email badge, **New password** input (with show-password toggle + live 4-item policy checklist: min 8 chars, uppercase, lowercase, number), **Confirm new password** input (with show-password toggle), full-width `#0F766E` **Update password** button, and **Back to Sign In** link.

---

## 7. Privacy Policy & Terms / Acceptable Use (`GET /privacy`, `GET /terms`)
- **Stitch Screen**: `0749ad40f2634727863d9e3a174d08c4`.
- **Layout**: Minimal top navbar with document switcher tabs (**Privacy Policy** | **Terms & Acceptable Use**) and **Sign In** button. Two-column desktop layout (`240px` sticky Table of Contents sidebar + `760px` max-width `#FFFFFF` reading card; collapses TOC to top jump-menu on tablet/mobile).
- **Mandatory Policy Sections**:
  - **Privacy Policy**: Minimal Student Data Collection (`name`, `email`, role, academic attempts); Explicit No Unconsented Webcam/Microphone/Biometric Proctoring commitment; Activity Log Retention & Human Review Evidence Policy (`BR-08`).
  - **Terms & Acceptable Use**: Authorized Question Import Copyright Policy (teacher-owned / open-licensed / official APIs only); Academic Integrity & Acceptable Use rules; Shared-responsibility browser limitations.

---

## 8. Access Denied (`403`) & System Error Pages (`404` / `429` / `500`)
- **Stitch Screens**: `ac6170804522442db74b8dc56cf19507` (`403`) & `29791ca5f3fc4747ac1991099b58db82` (`404`/`429`/`500`).
- **Layout**: Centered `460px` `#FFFFFF` card (`1px solid #E2E8F0`, `12px` radius) on `#F8FAFC` canvas.
- **Elements**:
  - `safeclick-logo.svg` at top.
  - Semantic status pill (`HTTP 403 • Access Denied` with `shield-off`; `HTTP 404 • Page Not Found` with `file-question`; `HTTP 429 • Too Many Requests` with `clock`; `HTTP 500 • Service Unavailable` with `alert-circle`).
  - Calm, non-technical headline and guidance (never exposing stack traces, SQL errors, or internal paths).
  - Primary `#0F766E` **Return to Dashboard** (or **Return to Home**) button + secondary outline action (**Sign In with Another Account** or **Try Again**).
