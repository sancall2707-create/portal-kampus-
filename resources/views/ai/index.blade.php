@extends('layouts.app')

@section('title', 'Asisten AI — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-4 max-w-3xl">
    <div class="space-y-1.5">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
            <i class="bi bi-stars text-[10px]"></i> Khusus pimpinan · baca-saja
        </span>
        <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Asisten AI</h2>
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
            Tanya data kehadiran, izin, agenda, pengumuman, atau minta ringkasan dan draf. Alasan izin, pesan privat, dan dokumen tidak diakses. Sisa hari ini: <b id="aiRemaining">{{ $remaining }}</b>/{{ $limit }}.
        </p>
    </div>

    @unless($configured)
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">Asisten belum dikonfigurasi di server (kunci API belum diisi).</div>
    @endunless

    <div id="aiLog" class="space-y-3 min-h-[40vh]"></div>

    <div class="flex flex-wrap gap-2" id="aiChips">
        @foreach(['Siapa yang tidak hadir hari ini?', 'Ada izin yang masih menunggu persetujuan?', 'Agenda kampus 7 hari ke depan', 'Ringkas pengumuman terbaru'] as $c)
            <button type="button" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200" onclick="aiAsk(this.textContent)">{{ $c }}</button>
        @endforeach
    </div>

    <form id="aiForm" class="flex gap-2" onsubmit="aiAsk(); return false;">
        <input id="aiInput" maxlength="1000" autocomplete="off" placeholder="Tulis pertanyaan…" {{ $configured ? '' : 'disabled' }}
               class="h-12 flex-1 rounded-xl border border-slate-300 bg-white px-4 text-sm dark:border-slate-600 dark:bg-slate-800 dark:text-white">
        <button id="aiSend" {{ $configured ? '' : 'disabled' }} class="h-12 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand active:scale-[.98]"><i class="bi bi-send-fill"></i></button>
    </form>
    <p class="text-[11px] text-slate-500 dark:text-slate-400">Jawaban AI dapat keliru. Periksa kembali sebelum dipakai mengambil keputusan.</p>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
const aiHist = [];
function aiBubble(text, mine) {
    const d = document.createElement('div');
    d.className = 'rounded-2xl px-4 py-3 text-sm whitespace-pre-wrap break-words ' + (mine
        ? 'ml-8 bg-blue-600 text-white' : 'mr-8 border border-slate-200 bg-white text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100');
    d.textContent = text;
    document.getElementById('aiLog').appendChild(d);
    d.scrollIntoView({behavior: 'smooth', block: 'end'});
    return d;
}
async function aiAsk(q) {
    const input = document.getElementById('aiInput');
    q = (q || input.value).trim();
    if (!q) return;
    input.value = '';
    document.getElementById('aiChips').classList.add('hidden');
    aiBubble(q, true);
    const wait = aiBubble('Berpikir…', false);
    document.getElementById('aiSend').disabled = true;
    try {
        const r = await fetch(@json(route('ai.chat')), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || @json(csrf_token())},
            body: JSON.stringify({question: q, history: aiHist.slice(-6)}),
        });
        const j = await r.json().catch(() => ({}));
        if (!r.ok) { wait.textContent = j.error || j.message || 'Gagal.'; }
        else {
            wait.textContent = j.answer;
            aiHist.push({role: 'user', content: q}, {role: 'assistant', content: j.answer});
            document.getElementById('aiRemaining').textContent = j.remaining;
        }
    } catch (e) { wait.textContent = 'Koneksi gagal.'; }
    document.getElementById('aiSend').disabled = false;
}
</script>
@endsection
