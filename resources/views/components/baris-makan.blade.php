@props(['meal'])
<li @class(['berfoto' => $meal->photo])>
    @if ($meal->photo)<img src="{{ route('foto.lihat', [$meal, 'kecil']) }}" alt="" width="56" height="56" loading="lazy">@endif
    <div><p class="tebal">{{ $meal->judul() }}</p><p class="redup kecil">{{ $meal->photo ? $meal->keterangan() : $meal->waktuMakan() }}, porsi {{ mb_strtolower(\App\Http\Controllers\CatatController::PORSI[$meal->portion]) }}</p></div>
    {{ $slot }}
</li>
