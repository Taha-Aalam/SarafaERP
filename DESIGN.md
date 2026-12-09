# Design system: SarafaERP

Source of truth for passes is `UNSLOP_BRIEF.md`; this document records the implemented system so audits can resolve it directly.

## Brand

- Mark: `x-brand-mark` (`components/brand-mark.blade.php`) — the “S” of stacked ledger arcs with an amber vault slit and HUID-tag dot. Two-colour, so it is kept out of the single-colour `x-icon` set; the old gem `mark` glyph is retired (a gem outline survives only as the generic `diamonds` nav icon).
- Variants: `dark` (on slate grounds — ivory “S”, amber-400 accents) and `light` (on white/paper — slate-900 “S”, amber-700 accents). Decorative beside text: `aria-hidden="true"`.
- Defaults live once in `config/brand.php` (`SarafaERP` / “Every gram, accounted for.”). The settings `business_name`/`tagline` values override them everywhere via the view composer in `AppServiceProvider`; a saved tenant value always wins.
- Favicon set in `public/`: `favicon.svg` (small-size mark variant on a slate-900 tile) + `favicon-32x32.png`, `favicon-16x16.png`, `apple-touch-icon.png`; heads also carry `theme-color #0f172a`.
- Print: invoice header carries the mark beside the business name (A4 also shows the tagline; 80mm thermal is mark + name only); HUID tags carry the small mark in their header row.

## Colour

- Neutral ramp: Tailwind **slate** only (one cool-grey family, no warm/cool mixing). Page ground `slate-50`, surfaces white, hairlines `slate-200`, sidebar/ink ground `slate-900`/`slate-950`.
- Single accent: **amber**. Primary button `bg-amber-700 hover:bg-amber-800` with white text (5.02:1). Accent text `text-amber-700`. No gradients, glows, or amber used as a decorative surface.
- Semantic colour only for real states: emerald (paid/approved/success), rose (due/destructive/error, text `rose-600` 4.70:1 on white). Secondary text on light grounds is `slate-500` minimum (4.76:1); `slate-400` appears only on dark grounds (6.96:1 on `slate-900`).
- Chart colours read the Tailwind CSS variables (`--color-amber-700`, `--color-slate-200/300/500`) at runtime - no hex duplication in JS.

## Typography

- Instrument Sans (self-hosted via `laravel-vite-plugin/fonts`, weights 400/500/600). One family; hierarchy by size and weight, 400 default / 500 emphasis / 600 rare.
- Scale: `text-xs` (12) meta, `text-sm` (14) body, `text-base` (16) page/section titles, `text-2xl` (24) headline figures. Sentence case everywhere; no uppercase tracked labels.
- Tabular figures globally (`font-feature-settings: "tnum"`). Mono (`font-mono`) for codes only: item codes, HUID, SKUs, invoice/voucher numbers, GSTIN/PAN.

## Spacing, radius, elevation

- 4px grid only: card padding `p-5` (20), compact stat `p-4` (16), controls `px-3 py-2`, section rhythm `space-y-6`/`gap-6`. No arbitrary px, no half-step utilities.
- Radius by size: 6 (`rounded-md`) tags, 8 (`rounded-lg`) controls, 12 (`rounded-xl`) cards, 16 (`rounded-2xl`) panels. No bare `rounded`, no pills except genuine status badges at `rounded-md`.
- Hairline borders carry hierarchy; shadows are not used on app surfaces.

## Icons

- One set: `components/icon.blade.php`, lucide geometry, 16px default, stroke 1.5, `currentColor`, `aria-hidden`. Nav icons render at a fixed 20px box. Icon-to-label gap is `gap-2` (8px). No emoji in UI chrome (CRM template strings exempt). Headings carry no decoration icons.

## Components

- `x-field` - the only form-control wrapper: label above, control, hint, inline `@error` below, `aria-invalid`/`aria-describedby`, `placeholder:text-slate-500`, required asterisk. Checkboxes are wrapped in their `<label>` instead.
- `x-alert` - flash banners with `role="status"` (success) / `role="alert"` (error).
- `x-icon` - named glyphs (`menu` included for the mobile nav toggle).
- Primary buttons: amber contract above, `min-h-11` (44px) touch target. Compact row-actions (`text-xs`) intentionally denser.
- Empty states are composed text rows; loading is native navigation plus the POS double-submit guard (`submitting` flag disables checkout during POST).

## Layout

- Fixed left sidebar (256px, dark) + main column; below `lg` the sidebar becomes an off-canvas drawer (`x-show` + `lg:!flex`, backdrop, Escape to close, toggle in header with `aria-expanded`).
- Fluid main width (dense data tables need it); tables sit in `overflow-x-auto`. Print stylesheet hides chrome for invoices/tags.
- Landmarks: `aside`/`nav`/`header`/`main`; skip link to `#main-content` is the first focusable element. Active nav item carries `aria-current="page"`.

## Motion and focus

- Transitions limited to colour/border/opacity/transform (the `.transition-all` alias in `app.css` is capped accordingly). No loops, no hover scale, no layout-property animation. Chart.js animation is disabled under `prefers-reduced-motion`.
- Single focus token: global `:focus-visible` amber-700 outline in `app.css`; local `focus:outline-none`/`focus:ring-amber-500` overrides are banned (ring lives inside `x-field`'s base class).

## Error pages

Standalone documents (no app layout, since auth/session may be the failure): `errors/404.blade.php`, `errors/419.blade.php`, styled like the login page, each with a path back to the dashboard.
