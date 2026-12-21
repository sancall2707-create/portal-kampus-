# Porting an approved mockup into a Laravel/Blade repo

Worked example: SIAP PL Deltamas portal (Laravel 12, Blade, Tailwind via CDN in `partials/design-head.blade.php`, Bootstrap Icons, spatie permission, MySQL-specific migrations).

## 1. Branch + token layer first
- `git checkout -b redesign-mobile-first`.
- Design tokens live in the head partial's `tailwind.config` (CDN) + a `<style>` block. Override palette keys that views already use (`gold`, `ink`, `blue`, `slate`, `rose`, `purple`) with the new blue-family values. 30+ untouched views then pick up the new look with zero edits. Keep the old class names; do not rename across 7k lines.
- Remap stray hues into the palette (purple -> indigo-blue) so no off-brand colour survives.
- `.font-display` (was serif Fraunces) -> same sans, weight 700. `.font-mono` -> sans with `font-variant-numeric: tabular-nums`; keep real mono only for `code/pre/kbd`.
- Add helper classes: `.bg-brand` (gradient), `.shadow-brand`, `.safe-bottom` (env safe-area), `main{animation: blur-in}` guarded by `prefers-reduced-motion`.
- Add `viewport-fit=cover` to viewport meta, update `theme-color`.

## 2. Layout rewrite
- Keep every element id that inline JS touches (`navDrawer`, `navDrawerBackdrop`, `pushHeaderDot`, `drawerPushTag`, `pushNotificationModal`, `btnSubscribePush`, ...). Grep `getElementById('...')` before rewriting.
- Bottom nav: 4 route tabs + "Menu" button that opens the existing drawer. Desktop (`lg:`) keeps sidebar.
- Page wrapper bottom padding >= 8rem on mobile. Nav background >= 0.97 alpha, otherwise text bleeds through.
- Badge counts need data in every page: use a view composer in `AppServiceProvider::boot()` for `layouts.app` (`View::composer`), not per-controller changes. Query `announcement_recipients.read_at IS NULL` and `private_messages` unread.

## 3. Local run (this stack)
- Migrations use fulltext/enum/MySQL SQL: SQLite fails (`fulltext index`), and patching one migration just moves the failure. Use MariaDB/MySQL.
- No root/sudo: run a private instance, no system impact:
  `mysql_install_db --no-defaults --datadir=$D/data --auth-root-authentication-method=normal`
  `mysqld --no-defaults --datadir=$D/data --socket=$D/mysql.sock --port=3307 --bind-address=127.0.0.1` (background)
  create DB + user via `mysql --no-defaults -uroot -S $D/mysql.sock`.
- `.env`: `DB_CONNECTION=mariadb`, host 127.0.0.1, port 3307. `composer install`, `key:generate`, `migrate:fresh --seed`, `npm ci`.
- Seeded accounts exist (NIP + `password123`). Enum columns reject free text (`announcements.category` is `new|reminder`); inspect `information_schema.columns` before inserting demo rows.

## 4. Verify
- Login via curl cookie jar (`_token` from `/login`, post `login`/`password`), then loop over all GET routes printing status. Take real URLs from `routes/web.php`, not guesses (`/sapaan-koordinator`, `/admin`). 403 for role-gated pages is expected; any 500 is a bug in the port. `view:cache` catches Blade syntax errors.
- Visual check: iframe harness page at 390x780 in `public/` (delete before commit) so the browser tool sees a phone viewport.
- Pitfall: CDN Tailwind + Google Fonts make headless browser navigation time out repeatedly. Do not retry the same navigate; retry once after a pause, then fall back to curl status checks and tell the user what was not visually verified.

## 5. Public link to the REAL app (user asks "kasih link publik")
Default seeded passwords make this dangerous. Before tunnelling:
1. `APP_DEBUG=false`.
2. Reset every user's password to a random string, store in a `chmod 600` file, do NOT paste it in chat (link is public). Offer to send it privately if user asks.
3. `trustProxies(at:'*')` already needed for HTTPS behind cloudflared; check `bootstrap/app.php`.
4. Bind `php artisan serve --host=127.0.0.1`, tunnel with `cloudflared tunnel --no-autoupdate --url http://127.0.0.1:PORT`, read URL from `curl -s localhost:20241/quicktunnel`, confirm `/login` 200.
5. Tell user: temporary, push needs VAPID keys in `.env`, test-account buttons on the login page still show.

## 6. Cleanup checklist
Kill tunnel, php server, mockup http.server; delete `public/_frame.html` and `/tmp` scratch; leave private MariaDB only if user wants it. Commit on the branch (not pushed unless asked). Flag before production: login page shows default password + quick-fill buttons; ~30 secondary views only got the token pass and need a manual look.
