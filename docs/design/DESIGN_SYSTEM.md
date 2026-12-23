# SafeClick — UI/UX Design System & Component Specification

**Version**: 1.0  
**Token Sources**: [DESIGN_TOKENS.json](DESIGN_TOKENS.json) | [safeclick-tokens.css](safeclick-tokens.css)  
**Stitch Reference**: [design/stitch/DESIGN.md](../../design/stitch/DESIGN.md)  
**Visual Benchmark**: Precision SaaS restraint (Linear, Vercel, Stripe) tailored for academic trust, clarity, and distraction-free assessment.

---

## 1. Brand Identity & Iconography Rules

### 1.1 Supplied Brand Assets (`design/brand/`)
- [safeclick-icon.svg](../../design/brand/safeclick-icon.svg) — `80x80` shield-and-cursor emblem on `#101828` rounded square (`rx=17`). Used for collapsed sidebar, browser favicon, and compact exam-room header.
- [safeclick-logo.svg](../../design/brand/safeclick-logo.svg) — Full horizontal lockup (`320x80`, `#101828` + `#0F766E`). Used on `#FFFFFF` and `#F8FAFC` surfaces (Login, Public Landing, Light Sidebar/Topbar).
- [safeclick-logo-dark.svg](../../design/brand/safeclick-logo-dark.svg) — Full horizontal lockup (`320x80`, `#F8FAFC` + `#2DD4BF`). Used on `#101828` Midnight Navy headers (Secure Exam Room header, dark auth split-panel).

### 1.2 Iconography & Forbidden Visual Patterns
- **Icons**: Lucide outline SVG icons only (`stroke-width: 1.75`, `16px` inline, `18px` nav/buttons, `24px` empty-state emblem).
- **Zero Emojis**: Emojis are strictly prohibited in all Blade views, labels, badges, alerts, and notifications.
- **Anti-Clutter Guardrails**: No cartoon illustrations, no heavy radial gradients, no glassmorphism (`backdrop-filter` blur cards), no oversized hero headings on app pages, and no inflated gradient KPI cards.

---

## 2. Color System & Accessible Contrast

| Token | Hex | Role | Contrast / Usage Rule |
| :--- | :--- | :--- | :--- |
| `--sc-primary` | `#0F766E` | Primary CTA, active links, focus ring | White `#FFFFFF` text on `#0F766E` = `5.47:1` (WCAG AA pass) |
| `--sc-primary-hover` | `#115E59` | Primary hover state | White `#FFFFFF` text on `#115E59` = `7.64:1` |
| `--sc-navy` | `#101828` | Primary text, dark headers, exam topbar | `#101828` on `#FFFFFF` = `17.7:1` (AAA) |
| `--sc-accent` | `#2DD4BF` | Accent highlight on `#101828` surfaces | **Never** use `#2DD4BF` as text on white; use `#101828` text if on `#2DD4BF`, or `#0F766E` on light backgrounds |
| `--sc-bg` | `#F8FAFC` | Application page canvas | Subtle cool-slate canvas separating white cards |
| `--sc-surface` | `#FFFFFF` | Cards, tables, modals, input backgrounds | Always paired with `1px solid #E2E8F0` border |
| `--sc-border` | `#E2E8F0` | Hairline borders, dividers, table rules | Crisp structural separation without heavy drop shadows |
| `--sc-text-secondary` | `#64748B` | Supporting labels, metadata, timestamps | `#64748B` on `#FFFFFF` = `4.76:1` (WCAG AA pass for body text) |

### Semantic Status Pairings (Always Paired with Lucide Icon + Text Label)
- **Success (`Passed`, `Saved`, `Published`, `Active`)**: Text `#065F46`, Background `#ECFDF5`, Border `#A7F3D0` + `check-circle` icon.
- **Warning (`Pending Review`, `Offline Retrying`, `Expiring Soon`)**: Text `#92400E`, Background `#FFFBEB`, Border `#FDE68A` + `alert-triangle` icon.
- **Danger (`Failed`, `Fullscreen Exit`, `Validation Error`)**: Text `#991B1B`, Background `#FEF2F2`, Border `#FECACA` + `x-circle` or `shield-alert` icon.
- **Info (`In Progress`, `Scheduled`, `Draft`)**: Text `#1E40AF`, Background `#EFF6FF`, Border `#BFDBFE` + `info` or `clock` icon.

---

## 3. Typography, Spacing & Surface Geometry

### 3.1 Font & Scale (`Inter`)
- **Page Title**: `24px` (`1.5rem`), `font-weight: 600`, `line-height: 1.3`, `letter-spacing: -0.02em` (restrained, never oversized).
- **Section Title**: `18px` (`1.125rem`), `font-weight: 600`, `line-height: 1.35`.
- **Card / Panel Title**: `15px` (`0.9375rem`), `font-weight: 600`, `line-height: 1.4`.
- **Body / Form / Table Cell**: `14px` (`0.875rem`), `font-weight: 400` (`500` for labels/buttons), `line-height: 1.5`.
- **Exam Question Stem**: `16px` (`1rem`), `font-weight: 500`, `line-height: 1.6`, max measure `72ch`.
- **Caption / Table Column Header**: `12px` (`0.75rem`), `font-weight: 600` uppercase (`letter-spacing: 0.03em`, `#64748B`).
- **Timers & Numeric Scores**: `font-variant-numeric: tabular-nums` (`JetBrains Mono` optional for countdown clock) to prevent horizontal jitter.

