# Applying a design-tutorial video to the portal

Case: user sends a video (TikTok-style explainer on web design principles, fictional coffee-shop demo) and says "pelajari lalu terapkan di web portal". The video is NOT a UI to copy; it teaches principles. Extract principles, map to code, keep the blue palette (ignore the video's neon cyan/dark teal).

## Workflow
1. `ffprobe` for size/duration; `ffmpeg -vf "fps=1/4,scale=288:-1,tile=4x5" -frames:v 1 sheet.jpg` then vision_analyze. Do a second pass (`fps=1/6,scale=360:-1,tile=3x4`) asking for on-screen text verbatim. Tips are often only visual (before/after panels); narration needs a transcript: use the `local-audio-transcription` skill (faster-whisper at /home/ubuntu/whisper-env; if missing, install it, don't invent). Run it up front; the narration (konsistensi: warna/bentuk tombol/tata letak; tipografi: jenis huruf/ukuran/jarak; whitespace; UX: navigasi jelas, interaksi intuitif, tampilan responsif) confirmed the visual reading and surfaced two gaps not shown on screen: search/navigation and responsive testing across screen sizes. Offer those as follow-ups; user preferred to test himself first and report gaps.
2. Map principles to mechanical, grep-able changes (not a hand rewrite of 30 views):
   - Konsistensi: one `.btn-primary` (brand gradient) replacing mixed emerald/purple/amber/blue/ink buttons via regex over `class="..."` on `<button|a>` with `text-white`; leave rose (danger) alone. 12 hits in this repo.
   - Tipografi: h1/h2/h3 letter-spacing + line-height, `main p` line-height 1.6, `.text-hint`.
   - Whitespace: section/card spacing rule in `partials/design-head.blade.php`.
   - UX feedback: replace inline `@if(session('success'|'error'))<div>..</div>@endif` alerts (19 across 16 views) with ONE global toast stack in `layouts/app.blade.php` (reads session, auto-dismiss 4.2s, tap to close); submit-button loading spinner via a delegated `submit` listener + `pageshow` reset; visible `:focus-visible` + input focus ring.
3. Bulk removal regex for the inline alerts must handle optional preceding `<!-- -->` / `{{-- --}}` comment and both success/error; verify `grep -rn "session('" resources/views | grep -v layouts` returns 0.
4. Verify: `php artisan view:cache` (compiles all Blade) then `view:clear`; curl `/login` for 200 and grep for the new class. State visuals not browser-verified. Don't commit if working tree already has unrelated dirty files; ask.
5. Shared CSS lives in `resources/views/partials/design-head.blade.php` (CDN Tailwind + inline `<style>`), not `resources/css/app.css` (11 lines, unused).
