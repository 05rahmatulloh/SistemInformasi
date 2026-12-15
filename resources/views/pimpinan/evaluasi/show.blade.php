@extends('layouts.app')
@section('title', 'Detail Evaluasi')
@section('heading', $evaluation->nama_tampil . ' - split ' . $evaluation->rasio_split)
@section('content')
@php
    $labels = $evaluation->confusion_matrix['labels'] ?? [];
    $matrix = $evaluation->confusion_matrix['matrix'] ?? [];
    $maks = max(1, collect($matrix)->flatten()->max() ?? 1);
@endphp
<a href="{{ route('pimpinan.evaluasi.index', ['run' => $evaluation->run_id]) }}" class="mb-4 inline-block text-sm text-blue-600 hover:underline">&larr; Kembali</a>

<div class="mb-6 grid gap-3 sm:grid-cols-5">
    @foreach (['Accuracy' => $evaluation->accuracy, 'Precision (makro)' => $evaluation->precision_macro, 'Recall (makro)' => $evaluation->recall_macro, 'F1 (makro)' => $evaluation->f1_macro] as $k => $v)
        <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">{{ $k }}</div><div class="text-xl font-semibold">{{ number_format($v, 4) }}</div></div>
    @endforeach
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Data latih / uji</div>
        <div class="text-xl font-semibold">{{ $evaluation->jumlah_data_latih }} / {{ $evaluation->jumlah_data_uji }}</div>
        <div class="text-xs text-slate-500">random_state {{ $evaluation->random_state }}{{ $evaluation->stratified ? '' : ', tidak stratified' }}</div></div>
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-2">
    <section>
        <h2 class="mb-2 font-semibold">Confusion matrix <span class="text-sm font-normal text-slate-500">(baris = aktual, kolom = prediksi)</span></h2>
        <div class="overflow-x-auto rounded-lg bg-white p-3 shadow-sm">
            <table class="text-sm">
                <thead><tr><th></th>@foreach ($labels as $l)<th class="px-3 py-2 text-xs text-slate-500">Prediksi<br>{{ $l }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach ($matrix as $i => $row)
                    <tr><th class="pr-3 text-left text-xs text-slate-500">Aktual {{ $labels[$i] ?? $i }}</th>
                    @foreach ($row as $j => $v)
                        <td class="border px-4 py-3 text-center {{ $i === $j ? 'font-semibold' : '' }}"
                            style="background: rgba({{ $i === $j ? '22,163,74' : '220,38,38' }}, {{ round($v / $maks * 0.55, 2) }})">{{ $v }}</td>
                    @endforeach</tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <section>
        <h2 class="mb-2 font-semibold">Metrik per kelas</h2>
        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Kelas</th><th class="px-3 py-2 text-right">Precision</th><th class="px-3 py-2 text-right">Recall</th><th class="px-3 py-2 text-right">F1</th><th class="px-3 py-2 text-right">Support</th></tr>
                </thead>
                <tbody class="divide-y">
                @foreach ($evaluation->kelas as $c)
                    <tr><td class="px-3 py-2">{{ $c->label }}</td><td class="px-3 py-2 text-right">{{ number_format($c->precision, 4) }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format($c->recall, 4) }}</td><td class="px-3 py-2 text-right">{{ number_format($c->f1_score, 4) }}</td>
                        <td class="px-3 py-2 text-right">{{ $c->support }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($evaluation->pentingnya_fitur)
            <h3 class="mb-1 mt-4 text-sm font-semibold">Pentingnya fitur (Decision Tree)</h3>
            @foreach ($evaluation->pentingnya_fitur as $f => $v)
                <div class="mb-1 flex items-center gap-2 text-sm"><span class="w-12">{{ $f }}</span>
                    <span class="h-3 flex-1 rounded bg-slate-100"><span class="block h-3 rounded bg-slate-700" style="width: {{ round($v * 100) }}%"></span></span>
                    <span class="w-14 text-right">{{ number_format($v, 3) }}</span></div>
            @endforeach
        @endif
    </section>
</div>

<section>
    <h2 class="mb-1 font-semibold">Data uji yang salah diklasifikasikan</h2>
    <p class="mb-2 text-sm text-slate-600">Diurutkan dari yang paling diyakini model padahal salah, yaitu kandidat "data paling sulit diklasifikasikan" untuk bahan analisis laporan.</p>
    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">NIM</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Label WP (aktual)</th><th class="px-3 py-2">Prediksi model</th><th class="px-3 py-2 text-right">Keyakinan</th></tr>
            </thead>
            <tbody class="divide-y">
            @forelse ($salah as $s)
                <tr><td class="px-3 py-2">{{ $alts[$s['id']]->nim ?? ('#'.$s['id']) }}</td><td class="px-3 py-2">{{ $alts[$s['id']]->nama_mahasiswa ?? '-' }}</td>
                    <td class="px-3 py-2">{{ $s['aktual'] }}</td><td class="px-3 py-2">{{ $s['prediksi'] }}</td>
                    <td class="px-3 py-2 text-right">{{ number_format($s['keyakinan'], 4) }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Tidak ada kesalahan pada data uji.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
