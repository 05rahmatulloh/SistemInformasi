@extends('layouts.app')
@section('title', 'Kriteria')
@section('heading', 'Kriteria & Skala Penilaian')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-sm text-slate-600">Σ bobot kriteria aktif: <b>{{ rtrim(rtrim(number_format($totalAktif, 4), '0'), '.') }}</b>
        (kolom Wj = bobot yang sudah dinormalisasi, dipakai langsung oleh perhitungan WP).</p>
    <a href="{{ route('admin.kriteria.create') }}" class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">+ Tambah Kriteria</a>
</div>

<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-2">Kode</th><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Jenis</th>
                <th class="px-4 py-2 text-right">Bobot</th><th class="px-4 py-2 text-right">Wj</th>
                <th class="px-4 py-2 text-center">Skala</th><th class="px-4 py-2">Status</th><th class="px-4 py-2 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($kriterias as $k)
            <tr class="{{ $k->is_active ? '' : 'text-slate-400' }}">
                <td class="px-4 py-2 font-medium">{{ $k->kode_kriteria }}</td>
                <td class="px-4 py-2">{{ $k->nama_kriteria }}</td>
                <td class="px-4 py-2">
                    <span class="rounded px-2 py-0.5 text-xs {{ $k->jenis === 'benefit' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $k->jenis }}</span>
                </td>
                <td class="px-4 py-2 text-right">{{ rtrim(rtrim(number_format($k->bobot, 4), '0'), '.') }}</td>
                <td class="px-4 py-2 text-right">
                    {{ $k->is_active && $totalAktif > 0 ? number_format($k->bobot / $totalAktif, 4) : '-' }}
                </td>
                <td class="px-4 py-2 text-center">
                    @if ($k->skala_penilaians_count === 0)
                        <span class="rounded bg-red-100 px-2 py-0.5 text-xs text-red-700">belum ada</span>
                    @else {{ $k->skala_penilaians_count }} @endif
                </td>
                <td class="px-4 py-2">{{ $k->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('admin.kriteria.skala.index', $k) }}" class="text-blue-600 hover:underline">Skala</a>
                    <a href="{{ route('admin.kriteria.edit', $k) }}" class="ml-3 text-blue-600 hover:underline">Ubah</a>
                    <form method="POST" action="{{ route('admin.kriteria.toggle', $k) }}" class="inline">
                        @csrf @method('PATCH')
                        <button class="ml-3 hover:underline">{{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.kriteria.destroy', $k) }}" class="inline"
                          onsubmit="return confirm('Hapus kriteria {{ $k->kode_kriteria }} beserta skalanya?')">
                        @csrf @method('DELETE')
                        <button class="ml-3 text-red-600 hover:underline">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Belum ada kriteria.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="mt-3 text-xs text-slate-500">Mengubah bobot/jenis tidak mengubah hasil perhitungan lama: setiap batch WP menyimpan snapshot bobotnya sendiri.</p>
@endsection
