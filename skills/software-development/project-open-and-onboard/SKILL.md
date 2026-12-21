---
name: project-open-and-onboard
description: "User says 'buka projek X' / open a project by name or path. Locate it, fall back to repo clone, inventory stack, scope redesign/rebuild."
---

# Open and onboard an existing project

Trigger: user asks to open/continue/redesign a named project ("buka projek portal kampus", "/var/www/foo") and the location is not obvious.

## Steps
1. Locate locally, in one batch (parallel):
   - `search_files target=files pattern='*name*'` under `$HOME`
   - `ls -d */` in `$HOME`; check the exact path if user gave one (`/var/www/...`)
   - `session_search` for the project name
2. If not found, do NOT keep guessing or ask a long multiple-choice. State: path missing, nothing found on disk. Offer short options: other path, other server (SSH host/user/port), git repo URL, or new project.
3. Other-VPS case: check `~/.ssh` (key, `config`, `known_hosts` is usually hashed so hosts unreadable). Ask host/user/port. Never ask for passwords in chat. Public key must be in remote `authorized_keys`.
4. User gives a GitHub URL: `git clone <url> ~/<clean-name>` (strip trailing `-`/`.git` oddities from the repo name). Then `git log --oneline | head`.
5. Inventory in one or two calls: `ls -la`, `composer.json`/`package.json`, `routes/`, `app/Http/Controllers`, migrations count, `find resources/views -name '*.blade.php'`, `wc -l` on views/CSS, `.env.example` DB driver, and tool versions (`php -v`, `node -v`, `composer -V`).
6. Report stack, feature modules, where design lives (layout + head partial + CSS), and which layer is safe to replace.

## Redesign vs rebuild guidance
- Mature backend (controllers, migrations, roles) + unhappy-with-design user: recommend redesign of view/CSS layer only. Keep routes/controllers/DB. Rebuild from scratch only if user insists.
- Before touching design, ask: what is disliked, reference style/screenshot, brand colors/logo, mobile (PWA) vs desktop priority. Offer to run locally and screenshot current state first.

## Find the REAL server before screenshots/tunnels
- Several projects share the VPS. Never trust a port from memory or notes. For each candidate port: `ss -ltnp | grep :PORT` -> pid -> `readlink /proc/<pid>/cwd`. Only a cwd inside the project (or its `public/`) counts.
- Confirm by content: `curl -s localhost:PORT/login | grep -oE '<unique-brand-text>'`. A headless screenshot of a wrong port silently looks plausible.
- Tunnel mapping: `ps -eo args | grep cloudflared` shows `--url` and `--metrics`; hostname via `curl localhost:<metrics>/quicktunnel`. Give the user only the tunnel whose `--url` port is verified as the project. Warn that old links go to other projects.
- If no project server runs, start a throwaway `php artisan serve --port=<free>` and kill it after verifying.
- Do not touch/read other projects found along the way (user boundary).

## Redesign a page from a reference screenshot (Blade + Tailwind CDN, mobile-first)
- Reference image may come from ANOTHER project: copy layout/proportions/colors only, never its brand text. Write own copy and tell the user which copy is placeholder.
- Rewrite the single Blade file; keep form action, `@csrf`, field names, `old()`, error block, JS helpers.
- Dev-only content (test accounts, default password) gate with `@if (app()->environment('local','testing'))`, collapsed in `<details>`.
- Follow stored theme without flash: inline script in `<head>` after the design partial: `classList.toggle('dark', localStorage.getItem('theme')==='dark')` (default light when unset; same key as the in-app toggle). Also set `html` / `html.dark` background and `color-scheme`, else a white strip shows below short pages; use solid card bg in dark.
- Verify: `php -l`, `php artisan view:clear`, then browser at the verified tunnel URL; test unset theme and `localStorage.setItem('theme','dark')` + reload.
- Vision-model descriptions can hallucinate text (reported brand text absent from the DOM). Cross-check text claims with `curl | grep` or DOM snapshot before reporting.

