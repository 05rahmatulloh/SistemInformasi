@extends('layouts.app')
@section('title', 'Ringkasan')
@section('heading', 'Ringkasan Seleksi Beasiswa')
@section('content')
@if (! $batch)
    <div class="rounded-lg bg-white p-6 text-center text-slate-500 shadow-sm">Belum ada perhitungan WP. Penilai perlu menjalankan perhitungan terlebih dahulu.</div>
@else
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <label class="font-medium">Batch perhitungan</label>
    <select name="batch" onchange="this.form.submit()" class="rounded border px-3 py-1.5">
        @foreach ($batches as $b)<option value="{{ $b->id }}" @selected($b->id === $batch->id)>{{ $b->nama_batch }}</option>@endforeach
    </select>
</form>

<<<<<<< HEAD
<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <span class="font-medium">Ekspor hasil seleksi:</span>
    @foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'csv' => 'CSV'] as $f => $l)
        <a href="{{ route('pimpinan.ekspor', ['jenis' => 'seleksi', 'format' => $f, 'batch' => $batch->id]) }}" class="rounded border px-3 py-1 hover:bg-slate-100">{{ $l }}</a>
    @endforeach
</div>
=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
@php($total = $jumlahLabel->sum())
<div class="mb-6 grid gap-4 lg:grid-cols-3">
    <div class="rounded-lg bg-white p-4 shadow-sm lg:col-span-2">
        <h2 class="mb-3 text-sm font-semibold">Sebaran label kelayakan ({{ $total }} pelamar)</h2>
        @foreach (['Layak' => 'bg-emerald-500', 'Dipertimbangkan' => 'bg-amber-500', 'Tidak Layak' => 'bg-slate-400'] as $lbl => $warna)
            @php($j = $jumlahLabel[$lbl] ?? 0)
            <a href="{{ request()->fullUrlWithQuery(['label' => $lbl, 'page' => null]) }}" class="mb-2 flex items-center gap-3 text-sm">
                <span class="w-32">{{ $lbl }}</span>
                <span class="h-4 flex-1 rounded bg-slate-100"><span class="block h-4 rounded {{ $warna }}" style="width: {{ $total ? round($j / $total * 100) : 0 }}%"></span></span>
                <span class="w-20 text-right">{{ $j }} ({{ $total ? round($j / $total * 100) : 0 }}%)</span>
            </a>
        @endforeach
        <div class="mt-2 text-xs text-slate-500">Ambang V: Layak &ge; {{ number_format($batch->threshold_layak, 6, '.', '') }}
            @if ($batch->threshold_dipertimbangkan !== null) &middot; Dipertimbangkan &ge; {{ number_format($batch->threshold_dipertimbangkan, 6, '.', '') }} @endif</div>
    </div>
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <h2 class="mb-2 text-sm font-semibold">Model prediksi aktif</h2>
        @if ($aktif)
            <div class="text-sm font-medium">{{ $aktif->nama_tampil }}</div>
            <div class="text-xs text-slate-500">Split {{ $aktif->rasio_split }} &middot; random_state {{ $aktif->random_state }}</div>
            <div class="mt-2 text-sm">Akurasi <b>{{ number_format($aktif->accuracy, 4) }}</b> &middot; F1 makro <b>{{ number_format($aktif->f1_macro, 4) }}</b></div>
            <a href="{{ route('pimpinan.evaluasi.show', $aktif) }}" class="mt-2 inline-block text-sm text-blue-600 hover:underline">Lihat evaluasi lengkap</a>
        @else
            <div class="text-sm text-slate-500">Model belum dilatih.</div>
        @endif
    </div>
</div>

<div class="mb-2 flex items-center justify-between">
    <h2 class="font-semibold">Peringkat akhir WP @if (request('label')) <span class="text-sm font-normal text-slate-500">(filter: {{ request('label') }})</span> @endif</h2>
    @if (request('label'))<a href="{{ route('pimpinan.ringkasan', ['batch' => $batch->id]) }}" class="text-sm text-blue-600 hover:underline">Hapus filter</a>@endif
</div>
<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-3 py-2">Peringkat</th><th class="px-3 py-2">NIM</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Prodi</th>
                <th class="px-3 py-2 text-right">Vi</th><th class="px-3 py-2">Label</th></tr>
        </thead>
        <tbody class="divide-y">
        @foreach ($ranking as $h)
            <tr>
                <td class="px-3 py-2 font-medium">{{ $h->peringkat }}</td>
                <td class="px-3 py-2">{{ $h->alternatif->nim }}</td><td class="px-3 py-2">{{ $h->alternatif->nama_mahasiswa }}</td>
                <td class="px-3 py-2">{{ $h->alternatif->prodi }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($h->vektor_v, 8, '.', '') }}</td>
                <td class="px-3 py-2"><span class="rounded px-2 py-0.5 text-xs {{ $h->label_kelayakan === 'Layak' ? 'bg-emerald-100 text-emerald-800' : ($h->label_kelayakan === 'Dipertimbangkan' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">{{ $h->label_kelayakan }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $ranking->links() }}</div>
@endif

<h2 class="mb-2 mt-8 font-semibold">Evaluasi model prediksi</h2>
@include('partials.chart_metrik', ['grafik' => $grafik, 'canvasId' => 'grafikRingkasan'])
@endsection
