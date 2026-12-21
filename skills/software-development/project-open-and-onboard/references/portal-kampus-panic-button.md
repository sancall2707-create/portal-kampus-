# portal-kampus panic button (OP-04) map

- Permissions: `panic.trigger` (satpam, seeder ~line 166), `panic.receive` (koordinator, kepsek, TU). Blade guard: `@can('panic.trigger')`.
- Route: `POST operational/panic` -> name `operational.panic` -> `OperationalController::triggerPanic` (~line 201). Log tab: `operational.index?tab=panic`.
- Tables: `panic_alerts` (triggered_by, unit_id, location_text, latitude/longitude nullable, note, triggered_at, status active|acknowledged|resolved, resolved_by/at, resolution_note), `panic_alert_recipients` (alert_id, user_id, notified_at, acknowledged_at).
- Recipients picked in controller: `User::role(['koordinator','kepala_sekolah','tata_usaha'])`.
- UI: button originally only in `resources/views/operational/index.blade.php`. Also placed at top of `resources/views/dashboard/index.blade.php` (full-width rose card, satpam only, `confirm()` before submit) so guards need not search for it.
- Push (DONE): `triggerPanic` calls `WebPushService::sendToUser` for each recipient except the presser, in try/catch (push failure must not break the alarm), payload `urgent=true` + url to `operational.index?tab=panic`. `public/sw.js` push handler reads `data.urgent` -> `requireInteraction`, long vibrate, fixed tag `siap-panic`; bump `CACHE_NAME` (now `siap-pl-v3`) when editing sw.js.
- Push gotcha: `.env` had NO `VAPID_*` keys, so push for the WHOLE portal never worked and `push_subscriptions` was empty. Fix: `php -r 'require "vendor/autoload.php"; print_r(Minishlink\WebPush\VAPID::createVapidKeys());'`, append `VAPID_PUBLIC_KEY/VAPID_PRIVATE_KEY/VAPID_SUBJECT` to `.env`, `php artisan config:clear`, verify `app(WebPushService::class)->isConfigured()` in tinker. New keys invalidate old subscriptions: each device must re-subscribe (layout notification modal: "Atur" / "Sinkronkan Ulang"). Routes: `push.key`, `push.subscribe`, `push.test`. iOS needs PWA on Home Screen; Android may be throttled by battery saver / DND (FCM via Capacitor is the reliable path). Without a subscribed phone push cannot be tested end-to-end; say so.
- Open gaps (disclose after changes): no acknowledge/resolve actions (columns exist), no GPS capture, no floating SOS on other pages, `unit_id` falls back to 2 when user has no unit.
- Satpam test accounts `PL4001`, `PL4002`. Demo password in `/home/ubuntu/.portal-demo-pass`; login page no longer prints a default password.

## Workflow lessons
- Vague request ("Untuk panic button"): do NOT ask first. One parallel batch: `search_files` for `panic|darurat` in `*.php` + `session_search` + read hits; report exists-vs-gaps in terse bullets, then offer options. If user says "bentar saya cek dulu", stop; no edits.
- Small placement request ("taruh di beranda"): implement directly (reuse route/form, `@can` guard, keep confirm), lint Blade with `php artisan view:clear && php artisan view:cache && php artisan view:clear`, offer browser test with the role's account.
