@php use App\Models\ScheduleItem; use App\Support\Angka; $coach = auth()->user()->isCoach(); @endphp
<x-layout judul="{{ $coach ? 'Jadwal '.$member->name : 'Jadwal' }}">
    @unless ($ubah)
    <section>
        <h2>Setiap minggu</h2>
        <p class="redup">{{ $coach ? "Alarmnya cuma bisa diatur {$member->name}." : 'Alarm bunyi paling banyak tiga kali, jaraknya 10 menit. Berhenti begitu kamu tandai.' }}</p>
        @if ($items->isEmpty())<p class="redup">Belum ada jadwal. Tambahkan yang pertama di bawah.</p>
        @else<ul class="atur">@foreach ($items as $i)
            <li class="berikon"><x-ikon :nama="$i->kind" ukuran="34"/><div><p class="jam">{{ Angka::jam($i->time) }}</p><p>{{ $i->title }}</p><p class="redup kecil">{{ ScheduleItem::daysLabel($i->days) }}@if ($coach){{ $i->alarm ? ', alarm menyala' : '' }}@endif</p></div>
                @unless ($coach)<label class="saklar beralarm"><x-ikon nama="alarm" ukuran="22"/><span class="sr">Alarm {{ $i->title }}</span><input type="checkbox" role="switch" data-alarm="{{ route('jadwal.alarm', $i->id) }}" @checked($i->alarm) autocomplete="off"></label>@endunless
                <div class="aksi"><a class="tombol teks" href="{{ route('jadwal', ['ubah' => $i->id]) }}">Ubah</a>
                    <form method="post" action="{{ route('jadwal.ubah', $i->id) }}" data-konfirmasi="Hapus {{ $i->title }} dari jadwal?">@csrf @method('delete')<button class="tombol teks hapus">Hapus</button></form></div></li>
        @endforeach</ul>@endif
        @unless ($coach)<div class="baris"><button class="tombol kedua" type="button" data-coba-alarm><x-ikon nama="alarm"/>Coba bunyi alarm</button></div>
        <label class="saklar"><b>Ingatkan minum</b><small>Paling banyak empat kali sehari, dan cuma kalau minummu ketinggalan.</small><input type="checkbox" role="switch" data-pilihan="water_alarm" @checked($member->profile->water_alarm) autocomplete="off"></label>@endunless
    </section>
    @endunless
    <section>
        <h2>{{ $ubah ? 'Ubah jadwal' : 'Tambah jadwal' }}</h2>
        <form class="form" method="post" action="{{ $ubah ? route('jadwal.ubah', $ubah->id) : route('jadwal') }}">
            @csrf @if ($ubah) @method('put') @endif
            <x-kolom nama="title" label="Nama kegiatan" :nilai="$ubah?->title" placeholder="Jalan kaki 30 menit" maxlength="80" required/>
            <div class="dua">
                <div class="kolom"><label for="kind">Jenis</label><select id="kind" name="kind">@foreach (ScheduleItem::KINDS as $k => $l)<option value="{{ $k }}" @selected(old('kind', $ubah?->kind ?? 'lainnya') === $k)>{{ $l }}</option>@endforeach</select></div>
                <x-kolom nama="time" label="Jam" tipe="time" :nilai="$ubah?->time ?? '17:00'" required/>
            </div>
            <x-hari :dipilih="$ubah?->days ?? [1, 2, 3, 4, 5, 6, 7]"/>
            @unless ($coach)<x-saklar nama="alarm" :aktif="$ubah?->alarm ?? true">Bunyikan alarm</x-saklar>@endunless
            <div class="baris"><button class="tombol tumbuh">Simpan jadwal</button>@if ($ubah)<a class="tombol kedua" href="{{ route('jadwal') }}">Batal</a>@endif</div>
        </form>
    </section>
</x-layout>
