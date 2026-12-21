---
name: portal-kampus-vps-deploy-sync
description: Use when syncing portal deploy zip, git push, or FCM check.
---

# Portal kampus: VPS git, deploy-zip sync, FCM check

UX screenshot tour of live site (login via vault, greeting gate, page list): `references/ux-screenshot-tour.md`.

Repo `/home/ubuntu/portal-kampus` is owned by user `www`; agent runs as `ubuntu`.

## Git on VPS
- Plain `git` fails (dubious ownership / index.lock denied). Run write ops as `sudo -n -u www git -c core.fileMode=false ...`. Read-only: `git -c safe.directory=$PWD ...`.
- Commit identity: `-c user.name=Hermes -c user.email=hermes@localhost`.
- `origin` is HTTPS with no credentials, so push fails. Push as ubuntu over SSH: `git -c safe.directory=$PWD push git@github.com:sancall2707-create/portal-kampus-.git <branch>` (key in ~/.ssh).
- Commit flow for small edits: edit as ubuntu (files are writable), `php -l` changed PHP, then `sudo -n -u www git -c user.name=Hermes -c user.email=hermes@localhost add <only changed files> && commit`, then push as ubuntu to the SSH URL. `git status` also lists unrelated mode-only/.gitignore noise: add explicit paths, never `-A`. Without the `-c user.*` identity www commit fails 'empty ident name'; `sudo -u www git push` fails 'Host key verification failed' (www has no SSH key).
- Role-visibility features (who sees what widget): dashboard data is built in `AuthController` (beranda, e.g. `$campusAbsent`) and the Izin page in `LeaveController@index`; scope non-koordinator/kepsek users by `$user->units` ids. Check both when changing visibility rules.
- After deploy sync, `git status` shows many mode-only changes (zip from Windows). Ignore; use `core.fileMode=false`. CRLF warnings are harmless.
- A tool call can be interrupted after side effects: re-check `git log` and `ls-remote` before retrying commit/push.

## Syncing a deploy zip from the PC assistant
1. Extract to scratch dir (zip has no `.env`, no `vendor`).
2. Backup first: DB via `mariadb-dump -h127.0.0.1 -P3307 -uportal` (password from `.env`, pass via `MYSQL_PWD`; DB is MariaDB), plus `tar czf` of the project (exclude vendor, node_modules) into `/home/ubuntu/backups/`.
3. Diff zip vs repo (`diff -rq`, exclude .git vendor .env storage) to see what really changed.
4. Copy with `sudo -n rsync -a --chown=www:www --exclude=.env --exclude=.git --exclude=vendor <zip>/ ./` (scratch dir unreadable by www, so rsync as root, not `-u www`).
5. `composer install` only if `composer.json`/`composer.lock` differ (check `git diff` on them); otherwise skip.
6. As www: `php artisan migrate --force`, `optimize:clear`, `config:cache`, `route:cache`. Check `systemctl is-active portal-kampus` and `curl localhost:8030` (302 = ok).
7. Commit and push (see above).

## Android FCM push
- Service account JSON arrives from user as a document: install to `storage/app/fcm.json` (`install -o www -g www -m 600`), set `FCM_CREDENTIALS=<abs path>` in `.env`, `config:cache`, delete the cached copy. `storage/app/.gitignore` is `*`, so it is not committed.
- Never echo key contents back in chat.
- Verify: tinker `(new App\Services\FcmService)->isConfigured()`.
- Token registration: a `fcm_tokens` row appears only when the APK WebView hits `POST /push/fcm` after login. Check `fcm_tokens` count and `sessions` (user_id not null, Android UA). No phone sessions at all = APK `server.url` still points to the PC, not `https://siappl.web.id`.
- Test send: tinker `app(FcmService::class)->sendToToken($token, [...])`; `FcmService` deletes tokens on NOT_FOUND/UNREGISTERED/INVALID_ARGUMENT.
- Capacitor WebView has no `Notification`/`PushManager`: web-push UI code throws `Notification is not defined` and shows 'Tidak Didukung'. In `resources/views/layouts/app.blade.php`, branch first on `window.Capacitor.isNativePlatform()` and use `Capacitor.Plugins.PushNotifications` (`checkPermissions`/`requestPermissions`/`register`) in `checkNotificationStatus`, `handleSubscribePush`, `handleSendTestPush`; guard every `Notification.*` and `serviceWorker` use with the non-native branch. Run the status check on `load` too (SW may be absent). Edit via scratch copy + `sudo install -o www -g www`, then `artisan view:clear`.
- If native UI still says unsupported: plugin missing in APK (`npm i @capacitor/push-notifications`, `npx cap sync android`, rebuild on PC) or plugin not exposed to remote `server.url` pages.
- Server FCM success (`sendToToken` true) does not mean the phone shows it: Android suppresses system notifications while the app is foreground. Add a `pushNotificationReceived` listener that renders an in-app banner; test background delivery by fully closing the APK.
- Panic push test without touching alarm data: tinker loop `User::role(['koordinator','kepala_sekolah','tata_usaha'])` calling `WebPushService::sendToUser($u, payload)` with the same payload as `OperationalController::triggerPanic` (title 'DARURAT: PANIC BUTTON', `urgent`=>true). Returns per-user device count; users with 0 have no registered device. Real trigger skips the presser (`id != $user->id`), so testing from own account gets nothing.
- Editing www-owned CRLF files: read via `sudo cat`, normalize, write scratch, `sudo install -o www -g www`, restore CRLF. `sudo tee` into /etc needs user approval and may time out; do not retry rephrased, ask user to approve then rerun same command.
- Panic alarm (siren overlay, repeat push, ack by kepsek+koordinator): `references/panic-alarm.md`.
- Push routing: `WebPushService::sendToUser/sendToAll` also fan out to FCM. Code calling `sendToSubscription` directly (GroupController group messages, PushNotificationController test) bypasses FCM; route through `sendToUser`.