## Public link broken / "eror" (portal kampus)
- Quick tunnel often alive while backend dead. Check in order: (1) `ss -ltn | grep -E '8030|3307'`; (2) `curl -s -o /dev/null -w %{http_code} localhost:8030/login`; (3) last `local.ERROR` in `storage/logs/laravel.log` (log mtime may be stale; trust live curl).
- `.env` uses `DB_CONNECTION=mariadb` port 3307 and `SESSION_DRIVER=database`: DB down = every page 500 incl. `/login`. Private MariaDB datadir `/home/ubuntu/portal-kampus-db/data`; start: `setsid nohup mariadbd --no-defaults --datadir=/home/ubuntu/portal-kampus-db/data --port=3307 --bind-address=127.0.0.1 --socket=/home/ubuntu/portal-kampus-db/m.sock --pid-file=/home/ubuntu/portal-kampus-db/m.pid &`. System mariadbd on 3306 is a different instance.
- Start app with `cd portal-kampus && php artisan serve --host=127.0.0.1 --port=8030` (setsid nohup). `php -S` with `../server.php` fails (file absent).
- New link: kill old cloudflared BY PID (`pgrep -x cloudflared`), start `cloudflared tunnel --url http://127.0.0.1:8030 --metrics 127.0.0.1:20243` with terminal `background=true` (foreground `setsid`/`nohup` wrappers are rejected), wait ~8s, `curl localhost:20243/quicktunnel`. A fresh hostname can fail DNS (`Could not resolve host`) for 20-40s: retry public `/login` and check `curl localhost:20243/ready` (`readyConnections` >= 1) before calling it dead. Verify public `/login` 200 (`/agendas` 302 = needs login, normal). Give only that URL; old links are dead.
- User asks "buatkan link publik": first `ps -eo args | grep cloudflared` + `curl localhost:20243/quicktunnel`; empty = tunnel dead, start new one. After start the hostname often returns curl code 000 for 30-60s: loop public `/login` every ~10s up to ~2 min until 200 before sending the link. State that the link dies with the background process.
- Never `pkill -f <pattern>` where pattern appears in your own command line: it kills the tool shell. Kill by PID from `pgrep`.

## Adding a feature to an already-open Laravel project
- Read first in ONE batch: controller, model, migration(s), `routes/web.php` grep, relevant Blade views. Then write.
- Edit with `write_file` (new migration) and `patch` (controller/model/routes/views), small calls. Do NOT bundle many edits + `php -l` + `migrate --force` + `view:clear` into one `python3 - <<EOF` / heredoc chain: the whole command gets flagged for approval, can time out unanswered (BLOCKED), and then it is unknown which edits landed.
- Run `php artisan migrate --force` as its own separate call after files are written. If approval is denied/times out, stop and ask; report exactly which files were written and that the DB was not migrated. Do not retry/rephrase.
- New workflow on a "one-way" module (e.g. private messages): keep it a status marker, not a reply channel; enforce step order server-side (flow map), restrict by recipient + category, push-notify sender.
- Project-specific code map (messages/instruksi module, task-status columns, push service, Asisten AI): `references/portal-kampus-map.md`. Panic button module + gaps: `references/portal-kampus-panic-button.md`.

## Role-based visibility requests
- When user states who may see what (e.g. "hanya koordinator dan kepala sekolah; pegawai hanya unitnya"), enforce server-side in the controller query (`hasAnyRole` + `whereIn unit_id`), not just hide in Blade. Check every place the same data appears (index recap, dashboard counters, admin panel) and tell the user which ones were left unchanged.
- Counters that say "waiting" must count what the viewer must act on, not only the viewer's own records.
- Private uploads (surat dokter etc.): never expose via a `public/storage` symlink or `asset('storage/..')`; serve through an authorized controller route (`Storage::disk()->response()`), checking owner / role / unit first. A 403 on an upload link usually means the symlink is missing.
- When user widens a role permission ("semua guru bisa ..."), grep for BOTH the controller guard and the Blade condition that hides the option; patching one leaves the feature half-working.
- Approval workflow scoped to a unit (e.g. groups: "guru SD ajukan -> hanya kepsek SD validasi"): one private helper (`canReviewGroup($user, $row)`) used by BOTH the `review` guard and the Blade flag (`canReview`); unit-scoped rows = `hasRole('kepala_sekolah')` + own `units` contains `unit_id` (koordinator excluded); campus-scope rows (`unit_id` null) keep kepsek/koordinator unless user says otherwise. Also fix the push recipient query (`notifyApprovers`: role list depends on `$unitId`), the pending badge count, and the success-message text. Ask afterwards whether campus-scope should be restricted too. `GroupController` lives in `app/Http/Controllers`, routes `groups.*`.
- Per-feature permission sets (e.g. group chat: "only pengaju + max 3 ditunjuk can post; poster can delete any message but edit only own"): store as a boolean column on the membership row, enforce cap + owner-only toggle server-side, and run every mutating action through ONE resolver that re-checks current permission (revoking a grant must instantly revoke edit/delete). Show UI controls only when the same predicate passes. Details: `references/portal-kampus-map.md` ("Grup & Kepanitiaan").
- UI-style revert requests ("hapus balon, kembalikan seperti awal"): restore the prior plain markup rather than iterating on the new style, then apply the requested color/emphasis on the old structure. When user sends a screenshot with a red outline, vision-analyze it to identify exactly which element is marked, restyle only that element (keep dark-mode variants), and ask for another color if not liked.
- Intelephense "Undefined method hasRole" on `Auth::user()` is a false positive (User uses Spatie `HasRoles`); verify with `php artisan tinker --execute='echo method_exists(App\Models\User::class,"hasRole")?"ok":"no";'` and `php -l`, do not rewrite code.
- Demo/public-link/dummy-account recipe: `references/portal-kampus-map.md` ("Demo environment").

