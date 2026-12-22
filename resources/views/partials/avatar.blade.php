{{-- Avatar: foto profil bila ada, jika tidak inisial. Param: $u (User), $size (kelas Tailwind) --}}
@php $size = $size ?? 'h-10 w-10 text-sm'; @endphp
@if($u->photo_path)
    <img src="{{ route('profile.photo', $u->id) }}?v={{ $u->updated_at?->timestamp }}" alt="" loading="lazy"
         class="{{ $size }} shrink-0 rounded-full object-cover">
@else
    <span class="bg-brand grid {{ $size }} shrink-0 place-items-center rounded-full font-bold uppercase">{{ mb_substr($u->name, 0, 2) }}</span>
@endif
