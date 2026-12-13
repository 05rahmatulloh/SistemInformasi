@extends('layouts.app')
@section('title', $batch->nama_batch)
@section('heading', 'Langkah Perhitungan WP: ' . $batch->nama_batch)
@section('content')
<a href="{{ route('penilai.wp.index') }}" class="mb-4 inline-block text-sm text-blue-600 hover:underline">&larr; Kembali</a>

<div class="mb-6 grid gap-3 sm:grid-cols-4">
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Dihitung</div>
        <div class="text-sm font-medium">{{ $batch->created_at->format('d/m/Y H:i') }}</div><div class="text-xs text-slate-500">oleh {{ $batch->pembuat?->name }}</div></div>
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Ambang Layak (V &ge;)</div>
        <div class="text-lg font-semibold">{{ number_format($batch->threshold_layak, 6, '.', '') }}</div></div>
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Ambang Dipertimbangkan (V &ge;)</div>
        <div class="text-lg font-semibold">{{ $batch->threshold_dipertimbangkan !== null ? number_format($batch->threshold_dipertimbangkan, 6, '.', '') : '-' }}</div></div>
    <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Sebaran label</div>
        <div class="text-sm">Layak {{ $jumlahLabel['Layak'] ?? 0 }} &middot; Dipert. {{ $jumlahLabel['Dipertimbangkan'] ?? 0 }} &middot; Tidak {{ $jumlahLabel['Tidak Layak'] ?? 0 }}</div></div>
</div>

@include('penilai.wp._steps', ['d' => $d])
<p class="text-xs text-slate-500">Langkah ditampilkan dari snapshot bobot dan nilai saat batch dihitung, sehingga tetap cocok walau penilaian atau bobot diubah sesudahnya.</p>
@endsection