### 3.2 Spacing, Borders & Radius
- **4/8px Grid**: All padding, margins, and gaps strictly use multiples of `4px`: `4px`, `8px`, `12px`, `16px`, `20px`, `24px`, `32px`.
- **Border Radius**: `8px` for buttons, inputs, selects, tabs, and nav items; `10px` for cards and tables; `12px` for dialogs and the Secure Exam interruption overlay.
- **Borders & Shadows**: Default cards use `1px solid #E2E8F0` and `--sc-shadow-xs` (`0 1px 2px rgba(16, 24, 40, 0.04)`). Only floating dropdowns/dialogs elevate to `--sc-shadow-dialog`.

---

## 4. Responsive Layout Grid

| Viewport | Target Width | Admin / Teacher / Student Portal Behavior | Secure Exam Room Behavior |
| :--- | :--- | :--- | :--- |
| **Desktop** | `1440px` (≥ `1200px`) | Fixed `240px` left sidebar + `60px` sticky topbar + `1280px` max-width content grid (`24px` gutter). | Desktop-first distraction-minimized shell: `56px` `#101828` topbar, `240px` question-navigator palette + `920px` question card. |
| **Tablet** | `768px` – `1199px` | Collapsible sidebar (toggle drawer) + fluid 2-column summary cards + horizontally scrollable tables. | Compact topbar + collapsible question palette drawer; question canvas centered. |
| **Mobile** | `< 768px` | Topbar menu trigger opening slide-over drawer; single-column stacked cards; table card/scroll wrapper. | Usable fallback (stacked palette strip above question), with explicit instruction notice recommending desktop for Secure Exam Mode. |

---

## 5. Complete Component Specifications

### 5.1 Buttons
- **Heights**: Small `32px` (table row actions), Default `38px` (`8px 16px` padding), Large `44px` (auth submit / Start Exam). Radius: `8px`.
- **Variants**:
  - *Primary*: Fill `#0F766E`, text `#FFFFFF`, hover `#115E59`, active `#134E4A`.
  - *Secondary*: Fill `#FFFFFF`, border `1px solid #CBD5E1`, text `#101828`, hover `#F8FAFC`.
  - *Ghost*: Transparent fill, text `#64748B`, hover `#F1F5F9` + `#101828`.
  - *Destructive*: Fill `#991B1B` (or subtle `#FEF2F2` border `#FECACA` for outline destructive), text `#FFFFFF` / `#991B1B`.
- **States**: Default, Hover, `:focus-visible` (`2px solid #0F766E` + `3px` halo), Disabled (`opacity: 0.55`, `cursor: not-allowed`), Loading (inline spinning Lucide `loader-2` SVG + disabled interaction to prevent double submit).

### 5.2 Input Fields & Textareas
- Height `38px` (single-line), padding `8px 12px`, radius `8px`, border `1px solid #CBD5E1`, background `#FFFFFF`, label `13px` `#101828` (`500`).
- **States**: Focus (`border-color: #0F766E` + `--sc-focus-ring`), Error (`border-color: #991B1B`, `#FEF2F2` subtle tint optional, inline error message with `alert-circle` icon and `aria-describedby`), Disabled (`#F1F5F9` fill, `#94A3B8` text).
- **Written Answer Textarea (Exam Room)**: Min height `180px`, resizable vertically, live word/character counter below, `spellcheck` configurable per exam, explicit paste restriction feedback if enabled.

### 5.3 Dropdowns (`<select>` & Action Menus)
- Native accessible `<select>` styled cleanly (`38px`, `8px` radius, Lucide `chevron-down` indicator) for forms/filters; custom accessible popover menus (`role="menu"`, `Escape` to close, arrow-key navigation) for row action menus (`Edit`, `Duplicate`, `Archive`).

### 5.4 Checkboxes & Radio Buttons
- **Standard Controls**: `18x18px` (`4px` radius checkbox, `50%` radio), `#0F766E` checked fill, `2px` `#0F766E` focus ring, clickable `44px` minimum hit target label row.
- **Exam MCQ Option Cards**: Full-width clickable option rows (`12px 16px` padding, `1px solid #E2E8F0`, `8px` radius). Selected state uses `border-color: #0F766E`, `#F0FDFA` subtle tint, and `#0F766E` radio indicator (plus keyboard `1`–`6` / arrow navigation).

### 5.5 Search Fields
- `38px` height, leading Lucide `search` icon (`#94A3B8`), placeholder e.g. `Search questions by keyword or topic...`, trailing `x` clear button when non-empty. Debounced (`300ms`) or form-submitted cleanly.

