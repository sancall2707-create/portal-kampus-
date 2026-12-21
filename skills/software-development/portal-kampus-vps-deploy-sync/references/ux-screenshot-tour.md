# Portal UX screenshot tour (all pages, mobile)

User asks "screenshot semua UX/fitur". Result: ZIP of per-page PNGs + contact sheet.

## Login
- Site `https://siappl.web.id/login` needs auth. `browser_vault action=list`; user adds login via `hermes vault add` (Telegram session cannot prompt; never ask password in chat).
- Vault `fill` refuses with "Could not determine the current page origin" unless the browser is on the login page. `goto_url(.../login)`, `wait_for_load()`, then `fill`, then click `button[type=submit]`.
- Do not retry `save_login` in headless session; it always fails.

## Greeting gate
- After login, every route redirects to `/sapaan-koordinator` until button "Masuk Beranda" is clicked once per session. Click it (JS find by innerText), then navigate. Otherwise all shots are identical greeting page. Verify `js("location.pathname")` per shot.

## Page list
- Get routes: `sudo -n -u www php artisan route:list --method=GET --json`, drop URIs with `{`, api, storage, `_`.
- Main: dashboard, announcements, agendas, leaves, messages, groups, letters, facilities, operational, kelola-fasilitas, profil, sapaan-koordinator, admin, admin/users, admin/delegations, admin/audit, admin/master.
- `gerbang/scan`, `akun-unit` = Forbidden for Koordinator role (needs satpam / unit account). Drop forbidden shots (check `document.title`).

## Capture
- `cdp('Emulation.setDeviceMetricsOverride', width=390, height=844, deviceScaleFactor=2, mobile=True)`, sleep ~1.5s per page, copy `capture_screenshot()` path to scratch dir with numbered names.
- Contact sheet with PIL (4x2 grid, 8 per sheet); ZIP the rest. Send via `MEDIA:/abs/path`.
- Not covered by default: detail pages, `/create` forms, dark mode. Offer.
