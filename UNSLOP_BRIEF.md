# Unslop rollout brief — SarafaERP

## Direction
- **Product:** Back-office ERP for Indian jewellery showrooms and chains — billing, vault stock, bullion rates, CRM, karigar work, schemes and GST accounts.
- **Character:** exact, steady, unhurried — a counter ledger you would trust with someone's gold.
- **World:** the showroom counter and vault — brass weights, velvet trays, HUID tags, printed rate boards, rupee figures on receipts.
- **Moments:** a typeset live rate board with tabular rupee figures; one hero chart, the 24K rate line, amber for the tracked series.
- **Signature:** a small mono HUID / tag code beside each piece, in POS and inventory only.

## Decisions from the owner
- Scope: **every module screen** (all 24 Blade views).
- CRM greeting template text is **business data** — do not edit message strings, discount offers or greeting wording. Only the surrounding UI changes.
- Logo is **not protected** — redraw flat (name + one solid amber glyph), removing the gradient tile and sparkle.

## Pass rules (apply in order, whole tree per pass)
1. Spacing: 4px grid only. Card padding 20 (`p-5`), compact stat 16 (`p-4`), control 8–12, section gap 24 (`space-y-6`), no arbitrary px, no half-step utilities.
2. Colour: slate neutral ramp stays. One accent, amber. Primary button `bg-amber-700 hover:bg-amber-800` (white text ≥4.5:1). Accent text `text-amber-700`. No gradients, glows, blobs, hue-to-hue surfaces. Semantic green/red only for real states. Hairlines at 8%.
3. Icons: one line set, lucide geometry, 16px, stroke 1.5, `currentColor`. Fixed 20px box in nav; 8px gap to label. No emoji anywhere in UI. Select `<option>` labels are plain text (SVG does not render in options). Headings carry no decoration icon.
4. Copy: sentence case, no `!`, no trailing period on short strings, no greeting headline, short placeholders (`Search`, `Barcode or piece`), no hype. Changes state their comparison. CRM message templates exempt per owner decision.
5. Type: Instrument Sans stays, self-hosted via `laravel-vite-plugin/fonts` at weights 400, 500, 600 (owner decision, amends the earlier "Inter stays" rule). Weights 400 default, 500 emphasis, 600 rare. No uppercase tracked labels; sentence case at normal tracking. `text-xs` (12) meta, `text-sm` (14) body, `text-base` (16) page title, `text-2xl` (24) figures. Tabular figures globally via `--default-font-feature-settings: "tnum"`.
6. Layout: keep shell, section order and all columns/data. Unequal columns by purpose. One main chart plus compact stats. No dead empty band.
7. Details: radius by size — 6 tags, 8 controls, 12 cards, 16 panels; nested radius = outer − padding. Pills only for genuine status dots. Hairline borders. Visible focus ring. Mono meta for codes and counts.
8. Visuals: no decorative images. Rate board and 24K chart are the only rich moments. Bar chart one accent + neutral steps, muted grid, mono labels, square bar corners.
9. Motion: no `transition-all` (global alias limited to colour/border/opacity/transform). No loops, no hover scale, no layout-property animation. One easing curve.

## File ownership
Parent owns all files. Worktree only. Do not touch: tests, snapshots, generated `public/build` output until final build, locale dictionaries, README claims, `package-lock.json`.

## Findings to fix (source, triaged)
- `layouts/app.blade.php`: 19 emoji nav icons, ✦ gradient logo tile, 6 uppercase tracked labels, 25 arbitrary px, rate pill, `text-lg font-semibold`.
- `crm/index.blade.php`: 36 emoji (channel/occasion/audience options, buttons, headings), Targeted Outreach pill, 6 tier badges, filter chip pills, `text-[10px]/[11px]`, `font-bold`, `space-y-2.5`, `py-0.2`.
- `rates/index.blade.php`: amber wash gradient, amber→yellow gradient button, 📍 and ⚡ emoji, 7 amber-bordered rate cards, uppercase thead, status pills.
- `dashboard.blade.php`: 2 alert emoji pills, 10 bold figures, mixed currencies, 6 equal mini-stat cards, 4-hue bar chart, uppercase thead, status pill.
- `auth/login.blade.php`: gradient banner, ✦ gradient tile, `shadow-2xl`, uppercase tracked labels, bold title, amber-600 button, wordy placeholder.
- `pos/index.blade.php`: uppercase labels, wordy placeholder, disabled-looking primary button, empty billing panel.
- `finance/index.blade.php`: bold figures, mixed ₹ formats, uppercase theads, Delete actions.
- Remaining module views: mechanical sweep of bold weights, uppercase tracked labels, arbitrary px, rounded-full pills and gradient utilities.

## Verification
- `php artisan route:list` loads; `npm run build` succeeds; serve worktree on a separate port; screenshot `/login`, `/`, `/customers`, `/rates`, `/pos`, `/finance` at 1440×900; no console errors; re-run census; main checkout untouched.
