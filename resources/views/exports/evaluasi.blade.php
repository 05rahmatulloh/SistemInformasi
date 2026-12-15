<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Evaluasi Model</title><style>@include('exports._css')</style></head>
<body>
<h1>Laporan Evaluasi Model Prediksi</h1>
<div class="sub">Batch WP: {{ $evals->first()->batch?->nama_batch }} &middot; Backpropagation (MLP) vs Decision Tree &middot; Dicetak {{ $waktu }} oleh {{ $dicetakOleh }}</div>

<h2>Perbandingan model</h2>
<table>
    <tr><th>Model</th><th>Split</th><th class="r">random_state</th><th class="r">Latih/Uji</th><th class="r">Accuracy</th><th class="r">Precision</th><th class="r">Recall</th><th class="r">F1</th><th>Status</th></tr>
    @foreach ($evals as $e)
        <tr class="{{ $e->is_best ? 'hijau' : '' }}"><td>{{ $e->nama_tampil }}</td><td>{{ $e->rasio_split }}</td><td class="r">{{ $e->random_state }}</td>
            <td class="r">{{ $e->jumlah_data_latih }}/{{ $e->jumlah_data_uji }}</td>
            <td class="r">{{ number_format($e->accuracy, 4) }}</td><td class="r">{{ number_format($e->precision_macro, 4) }}</td>
            <td class="r">{{ number_format($e->recall_macro, 4) }}</td><td class="r">{{ number_format($e->f1_macro, 4) }}</td><td>{{ $e->is_best ? 'Model aktif' : '' }}</td></tr>
    @endforeach
</table>
<div class="sub">Precision, recall, dan F1 = rata-rata makro atas kelas yang muncul di data uji.</div>

@foreach ($evals as $e)
    <div class="pb">
    <h2>{{ $e->nama_tampil }} &mdash; split {{ $e->rasio_split }}</h2>
    @php($lb = $e->confusion_matrix['labels'] ?? []) @php($mx = $e->confusion_matrix['matrix'] ?? [])
    <table style="width: 48%; float: left; margin-right: 2%;">
        <tr><th>Aktual \ Prediksi</th>@foreach ($lb as $l)<th class="c">{{ $l }}</th>@endforeach</tr>
        @foreach ($mx as $i => $row)
            <tr><th>{{ $lb[$i] ?? $i }}</th>@foreach ($row as $j => $v)<td class="c {{ $i === $j ? 'hijau b' : '' }}">{{ $v }}</td>@endforeach</tr>
        @endforeach
    </table>
    <table style="width: 50%;">
        <tr><th>Kelas</th><th class="r">Precision</th><th class="r">Recall</th><th class="r">F1</th><th class="r">Support</th></tr>
        @foreach ($e->kelas as $c)
            <tr><td>{{ $c->label }}</td><td class="r">{{ number_format($c->precision, 4) }}</td><td class="r">{{ number_format($c->recall, 4) }}</td>
                <td class="r">{{ number_format($c->f1_score, 4) }}</td><td class="r">{{ $c->support }}</td></tr>
        @endforeach
    </table>
    <div style="clear: both;"></div>
    @if (! empty($e->salah_klasifikasi))
        <table>
            <tr><th>Data uji salah klasifikasi</th><th>Nama</th><th>Aktual (WP)</th><th>Prediksi</th><th class="r">Keyakinan</th></tr>
            @foreach (array_slice($e->salah_klasifikasi, 0, 8) as $s)
                <tr><td>{{ $alts[$s['id']]->nim ?? ('#'.$s['id']) }}</td><td>{{ $alts[$s['id']]->nama_mahasiswa ?? '-' }}</td>
                    <td>{{ $s['aktual'] }}</td><td>{{ $s['prediksi'] }}</td><td class="r">{{ number_format($s['keyakinan'], 4) }}</td></tr>
            @endforeach
        </table>
    @endif
    </div>
@endforeach
</body></html>
