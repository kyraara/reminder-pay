@props(['ml', 'target', 'kecil' => false])
{{-- Deretan gelas yang bisa diketuk. Satu gelas 250 ml. --}}
@php $n = (int) ceil($target / 250); $isi = intdiv($ml, 250); @endphp
<div class="gelas" data-gelas style="--kolom:{{ $n > 9 ? (int) ceil($n / 2) : $n }}">
    <svg width="0" height="0" style="position:absolute" aria-hidden="true"><clipPath id="mulut"><path d="M4.500 4 8 49.500Q8.300 53 12 53H28Q31.700 53 32 49.500L35.500 4Z"/></clipPath></svg>
    @for ($i = 0; $i < $n; $i++)
        <button type="button" @class(['penuh' => $i < $isi, 'berikut' => $i === $isi]) aria-pressed="{{ $i < $isi ? 'true' : 'false' }}" aria-label="Gelas {{ $i + 1 }}">
            <svg viewBox="0 0 40 58" aria-hidden="true">
                <path class="kaca-gelas" d="M3 3 7 50Q7.500 55 12.500 55H27.500Q32.500 55 33 50L37 3Z"/>
                <g clip-path="url(#mulut)"><g class="airnya"><path class="ombak" d="M-4 4q10-5 20 0t20 0 20 0 20 0V60H-4z"/><path class="dalam" d="M-4 7q10 4 20 0t20 0 20 0V60H-4z"/></g></g>
                <path class="alas" d="M8 50.500Q20 54 32 50.500L31.500 52Q31 54 27.500 54H12.500Q9 54 8.500 52Z"/>
                <path class="dinding" d="M3 3 7 50Q7.500 55 12.500 55H27.500Q32.500 55 33 50L37 3"/>
                <ellipse class="bibir" cx="20" cy="3.500" rx="17" ry="2.600"/>
                <path class="pantul" d="M9 12 11.300 41"/>
                <path class="tambah" d="M20 24v13M13.500 30.500h13"/>
            </svg>
        </button>
    @endfor
</div>
