# SafeClick Design System (Google Stitch Specification)

## Visual Direction
SafeClick is a minimalistic, modern, academic-grade SaaS examination platform inspired by the precision and calm restraint of Linear, Vercel, and Stripe. Surfaces are crisp white (`#FFFFFF`) over a cool slate canvas (`#F8FAFC`) anchored by Midnight Navy (`#101828`) typography/navigation and Deep Teal (`#0F766E`) primary actions with Mint Teal (`#2DD4BF`) subtle highlights.

## Brand Identity
- Logo: Shield-and-cursor SVG mark (`SafeClick` wordmark with `#101828` + `#0F766E` on light backgrounds, `#F8FAFC` + `#2DD4BF` on dark backgrounds).
- Icons: Lucide outline SVG icons only (1.75px stroke). Zero emojis anywhere.
- Forbidden Aesthetics: No cartoon illustrations, no heavy gradients, no glassmorphism, no oversized KPI cards, no rainbow palettes.

## Color Tokens
- Primary Action: `#0F766E` (Hover `#115E59`)
- Midnight Navy: `#101828` (Headers, dark sidebar/exam header, primary text)
- Accent: `#2DD4BF` (Active indicator, subtle highlight on dark surfaces)
- Canvas Background: `#F8FAFC`
- Card/Panel Surface: `#FFFFFF`
- Borders & Dividers: `1px solid #E2E8F0`
- Secondary Text: `#64748B`
- Semantic: Success `#065F46` on `#ECFDF5`, Warning `#92400E` on `#FFFBEB`, Danger `#991B1B` on `#FEF2F2`, Info `#1E40AF` on `#EFF6FF`

## Typography & Spacing
- Font: `Inter` across all UI; `JetBrains Mono` / `tabular-nums` for exam timers, IDs, and numerical scores.
- Page titles: `24px` (`600`), Section headings: `18px` (`600`), Card titles: `15px` (`600`), Body: `14px` (`400`/`500`), Exam Question Stem: `16px` (`500`), Captions/Table Headers: `12px`.
- Spacing: Strict `4px`/`8px` grid (`8px`, `12px`, `16px`, `24px`, `32px`).
- Radius: `8px` for buttons, inputs, and dropdowns; `10px`–`12px` for cards and modals.
- Elevation: `1px solid #E2E8F0` borders with `0 1px 2px rgba(16, 24, 40, 0.04)` subtle shadows; dialogs use `0 12px 28px -4px rgba(16, 24, 40, 0.12)`.

## Layout Architecture
- **Admin & Teacher Portals**: `240px` crisp left sidebar + `60px` top utility bar + `1280px` max-width workspace (`1440px` desktop target, responsive collapse on tablet/mobile).
- **Student Exam Room**: Desktop-first distraction-minimized single-focus shell (`#101828` compact top bar with SafeClick mark, exam title, server-synced tabular countdown timer, explicit autosave status badge, and Submit Exam trigger; question navigator rail + `920px` question canvas; locked `#101828` interruption overlay with 10s countdown and Return to Fullscreen button).
