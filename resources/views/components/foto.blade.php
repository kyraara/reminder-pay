@props(['meal', 'besar' => false])
{{-- Satu foto makan. Ketuk untuk melihat penuh. --}}
@php
    $coach = auth()->user()->isCoach();
    $data = ['id' => $meal->id, 'judul' => $meal->judul(), 'ket' => $meal->keterangan().', porsi '.mb_strtolower(\App\Http\Controllers\CatatController::PORSI[$meal->portion]),
        'besar' => route('foto.lihat', [$meal, 'besar']), 'hati' => (bool) $meal->hearted_at, 'dari' => auth()->user()->namaPasangan()]
        + ($coach ? ['suka' => route('foto.hati', $meal)] : ['atur' => route('foto.bagikan', $meal), 'bagi' => $meal->shared ?? auth()->user()->profile->share_meals]);
@endphp
<article @class(['potret', 'besar' => $besar, 'baru' => session('baru') === $meal->id]) data-foto="{{ json_encode($data) }}">
    <button class="buka" type="button" aria-label="Lihat foto {{ $meal->judul() }}"><img src="{{ route('foto.lihat', [$meal, 'kecil']) }}" alt="" loading="{{ $besar ? 'eager' : 'lazy' }}"></button>
    <div @class(['ket', 'kaca foto' => $besar])>
        <div><p class="tebal">{{ $meal->judul() }}</p><p class="kecil">{{ $meal->keterangan() }}</p></div>
        @if ($coach)<button class="hati" type="button" data-hati aria-pressed="{{ $meal->hearted_at ? 'true' : 'false' }}" aria-label="Kasih hati untuk {{ $meal->judul() }}"><x-ikon nama="hati" ukuran="26"/></button>
        @else<span class="hati" data-ada-hati @if (! $meal->hearted_at) hidden @endif><x-ikon nama="hati" ukuran="24"/><span class="sr">{{ auth()->user()->namaPasangan() }} kasih hati</span></span>
            <span data-pribadi @if ($data['bagi']) hidden @endif><x-ikon nama="gembok" ukuran="20"/><span class="sr">Hanya kamu yang bisa lihat</span></span>@endif
    </div>
</article>
