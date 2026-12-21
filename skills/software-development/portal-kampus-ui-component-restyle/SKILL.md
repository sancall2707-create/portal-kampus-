---
name: portal-kampus-ui-component-restyle
description: Use when restyling one repeated UI block across portal.
---

# Restyle one component across portal-kampus views

User asks vague things like "ubah tampilan unduh nya", often with a screenshot. Telegram screenshots may arrive empty (vision returns "no image"). Do not loop on vision: grep the code, show what exists, offer 2-3 concrete styles, or apply the house style below.

## Steps
1. `cd /home/ubuntu/portal-kampus && grep -rniE "<keyword>" resources/views --include=*.blade.php` to list every instance (the same block is usually copy-pasted in several index views). Fix all instances together for consistency.
2. Apply via one Python script with regex/replace across files; blocks differ slightly (titles, extra hidden inputs), so capture the title with a group.
3. Files are owned by `www`, not `ubuntu`: plain write gives PermissionError. Run the script with `sudo python3` (sudo is passwordless) . NEVER run artisan as www/root (`sudo -u www php artisan ...`): server on port 8030 runs as `ubuntu`; views compiled as www become unwritable -> HTTP 500 on all pages. Run `php artisan view:clear` as ubuntu. If 500: `sudo chown -R ubuntu:www storage bootstrap/cache && sudo chmod -R ug+rwX storage bootstrap/cache`, then `curl localhost:8030/login` expects 200. `git status` as ubuntu fails with dubious ownership; use `git -c safe.directory=/home/ubuntu/portal-kampus` if needed.
4. Verify with `grep -c` for the new class in each file. Visuals are not browser-verified; tell user to check on phone.

## House style for export / download blocks
- `<details class="group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm dark:...">`
- `<summary>`: `list-none`, gradient `from-blue-950 to-blue-600`, white text, icon tile `bg-white/15` with `bi-file-earmark-arrow-down-fill`, title + one-line subtitle, chevron with `group-open:rotate-180`, hide marker with `[&::-webkit-details-marker]:hidden`.
- Form padding `p-4` (not `mt-3`) so it sits inside the card.
- Submit: `bg-gradient-to-r from-blue-900 to-blue-600`, `shadow-blue-600/20`, `bi-cloud-arrow-down-fill`, label `Unduh Excel (.xlsx)`. No emerald/green; palette is calm blue.

See `mobile-first-redesign` for palette and layout rules.