## Small business-rule requests (portal kampus)
- Do not ask first; read the controller `store` + the create Blade, implement, lint, report what was NOT tested (no login test from agent; user reviews on own phone).
- Time-based "no past dates" rule: enforce server-side in `store` with `after_or_equal:<now()->startOfMinute()>` (covers date AND time; app tz is Asia/Jakarta) plus a custom Indonesian message, and mirror in the form with `min="{{ now()->format('Y-m-d\TH:i') }}"` on each `datetime-local`. Say whether edit/update was left unrestricted.
- "One active request until it ends, re-apply only if rejected" (leave/sick): check `leave_requests` for the same `user_id` with status in `pending_unit, pending_coordinator, approved` and `end_date >= today` BEFORE insert; `back()->withInput()->withErrors(...)` with the end date in the message. Rule is per user across all types; `rejected`/`cancelled`/expired allow reapply. Offer hiding the submit button as follow-up.
- "Coordinator can see all one-way messages": add a read-only `tab=all` for `hasRole('koordinator')` (grouped by `batch_code`, shows sender + recipients), and widen the `show` 403 guard to allow the coordinator without marking read or enabling edit/status. Update the confidentiality text in the recipient view so it stays truthful, and offer excluding category `rahasia`.
- New files and edits in `www`-owned dirs when even in-place python `open(p,'r+')` is denied (`routes/web.php`, `config/*.php`, layouts, new controllers/views): stage in scratch, then `sudo -n install -o www -g www -m 664 <scratch> <target>`; for edits read via `sudo -n cat`, replace in python asserting count == 1 (project files are CRLF: convert `\n` in old/new), write scratch, `sudo -n install`. After adding routes run `sudo -n -u www php artisan route:clear` (stale route cache hides new routes from `route:list`), then `route:cache`/`config:cache`, and `php -l` each file.
- `patch`/`write_file` tools fail with `Permission denied ... .hermes-tmp` inside `www`-owned dirs (agent is `ubuntu`) although files are mode 666: write in place with python `open(p,'r+')` (`seek(0)`, `write`, `truncate`) via `execute_code`, assert the `old` string count == 1 first, then `sudo -n -u www php artisan view:clear && view:cache && view:clear`.
- Heredoc python patch scripts get flagged but auto-approved; still verify with `php -l` and `git diff --stat`.
- Excel export requests: copy `LeaveController@export` pattern (details in map, "Rekap izin/agenda Excel"). User iterates on layout after first delivery (merge columns, center-align); keep the column list in one `$headers` array + one range constant (`A1:K`) so tweaks are 1-line edits. After each tweak re-run the headless xlsx check and re-state the public link (still valid, serves live code).
- New feature involving a QR/scan: first grep `qr|token|scan` in views and migrations; the token column and "show to Satpam" copy may already exist while the QR itself is only a decorative icon. Build on the existing token instead of adding migrations.
- Writing Blade via a python string: `\\Carbon\\Carbon` lands in the file as a DOUBLE backslash, and `view:cache` still reports success (only fails at render). After any such write run `grep -n 'Carbon' <file>` and fix with `sed`; prefer `patch`/`write_file` for PHP/Blade containing backslashes.
- "Add edit to feature X": mirror the existing create form into `edit.blade.php` (`@method('PUT')`, `old()` falling back to the row), one private authorization helper shared by `edit`+`update`, add the route pair, show the button only under the same predicate, keep recipient-defining fields (scope/unit) read-only. Details: `references/portal-kampus-map.md` ("Pengumuman").
- "Only role X can create Y": gate in controller (`create` + `store`) and wrap the Blade link with the same role check; then trace WHERE the user reaches the create form. When the page hosting the link can be skipped/empty, say so and offer a direct entry point (user will ask "di mana membuatnya?").
- "Role X can manage accounts of own unit": do NOT grant the admin permission (`user.manage` = all units). Build a separate controller scoped by `user->units()` with a whitelisted role map and a `manageableQuery` (excludes pimpinan + self); mirror new user fields into BOTH the delegated form and the admin form. Details: `references/portal-kampus-map.md` ("Akun pegawai").
- `patch` with an `old_string` that starts or ends mid-line (e.g. a route line prefix) splices the replacement into that line and corrupts it; use the whole line, and run `php -l` + `php artisan route:list --name=...` right after. An `old_string` that ends mid-statement can also delete the lines after it (a `DB::transaction` header swallowed the `$target->update([` lines and `php -l` still passed), so `sed -n` the edited region after multi-line PHP patches.
- "Lock role X / role cannot be changed" (koordinator): lock in every path, not only the edit form: create (`not_in:`), update (force the role when the target has it, skip `syncRoles`, reject promotion into it), toggle-status/deactivate, plus UI (dropdown option removed, disabled select + hidden input + lock icon, hide the deactivate button). Ask first which of those the user wants if unclear; list what stays open (password reset, filters). Details: `references/portal-kampus-map.md` ("Akun pegawai").
- "Let accounts edit own profile": self-service fields only (foto, nama, email, WA, ganti sandi with current-password check); identity/authority fields (NIP, unit, peran, tanggal lahir) stay read-only. Block mutations while impersonating (`session('impersonator_id')`). Photos on a private disk served via an authorized route + one shared avatar partial, and every query feeding the partial must select `photo_path` + `updated_at`. Details: `references/portal-kampus-map.md` ("Akun pegawai").
- "Archive old records so the list is not full" (izin yang sudah lewat): derive archive from data, no new column/migration. Archive = `end_date < today` AND status not pending; Active = the rest (pending always stays active so approvers see it). Add `?arsip=1` tab with count badge + month chips (`?bulan=YYYY-MM`, from `SUBSTR(end_date,1,7)` distinct) and carry `arsip`/`bulan` into the status-tab links. Clone the filtered base query BEFORE applying status/archive filters for the count and month list; the base query already has a `select()`, so use `->select(DB::raw(...))->distinct()` not `selectRaw('DISTINCT ...')` (produces invalid SQL after existing columns). Keep archived rows viewable (detail route unchanged), never delete. Verify headlessly via tinker: `Auth::login(User::role('koordinator')->first())` then call `app(Controller::class)->index(Request::create('/leaves','GET',[...]))->render()` and compare counts (`app()->handle` returns 302 without a session).
- Demo a date-driven feature (ulang tahun etc.) by querying today's matches first (`tinker`); a seeded account may already match, so do not edit data. App clock is Asia/Jakarta, VPS `date` is CST: trust `now()` in tinker.
- Before building a backfill/edit form for a "missing" column, check migrations and a `tinker` count: the column may already exist and be filled.
- Splash/greeting ordering and role rules: `references/portal-kampus-map.md` ("Splash screen").

