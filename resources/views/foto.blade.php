<x-layout judul="Foto makan" :sub="$member->is(auth()->user()) ? null : 'Yang dibagikan '.$member->name">
    @forelse ($foto->groupBy('date') as $tanggal => $sehari)
        @php $t = \Carbon\CarbonImmutable::parse($tanggal); @endphp
        <section>
            <h2>{{ $t->isToday() ? 'Hari ini' : ($t->isYesterday() ? 'Kemarin' : $t->translatedFormat('l, j F')) }}</h2>
            <div class="galeri">@foreach ($sehari as $m)<x-foto :meal="$m"/>@endforeach</div>
        </section>
    @empty
        <section>
            <h2>Belum ada foto</h2>
            @if ($member->is(auth()->user()))<p class="redup">Foto makanan berikutnya, nanti kumpul di sini.</p><div><a class="tombol" href="{{ route('catat') }}" data-catat="{{ \App\Http\Controllers\CatatController::slotSekarang() }}">Foto makanan</a></div>
            @else<p class="redup">Foto yang dibagikan {{ $member->name }} nanti kumpul di sini.</p>@endif
        </section>
    @endforelse
    @if ($foto->hasPages())
        <nav class="baris" aria-label="Halaman foto">
            @if ($foto->previousPageUrl())<a class="tombol kedua tumbuh" href="{{ $foto->previousPageUrl() }}">Lebih baru</a>@endif
            @if ($foto->nextPageUrl())<a class="tombol kedua tumbuh" href="{{ $foto->nextPageUrl() }}">Lebih lama</a>@endif
        </nav>
    @endif
</x-layout>
