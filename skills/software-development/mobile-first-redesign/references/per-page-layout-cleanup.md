# Per-page layout cleanup after token-level restyle

Situation: palette/token override (see blade-port-recipe.md) restyled ~30 Blade views at once, but user screenshots from phone still say "berantakan" (messy). Tokens fix colour only; layout of each page still carries old desktop-first structure.

## Symptoms seen in user screenshots (Android Brave, dark)
- Header: title + pill badge inline on one row, long description, glowing CTA of content width.
- Filter chips wrap into 2 rows with long labels ("Semua Informasi", "Siaran Unit Saya").
- Card meta row crowded: 3 tags + timestamp + "Pesan Baru" gray tag + pulsing "PENTING".
- Footer row: "Oleh: Nama (Jabatan)" text collides with action buttons, gets cut off.
- Inbox card: "Buka Pesan" button sits on the sender line; sender text truncated.
- Tabs with underline + counts in mono; hard to tap.
- Purple tags still present (token override did not cover every hard-coded `purple-*`), `animate-pulse`, glow shadows.

## Fix pattern (reference implementation: announcements/index + messages/index)
- Wrapper `w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5`.
- Header stack: pill badge -> h2 -> 1-line description -> full-width mobile CTA (`h-11 rounded-xl bg-brand shadow-brand`, no glow).
- Filters: ONE scrollable row (`-mx-4 overflow-x-auto no-scrollbar` + `w-max` inner, h-9 rounded-full pills, short labels). Two-option tabs -> segmented control (`grid grid-cols-2 rounded-2xl bg-slate-100 p-1`).
- Card order: tags (blue-family only; "unread" = blue dot + "Baru" at right, not a gray tag) -> content -> person row (avatar `bg-brand`, name/title stacked + truncate, date stacked at right) -> action grid (`grid-cols-2`, h-10, equal width; `grid-cols-1` when only one action).
- List cards that open a detail page: make whole card an `<a>` with chevron; drop the separate "open" button.
- `<form class="contents">` so a form button participates in the parent grid.
- Shorten labels ("Pribadi & Rahasia" -> "Rahasia", "Laporan Keterbacaan" -> "Keterbacaan").

## Workflow
1. Do 2 representative pages yourself (a feed page + an inbox/list page), `php artisan view:cache && view:clear` to compile-check, commit.
2. Fan out the remaining views to 3 parallel delegate_task children grouped by module (core/user pages, HR+facilities+ops, groups+admin). Put the full design rules AND the two reference file paths in `context`; forbid touching routes/controllers/@php logic/ids used by JS/layout/head partial; require `view:cache` + grep for `purple|violet|indigo|fuchsia|pink|animate-pulse|shadow-(blue|purple)-N/` as acceptance.
3. After results: verify yourself (view:cache, grep, git diff --stat), spot check 2-3 pages on phone via the running tunnel, then commit.
4. Print/letter views (e.g. facilities/letter) must keep print CSS intact; tables -> `overflow-x-auto` or stacked cards on mobile.

## Patterns for non-list pages (done in second batch: dashboard, agendas, forms, detail, auth, landing)
Reference = commit "rapikan tata letak halaman Info dan Pesan" (`git show <sha>` to read the pattern; user says "ikuti pola referensi").
- **Form pages (create)**: back link becomes a pill (`inline-flex h-9 rounded-full border bg-white px-3.5 text-xs font-semibold`), h1 `font-display text-2xl leading-tight` (drop `font-semibold tracking-tight`), 1-line `text-[13px]` description. Form card `rounded-2xl p-4 sm:p-6 space-y-5 shadow-card` (not `rounded-3xl p-8`). Inputs/selects `h-11 text-sm` (not `py-2.5 text-xs`; text-xs on iOS invites zoom/tiny tap). Submit `h-12 w-full rounded-xl bg-brand shadow-brand`. Radio cards `min-h-[3.25rem]`. Toggle row gets `gap-3` + `shrink-0` on the switch label.
- **Recipient/filter chips in JS**: if JS rewrites `btn.className`, update those strings too (messages/create `filterByUnit`), or the active state reverts to old style.
- **Detail pages**: back pill + destructive action as a rose-outlined pill on one row; meta tags blue-family; sender/recipient box stacks with a top border on mobile, side border from `sm:`.
- **Tables -> mobile**: keep the desktop `<table>` in `hidden sm:block`, add `<ul class="sm:hidden">` card list (avatar, name, nip/unit, status at right). Metrics grid `grid-cols-2 lg:grid-cols-4`.
- **Auth/landing**: wrap login fields in a `portal-card`-like form box, inputs `h-12`, password-toggle button as a 48px square at the input's right edge, quick-account buttons `min-h-12` and `grid-cols-1 min-[420px]:grid-cols-2`; header 14px tall, truncate brand text; tech-stack chips -> single horizontally scrollable row. Replace `bg-ink-900` buttons with `bg-brand shadow-brand`, drop `animate-ping`.
- **Dashboard**: keep structure; only tighten spacing (`space-y-5`, header `mb-1` + 36px-tall "Semua" links), notification buttons `grid grid-cols-2` on mobile.

