@props(['item'])
<li><div @class(['jadi' => $item->done])>
    <x-ikon :nama="$item->kind" ukuran="28"/>
    <span class="judul">{{ $item->title }}<small>{{ \App\Support\Angka::jam($item->time) }}</small><span class="sr">{{ $item->done ? 'sudah' : 'belum' }}</span></span>
    <span class="cek"><x-ikon nama="cek" ukuran="20"/></span>
</div></li>