## Vague follow-up feature request ("Untuk panic button", "untuk X")
- Do NOT ask first. One parallel batch: `search_files` (`panic|darurat|...`, `*.php`) + `session_search` + read route/controller/view hits. Report exists-vs-gaps in terse bullets, then offer options. If user says "bentar saya cek dulu", stop; no edits.
- Small placement requests ("taruh di beranda biar satpam tidak nyari"): implement directly (reuse existing route/form, `@can` guard, keep confirm), lint Blade with `php artisan view:clear && php artisan view:cache && php artisan view:clear`, offer browser test with the role's test account.
- Disclose remaining backend gaps (e.g. no push yet) after a UI-only change.

## Reopening an already-cloned project
- "Buka projek portal kampus" when clone exists: skip discovery. One batch: `git status -sb`, `git log --oneline | head -5`, port 8030 pid -> `/proc/<pid>/cwd`, read `references/portal-kampus-map.md`. Report branch, uncommitted files, verified server; ask what next. Keep terse.
- "Add push notification to feature X": first check `VAPID_*` in `.env` and `PushSubscription::count()`; if empty, push never worked portal-wide (see panic-button reference gotcha). Tell user which devices must re-subscribe, and that end-to-end test needs a subscribed phone.
- User may say they review directly on their phone browser: skip own screenshots/tunnel then.
- Watch notification "Server running" on 8030: re-verify cwd via `/proc/<pid>/cwd` + `/login` 200, report in one line.

