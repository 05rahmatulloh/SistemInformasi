@extends('layouts.app')
@section('title', 'Import Penilaian')
@section('heading', 'Import Penilaian Massal')
@section('content')
<div class="mb-6 rounded-lg bg-white p-5 shadow-sm">
    <h2 class="mb-1 font-semibold">Import dari Excel / CSV</h2>
    <p class="mb-3 text-sm text-slate-600">Satu baris per pelamar: kolom <code>nim</code> dan satu kolom untuk setiap kriteria aktif
        (judul kolom = kode kriteria, isi = <b>nilai skala</b>, mis. 4). Unduh template agar kolom dan NIM sudah terisi.
        Semua-atau-tidak: satu baris salah membatalkan seluruh import.</p>
    <form method="POST" action="{{ route('penilai.import.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
        @csrf
        <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="text-sm">
        <button class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">Import</button>
        <a href="{{ route('penilai.import.template') }}" class="text-sm text-blue-600 hover:underline">Unduh template</a>
    </form>
    @if (session('import_errors'))
        <div class="mt-3 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800">
            <div class="mb-1 font-medium">{{ session('import_error_total') }} kesalahan ditemukan:</div>
            <ul class="max-h-48 list-disc overflow-y-auto pl-5">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
</div>

<div class="rounded-lg bg-white p-5 shadow-sm">
    <h2 class="mb-1 font-semibold">Isi nilai default per kriteria</h2>
    <p class="mb-4 text-sm text-slate-600">Berguna setelah menambah kriteria baru: semua pelamar yang <b>belum</b> bernilai pada kriteria itu diisi satu skala yang sama
        (tidak menimpa nilai yang sudah ada), lalu dikoreksi lewat import atau form per pelamar. Total pelamar: {{ $total }}.</p>
    <div class="grid gap-3 md:grid-cols-2">
    @foreach ($kriterias as $k)
        <form method="POST" action="{{ route('penilai.import.massal', $k) }}" class="rounded border p-3 text-sm">
            @csrf
            <div class="mb-2 font-medium">{{ $k->kode_kriteria }} - {{ $k->nama_kriteria }}
                <span class="ml-1 rounded px-2 py-0.5 text-xs {{ $kurang[$k->id] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $kurang[$k->id] }} pelamar belum bernilai</span></div>
            <div class="flex gap-2">
                <select name="skala_id" class="flex-1 rounded border px-2 py-1.5" @disabled(! $kurang[$k->id])>
                    <option value="">- pilih skala -</option>
                    @foreach ($k->skalaPenilaians as $s)<option value="{{ $s->id }}">{{ $s->nilai_skala + 0 }} - {{ $s->deskripsi_rentang }}</option>@endforeach
                </select>
                <button class="rounded border px-3 py-1.5 hover:bg-slate-100" @disabled(! $kurang[$k->id])>Terapkan</button>
            </div>
        </form>
    @endforeach
    </div>
</div>
@endsection
