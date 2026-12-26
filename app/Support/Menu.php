<?php

namespace App\Support;

/** Menu simpanan (dipakai saat AI mati atau kuota habis) dan penyaring bahan yang dihindari. */
class Menu
{
    /** Satu kata yang dihindari bisa muncul dengan banyak nama di resep. */
    private const TURUNAN = [
        'seafood' => ['ikan', 'udang', 'cumi', 'kepiting', 'kerang', 'tuna', 'tongkol', 'terasi', 'teri', 'ebi'],
        'makanan laut' => ['ikan', 'udang', 'cumi', 'kepiting', 'kerang', 'tuna', 'tongkol', 'terasi', 'teri', 'ebi'],
        'udang' => ['terasi', 'ebi', 'petis'],
        'ikan' => ['tuna', 'tongkol', 'lele', 'nila', 'teri', 'salmon', 'bandeng'],
        'susu' => ['keju', 'yogurt', 'yoghurt', 'mentega', 'krim', 'butter'],
        'kacang' => ['pecel', 'gado-gado', 'selai kacang', 'almond', 'mete', 'edamame'],
        'kedelai' => ['tempe', 'tahu', 'kecap', 'edamame', 'tauco'],
        'telur' => ['mayones', 'dadar', 'orak-arik'],
        'gluten' => ['roti', 'mie', 'terigu', 'oat', 'pasta', 'gandum'],
        'terigu' => ['roti', 'mie', 'pasta', 'gandum'],
        'daging' => ['sapi', 'kambing', 'bakso', 'rendang'],
        'pedas' => ['cabai', 'cabe', 'sambal', 'rica'],
    ];

    private const SIMPANAN = [
        ['sarapan', 'Telur dadar bayam', ['2 butir telur', 'segenggam bayam', 'setengah piring nasi'], 'Kocok telur dengan bayam iris, dadar dengan sedikit minyak, makan dengan nasi.'],
        ['sarapan', 'Bubur ayam rumahan', ['nasi sisa semalam', 'ayam suwir', 'daun seledri'], 'Masak nasi dengan air sampai lembut, beri ayam suwir dan seledri.'],
        ['sarapan', 'Oat pisang', ['4 sendok makan oat', '1 pisang', 'susu'], 'Masak oat dengan susu, beri irisan pisang di atasnya.'],
        ['sarapan', 'Ubi rebus dan telur', ['1 ubi sedang', '1 butir telur', 'potongan pepaya'], 'Rebus ubi dan telur bersamaan, tutup dengan pepaya.'],
        ['makan_siang', 'Soto ayam bening', ['ayam suwir', 'tauge', 'kol', 'setengah piring nasi'], 'Pilih kuah bening tanpa santan, perbanyak tauge dan kol.'],
        ['makan_siang', 'Pecel sayur dan tempe', ['kangkung', 'tauge', 'tempe bakar', 'bumbu pecel', 'nasi'], 'Siram sayur dengan bumbu pecel secukupnya, tempenya dibakar.'],
        ['makan_siang', 'Pepes ikan', ['ikan kembung', 'kemangi', 'tomat', 'nasi', 'lalapan'], 'Bungkus ikan berbumbu dengan daun pisang, kukus sampai matang.'],
        ['makan_siang', 'Ayam bakar dan lalapan', ['dada ayam', 'timun', 'selada', 'nasi'], 'Bakar ayam tanpa kulit, setengah piringnya isi lalapan.'],
        ['makan_siang', 'Tumis kangkung dan tahu', ['kangkung', 'tahu', 'bawang putih', 'nasi'], 'Tumis bawang, masukkan tahu dan kangkung, angkat selagi hijau.'],
        ['makan_malam', 'Sayur asem dan tempe', ['labu siam', 'kacang panjang', 'jagung', 'tempe', 'nasi'], 'Tempenya dipanggang atau digoreng dengan sedikit minyak.'],
        ['makan_malam', 'Sup ayam sayur', ['ayam', 'wortel', 'kentang', 'buncis'], 'Kentangnya sudah jadi karbohidrat, jadi nasinya boleh sedikit saja.'],
        ['makan_malam', 'Tumis brokoli dan telur', ['brokoli', 'telur', 'bawang putih', 'nasi'], 'Orak-arik telur dulu, lalu masukkan brokoli yang sudah direbus sebentar.'],
        ['makan_malam', 'Sayur bening bayam', ['bayam', 'jagung', 'tomat', 'nasi', 'ayam panggang'], 'Masak sebentar saja supaya bayamnya tetap hijau.'],
        ['camilan', 'Pepaya dingin', ['pepaya matang', 'perasan jeruk nipis'], 'Potong pepaya, peras jeruk nipis, dinginkan sebentar.'],
        ['camilan', 'Jagung rebus', ['1 jagung manis'], 'Rebus sampai empuk, tidak perlu tambah gula.'],
        ['camilan', 'Pisang kukus', ['1 pisang kepok'], 'Kukus dengan kulitnya sekitar 10 menit.'],
        ['camilan', 'Yogurt buah', ['yogurt tawar', 'mangga atau stroberi'], 'Campur yogurt tawar dengan potongan buah.'],
    ];

