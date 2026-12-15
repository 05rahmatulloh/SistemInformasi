<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Uji Banding Narasumber</title><style>@include('exports._css')</style></head>
<body>
<h1>Perbandingan Prediksi Model dengan Keputusan Narasumber</h1>
<div class="sub">Model aktif: {{ $aktif->nama_tampil }} (split {{ $aktif->rasio_split }}) &middot; Dicetak {{ $waktu }} oleh {{ $dicetakOleh }}</div>
<table style="width: 70%;">
    <tr><th>Data uji banding</th><th>Model = narasumber</th><th>Label WP = narasumber</th></tr>
    <tr class="c b"><td>{{ $n }}</td><td>{{ $persenModel !== null ? $persenModel.'%' : '-' }}</td><td>{{ $persenWp !== null ? $persenWp.'%' : '-' }}</td></tr>
</table>
@if ($galat)<div class="bad">Prediksi model tidak tersedia: {{ $galat }}</div>@endif
<table>
    <tr><th>NIM</th><th>Nama</th><th>Narasumber</th><th>Label WP</th><th>Prediksi model</th><th class="r">Keyakinan</th></tr>
    @foreach ($baris as $b)
        <tr><td>{{ $b['alt']->nim }}</td><td>{{ $b['alt']->nama_mahasiswa }}</td><td class="b">{{ $b['manual'] }}</td>
            <td class="{{ $b['cocok_wp'] ? 'ok' : 'bad' }}">{{ $b['wp'] }} {{ $b['cocok_wp'] ? '✓' : '✗' }}</td>
            <td class="{{ $b['cocok_model'] === null ? '' : ($b['cocok_model'] ? 'ok' : 'bad') }}">{{ $b['prediksi'] ?? '-' }} {{ $b['cocok_model'] === null ? '' : ($b['cocok_model'] ? '✓' : '✗') }}</td>
            <td class="r">{{ $b['prob'] !== null ? number_format($b['prob'], 4) : '-' }}</td></tr>
    @endforeach
</table>
<div class="foot">Pelamar yang sama dapat juga menjadi data latih, sehingga kecocokan model bisa optimistis; gunakan metrik data uji sebagai evaluasi utama.</div>
</body></html>
