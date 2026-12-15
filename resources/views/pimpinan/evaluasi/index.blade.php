@extends('layouts.app')
@section('title', 'Evaluasi Model')
@section('heading', 'Evaluasi Model Prediksi')
@section('content')
@if ($runs->isEmpty())
    <div class="rounded-lg bg-white p-6 text-center text-slate-500 shadow-sm">Belum ada pelatihan model. Admin dapat melatih model dari menu "Model ML".</div>
@else
<form method="GET" class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <label class="font-medium">Pelatihan</label>
    <select name="run" onchange="this.form.submit()" class="rounded border px-3 py-1.5">
        @foreach ($runs as $r)
            <option value="{{ $r->run_id }}" @selected($r->run_id === $runId)>{{ \Illuminate\Support\Carbon::parse($r->waktu)->format('d/m/Y H:i') }} (batch #{{ $r->batch_perhitungan_id }})</option>
        @endforeach
    </select>
</form>

<<<<<<< HEAD
<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <span class="font-medium">Ekspor evaluasi:</span>
    @foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'csv' => 'CSV'] as $f => $l)
        <a href="{{ route('pimpinan.ekspor', ['jenis' => 'evaluasi', 'format' => $f, 'run' => $runId]) }}" class="rounded border px-3 py-1 hover:bg-slate-100">{{ $l }}</a>
    @endforeach
</div>
=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
@include('partials.chart_metrik', ['grafik' => $grafik, 'canvasId' => 'grafikEvaluasi'])

<div class="mt-6 overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-3 py-2">Model</th><th class="px-3 py-2">Split</th><th class="px-3 py-2 text-right">Latih/Uji</th>
                <th class="px-3 py-2 text-right">Accuracy</th><th class="px-3 py-2 text-right">Precision</th><th class="px-3 py-2 text-right">Recall</th>
                <th class="px-3 py-2 text-right">F1</th><th class="px-3 py-2">Status</th><th class="px-3 py-2 text-right">Detail</th></tr>
        </thead>
        <tbody class="divide-y">
        @foreach ($evaluations as $e)
            <tr class="{{ $e->is_best ? 'bg-emerald-50' : '' }}">
                <td class="px-3 py-2">{{ $e->nama_tampil }}</td><td class="px-3 py-2">{{ $e->rasio_split }}</td>
                <td class="px-3 py-2 text-right">{{ $e->jumlah_data_latih }}/{{ $e->jumlah_data_uji }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($e->accuracy, 4) }}</td><td class="px-3 py-2 text-right">{{ number_format($e->precision_macro, 4) }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($e->recall_macro, 4) }}</td><td class="px-3 py-2 text-right">{{ number_format($e->f1_macro, 4) }}</td>
                <td class="px-3 py-2">@if ($e->is_best)<span class="rounded bg-emerald-600 px-2 py-0.5 text-xs text-white">Model aktif</span>@endif</td>
                <td class="px-3 py-2 text-right"><a href="{{ route('pimpinan.evaluasi.show', $e) }}" class="text-blue-600 hover:underline">Confusion matrix</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="mt-2 text-xs text-slate-500">Precision, recall, dan F1 pada tabel adalah rata-rata makro atas kelas yang muncul di data uji.</p>
@endif
@endsection
