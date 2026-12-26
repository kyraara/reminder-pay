@props(['belumDibaca' => 0])
<div class="pojok">
    @unless (auth()->user()->isCoach())
        <a class="kaca ikon" href="{{ route('pesan') }}" aria-label="Pesan{{ $belumDibaca ? ", $belumDibaca belum dibaca" : '' }}" @if (request()->routeIs('pesan')) aria-current="page" @endif><x-ikon nama="pesan"/>@if ($belumDibaca)<b class="lencana">{{ $belumDibaca }}</b>@endif</a>
    @endunless
    <a class="kaca ikon" href="{{ route('akun') }}" aria-label="Akun" @if (request()->routeIs('akun')) aria-current="page" @endif><x-ikon nama="akun"/></a>
</div>
