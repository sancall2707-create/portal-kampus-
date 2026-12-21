---
name: mobile-first-redesign
description: Redesign an existing web app (Laravel/Blade etc.) mobile-first via HTML mockup, ahead of wrapping it as Android/iOS app.
---

# Mobile-first redesign of an existing web app

Use when user wants a new look for an existing portal/app, mobile is primary, and a native wrapper (Capacitor/PWA, push) is planned. Load `claude-design` alongside for taste/anti-slop rules.

## Steps
1. Locate source: user may only have a git URL. Clone it, read layout + dashboard views, nav items, routes. Reuse real module names/labels in mockup. Backend stays untouched; only the view/CSS layer changes.
2. Collect inspiration. If user sends a reference video, extract a contact sheet and vision-analyze it:
   `ffmpeg -i V -vf "fps=1,scale=576:-1,tile=3x2" -frames:v 1 grid.jpg`
   Reference is often a desktop UI inside a 9:16 recording. Do not copy desktop layout. Keep radii, palette posture, active-pill state, dark mode, blur-fade transitions. Convert: top tabs -> bottom nav (4-5 items + "Menu"), tables -> card lists, icon sidebar -> drop, hover -> tap.
3. Palette: user wants dominant blue gradient, NOT neon. Use low-saturation same-hue gradient (navy #16316E -> royal #1F4AA8 -> #3B72CF). No cyan/violet glow. Always ship light + dark.
4. Deliver ONE self-contained HTML (`~/<project>-design/mockup-mobile.html`): hash-routed screens, theme toggle in localStorage, CSS-only motion, `prefers-reduced-motion`, phone frame (max-width 430px) on desktop.
5. Serve (`python3 -m http.server`, background=true), check both themes via browser_navigate + browser_vision. Add `?v=N` to bust cache after edits. Use `browser_console` + `getBoundingClientRect` for numeric alignment checks; vision alone is vague.
6. Report path, screenshots, and ask: colour ok? nav style? proceed to port?

## Layout pitfalls
- Horizontal scroller with negative margin + padding: section header with its own horizontal margin misaligns the first card. Use `margin-inline:0` on headers.
- Scroll-snap `mandatory` fights left padding; use `proximity` + `scroll-padding-left`.
- Floating bottom nav covers last content: scroll container `padding-bottom` ~110px. Short test viewport (633px) makes cards look clipped; scroll before judging.
- Small text on translucent tiles over gradient: tile alpha >= .16, font >= 11px.
- Tap targets >= 44px.

## Palette corrections learned
- Notification/badge red must be SOLID and decisive: `#DC2626` light, `#E5383B` dark, white text. A pale pink-rose (`#F08AA8`) in dark mode read as "forced and not firm" to the user. Keep a soft red tint only for chip backgrounds.
- Keep the blue gradient low-saturation in dark mode too (`#14275A -> #1D3E8A -> #2B5CA8`).

## After mockup approval: port to the real repo
Full recipe in `references/blade-port-recipe.md` (token override strategy, view composer for badges, local MariaDB, route smoke test, public-link safety). Short form: work on a branch, override the Tailwind config in the head partial so legacy class names (`gold`, `ink`, `slate`, `portal-card`) get the new palette and all views change at once, rewrite layout + dashboard + login, then smoke-test every route with a logged-in curl session. For native app: Capacitor + FCM (Android) / APNs (iOS); replace browser-only `WebPushService` with device-token storage. iOS needs Mac or cloud build + Apple Developer ($99/yr); Play Store $25 once; production needs domain + HTTPS VPS.

## Token restyle is not enough
Overriding Tailwind tokens only recolours. User screenshots still read "berantakan" until each page's layout (header stack, one-row filters, card order, equal-width action grid) is redone. Recipe + fan-out workflow: `references/per-page-layout-cleanup.md`. Do 2 reference pages first, commit, then parallelize the rest (or, for ~10 files, apply directly with an asserted replace script). When user says "ikuti pola referensi" without naming it, the reference is the latest `style(ui): rapikan tata letak...` commit: `git log` + `git show`. Covers list, form, detail, table, auth, landing, admin-panel (tab nav, row-action partials, bottom-sheet modals + `openModal/closeModal` helper pitfall), and HR/facilities/operational (status-map in `@php`, md dual-render tables, sticky-column calendar, standalone print-letter view that must stay light/print-safe) patterns. While rewriting, check filter links' query keys against the controller (found a `tab=approved` bug). Final check: `npm run build` + `view:cache` + `view:clear`; state that visuals were not browser-verified.

## Follow-up feature work on portal-kampus
Public tunnel restart, DB/timezone quirks, headless route testing without a password, and the PWA-open splash (greeting + per-unit announcements) design: `references/portal-kampus-feature-work-and-testing.md`. Check existing mechanisms (middleware, tables, controllers) with grep before building a requested feature; the greeting screen already existed and only needed extending.

## Design-tutorial video -> apply to portal
When the video teaches principles (konsistensi, tipografi, whitespace, UX) rather than showing a UI, translate them into global CSS/layout changes (unified button class, toast feedback, loading states, focus rings), keeping the blue palette. Recipe: `references/applying-design-tutorial-video.md`.

## Login page from reference screenshot / theme default
User sends another app's login screenshot as the target look, and expects theme to be consistent login -> Beranda (default light, dark only if user chose it, same rule in every layout). Recipe + verification pitfalls: `references/login-page-redesign-and-theme-consistency.md`.

## Scope boundary and public links
Work only inside `/home/ubuntu/portal-kampus`. Other projects on this VPS (PWA_Bruder-Muda, siap-pl-deltamas, etc.) are the user's live projects: do not browse, read, tunnel or kill them. Before giving ANY public link, verify the serving port's cwd (`readlink /proc/<pid>/cwd`) is the portal repo; see `ui-mockup-online-preview` -> mandatory check. Port 8022 once turned out to serve Bruder Muda, and the tunnel exposed it publicly.

## Communication
User writes Indonesian, likes terse replies. Ask only the questions that block work; offer to proceed on defaults.