### 5.6 Data Tables
- Contained inside `.sc-card` (`#FFFFFF`, `1px solid #E2E8F0`, `10px` radius).
- Header row: `#F8FAFC` background, `12px` uppercase `#64748B` labels, optional sortable column indicator (`arrow-up-down`).
- Body rows: `48px`–`54px` height, `1px solid #E2E8F0` bottom border, subtle `#F8FAFC` row hover, right-aligned numeric/action columns, `tabular-nums` for marks/percentages.

### 5.7 Tabs
- Clean underline tab bar (`1px solid #E2E8F0` bottom border, active tab `#0F766E` `2px` bottom indicator + `#101828` `600` weight) for switching exam views (e.g., `Questions`, `Assignments`, `Attempts`, `Analytics`). Full keyboard arrow/Tab support (`role="tablist"`).

### 5.8 Badges & Status Pills
- Compact pill (`9999px` radius, `24px` height, `0 10px` padding, `12px` `500` weight). **Every status badge combines color + Lucide icon + clear text label** (never color alone).

### 5.9 Navigation (Sidebar, Topbar, Breadcrumbs & Exam Header)
- **Portal Sidebar (`240px`)**: `#FFFFFF` surface (or `#101828` dark option—default crisp `#FFFFFF` with `1px solid #E2E8F0` right border to keep density light), SafeClick logo at top, grouped Lucide icon + label nav items (active item: `#F0FDFA` fill, `#0F766E` text/icon, `3px` `#0F766E` left bar).
- **Topbar (`60px`)**: Page breadcrumb / context title on left; user role badge, account name, and sign-out action on right.
- **Secure Exam Room Header (`56px`, `#101828` Midnight Navy)**: `safeclick-logo-dark.svg` / icon on left, Exam Title, live **Autosave Status Pill** (`Saved` / `Saving...` / `Offline`), server-synced **Remaining Time** (`tabular-nums`, switches to `#FEF2F2` / `#991B1B` warning badge `< 5:00`), and **Submit Exam** primary button.

### 5.10 Pagination
- Footer bar inside table card: left side shows `Showing 1–20 of 148 items`; right side shows Previous / page numbers / Next (`32px` buttons, active page `#0F766E` fill `#FFFFFF` text).

### 5.11 Dialogs / Modals & Interruption Overlay
- `12px` radius, `#FFFFFF` surface, `--sc-shadow-dialog`, `24px` padding, `max-width: 480px` (or `640px` for CSV preview details). Focus-trapped, `Escape` closes standard dialogs.
- **Exam Submit Confirmation Modal**: Lists answered vs. unanswered count and states clearly whether submission is final.
- **Secure Exam 10-Second Interruption Overlay (`z-index: 9999`)**: Full-viewport `#101828` (96% opacity) backdrop covering all questions; centered `#FFFFFF` `12px`-radius card with `shield-alert` icon, explanation that fullscreen exit was logged, **10-second `tabular-nums` countdown**, and disabled **Return to Fullscreen** button that unlocks at `0s` for user-triggered click restoration (`FR-13`).

### 5.12 Alerts & Autosave Toasts
- **Inline Banner Alerts**: `8px` radius, `12px 16px`, `1px` semantic border, Lucide icon + concise message + optional action link.
- **Exam Autosave Indicator (`aria-live="polite"`)**: Explicit state pill (`Saved at 12:41 UTC`, `Saving...`, `Offline — Changes queued locally`).

### 5.13 Charts (Chart.js)
- Consistent minimal configuration: `#0F766E` primary bars/lines, `#2DD4BF` secondary series, `#101828` trend/average line, `#E2E8F0` dashed horizontal gridlines only, hidden top/right axes, clean `#101828` rounded tooltips (`8px` radius), and accompanying accessible summary table/caption.

### 5.14 Skeleton Loaders
- Used during async table filtering, chart loading, or attempt hydration (`GET /attempts/{id}/questions`). Uses `.sc-skeleton` shimmer blocks matching exact card/row heights to prevent layout shift (`prefers-reduced-motion` respected).

### 5.15 Empty States
- Centered inside `.sc-card` (`48px` vertical padding): `40px` muted circular container (`#F1F5F9`) with `20px` Lucide icon (`#64748B`), `15px` title (`#101828`), concise 1-line guidance (`#64748B`), and at most one primary CTA button (e.g., `Create First Question` or `Import CSV`). Zero cartoon illustrations.

### 5.16 Error States
- **Field Validation**: Red border (`#991B1B`) + inline helper below input.
- **CSV Import Row Errors**: Structured table highlighting row number, column name, and exact fix guidance before commit.
- **System / HTTP Errors (`403`, `404`, `429`, `500`)**: Branded centered card with Lucide `shield-off` / `alert-octagon` icon, clear non-technical explanation (never exposing stack traces or SQL), and safe `Return to Dashboard` action.
