@props(['ringkasan'])
<div class="kalender">
    @foreach (\App\Models\ScheduleItem::DAYS as $nama)<span class="nama" aria-hidden="true">{{ $nama }}</span>@endforeach
    @foreach ($ringkasan as $tgl => $h)
        @php
            $bagian = $h['total'] ? $h['done'] / $h['total'] : 0;
            $level = $bagian >= 1 ? 3 : ($bagian >= .5 ? 2 : ($bagian > 0 ? 1 : 0));
            $teks = \Carbon\Carbon::parse($tgl)->translatedFormat('l, j F').': '.($h['istirahat'] ? 'istirahat'.($h['done'] ? ", {$h['done']} beres" : '') : ($h['total'] ? "{$h['done']} dari {$h['total']} beres" : 'tidak ada jadwal'));
        @endphp
        <button type="button" data-hari="{{ $teks }}" aria-label="{{ $teks }}" aria-pressed="{{ $loop->last ? 'true' : 'false' }}">@if ($h['istirahat'])<x-ikon nama="istirahat" ukuran="26"/>@else<i class="l{{ $level }}"></i>@endif</button>
        @if ($loop->last)@php $terakhir = $teks; @endphp @endif
    @endforeach
</div>
<p data-hari-teks aria-live="polite">{{ $terakhir ?? '' }}</p>
<p class="kunci"><span><i></i>Belum</span><span><i class="l1"></i>Kurang dari setengah</span><span><i class="l2"></i>Lebih dari setengah</span><span><i class="l3"></i>Semua</span>@if (collect($ringkasan)->contains('istirahat', true))<span><x-ikon nama="istirahat" ukuran="18"/>Istirahat</span>@endif</p>
