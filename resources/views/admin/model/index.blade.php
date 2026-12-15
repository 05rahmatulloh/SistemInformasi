@extends('layouts.app')
@section('title', 'Model ML')
@section('heading', 'Model Prediksi (Machine Learning)')
@section('content')
<div class="mb-5">@include('partials.ml_status', ['status' => $status])</div>

<form method="POST" action="{{ route('admin.model.train') }}" class="mb-6 rounded-lg bg-white p-5 shadow-sm">
    @csrf
    <h2 class="mb-1 font-semibold">Latih ulang model</h2>
    <p class="mb-4 text-sm text-slate-600">Dataset latih = pelamar pada batch WP terpilih (fitur = nilai skala tiap kriteria, label = hasil WP). Dilatih: Backpropagation (MLP) dan Decision Tree.
        Minimal {{ $minimal }} pelamar. Model terbaik (F1 makro tertinggi) otomatis menjadi model aktif untuk Mode Pengguna.</p>
    <div class="grid gap-4 md:grid-cols-3">
        <div>
            <label class="block text-sm font-medium">Batch WP</label>
            <select name="batch_id" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                @forelse ($batches as $b)
                    <option value="{{ $b->id }}" @selected((string) old('batch_id') === (string) $b->id)>{{ $b->nama_batch }} ({{ $b->hasil_count }} pelamar)</option>
                @empty
                    <option value="">- belum ada batch WP -</option>
                @endforelse
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">Rasio split (latih:uji)</label>
            <select name="split" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                @foreach (['70:30' => '70:30', '80:20' => '80:20', 'keduanya' => 'Bandingkan keduanya (70:30 dan 80:20)'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('split', '80:20') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">random_state</label>
            <input type="number" min="0" name="random_state" value="{{ old('random_state') }}" required placeholder="mis. 3 digit terakhir NIM" class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
    </div>
    <button class="mt-4 rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700" @disabled($batches->isEmpty())>Latih model</button>
    <span class="ml-2 text-xs text-slate-500">Proses beberapa detik.</span>
</form>

<h2 class="mb-2 font-semibold">Riwayat pelatihan</h2>
<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Batch</th><th class="px-3 py-2">Model</th><th class="px-3 py-2">Split</th>
                <th class="px-3 py-2 text-right">random_state</th><th class="px-3 py-2 text-right">Akurasi</th><th class="px-3 py-2 text-right">F1 makro</th>
                <th class="px-3 py-2">Status</th><th class="px-3 py-2 text-right">Detail</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($riwayat as $e)
            <tr class="{{ $e->is_best ? 'bg-emerald-50' : '' }}">
                <td class="px-3 py-2 whitespace-nowrap">{{ $e->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-3 py-2">{{ $e->batch?->nama_batch }}</td>
                <td class="px-3 py-2">{{ $e->nama_tampil }}</td>
                <td class="px-3 py-2">{{ $e->rasio_split }}</td>
                <td class="px-3 py-2 text-right">{{ $e->random_state }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($e->accuracy, 4) }}</td>
                <td class="px-3 py-2 text-right">{{ number_format($e->f1_macro, 4) }}</td>
                <td class="px-3 py-2">@if ($e->is_best)<span class="rounded bg-emerald-600 px-2 py-0.5 text-xs text-white">Model aktif</span>@endif</td>
                <td class="px-3 py-2 text-right"><a href="{{ route('pimpinan.evaluasi.show', $e) }}" class="text-blue-600 hover:underline">Lihat</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="px-3 py-6 text-center text-slate-400">Belum ada pelatihan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
