@php $coach = auth()->user()->isCoach(); @endphp
<dialog class="layar" id="lihat-foto" aria-labelledby="judul-lihat">
    <img alt="" data-besar>
    <div class="atas"><button class="kaca foto ikon" type="button" data-tutup aria-label="Tutup"><x-ikon nama="tutup"/></button></div>
    <div class="kaca foto panel">
        <div class="antara"><div><h2 class="tebal" id="judul-lihat"></h2><p class="kecil" data-ket></p></div>
            @if ($coach)<button class="hati" type="button" data-hati aria-pressed="false" aria-label="Kasih hati"><x-ikon nama="hati" ukuran="28"/></button>
            @else<span class="hati" data-ada-hati hidden><x-ikon nama="hati" ukuran="28"/></span>@endif
        </div>
        @unless ($coach)
            <label class="saklar"><b>Perlihatkan ke {{ auth()->user()->namaPasangan() }}</b><input type="checkbox" role="switch" data-bagikan autocomplete="off"></label>
            <form method="post" data-hapus-foto data-konfirmasi="Hapus foto dan catatan makan ini?">@csrf @method('delete')<button class="tombol teks hapus">Hapus foto</button></form>
        @endunless
    </div>
</dialog>
