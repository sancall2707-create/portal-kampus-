# Login page redesign from a user reference screenshot + theme default

Session lessons (portal-kampus, `resources/views/auth/login.blade.php`).

## Reference screenshot
- User sends a screenshot of ANOTHER app's login ("buat seperti ini"). Copy the layout only: gradient bg (light blue -> white), single white card r~20px, logo, title, tagline, labelled inputs h~44px r~12px, eye icon, checkbox, one gradient CTA ("LOGIN"), small centered footer. Write own title/tagline text; the screenshot's brand text belongs to the other project.
- Remove clutter the old page had: header theme toggle, "Akun Testing" link, `Default: password123` hint, 4+ coloured test-account pills. Wrap test accounts in `<details>` gated by `@if (app()->environment('local','testing'))`.
- vision_analyze on a screenshot gives dp/hex estimates; treat as estimates.

## Theme: one rule across the whole app
- Symptom user reported: login white, Beranda dark after login. Cause: two different defaults. Login forced light; `partials/design-head.blade.php` defaulted to dark unless OS prefers light.
- Fix: single rule everywhere, default LIGHT, dark only when `localStorage.theme === 'dark'`. Put the inline script in `<head>` (before paint) to avoid flash. Update `meta[name=theme-color]` too.
- Auth page needs its own `html{background}` + `html.dark{background}` or a white band shows below a short gradient body; use `background: ... fixed`.
- Theme is per device/browser (localStorage); mention this limit to the user. Toggle lives inside the portal; login has none.
- Check ALL entry points that set a default: `grep -rn "prefers-color-scheme\|classList.add('dark')\|<html" resources/views`. Several layouts hardcode `class="dark"` on `<html>` and rely on the head script to correct it.

## Verification pitfalls
- Never verify with a port/tunnel you have not checked: port 8022 served PWA_Bruder-Muda (screenshot showed "BRUDER FIC"), not the portal. A vision answer describing text absent from your markup = wrong target. Cross-check with `curl .../login | grep -oE 'SIAP PL|...'`.
- The portal tunnel that actually mapped to the repo was port 8030 (cwd `/home/ubuntu/portal-kampus/public`); find via `ss -ltnp | grep :PORT` + `readlink /proc/PID/cwd`, and tunnel hostname via `curl localhost:<metrics>/quicktunnel`.
- Do not start extra servers just for screenshots if a verified one exists; if you do (e.g. 8023), kill it after.
- Theme test flow in browser tool: load /login, `localStorage.removeItem('theme')`, confirm `html.classList.contains('dark')===false`, log in (PL0001/password123), then the mandatory greeting page `/sapaan-koordinator` appears; clicking its button may not navigate in the tool, so `document.querySelector('form').submit()` to reach `/dashboard`. Assert dark flag + body bg on each page.
