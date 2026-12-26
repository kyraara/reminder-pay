{{-- Diisi dan dibunyikan oleh app.js, di halaman mana pun Pay Pay lagi berada. --}}
<dialog class="kaca foto alarm" id="alarm" aria-labelledby="judul-alarm" aria-describedby="isi-alarm" data-bunyi="/bunyi/alarm.mp3?v={{ filemtime(public_path('bunyi/alarm.mp3')) }}">
    <x-ikon nama="alarm" ukuran="72"/>
    <div><p class="kecil" data-jam></p><h2 id="judul-alarm"></h2><p id="isi-alarm"></p></div>
    <button class="tombol" type="button" data-alarm-sudah></button>
    <button class="tombol bening" type="button" data-alarm-tunda hidden></button>
    <button class="tombol teks" type="button" data-tutup>Tutup</button>
    <p class="kecil bisu" data-bisu role="status" hidden>Suaranya ditahan browser. Sentuh layar sekali supaya bunyi.</p>
</dialog>
