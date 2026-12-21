# Portal kampus: feature work + testing + public link (post-redesign)

## Public test link (Cloudflare quick tunnel)
- Check dead tunnel first: `curl -s localhost:20241/ready` -> `readyConnections:0` = dead even if `/quicktunnel` still returns a hostname. A fresh `*.trycloudflare.com` hostname may not resolve from this VPS for a few seconds; verify with `curl -w "%{http_code}"` after ~5s.
- Restart: `terminal(background=true)`: `pkill -f "cloudflared tunnel"; cloudflared tunnel --no-autoupdate --url http://127.0.0.1:8081 --metrics 127.0.0.1:20241`. Shell-level `nohup ... &` is rejected by the terminal tool. Read hostname from `curl -s localhost:20241/quicktunnel`.
- App runs via `php artisan serve --host=127.0.0.1 --port=8081`. URL changes on every restart; tell user.
- Watch-pattern notifications ("trycloudflare.com") fire on startup log lines; just acknowledge, re-state link.

## "Link tidak bisa dibuka" after the VPS rebooted (full stack restart)
Symptom: user screenshot DNS_PROBE / "situs tidak dapat dijangkau". Check `uptime -p`, `ss -ltn`, `ps aux | grep -E "cloudflared|artisan|mariadbd"`. After a reboot ALL THREE are gone, not just the tunnel:
1. DB: the portal uses a private MariaDB instance (datadir `~/.local/mysql-portal/data`, port 3307, NOT the system mariadb on 3306 whose `portal` login fails). Start with `terminal(background=true)`: `rm -f ~/.local/mysql-portal/mysql.{pid,sock}; mariadbd --no-defaults --datadir=$HOME/.local/mysql-portal/data --socket=$HOME/.local/mysql-portal/mysql.sock --pid-file=$HOME/.local/mysql-portal/mysql.pid --port=3307 --bind-address=127.0.0.1`. Verify `mysql -uportal -pportal_dev_local -h127.0.0.1 -P3307 portal_kampus -e "select count(*) from users"`; data is intact.
2. App: `php artisan serve --host=127.0.0.1 --port=8081` (background, workdir ~/portal-kampus).
3. Tunnel: cloudflared with `--metrics 127.0.0.1:20241`; wait ~15s, `/ready` readyConnections>=1, curl public `/login` = 200.
Tell user the cause (VPS restart) and that the URL changed; a permanent link needs a named tunnel/domain.

### "Buat link publik" when DB datadir is gone (fresh VPS/clone)
Symptom: `/login` = 500; `laravel.log` shows `Connection refused ... mariadb ... 3307` (or a SQLite `ENUM` syntax error if the DB were switched to sqlite; migrations are MariaDB-only, do not use sqlite). `.env` has `DB_CONNECTION=mariadb`, port 3307; system mariadb on 3306 is not the portal DB.
1. Check `ls ~/.local/mysql-portal/data`. If absent: `mariadb-install-db --no-defaults --datadir=<dir>/data --auth-root-authentication-method=normal`, then start `mariadbd --no-defaults --datadir=... --port=3307 --bind-address=127.0.0.1 --socket=<dir>/s.sock --pid-file=<dir>/p.pid` via `terminal(background=true)`.
2. Create db + user from `.env` without echoing the password: `PW=$(grep ^DB_PASSWORD= .env | cut -d= -f2-)`; `mariadb --no-defaults -uroot -S <dir>/s.sock -e "CREATE DATABASE portal_kampus; CREATE USER 'portal'@'127.0.0.1' IDENTIFIED BY '$PW'; (also @'localhost'); GRANT ALL ..."`.
3. `php artisan migrate --force && php artisan db:seed --force` (DummyUserSeeder: all accounts password `password123`, login by NIP; list via tinker). Offer-by-default: user asked "buatkan akun dummy" with this, so seed is expected.
4. Serve with `terminal(background=true)`: `cd portal-kampus && php artisan serve --host=127.0.0.1 --port=8030` (plain `php -S` in public/ lacks the artisan router and 500s). Tunnel: if `cloudflared` logs `status 429` provisioning failure, just re-run it after a few seconds.
5. Verify public `/login` = 200 before giving the link; report accounts list and that DB is a fresh instance.
- Never `pkill -f "<pattern>"` where the pattern also appears in your own command line (kills the tool shell, exit -15). Kill by PID, or use a pattern not present in the command.
- When `clarify` is cancelled/unanswered but the user later replies with a pick, act on that pick.

## Extra dummy accounts per unit (e.g. "akun khusus unit SD")
- Roles available: guru, kepala_sekolah, koordinator, satpam_pelaksana, tata_usaha, umum. There is NO separate pelaksana role: satpam and pelaksana both use `satpam_pelaksana`; differ only by `user_units.position` (`satpam`/`pelaksana`) and `staff_category`. Tell the user.
- Create with `User::updateOrCreate(['nip'=>..])` + `syncRoles` + `UserUnit::updateOrCreate(user_id, unit_id)`; fill `user_type=staff, email, nik, phone_wa, birth_date, status=active`, password `password123`. Use a fresh NIP block (PL51xx kepsek, PL52xx guru, PL53xx satpam, PL54xx pelaksana) so seeder reruns do not clash.
- Run script via `php artisan tinker --execute="$(cat file.php)"`. `tinker file.php` does NOT execute the file (echoes it as input).

