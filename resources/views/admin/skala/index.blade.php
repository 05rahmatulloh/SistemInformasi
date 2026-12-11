@extends('layouts.app')
@section('title', 'Skala ' . $kriteria->kode_kriteria)
@section('heading', 'Skala Penilaian: ' . $kriteria->kode_kriteria . ' - ' . $kriteria->nama_kriteria)
@section('content')
<a href="{{ route('admin.kriteria.index') }}" class="mb-4 inline-block text-sm text-blue-600 hover:underline">&larr; Kembali ke kriteria</a>

<form method="POST" action="{{ route('admin.kriteria.skala.store', $kriteria) }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
    @csrf
    <div>
        <label class="block text-xs font-medium">Nilai skala (&gt; 0)</label>
        <input type="number" step="0.01" min="0.01" name="nilai_skala" value="{{ old('nilai_skala') }}" required class="mt-1 w-28 rounded border px-3 py-1.5 text-sm">
    </div>
    <div class="flex-1 min-w-48">
        <label class="block text-xs font-medium">Deskripsi rentang</label>
        <input name="deskripsi_rentang" value="{{ old('deskripsi_rentang') }}" required maxlength="150" placeholder="mis. 3.26 - 3.50"
               class="mt-1 w-full rounded border px-3 py-1.5 text-sm">
    </div>
    <button class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">+ Tambah</button>
</form>

<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-2">Nilai</th><th class="px-4 py-2">Deskripsi rentang</th><th class="px-4 py-2 text-center">Dipakai</th><th class="px-4 py-2 text-right">Aksi</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($skalas as $s)
            <tr>
                <td class="px-4 py-2" colspan="2">
                    <form method="POST" action="{{ route('admin.kriteria.skala.update', [$kriteria, $s]) }}" class="flex gap-3" id="f{{ $s->id }}">
                        @csrf @method('PUT')
                        <input type="number" step="0.01" min="0.01" name="nilai_skala" value="{{ $s->nilai_skala + 0 }}" class="w-28 rounded border px-2 py-1 text-sm">
                        <input name="deskripsi_rentang" value="{{ $s->deskripsi_rentang }}" maxlength="150" class="flex-1 rounded border px-2 py-1 text-sm">
                        <button class="rounded border px-3 py-1 text-xs hover:bg-slate-100">Simpan</button>
                    </form>
                </td>
                <td class="px-4 py-2 text-center">{{ $dipakai[$s->id] ?? 0 }}x</td>
                <td class="px-4 py-2 text-right">
                    <form method="POST" action="{{ route('admin.kriteria.skala.destroy', [$kriteria, $s]) }}" class="inline" onsubmit="return confirm('Hapus skala ini?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada skala. Tambahkan minimal 2 tingkat agar penilai bisa memilih.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="mt-3 text-xs text-slate-500">Nilai skala yang dipilih penilai menjadi Xij pada rumus Si = Π(Xij)^Wj, sehingga harus bernilai positif.</p>
@endsection
