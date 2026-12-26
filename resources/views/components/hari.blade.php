@props(['dipilih' => [1, 2, 3, 4, 5, 6, 7]])
@php $aktif = array_map(intval(...), old('days', $dipilih)); @endphp
<fieldset class="kolom">
    <legend>Hari</legend>
    <div class="pilihan hari">
        @foreach (\App\Models\ScheduleItem::DAYS as $n => $nama)
            <label><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, $aktif))><span>{{ $nama }}</span></label>
        @endforeach
    </div>
    @error('days')<p class="salah">{{ $message }}</p>@enderror
</fieldset>