## Admin panel + groups batch (third batch: admin/*, admin/partials/*, groups/*)
Same reference commit; applied directly, no fan-out (9 files). Patterns:
- **Admin tab nav partial**: `<nav class="-mx-4 overflow-x-auto no-scrollbar sm:mx-0">` + inner `flex w-max gap-2 px-4 sm:px-0`; pills `h-9 rounded-full`, active `bg-brand shadow-brand`. Same for in-page tab rows (audit tabs with count chip).
- **Header**: replace `label-caps` eyebrow with blue pill badge (count or "Pusat Kendali"), h2 `leading-tight`, `text-[13px]` description, CTA `h-11 w-full sm:w-auto bg-brand`.
- **Admin tables**: keep dual render (mobile `sm:hidden` cards + desktop `hidden sm:block` table) AND wrap the table in `overflow-x-auto` with `min-w-[44rem..56rem]` on `<table>` so mid widths (sm..lg) scroll instead of squashing. Cards: name `text-[15px] font-bold`, status pill top-right, `dl grid-cols-2` meta, action grid `grid-cols-2 gap-2` below a top border.
- **Row-action partial** (user-actions): one shared class string in `@php` (`h-9 w-full sm:w-auto rounded-xl border ...`), tinted bg per intent (amber reset, blue impersonate, rose deactivate); form wrapper `class="contents"` so its button joins the parent grid; desktop container uses `flex flex-wrap justify-end`.
- **Modals -> bottom sheet on mobile**: backdrop `items-end justify-center sm:items-center sm:p-4` (no `p-4`), panel `max-h-[92vh] overflow-y-auto rounded-t-3xl sm:rounded-3xl p-5 sm:p-6`; inner 2-col grids become `grid gap-3.5 sm:grid-cols-2`; footer `grid grid-cols-2 gap-2 sm:flex sm:justify-end` with `h-11` buttons; inputs `px-3.5 py-2.5 text-sm`.
  **Pitfall**: old modals were `hidden ... sm:flex`, toggled via `classList.remove('hidden')`. When changing to the `items-end` pattern the container needs `flex` added on open, so add `openModal(id)/closeModal(id)` helpers (remove/add `hidden` + add/remove `flex`) in each page's script and replace every inline `getElementById(..).classList.add/remove('hidden')` — including inside JS template strings and `openActionModal`/`closeActionModal`. Pages that didn't have a `<script>` (delegations) need one appended before `@endsection`.
- **Settings row with inline input** (master): `flex-col sm:flex-row`; key `break-all`, input+save button in own row (`h-10`).
- Dashboard stat cards: icon chip `rounded-full bg-brand`, "Perlu Aksi" red pill -> dot + "Aksi" text; `gold-*` utility leftovers -> `blue-*`/`amber-*`.
- Header cards inside sections: `px-4 sm:px-5` (not fixed `px-5`).