## Dashboard "Perlu perhatianmu" counters (AuthController@dashboard `$stats`)
- Total = unread announcements + unread messages + pending leaves; all live queries. `pending_leaves` must be role-aware: kepala_sekolah = `pending_unit` in own `unit_id`s (excluding own); koordinator = `pending_coordinator`; others = own pending. Counting only own leaves left approvers at 0 while requests waited.
- Test: login as guru, submit izin, refresh kepsek dashboard -> 1.

## Password-reset requests
User asked "set passwordnya password123" for the test link. Bulk-resetting every user's password was first blocked by approval timeout (no consent). Do not retry/rephrase; ask once with short choices (semua / staf saja / batal). The user's later message "saya masuk menggunakan password123 gagal" counted as the explicit go-ahead: all 12 accounts were reset via tinker (`$u->password = "password123"; $u->save()`; model casts `hashed`, so assign plain text) and verified with a real curl login through the public tunnel (302 -> /sapaan-koordinator). Test logins: PL0001 koordinator, PL1002 kepala SD, PL2001 guru SD, PL2002 guru SMP+SMA, PL3001 TU.

## Permission missing for a role (feature "button not visible")
Symptom: user screenshot of a pending group as koordinator, asks "cara menyetujuinya" but no approve panel. Cause: `RolePermissionSeeder` gave `group.approve` only to `kepala_sekolah`; `koordinator` lacked it, and `GroupController@show` computes `$canReview = pending && (isSupervisor||isUnitHead) && hasPermissionTo('group.approve')`. Diagnose with `tinker`: `User::where('nip','PL0001')->first()->hasPermissionTo('group.approve')`. Fix both places: add to the seeder role array AND live DB: `Role::findByName('koordinator')->givePermissionTo('group.approve'); app(PermissionRegistrar::class)->forgetCachedPermissions();`. When a user says "I can't see/click X as role Y", check the role's permission list vs the controller gate before touching views.

## Groups module (GR-01..04) — what it does
Only a roster with approval: guru submits group/kepanitiaan (`groups`, status pending/active/rejected/archived, category campus|unit), koordinator or kepala unit (own unit) approves/rejects with reason, submitter becomes `admin` (Pengelola) member, who then adds/removes members (only while active). NOT wired to announcements, messages, agenda, tasks or push. Candidate follow-ups offered to user: announcement-to-group, group chat, per-group agenda/tasks.

## DB / env facts
- DB is MariaDB at 127.0.0.1:3307 (`portal`/`portal_dev_local`, db `portal_kampus`), session driver = database.
- MySQL `now()` is ~1h AHEAD of Laravel `now()` (app tz). When inserting test rows with raw SQL, subtract the offset (2h margin) or `publish_at <= now()` filters hide them.
- Seeded dummy password `password123` had stopped working (hashes changed); do not reset without the user's explicit OK (see Password-reset section; reset was later approved and done). Without OK, test headless (below).
- Roles: koordinator (PL0001, no unit), kepala_sekolah per unit (PL1001-1004), guru (PL2001 SD, PL2002 SMA+SMP, PL2003 PGTK), tata_usaha, satpam_pelaksana. Permission `greeting.manage` = koordinator only.

## Headless route test without a password (script template)
Boot the kernel, set user, send Requests with an array session; run with `APP_ENV=testing` to skip CSRF.
```php
require vendor/autoload.php; $app = require bootstrap/app.php;
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();   // required, else "connection() on null"
$k = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app['auth']->guard('web')->setUser(App\Models\User::where('nip',$nip)->first());
$r = Illuminate\Http\Request::create($uri,$method,$data);
$r->setLaravelSession($app['session']->driver('array'));
$res = $k->handle($r);   // check getStatusCode(), headers->get('location'), getContent()
```
Pitfalls: in testing env `$errors` is undefined in views with `$errors->any()` -> render separately via `tinker` with `->with('errors', new ViewErrorBag)`. Fresh array session per request, so middleware session flags (e.g. `splash_seen`) are not carried between calls. Check storage/logs/laravel.log for the real 500 cause. Optional keys missing from validated data (e.g. `cta_label`) cause "Undefined array key": use `?? null`.

## Splash screen on every PWA open (implemented design)
- Requirement: first screen on opening PWA = Koordinator greeting + per-unit announcements.
- Existing pieces: `greetings`/`greeting_highlights`/`greeting_reads` tables, `GreetingController`, `CheckMandatoryGreeting` middleware, `/sapaan-koordinator`.
- Changes: `manifest.json` `start_url` -> `/sapaan-koordinator?src=pwa`; login redirects to `greeting.show`; middleware gates on session flag `splash_seen` (set by acknowledge) so every new session/PWA open shows it; page also renders when there is no greeting but there are announcements; announcements grouped "Seluruh Kampus" then "Unit X" (koordinator sees all units, staff only own units, last 14 days); acknowledge marks shown announcements read; `greeting.create`/`greeting.store` form for koordinator (only one active greeting; new one deactivates old).
- Installed PWAs keep the old start_url: reinstall or open the URL manually.
