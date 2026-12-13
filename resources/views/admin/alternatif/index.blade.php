@extends('layouts.app')
@section('title', 'Data Pelamar')
@section('heading', 'Data Pelamar Beasiswa (Alternatif)')
@section('content')

{{-- Ringkasan --}}
<div class="mb-4 grid gap-3 sm:grid-cols-3">
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <div class="text-xs text-slate-500">Total pelamar</div>
        <div class="text-2xl font-semibold">{{ $total }}</div>
        @if ($total < 60) <div class="mt-1 text-xs text-amber-700">Kebutuhan data latih: minimal 60.</div> @endif
    </div>
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <div class="text-xs text-slate-500">Data uji banding narasumber</div>
        <div class="text-2xl font-semibold">{{ $narasumber }}</div>
        @if ($narasumber < 10) <div class="mt-1 text-xs text-amber-700">Minimal 10 data untuk perbandingan.</div> @endif
    </div>
    <div class="rounded-lg bg-white p-4 shadow-sm">
        <div class="text-xs text-slate-500">Kriteria aktif</div>
        <div class="text-2xl font-semibold">{{ $jumlahKriteria }}</div>
    </div>
</div>

{{-- Import --}}
<div class="mb-4 rounded-lg bg-white p-4 shadow-sm">
    <form method="POST" action="{{ route('admin.alternatif.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
        @csrf
        <div>
            <label class="block text-sm font-medium">Import Excel / CSV</label>
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="mt-1 text-sm">
        </div>
        <button class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">Import</button>
        <a href="{{ route('admin.alternatif.template') }}" class="text-sm text-blue-600 hover:underline">Unduh template</a>
    </form>
    <p class="mt-2 text-xs text-slate-500">
        Kolom: <code>nim, nama_mahasiswa, prodi, semester, status_manual_narasumber</code> (kolom terakhir boleh kosong; isi Layak / Dipertimbangkan / Tidak Layak).
        NIM yang sudah ada akan diperbarui. Import bersifat semua-atau-tidak: satu baris salah membatalkan seluruh import.
    </p>
    @if (session('import_errors'))
        <div class="mt-3 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800">
            <div class="mb-1 font-medium">{{ session('import_error_total') }} kesalahan ditemukan:</div>
            <ul class="max-h-48 list-disc overflow-y-auto pl-5">
                @foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach
            </ul>
            @if (session('import_error_total') > 50)<div class="mt-1 text-xs">...dan {{ session('import_error_total') - 50 }} lainnya.</div>@endif
        </div>
    @endif
</div>

{{-- Filter --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari NIM/nama" class="rounded border px-3 py-1.5 text-sm">
        <select name="prodi" class="rounded border px-3 py-1.5 text-sm">
            <option value="">Semua prodi</option>
            @foreach ($prodis as $p)<option value="{{ $p }}" @selected(request('prodi') === $p)>{{ $p }}</option>@endforeach
        </select>
        <select name="narasumber" class="rounded border px-3 py-1.5 text-sm">
            <option value="">Semua status narasumber</option>
            <option value="terisi" @selected(request('narasumber') === 'terisi')>Sudah ada keputusan</option>
            <option value="kosong" @selected(request('narasumber') === 'kosong')>Belum ada</option>
        </select>
        <button class="rounded border px-3 py-1.5 text-sm hover:bg-slate-100">Terapkan</button>
    </form>
    <a href="{{ route('admin.alternatif.create') }}" class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">+ Tambah</a>
</div>

<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr>
                <th class="px-4 py-2">NIM</th><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Prodi</th>
                <th class="px-4 py-2 text-center">Smt</th><th class="px-4 py-2 text-center">Nilai</th>
                <th class="px-4 py-2">Narasumber</th><th class="px-4 py-2 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($alternatifs as $a)
            <tr>
                <td class="px-4 py-2">{{ $a->nim }}</td>
                <td class="px-4 py-2">{{ $a->nama_mahasiswa }}</td>
                <td class="px-4 py-2">{{ $a->prodi }}</td>
                <td class="px-4 py-2 text-center">{{ $a->semester }}</td>
                <td class="px-4 py-2 text-center">
                    <span class="{{ $a->penilaians_count >= $jumlahKriteria && $jumlahKriteria > 0 ? 'text-emerald-700' : 'text-amber-700' }}">{{ $a->penilaians_count }}/{{ $jumlahKriteria }}</span>
                </td>
                <td class="px-4 py-2">{{ $a->status_manual_narasumber ?? '-' }}</td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('admin.alternatif.edit', $a) }}" class="text-blue-600 hover:underline">Ubah</a>
                    <form method="POST" action="{{ route('admin.alternatif.destroy', $a) }}" class="inline" onsubmit="return confirm('Hapus pelamar ini beserta nilainya?')">
                        @csrf @method('DELETE')
                        <button class="ml-3 text-red-600 hover:underline">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Belum ada data. Import file atau tambah manual.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $alternatifs->links() }}</div>

{{-- Zona berbahaya --}}
<details class="mt-8 rounded-lg border border-red-200 bg-white p-4 text-sm">
    <summary class="cursor-pointer font-medium text-red-700">Kosongkan seluruh data pelamar</summary>
    <p class="mt-2 text-slate-600">Menghapus semua pelamar beserta nilai dan hasil WP-nya. Berguna untuk membuang data dummy sebelum mengimpor data asli. Tidak dapat dibatalkan.</p>
    <form method="POST" action="{{ route('admin.alternatif.destroy-all') }}" class="mt-3 flex flex-wrap gap-2">
        @csrf @method('DELETE')
        <input name="konfirmasi" placeholder="Ketik: HAPUS SEMUA" class="rounded border px-3 py-1.5 text-sm">
        <button class="rounded bg-red-600 px-4 py-1.5 text-white hover:bg-red-700">Kosongkan</button>
    </form>
</details>
@endsection
