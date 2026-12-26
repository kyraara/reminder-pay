@props(['berat', 'target' => null, 'sembunyi' => false])
<div {{ $attributes->class('grafik') }} data-grafik="{{ json_encode($berat) }}" @if ($target) data-target="{{ (float) $target }}" @endif @if ($sembunyi) data-sembunyi @endif></div>
