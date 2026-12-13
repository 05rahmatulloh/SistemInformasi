@php($a = $alternatif ?? null)
<div class="grid gap-4 max-w-lg">
    <div class="grid grid-cols-3 gap-3">
        <div class="col-span-1">
            <label class="block text-sm font-medium">NIM</label>
            <input name="nim" value="{{ old('nim', $a?->nim) }}" required maxlength="20" class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
        <div class="col-span-2">
            <label class="block text-sm font-medium">Nama mahasiswa</label>
            <input name="nama_mahasiswa" value="{{ old('nama_mahasiswa', $a?->nama_mahasiswa) }}" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
    </div>
    <div class="grid grid-cols-3 gap-3">
        <div class="col-span-2">
            <label class="block text-sm font-medium">Program studi</label>
            <input name="prodi" value="{{ old('prodi', $a?->prodi) }}" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium">Semester</label>
            <input type="number" min="1" max="14" name="semester" value="{{ old('semester', $a?->semester) }}" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium">Keputusan manual narasumber <span class="font-normal text-slate-500">(opsional, untuk uji banding &ge; 10 data)</span></label>
        <select name="status_manual_narasumber" class="mt-1 w-full rounded border px-3 py-2 text-sm">
            <option value="">- belum ada -</option>
            @foreach (['Layak', 'Dipertimbangkan', 'Tidak Layak'] as $s)
                <option value="{{ $s }}" @selected(old('status_manual_narasumber', $a?->status_manual_narasumber) === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Simpan</button>
        <a href="{{ route('admin.alternatif.index') }}" class="rounded border px-4 py-2 text-sm hover:bg-slate-100">Batal</a>
    </div>
</div>