    /** @return array<string> kata-kata bahan yang harus dihindari, termasuk turunannya */
    public static function hindari(?string $avoid): array
    {
        $kata = collect(preg_split('/[,;\n]+|\bdan\b/iu', mb_strtolower($avoid ?? '')))
            ->map(fn ($k) => trim($k, " .\t"))
            ->filter(fn ($k) => mb_strlen($k) > 2);

        return $kata
            ->flatMap(fn ($k) => [$k, ...collect(self::TURUNAN)->filter(fn ($_, $induk) => str_contains($k, $induk))->flatten()->all()])
            ->unique()->values()->all();
    }

    /** @param array<int, array{nama: string, bahan: array<string>, cara: string}> $menus */
    public static function saring(array $menus, ?string $avoid): array
    {
        $kata = self::hindari($avoid);

        return array_values(array_filter($menus, function (array $menu) use ($kata) {
            $isi = mb_strtolower($menu['nama'].' '.implode(' ', $menu['bahan']).' '.$menu['cara']);

            // Cocokkan per kata, supaya "ikan" tidak ikut menolak "berikan".
            return ! collect($kata)->contains(fn ($k) => preg_match('/\b'.preg_quote($k, '/').'(?:nya)?\b/u', $isi) === 1);
        }));
    }

    /**
     * Buang yang digoreng banyak minyak atau manis. "Tanpa digoreng" dan "bawang goreng" untuk taburan tetap boleh.
     *
     * @param  array<int, array{nama: string, bahan: array<string>, cara: string}>  $menus
     */
    public static function ramahDiet(array $menus): array
    {
        $bukan = '(?<!tanpa )(?<!tidak )(?<!tidak perlu )(?<!jangan )(?<!bukan )';

        return array_values(array_filter($menus, function (array $menu) use ($bukan) {
            $isi = mb_strtolower($menu['nama'].' '.implode(' ', $menu['bahan']).' '.$menu['cara']);

            return ! preg_match("/$bukan(digoreng(?! dengan sedikit| sebentar)|goreng tepung|tepung goreng|gorengan|goreng(lah)? (sampai|hingga) (garing|renyah|kering)|krispi|crispy|minyak (banyak|panas)|santan kental|gula (pasir|merah|aren)|sirup|(susu )?kental manis|es krim|soda)/u", $isi);
        }));
    }

    /** Menu simpanan yang cocok, diacak. */
    public static function simpanan(string $slot, ?string $avoid, int $banyak = 3): array
    {
        return collect(self::cocok($slot, $avoid))->shuffle()->take($banyak)->values()->all();
    }

    /** Satu ide untuk hari itu, sama sepanjang hari. */
    public static function harian(string $slot, ?string $avoid, int $hariKe): ?array
    {
        $menus = self::cocok($slot, $avoid);

        return $menus ? $menus[$hariKe % count($menus)] : null;
    }

    private static function cocok(string $slot, ?string $avoid): array
    {
        $menus = collect(self::SIMPANAN)->where(0, $slot)
            ->map(fn ($m) => ['nama' => $m[1], 'bahan' => $m[2], 'cara' => $m[3]])
            ->values()->all();

        return self::saring($menus, $avoid);
    }
}
