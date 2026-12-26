@props(['belumDibaca' => 0])
<div class="pojok">
    @unless (auth()->user()->isCoach())
        <a class="kaca ikon" href="{{ route('pesan') }}" @if (request()->routeIs('pesan')) aria-current="page" @endif><x-ikon nama="pesan"/><span class="sr">Pesan</span><x-lencana :jumlah="$belumDibaca"/></a>
    @endunless
    <a class="kaca ikon" href="{{ route('akun') }}" aria-label="Akun" @if (request()->routeIs('akun')) aria-current="page" @endif><x-ikon nama="akun"/></a>
</div>