## HR / facilities / letters / operational batch (fourth batch: leaves/*, letters/index, facilities/*, operational/index)
Same reference commit, 9 files rewritten directly with write_file (no fan-out). Patterns beyond the above:
- **Status map in `@php` at top of file**: `$statusMap[status] = [label, icon, class]` and `$tabs[key] = [label, on-class]`. Mobile cards and desktop table both read it, so badge markup is written once (old files repeated 5-branch `@if` chains twice). Also hoist repeated form class strings (`$label`, `$field`, `$area`, `$rejectBtn`) and render with `class="{{ $field }}"`; Tailwind CDN scans rendered DOM so this works.
- **Dual render breakpoint for wide tables**: cards `md:hidden` + table `hidden md:block overflow-x-auto` (tables with 6-7 cols need md, not sm). Empty state handled once before both (`@if($x->isEmpty())`), not as a `<tr colspan>`.
- **3-way main tabs** (bookings/calendar/catalog): `grid grid-cols-3` segmented control with short labels; status filters become a scroll row beneath. Tab row with 4 items + counts (operational): scroll-row pills, not segmented.
- **Calendar/matrix table**: keep `overflow-x-auto`, make first column `sticky left-0 z-10` with explicit bg (light + dark) so facility names stay visible while scrolling; day columns `min-w-[5.5rem]`; legend as dots in one wrapped row with a "geser" hint.
- **Approval timeline rows**: `flex items-start gap-3`, numbered circle left, title + status pill on one row (pill `shrink-0`), approver + note below. Action forms: `grid grid-cols-1 sm:grid-cols-[1fr_auto]` with primary full-width and reject as rose-outlined button.
- **Detail meta box**: label/value pairs in `grid-cols-2` with small uppercase caption, replacing the old right-aligned `font-mono` key:value blob.
- **File-upload dropzone**: wrap whole dashed box in `<label for=...>` so the entire area is the tap target; filename line `break-all`.
- **Checkbox rows** (driver_needed, sarpras items): `h-5 w-5` box inside a `<label>` with `min-h-[2.75rem]`; qty input `h-10 w-16`.
- **Bottom-sheet modal without JS helper**: container class `fixed inset-0 z-50 flex hidden items-end sm:items-center ...`. `hidden` sorts after `flex` in Tailwind output, so existing `classList.remove('hidden')` / `add('hidden')` handlers keep working with no `openModal` helper. (Not browser-verified; fall back to the helper from the admin batch if it misbehaves.)
- **Standalone print view (facilities/letter, own `<html>`, not the layout)**: keep it light-only. Do NOT restyle to the app theme. Changes made: toolbar `flex-col-reverse sm:flex-row` with `h-11` buttons; paper padding `p-5 sm:p-12`; letterhead stacks on mobile but `print:flex-row`; 2-col grids get `print:grid-cols-2` so print never collapses to the mobile layout; signature row `flex-col sm:flex-row print:flex-row print:justify-between`; add `.print-keep { break-inside: avoid }` on tables/signature; `-webkit-print-color-adjust: exact`; strip stray `dark:` classes (page has no dark mode). Fix existing CSS typos (`shadow: none` -> `box-shadow: none`). Keep all content/Blade logic and `no-print` toolbar untouched.
- **Pre-existing bug found while porting**: a filter link used `['tab' => 'approved']` (fell through to catalog tab). Check each filter link's query keys against the controller (`$request->get('tab'|'status')`) while rewriting; fix and mention it in the report.
- Controllers: only read them to confirm query param names; never edited.

## Efficient edit method (no fan-out needed for ~10 files)
Write one Python script with (old, new) pairs per file and `assert old in s` before each replace, so a drifted string fails loudly instead of silently skipping. For a shared form pattern, run one generic replace script over all create views (no assert there; check with `git diff` + grep for leftover `py-2.5|rounded-3xl|bg-blue-600 hover`). Rewrite wholesale only for list pages (write_file). Beware: inside a non-raw Python heredoc string, `\\Carbon` stays double-backslash; check with grep that Blade shows `\Carbon\Carbon` (single) in the output — here it was correct only because the string was passed through `.replace('\\\\','\\')`.

Script pitfall: a helper like `R(s,a,b)` that only prints "MISSING" is fine, but ALWAYS read its output; after bulk `.replace()` of a shared string (e.g. `class="portal-card `), re-grep for leftovers (`portal-card|gold-|ink-900|bg-blue-700|px-5 py-3"`). Cosmetic replace chains can double up (`sm:px-5  `) — grep for double spaces in class attrs. Also check CSS-class replacements didn't swallow the `min-w` table change on files where the `<table>` string was altered earlier (replace order matters).

## Verification without a browser
- Compile every changed view: use `app('blade.compiler')->compileString(file)` -> temp file -> `php -l`. Catches unbalanced `@if/@foreach` without needing route data.
- `npm run build` (vite) to confirm Tailwind/CSS bundle still builds, then `php artisan view:clear` so no stale compiled cache is left. State plainly in the report that visual result was not browser-checked.

## Pitfalls
- User views the live tunnel on a phone; running `php artisan serve` on the shared port serves edits immediately (Blade recompiles), no restart needed.
- `font-mono` is remapped to Plus Jakarta tabular numerals in design-head; tiny mono dates still looked cramped. Prefer plain `text-[11px] text-slate-500`.
- Commit the reference pages BEFORE fan-out so children's diffs are separable.
