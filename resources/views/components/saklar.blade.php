@props(['nama', 'aktif' => false])
<label class="saklar">
    <b>{{ $slot }}</b>
    @isset($ket)<small>{{ $ket }}</small>@endisset
    <input type="checkbox" role="switch" name="{{ $nama }}" value="1" @checked(old('_token') ? old($nama) : $aktif) {{ $attributes }}>
</label>
