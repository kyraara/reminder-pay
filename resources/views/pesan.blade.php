<x-layout judul="Pesan" :tajuk="$partner->name" jenis="penuh">
    @if ($messages->isEmpty())<p class="balon">Belum ada pesan. Sapa {{ $partner->name }} duluan.</p>@endif
    <ul class="obrolan bawah" data-tetap="obrolan">
        @php $tanggal = null; @endphp
        @foreach ($messages as $m)
            @if ($tanggal !== $m->created_at->toDateString())
                @php $tanggal = $m->created_at->toDateString(); @endphp
                <li class="tanggal"><span>{{ $m->created_at->isToday() ? 'Hari ini' : $m->created_at->translatedFormat('l, j F') }}</span></li>
            @endif
            <li data-tetap="{{ $m->id }}" @class(['balon', 'aku' => $aku = $m->from_id === auth()->id()])>@if ($m->audio)<x-suara :pesan="$m"/>@else{{ $m->body }}@endif<small>{{ $m->is_reminder ? 'Pengingat ' : '' }}{{ $m->created_at->format('H.i') }}@if ($aku && $m->audio)
                <form method="post" action="{{ route('pesan.hapus', $m) }}" data-konfirmasi="Hapus pesan suara ini?">@csrf @method('delete')<button>Hapus</button></form>@endif</small></li>
        @endforeach
    </ul>
    @foreach ($errors->all() as $salah)<p class="balon salah">{{ $salah }}</p>@endforeach
    <form class="kaca tulis" data-tetap="tulis" method="post" action="{{ route('pesan') }}" id="tulis" data-rekam="{{ \App\Support\Suara::MAKSIMAL_DETIK }}">
        @csrf
        <label class="sr" for="body">Tulis pesan</label>
        <textarea id="body" name="body" maxlength="500" required placeholder="Tulis pesan" rows="1"></textarea>
        <button class="kirim mik" type="button" data-mik aria-label="Rekam pesan suara" hidden><x-ikon nama="mikrofon"/></button>
        <button class="kirim" aria-label="Kirim"><x-ikon nama="kirim"/></button>
        <div class="rekaman" hidden>
            <button class="kirim bening" type="button" data-batal-rekam aria-label="Buang rekaman"><x-ikon nama="hapus"/></button>
            <p role="status"><i></i><span data-lama>0.00</span></p>
            <button class="kirim" type="button" data-kirim-rekam aria-label="Kirim rekaman"><x-ikon nama="kirim"/></button>
        </div>
    </form>
</x-layout>
