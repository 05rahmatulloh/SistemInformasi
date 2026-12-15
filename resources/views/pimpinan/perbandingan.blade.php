@extends('layouts.app')
@section('title', 'Uji Banding Narasumber')
@section('heading', 'Perbandingan Prediksi Model dengan Keputusan Narasumber')
@section('content')
@if (! $aktif)
    <div class="rounded-lg bg-white p-6 text-center text-slate-500 shadow-sm">Belum ada model aktif. Admin perlu melatih model terlebih dahulu.</div>
@else
    @if ($galat)
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">{{ $galat }} Kolom prediksi belum dapat ditampilkan.</div>
    @endif
    @if ($totalManual < 10)
        <div class="mb-4 rounded border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-800">Baru {{ $totalManual }} pelamar memiliki keputusan narasumber. Tugas mensyaratkan minimal 10 data (isi lewat menu Data Pelamar).</div>
    @endif

<<<<<<< HEAD
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="font-medium">Ekspor perbandingan:</span>
        @foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'csv' => 'CSV'] as $f => $l)
            <a href="{{ route('pimpinan.ekspor', ['jenis' => 'perbandingan', 'format' => $f]) }}" class="rounded border px-3 py-1 hover:bg-slate-100">{{ $l }}</a>
        @endforeach
    </div>
=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
    <div class="mb-6 grid gap-3 sm:grid-cols-4">
        <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Data uji banding</div><div class="text-2xl font-semibold">{{ $n }}</div></div>
        <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Model sama dengan narasumber</div>
            <div class="text-2xl font-semibold">{{ $persenModel !== null ? $persenModel.'%' : '-' }}</div></div>
        <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Label WP sama dengan narasumber</div>
            <div class="text-2xl font-semibold">{{ $persenWp !== null ? $persenWp.'%' : '-' }}</div></div>
        <div class="rounded-lg bg-white p-4 shadow-sm"><div class="text-xs text-slate-500">Model aktif</div>
            <div class="text-sm font-medium">{{ $aktif->nama_tampil }}</div><div class="text-xs text-slate-500">split {{ $aktif->rasio_split }}</div></div>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2">NIM</th><th class="px-3 py-2">Nama</th><th class="px-3 py-2">Narasumber</th><th class="px-3 py-2">Label WP</th>
                    <th class="px-3 py-2">Prediksi model</th><th class="px-3 py-2 text-right">Keyakinan</th></tr>
            </thead>
            <tbody class="divide-y">
            @forelse ($baris as $b)
                <tr>
                    <td class="px-3 py-2">{{ $b['alt']->nim }}</td><td class="px-3 py-2">{{ $b['alt']->nama_mahasiswa }}</td>
                    <td class="px-3 py-2 font-medium">{{ $b['manual'] }}</td>
                    <td class="px-3 py-2 {{ $b['cocok_wp'] ? 'text-emerald-700' : 'text-red-600' }}">{{ $b['wp'] }} {{ $b['cocok_wp'] ? '✓' : '✗' }}</td>
                    <td class="px-3 py-2 {{ $b['cocok_model'] === null ? '' : ($b['cocok_model'] ? 'text-emerald-700' : 'text-red-600') }}">
                        {{ $b['prediksi'] ?? '-' }} {{ $b['cocok_model'] === null ? '' : ($b['cocok_model'] ? '✓' : '✗') }}</td>
                    <td class="px-3 py-2 text-right">{{ $b['prob'] !== null ? number_format($b['prob'], 4) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-6 text-center text-slate-400">Belum ada pelamar dengan keputusan narasumber pada batch yang dipakai model.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($dilewati)
        <p class="mt-3 text-xs text-slate-500">Dilewati karena tidak termasuk batch yang dipakai model: {{ implode(', ', $dilewati) }}</p>
    @endif
    <p class="mt-3 text-xs text-slate-500">Catatan: pelamar yang sama mungkin juga menjadi data latih model, sehingga kecocokan model bisa terlalu optimistis. Untuk evaluasi yang adil, andalkan metrik pada data uji di halaman Evaluasi Model.</p>
@endif
@endsection
