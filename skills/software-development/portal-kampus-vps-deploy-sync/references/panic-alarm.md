# Panic button alarm (escalating until confirmed)

User requirement: panic = fire-alarm style, repeats until BOTH a kepala_sekolah AND a koordinator confirm.

Parts (all in repo):
- DB: `panic_alert_recipients.acknowledged_at` per recipient; `panic_alerts.status` active -> acknowledged when both roles acked. No migration needed.
- Routes (`operational.*`): `GET /operational/panic/active` (unacked active alerts for current user, last 12h), `POST /operational/panic/{id}/ack`. `OperationalController::panicAck` closes alert only when an acked user has role kepala_sekolah AND one has koordinator.
- `triggerPanic` payload carries `urgent` + `alert_id`; `FcmService` maps `urgent` to Android channel `panic_alarm`, PRIORITY_MAX, data `urgent`/`alert_id`.
- Repeat push: `php artisan panic:repeat` (`app/Console/Commands/PanicRepeat.php`) re-sends to unacked recipients; scheduled `everyMinute()` in `routes/console.php` (Laravel 12 has no Console/Kernel). Needs a scheduler process: systemd `portal-kampus-scheduler.service` running `php artisan schedule:work` as www.
- UI: `layouts/app.blade.php` `@auth` block polls `/operational/panic/active` every 5s; shows full-screen flashing red overlay, WebAudio two-tone siren, `navigator.vibrate` loop, confirm button. Native: `PushNotifications.createChannel` for `panic_alarm`, re-poll on `pushNotificationReceived`.

Pitfalls:
- In Blade, write CSS `@keyframes` inside JS strings as `@@keyframes` or Blade parses it as a directive.
- Siren only sounds while the app is open (WebAudio, may need one tap to unlock). Sound/alarm outside the app needs native Android code (built on the PC).
- Only users with registered devices (`fcm_tokens`/`push_subscriptions`) get push; check before claiming delivery.
- Native alarm for closed app/silent mode: spec in repo `docs/android-panic-alarm.md` (PanicMessagingService, foreground PanicAlarmService on USAGE_ALARM stream, full-screen intent, PanicAlarmPlugin bridge); built on PC. `FcmService` sends panic data-only only when `.env FCM_PANIC_DATA_ONLY=true` (config `services.fcm.panic_data_only`). Enable ONLY after the new APK is on all recipient phones, else old APKs receive nothing. iOS cannot bypass silent (needs Apple Critical Alerts).
- Close leftover test alerts (`status='resolved'`) after testing, else every recipient's app sirens.
- `php artisan route:cache` after adding routes, then check `route:list --path=operational/panic`.
