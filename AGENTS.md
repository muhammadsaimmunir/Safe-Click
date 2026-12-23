# SafeClick — Permanent Project Instructions (`AGENTS.md`)

## 1. Project Identity & Goal
- **Project Name**: SafeClick — Secure Online Examination & Assessment Platform
- **Goal**: Build a complete, functional, secure, maintainable, and production-ready online examination platform suitable for academic evaluation and eventual public deployment on Hostinger Business hosting.
- **Authoritative Requirements**:
  - [SafeClick_Project_Proposal_PHP.docx](docs/requirements/SafeClick_Project_Proposal_PHP.docx)
  - [SafeClick_Complete_Project_Documentation_PHP.docx](docs/requirements/SafeClick_Complete_Project_Documentation_PHP.docx)
  - All functional requirements (`FR-01` through `FR-20`), non-functional requirements, business rules, module designs, database entities, acceptance criteria, and deployment requirements defined in these documents are authoritative.

## 2. Repository Structure
- `docs/requirements/` — Authoritative project proposal and complete project documentation
- `docs/architecture/` — System architecture, ERD, database dictionary, and route plans
- `docs/design/` — UI/UX guidelines, design tokens, and design documentation
- `docs/testing/` — Test plans, test cases, security checklists, and QA reports
- `docs/PROJECT_STATUS.md` — Phase-by-phase progress, open issues, and milestones
- `docs/REQUIREMENTS_TRACEABILITY.md` — Full traceability matrix (`FR-01`–`FR-20`, NFRs, Business Rules, Deployment)
- `design/brand/` — Supplied SafeClick SVG brand assets (`safeclick-icon.svg`, `safeclick-logo.svg`, `safeclick-logo-dark.svg`)
- `design/stitch/` — Google Stitch UI/UX design exports and prototypes

## 3. Technology Constraints
- **Backend**: PHP 8.x with a maintained Laravel version compatible with the target Hostinger Business hosting environment. Use a structured custom PHP MVC implementation **only** if Laravel deployment (Composer/SSH/PHP version) is genuinely unsupported on the verified hosting target.
- **Database**: MySQL or MariaDB.
- **Frontend**: Laravel Blade (or structured PHP views if fallback MVC), HTML5, CSS3, customized Bootstrap 5, and modular vanilla JavaScript.
- **Icons & Visualization**: Lucide SVG icons only; Chart.js for performance analytics.
- **UI/UX Design**: Google Stitch for UI/UX design and prototypes.
- **Testing**: PHPUnit (unit, feature/integration, security) and browser automation (E2E, Secure Exam Mode compatibility).
- **Version Control**: Git.
- **Deployment Footprint**: Single deployable PHP web application compatible with shared hosting. Do **not** introduce unnecessary microservices or require a separate production Node.js server.
- **Imports/Exports**: Native PHP CSV handling for CSV export/import; optional `PhpSpreadsheet` for XLSX if verified compatible with hosting dependencies.

## 4. Engineering Rules
- **Architecture & Principles**: Strictly apply OOP, SOLID, DRY, KISS, YAGNI, separation of concerns, high cohesion, and low coupling.
- **Modular MVC**: Structure code with thin controllers, dedicated application services, domain logic, contracts/interfaces, and infrastructure adapters.
- **No Business Logic in Views or JS**: Never place business rules, scoring calculations, timer authority, or access decisions inside Blade templates or client-side JavaScript.
- **Dependency Injection**: Use dependency injection at replaceable service boundaries (e.g., storage, import/export, scoring, logging).
- **Pragmatic Patterns**: Use design patterns only where they solve a real architectural problem; avoid over-engineering, speculative abstractions, and duplicated logic.
- **Server-Authoritative Enforcement**: Never trust client-side marks, timers, permissions, attempt state, or answer keys. Answer keys must never be transmitted to the student browser prior to submission and permitted release.
- **Secret Hygiene**: Never hardcode credentials or expose `.env`, SQL backups, logs, or sensitive stack traces.

## 5. Security & Privacy Rules
- **Baseline Controls**: Enforce HTTPS in production, `password_hash`/`password_verify` (or Laravel `Hash`), CSRF tokens on state-changing requests, output escaping (XSS prevention), prepared statements / ORM parameter binding (SQLi prevention), strict RBAC + ownership checks on every request (IDOR prevention), and rate limiting on authentication and sensitive endpoints.
- **File Uploads & Exports**: Validate uploaded files by extension, MIME type, size, and parsed content; store uploads outside executable public web paths. Sanitize CSV exports against spreadsheet formula injection.
- **Secure Exam Mode Honesty**: Browser-based controls (fullscreen request, copy/paste/selection/context-menu restrictions, `visibilitychange`/`fullscreenchange`/`focus` logging, 10-second interruption overlay, user-triggered fullscreen return) are deterrence and detection mechanisms—never claim absolute cheating prevention. Activity logs are evidence for teacher review, not automatic proof of misconduct.
- **Privacy & Compliance**: Collect minimal required student data; never add webcam, microphone, or biometric proctoring without explicit institutional approval, consent, security review, and a published retention policy. Do not scrape arbitrary external websites or bypass logins, paywalls, `robots.txt`, or copyright restrictions.

## 6. Design & UI/UX Rules
- **Aesthetic**: Minimalistic, modern, premium SaaS appearance. Avoid generic AI-generated dashboard aesthetics.
- **Branding**: Use the supplied SafeClick SVG assets in `design/brand/` and consistent brand tokens (`#101828` slate dark, `#0F766E` primary teal, `#2DD4BF` accent teal, `#F8FAFC` light surface, Inter typography).
- **Iconography**: Use Lucide SVG vector icons exclusively; **zero emojis** anywhere in the UI.
- **Design System & Accessibility**: Use consistent design tokens, reusable UI components, keyboard-accessible controls, strong color contrast, and non-color-only status indicators.
- **Stitch Alignment**: Follow approved Google Stitch designs stored in `design/stitch/`.
- **Exam Room UX**: Keep the student exam screen distraction-minimized with clear server-synced remaining time, explicit autosave status, and clear submission confirmation.

## 7. Development & Governance Rules
- **Zero Fake Functionality**: No placeholder buttons, stubbed actions, hardcoded analytics, or simulated production results.
- **Complete Feature Standard**: Every implemented feature must include server-side validation, authorization, error handling, and automated tests.
- **Requirement Integrity**: Do not silently remove, weaken, or alter documented requirements (`FR-01`–`FR-20`).
- **Stability & Dependencies**: Do not unnecessarily rewrite working modules. Do not install unverified third-party dependencies.
- **Database & Infrastructure Safety**: Do not run destructive database commands outside an explicitly designated local test environment. Never deploy publicly, purchase services, or modify production infrastructure without explicit user approval.
- **Hosting Readiness**: Keep the codebase, configuration, queues/cron usage, and storage layout deployable on shared hosting (Hostinger Business).

## 8. Mandatory End-of-Phase Protocol
Never claim a phase is complete unless its acceptance criteria have been verified. At the end of every phase, always provide:
1. Summary of implemented functionality.
2. List of changed files.
3. Execution of relevant tests with actual observed results.
4. Identification of unresolved problems, risks, or gaps.
5. Updated `docs/REQUIREMENTS_TRACEABILITY.md`.
6. Updated `docs/PROJECT_STATUS.md`.
7. Manual verification instructions for the user.
8. Suggested Git commit message.
