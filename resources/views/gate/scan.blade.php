@extends('layouts.app')

@section('title', 'Scan E-Tiket — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5 max-w-2xl mx-auto">

    <div class="space-y-1.5">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
            <i class="bi bi-shield-check"></i> Gerbang
        </span>
        <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Scan E-Tiket</h2>
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Arahkan kamera ke QR e-tiket peminjaman fasilitas, atau ketik kode booking.</p>
    </div>

    <!-- Kamera -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 dark:border-white/10">
        <div class="relative aspect-square w-full sm:aspect-video">
            <video id="scanVideo" class="h-full w-full object-cover" playsinline muted></video>
            <div id="scanIdle" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-center text-slate-300 p-6">
                <i class="bi bi-qr-code-scan text-5xl text-blue-400"></i>
                <p class="text-xs">Kamera belum aktif</p>
            </div>
            <div id="scanFrame" class="pointer-events-none absolute inset-8 hidden rounded-2xl border-2 border-white/80"></div>
        </div>
        <button id="scanToggle" type="button" class="flex h-12 w-full items-center justify-center gap-2 bg-brand text-sm font-bold">
            <i class="bi bi-camera-video"></i> <span>Nyalakan Kamera</span>
        </button>
    </div>
    <p id="scanCamErr" class="hidden rounded-xl bg-amber-50 p-3 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-300"></p>

    <!-- Input manual -->
    <form id="manualForm" class="flex gap-2">
        <input id="manualCode" type="text" autocomplete="off" autocapitalize="characters" placeholder="Kode booking / token"
               class="h-12 min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-4 text-sm dark:border-white/10 dark:bg-slate-800 dark:text-white">
        <button class="h-12 rounded-xl bg-emerald-600 px-5 text-sm font-bold text-white active:scale-[.98]">Cek</button>
    </form>

    <!-- Hasil -->
    <section id="scanResult" class="hidden space-y-3 rounded-2xl border-2 p-4"></section>

    <!-- Riwayat -->
    <section class="space-y-2">
        <h3 class="text-sm font-bold text-slate-800 dark:text-white">Pindaian terakhir Anda</h3>
        <ul id="recentList" class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white text-xs dark:divide-white/5 dark:border-white/10 dark:bg-slate-800">
            @php $resLabel = ['valid' => ['Sah', 'text-emerald-600'], 'tidak_ditemukan' => ['Tidak dikenal', 'text-rose-600'], 'ditolak_status' => ['Tidak berlaku', 'text-rose-600'], 'belum_waktunya' => ['Belum waktunya', 'text-amber-600'], 'kedaluwarsa' => ['Kedaluwarsa', 'text-rose-600']]; @endphp
            @forelse($recent as $r)
                @php $l = $resLabel[$r->result] ?? [$r->result, 'text-slate-500']; @endphp
                <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                    <span class="min-w-0"><strong class="block truncate text-slate-800 dark:text-white">{{ $r->code }}</strong><span class="text-slate-500">{{ $r->facility }}</span></span>
                    <span class="shrink-0 text-right"><strong class="block {{ $l[1] }}">{{ $l[0] }}</strong><span class="text-slate-500">{{ $r->at->format('d/m H:i') }}</span></span>
                </li>
            @empty
                <li class="px-4 py-3 text-slate-500">Belum ada pindaian.</li>
            @endforelse
        </ul>
    </section>
</div>

<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('js/jsQR.js') }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    const video = document.getElementById('scanVideo');
    const idle = document.getElementById('scanIdle');
    const frame = document.getElementById('scanFrame');
    const toggle = document.getElementById('scanToggle');
    const camErr = document.getElementById('scanCamErr');
    const resultBox = document.getElementById('scanResult');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    let stream = null, running = false, busy = false, lastCode = '', lastAt = 0;
    const detector = ('BarcodeDetector' in window) ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    function show(d) {
        const tone = d.ok
            ? (d.state === 'repeat' ? 'border-amber-400 bg-amber-50 text-amber-900 dark:bg-amber-500/10 dark:text-amber-200'
                                    : 'border-emerald-500 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200')
            : 'border-rose-500 bg-rose-50 text-rose-900 dark:bg-rose-500/10 dark:text-rose-200';
        const icon = d.ok ? (d.state === 'repeat' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill') : 'bi-x-octagon-fill';
        let html = `<div class="flex items-center gap-3"><i class="bi ${icon} text-3xl"></i><div><h4 class="text-lg font-extrabold leading-tight">${esc(d.title)}</h4><p class="text-xs">${esc(d.message)}</p></div></div>`;
        if (d.repeat) html += `<p class="rounded-lg bg-amber-200/60 px-3 py-2 text-xs font-semibold">${esc(d.repeat)}</p>`;
        if (d.info) {
            const i = d.info;
            html += `<dl class="grid grid-cols-3 gap-x-3 gap-y-1.5 border-t border-current/20 pt-3 text-xs">
                <dt class="opacity-70">Kode</dt><dd class="col-span-2 font-bold">${esc(i.booking_code)}</dd>
                <dt class="opacity-70">Fasilitas</dt><dd class="col-span-2 font-bold">${esc(i.facility)}</dd>
                <dt class="opacity-70">Pemohon</dt><dd class="col-span-2">${esc(i.requester)}</dd>
                <dt class="opacity-70">Tanggal</dt><dd class="col-span-2">${esc(i.date)}</dd>
                <dt class="opacity-70">Jam</dt><dd class="col-span-2">${esc(i.time)}</dd>
                <dt class="opacity-70">Peserta</dt><dd class="col-span-2">${esc(i.participants ?? '-')}</dd>
                <dt class="opacity-70">Tujuan</dt><dd class="col-span-2">${esc(i.purpose)}</dd></dl>`;
        }
        resultBox.className = 'space-y-3 rounded-2xl border-2 p-4 ' + tone;
        resultBox.innerHTML = html;
        resultBox.classList.remove('hidden');
        resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        if (navigator.vibrate) navigator.vibrate(d.ok ? 120 : [120, 80, 120]);
    }

    async function submit(code) {
        if (busy) return;
        busy = true;
        try {
            const res = await fetch('{{ route('gate.check') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ code })
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            show(await res.json());
        } catch (e) {
            show({ ok: false, title: 'Gagal memeriksa', message: 'Koneksi atau sesi bermasalah. Coba lagi. (' + e.message + ')' });
        } finally {
            setTimeout(() => { busy = false; }, 1500);
        }
    }

    async function loop() {
        if (!running) return;
        try {
            if (video.readyState >= 2 && !busy) {
                let value = null;
                if (detector) {
                    const codes = await detector.detect(video);
                    if (codes.length) value = codes[0].rawValue;
                } else if (window.jsQR) {
                    canvas.width = video.videoWidth; canvas.height = video.videoHeight;
                    ctx.drawImage(video, 0, 0);
                    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const q = jsQR(img.data, img.width, img.height);
                    if (q) value = q.data;
                }
                if (value && (value !== lastCode || Date.now() - lastAt > 5000)) {
                    lastCode = value; lastAt = Date.now();
                    submit(value);
                }
            }
        } catch (e) { /* abaikan frame gagal */ }
        setTimeout(loop, 250);
    }

    async function start() {
        camErr.classList.add('hidden');
        if (!navigator.mediaDevices?.getUserMedia) {
            camErr.textContent = 'Kamera tidak tersedia di browser/koneksi ini (butuh HTTPS). Pakai input kode manual.';
            camErr.classList.remove('hidden');
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            await video.play();
            running = true;
            idle.classList.add('hidden'); frame.classList.remove('hidden');
            toggle.querySelector('span').textContent = 'Matikan Kamera';
            loop();
        } catch (e) {
            camErr.textContent = 'Kamera ditolak/tidak bisa dibuka. Izinkan akses kamera di browser, atau pakai input kode manual.';
            camErr.classList.remove('hidden');
        }
    }

    function stop() {
        running = false;
        stream?.getTracks().forEach(t => t.stop());
        stream = null; video.srcObject = null;
        idle.classList.remove('hidden'); frame.classList.add('hidden');
        toggle.querySelector('span').textContent = 'Nyalakan Kamera';
    }

    toggle.addEventListener('click', () => running ? stop() : start());
    document.getElementById('manualForm').addEventListener('submit', e => {
        e.preventDefault();
        const v = document.getElementById('manualCode').value.trim();
        if (v) { busy = false; submit(v); }
    });
    window.addEventListener('pagehide', stop);
})();
</script>
@endsection
