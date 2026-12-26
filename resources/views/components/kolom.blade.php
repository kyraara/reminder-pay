@props(['nama', 'label', 'nilai' => null, 'bantuan' => null, 'tipe' => 'text'])
@php
    $isi = old($nama, $nilai);
    if ($attributes->get('inputmode') === 'decimal' && $isi !== null) {
        $isi = str_replace('.', ',', $isi);
    }
@endphp
<div class="kolom">
    <label for="{{ $nama }}">{{ $label }}</label>
    @if ($bantuan)<p class="redup kecil" id="{{ $nama }}-bantuan">{{ $bantuan }}</p>@endif
    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}" @if ($tipe !== 'password') value="{{ $isi }}" @endif
        @if ($bantuan) aria-describedby="{{ $nama }}-bantuan" @endif @error($nama) aria-invalid="true" @enderror {{ $attributes }}>
    @error($nama)<p class="salah">{{ $message }}</p>@enderror
</div>
