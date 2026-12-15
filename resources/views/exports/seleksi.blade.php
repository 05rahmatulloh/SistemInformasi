<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Hasil Seleksi</title><style>@include('exports._css')</style></head>
<body>
<h1>Laporan Hasil Seleksi Beasiswa Internal Fakultas</h1>
<div class="sub">Metode Weighted Product &middot; Batch: {{ $batch->nama_batch }} &middot; Dihitung {{ $batch->created_at->format('d/m/Y H:i') }} oleh {{ $batch->pembuat?->name }}</div>

<h2>Ringkasan</h2>
<table>
    <tr><th>Ambang V Layak</th><th>Ambang V Dipertimbangkan</th><th>Layak</th><th>Dipertimbangkan</th><th>Tidak Layak</th><th>Total</th></tr>
    <tr class="c"><td>{{ number_format($batch->threshold_layak, 6, '.', '') }}</td>
        <td>{{ $batch->threshold_dipertimbangkan !== null ? number_format($batch->threshold_dipertimbangkan, 6, '.', '') : '-' }}</td>
        <td>{{ $jumlahLabel['Layak'] ?? 0 }}</td><td>{{ $jumlahLabel['Dipertimbangkan'] ?? 0 }}</td><td>{{ $jumlahLabel['Tidak Layak'] ?? 0 }}</td><td>{{ $hasil->count() }}</td></tr>
</table>

<h2>Kriteria dan bobot</h2>
<table>
    <tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="r">Bobot wj</th><th class="r">Wj</th><th class="r">Pangkat</th></tr>
    @foreach ($kriterias as $k)
        <tr><td>{{ $k['kode'] }}</td><td>{{ $k['nama'] }}</td><td>{{ $k['jenis'] }}</td>
            <td class="r">{{ rtrim(rtrim(number_format($k['bobot'], 4, '.', ''), '0'), '.') }}</td>
            <td class="r">{{ number_format($k['W'], 6, '.', '') }}</td><td class="r">{{ number_format($k['pangkat'], 6, '.', '') }}</td></tr>
    @endforeach
</table>

<h2>Peringkat akhir</h2>
<table>
    <tr><th class="c">Rank</th><th>NIM</th><th>Nama</th><th>Prodi</th><th class="r">Si</th><th class="r">Vi</th><th>Label</th></tr>
    @foreach ($hasil as $h)
        <tr class="{{ $h->label_kelayakan === 'Layak' ? 'hijau' : ($h->label_kelayakan === 'Dipertimbangkan' ? 'kuning' : '') }}">
            <td class="c b">{{ $h->peringkat }}</td><td>{{ $h->alternatif->nim }}</td><td>{{ $h->alternatif->nama_mahasiswa }}</td><td>{{ $h->alternatif->prodi }}</td>
            <td class="r">{{ number_format($h->vektor_s, 6, '.', '') }}</td><td class="r">{{ number_format($h->vektor_v, 8, '.', '') }}</td><td>{{ $h->label_kelayakan }}</td></tr>
    @endforeach
</table>
<div class="foot">Dicetak {{ $waktu }} oleh {{ $dicetakOleh }}. Label kelayakan bersifat pendukung keputusan.</div>
</body></html>
