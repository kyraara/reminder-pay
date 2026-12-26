@props(['jumlah'])
{{-- Selalu ada, supaya angkanya bisa berubah tanpa memuat ulang halaman. --}}
<b class="lencana" data-lencana @if (! $jumlah) hidden @endif><span>{{ $jumlah }}</span><span class="sr"> pesan baru</span></b>
