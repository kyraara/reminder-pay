@props(['berat', 'sembunyi' => false])
<p class="redup kecil">Punggung bukit adalah rata-rata 7 hari. Titik putih adalah hasil timbang.</p>
@unless ($sembunyi)<details>
    <summary>Lihat angkanya</summary>
    <table><thead><tr><th>Tanggal</th><th>Timbang</th><th>Rata-rata</th></tr></thead><tbody>
        @foreach (array_reverse($berat) as $b)
            <tr><td>{{ \Carbon\Carbon::parse($b['tgl'])->translatedFormat('j M Y') }}</td><td>{{ \App\Support\Angka::kg($b['kg']) }} kg</td><td>{{ \App\Support\Angka::kg($b['rata']) }} kg</td></tr>
        @endforeach
    </tbody></table>
</details>@endunless
