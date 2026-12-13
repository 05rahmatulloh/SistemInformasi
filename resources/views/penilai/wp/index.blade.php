@extends('layouts.app')
@section('title', 'Perhitungan WP')
@section('heading', 'Perhitungan Weighted Product')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm text-slate-600">Hanya pelamar dengan nilai lengkap untuk semua kriteria aktif yang ikut dihitung.</p>
    <a href="{{ route('penilai.wp.simulasi') }}" class="text-sm text-blue-600 hover:underline">Kalkulator WP (cocokkan hitungan manual, tidak disimpan) &rarr;</a>
</div>

<form method="POST" action="{{ route('penilai.wp.hitung') }}" class="mb-6 rounded-lg bg-white p-5 shadow-sm">
    @csrf
    <h2 class="mb-3 font-semibold">Hitung batch baru</h2>
    <div class="grid gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium">Nama batch</label>
            <input name="nama_batch" value="{{ old('nama_batch', 'Seleksi '.now()->format('d M Y H:i')) }}" required class="mt-1 w-full max-w-md rounded border px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium">Cara menentukan label</label>
            <select name="mode" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                <option value="persentil" @selected(old('mode', 'persentil') === 'persentil')>Persentil peringkat (disarankan)</option>
                <option value="manual" @selected(old('mode') === 'manual')>Ambang nilai V manual</option>
            </select>
            <p class="mt-1 text-xs text-slate-500">Nilai V bergantung pada jumlah pelamar (ΣV = 1), sehingga persentil lebih stabil dan kelas lebih seimbang untuk pelatihan model.</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-medium">% Layak (teratas)</label>
                <input type="number" min="1" max="99" name="persen_layak" value="{{ old('persen_layak', 30) }}" class="mt-1 w-full rounded border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium">% Dipertimbangkan</label>
                <input type="number" min="0" max="98" name="persen_dipertimbangkan" value="{{ old('persen_dipertimbangkan', 30) }}" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">0 = hanya 2 kelas.</p>
            </div>
            <div>
                <label class="block text-sm font-medium">Ambang V Layak</label>
                <input type="number" step="0.000001" name="threshold_layak" value="{{ old('threshold_layak') }}" placeholder="mode manual" class="mt-1 w-full rounded border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium">Ambang V Dipertimbangkan</label>
                <input type="number" step="0.000001" name="threshold_dipertimbangkan" value="{{ old('threshold_dipertimbangkan') }}" placeholder="kosong = 2 kelas" class="mt-1 w-full rounded border px-3 py-2 text-sm">
            </div>
        </div>
    </div>
    <button class="mt-4 rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Hitung &amp; simpan</button>
</form>

<h2 class="mb-2 font-semibold">Riwayat batch</h2>
<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-2">Batch</th><th class="px-4 py-2">Waktu</th><th class="px-4 py-2 text-center">Pelamar</th>
                <th class="px-4 py-2 text-right">Ambang Layak</th><th class="px-4 py-2 text-right">Ambang Dipert.</th>
                <th class="px-4 py-2">Oleh</th><th class="px-4 py-2 text-right">Aksi</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($batches as $b)
            <tr>
                <td class="px-4 py-2">{{ $b->nama_batch }}</td>
                <td class="px-4 py-2 whitespace-nowrap">{{ $b->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-2 text-center">{{ $b->hasil_count }}</td>
                <td class="px-4 py-2 text-right">{{ number_format($b->threshold_layak, 6, '.', '') }}</td>
                <td class="px-4 py-2 text-right">{{ $b->threshold_dipertimbangkan !== null ? number_format($b->threshold_dipertimbangkan, 6, '.', '') : '-' }}</td>
                <td class="px-4 py-2">{{ $b->pembuat?->name }}</td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('penilai.wp.show', $b) }}" class="text-blue-600 hover:underline">Lihat langkah</a>
                    @if (auth()->user()->role === 'admin')
                        <form method="POST" action="{{ route('admin.wp.destroy', $b) }}" class="inline" onsubmit="return confirm('Hapus batch ini?')">
                            @csrf @method('DELETE')
                            <button class="ml-3 text-red-600 hover:underline">Hapus</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Belum ada perhitungan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