## Push to GitHub from the VPS
- HTTPS remote fails (`could not read Username`): no credential helper, no `gh`. Test `ssh -o BatchMode=yes -T git@github.com`; if it answers "Hi <user>!", push to the SSH URL directly: `git push git@github.com:<owner>/<repo>.git <branch>` (leave `origin` unchanged). Do not ask the user for a token.
- Commit per feature (logical groups) before pushing. `.env` is gitignored; never commit it.
- Repo dir is owned by user `www` (systemd service user), agent runs as `ubuntu`: plain `git` fails with "dubious ownership" (read-only: use `git -c safe.directory=<path> status`) and commits fail with `.git/index.lock: Permission denied`. Commit via `sudo -n -u www git add -A && sudo -n -u www git -c user.name=Hermes -c user.email=hermes@localhost commit -m ...` (auto-approved). Push as `ubuntu` with `git -c safe.directory=<path> push git@github.com:<owner>/<repo>.git <branch>` (SSH key is ubuntu's; `www` has none, and pushing as `www` over HTTPS fails).
- "Berapa perubahan belum commit": `git status --short | awk '{print $1}' | sort | uniq -c` gives modified vs untracked counts. Check untracked list for secrets before `add -A`.

## Send dummy DB dump to chat
- `.env` has `DB_PORT=3307`, user `portal`, DB `portal_kampus`. Read the password from `.env` into a shell var and pass via `MYSQL_PWD="$P"` (never echo it): `mariadb-dump -h127.0.0.1 -P3307 -uportal --single-transaction --routines portal_kampus > $TMPDIR/portal_kampus.sql`. Deliver with `MEDIA:/abs/path`. Warn it holds password hashes + push subscriptions; do not share publicly.

## Hand-off to another PC (VPS too heavy)
Commit + push first, then give clone/checkout/`composer install`/`npm install`/`cp .env.example .env`/`key:generate`/`migrate --seed` steps and list what is NOT in git: `.env` (incl. VAPID keys, must be identical on other PC and production or push subscriptions break), DB data, demo passwords. Secrets go over a secure channel, not chat. Pending migrations on the VPS DB are not run unless user asks.

## Sync a deploy zip from the PC onto the VPS (portal kampus)
- PC assistant sends a zip + numbered checklist (backup, extract, composer, fcm.json, migrate, cache). Extract to scratch first, then `diff -rq <scratch> <project> -x .git -x vendor -x .env -x storage` to see what really changes. Skip `composer install` when `composer.json`/`composer.lock` are unchanged (`git diff` after commit shows empty); zip has no `vendor/`.
- Backup first: `mariadb-dump` (DB is MariaDB on 3307, not `mysqldump`/3306) + `tar czf` of the project (exclude vendor/node_modules) into `/home/ubuntu/backups/`.
- Copy files with `sudo -n rsync -a --chown=www:www --exclude=.env --exclude=.git --exclude=vendor <scratch>/ <project>/`. `sudo -u www rsync` fails: `www` cannot read the agent scratch dir under `/home/ubuntu/.hermes`.
- Then as `www`: `php artisan migrate --force`, `optimize:clear`, `config:cache`, `route:cache`; check `curl -s -o /dev/null -w %{http_code} localhost:8030/` and `systemctl is-active portal-kampus`.
- Windows-built zips change file modes + CRLF: commit with `git -c core.fileMode=false add -A`; leftover mode-only "M" files are noise, not real changes.
- Orphaned/interrupted commit+push call: inspect `git log` and `ls-remote` before retrying; the commit may exist while push did not.

## FCM push for the Android (Capacitor) app
- Server side: `FcmService` (HTTP v1, JWT via openssl, no composer package), table `fcm_tokens`, route `POST /push/fcm` (`push.fcm`), registration JS in `layouts/app.blade.php` runs only inside the Capacitor APK (`window.Capacitor.Plugins.PushNotifications`).
- Install service account JSON: `sudo -n install -o www -g www -m 600 <src> storage/app/fcm.json` (`storage/app/.gitignore` is `*`, so it is not committed), add `FCM_CREDENTIALS=<abs path>` to `.env` (once; grep first), `config:cache`, verify with tinker `(new App\Services\FcmService)->isConfigured()`. Delete the cached copy of the uploaded JSON; remind user to delete the chat message / rotate the key.
- "Is the phone detected?": `FcmToken::count()` via tinker. 0 rows = token never reached server. Causes to list: APK built before push plugin, notification permission denied, logged in via browser not APK, `google-services.json` missing from the Android build. Test push only after a row exists.

## Logo / app icon request (SIAP PL)
- Do not ask first; make a concrete design: SVG (rounded-square 512 viewBox, navy `#0B1F4D` to royal blue `#2F6BFF` gradient, no neon), then PNG. Keep text short ("PL" + small name) so it survives small sizes; deliver SVG + PNG via `MEDIA:`.
- Render PNG with `timeout 60 google-chrome --headless=new --no-sandbox --disable-gpu --disable-dev-shm-usage --user-data-dir=$TMPDIR/chr --hide-scrollbars --window-size=512,512 --screenshot=out.png file://.../v.html` (html = `<img>` with `margin:0; display:block`). `chromium --headless` hangs (180s timeout); CDP `Page.captureScreenshot` via browser tool times out; no cairosvg/rsvg/convert installed.
- Check with `vision_analyze`: spacing between glyph and checkmark, bottom margin, SIAP text size/contrast; iterate 2-3 times.
- Do NOT install into project unasked: icons live in `public/icons/` (apple-touch-icon, icon-192x192, icon-512x512, icon-maskable-512x512), `public/favicon.ico`, `public/images/logo-*.png`, plus `manifest.json`. After approval, PIL (available) resizes the PNG; maskable needs full-bleed background with the glyph in the central 80% safe zone. Android APK icons need a rebuild on the PC.

## PWA / native app questions
Android/iOS minimum versions for PWA + web push, and Capacitor vs Flutter vs native (no TWA) advice: `references/pwa-native-packaging.md`. Answer terse from it, then offer next step.

## Custom domain / go-live
Domain + Caddy + DNS procedure: skill `custom-domain-vps-caddy`.

## Pitfalls
- A user-sent image may arrive as a placeholder ("No image visible") and `vision_analyze` on the cached path also returns nothing (even for a valid JPEG/PNG per `file`): do not guess the screenshot, and do not spend calls on OCR installs (VPS pip has no internet). Immediately ask ONE open-ended question (no `clarify` choices: a "Lainnya" pick returns no text) for the page name/URL/menu label, then proceed. Resending the image does not help.
- "Nonaktifkan halaman X, arahkan ke login" (disable a page): once the page is known, grep `routes/web.php` for its route group/controller, then in the route file replace the route(s) with `Route::redirect('/path','/login')` (or comment out), make `/` redirect to `login`, hide its menu/nav link in Blade (layout nav + bottom bar + beranda cards), keep controller/DB intact so it is reversible. Lint with `php artisan route:list` + `php -l`; report which links were hidden and that nothing was deleted.
- New staff/TU account request: first check DummyUserSeeder accounts via `User::role('tata_usaha')` (an account may already exist, password `password123` for dummies); for a real person ask nama/email/NIP/unit and generate a random password, deliver it outside chat history risk (user dislikes pasting secrets).
- Every background server you start (http.server, artisan serve, mysqld, cloudflared) fires a watch notification. Keep a list, kill them all before declaring done, and state in the final report which are still running.
- Do not assume repo exists on this machine just because user named it; users often host on a different VPS.
- Clone target should be a clean name without trailing dash.
- Repo README may be the stock Laravel one; read composer/routes/views instead.
