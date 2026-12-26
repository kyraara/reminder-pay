@props(['pesan'])
<span class="suara" data-suara="{{ route('suara', $pesan) }}" data-detik="{{ $pesan->audio_seconds }}">
    <button type="button" aria-label="Putar pesan suara, {{ $pesan->audio_seconds }} detik"><x-ikon nama="putar"/><x-ikon nama="berhenti"/></button>
    <i class="lajur"><i></i></i>
    <span class="kecil" data-waktu>{{ sprintf('%d.%02d', intdiv($pesan->audio_seconds, 60), $pesan->audio_seconds % 60) }}</span>
</span>
