@php use App\Support\Angka; @endphp
<form class="form" method="post" action="{{ route('kenalan.simpan') }}">
    @csrf @method('put')
    <h2>Tentang kamu</h2>
    <div class="dua">
        <x-kolom nama="birth_year" label="Tahun lahir" :nilai="$profile?->birth_year" inputmode="numeric" maxlength="4" required/>
        <x-kolom nama="height_cm" label="Tinggi (cm)" :nilai="$profile?->height_cm" inputmode="numeric" maxlength="3"/>
    </div>
    <fieldset class="kolom">
        <legend>Tujuan</legend>
        <div class="pilihan">
            @foreach (\App\Http\Controllers\AkunController::GOAL as $k => $label)
                <label><input type="radio" name="goal" value="{{ $k }}" data-tujuan @checked(old('goal', $profile?->goal ?? 'kebiasaan') === $k)><span>{{ $label }}</span></label>
            @endforeach
        </div>
    </fieldset>
    <div class="dua">
        <x-kolom nama="kg" label="Berat sekarang (kg)" :nilai="$berat ? Angka::kg($berat->kg) : null" inputmode="decimal" maxlength="5"/>
        <div data-kolom-target><x-kolom nama="target_weight" label="Target (kg)" :nilai="$profile?->target_weight ? Angka::kg($profile->target_weight) : null" inputmode="decimal" maxlength="5"/></div>
    </div>
    <p class="redup kecil">Berat dan target boleh dikosongkan.</p>
    <div>
        <x-saklar nama="has_condition" :aktif="$profile?->has_condition" data-buka="dokter">Ada kondisi kesehatan
            <x-slot:ket>Misalnya maag, diabetes, hamil, menyusui, sedang minum obat rutin, atau pernah mengalami gangguan makan.</x-slot:ket></x-saklar>
        <div data-dibuka="dokter"><x-saklar nama="doctor_ok" :aktif="$profile?->doctor_ok">Sudah dibicarakan dengan dokter
            <x-slot:ket>Sebelum ini menyala, target berat dan saran AI dimatikan supaya aman.</x-slot:ket></x-saklar></div>
    </div>

    <h2>Makan dan minum</h2>
    <x-kolom nama="favorites" label="Makanan yang kamu suka" :nilai="$profile?->favorites" placeholder="Soto, tempe, sayur asem" maxlength="200"/>
    <x-kolom nama="avoid_foods" label="Bahan yang harus dihindari" bantuan="Karena alergi atau tidak suka. Pisahkan dengan koma." :nilai="$profile?->avoid_foods" placeholder="Udang, santan" maxlength="200"/>
    <div class="kolom">
        <label for="water_target_ml">Target minum sehari</label>
        <select id="water_target_ml" name="water_target_ml">
            @foreach ([1500, 1750, 2000, 2250, 2500, 3000] as $ml)<option value="{{ $ml }}" @selected((int) old('water_target_ml', $profile?->water_target_ml ?? 2000) === $ml)>{{ Angka::ml($ml) }} ml ({{ $ml / 250 }} gelas)</option>@endforeach
        </select>
    </div>

    <div>
        <h2>Yang boleh dilihat {{ $user->namaPasangan() }}</h2>
        <p class="redup">Centang jadwal dan jumlah minum selalu terlihat. Sisanya kamu yang pilih, dan bisa diubah kapan saja.</p>
        <x-saklar nama="share_weight" :aktif="$profile?->share_weight">Berat badan dan target</x-saklar>
        <x-saklar nama="share_meals" :aktif="$profile?->share_meals">Catatan makan
            <x-slot:ket>Foto tetap bisa kamu atur satu per satu. Foto tidak pernah dikirim ke AI.</x-slot:ket></x-saklar>
        <x-saklar nama="share_mood" :aktif="$profile?->share_mood">Tidur, mood, dan catatan harian</x-saklar>
    </div>

    <div>
        <h2>Bantuan AI</h2>
        <x-saklar nama="ai_enabled" :aktif="$profile?->ai_enabled">Pakai AI untuk ide menu dan tanya jawab
            <x-slot:ket>Memakai Google Gemini versi gratis. Yang dikirim: jenis makan, makanan yang kamu suka, bahan yang dihindari, dan pertanyaan yang kamu tulis. Nama, berat, tinggi, catatan harian, dan kondisi kesehatan tidak dikirim. Google bisa membaca isi yang dikirim dan memakainya untuk mengembangkan AI mereka.</x-slot:ket></x-saklar>
    </div>
    <button class="tombol">{{ $profile?->onboarded_at ? 'Simpan profil' : 'Simpan dan mulai' }}</button>
</form>
