@php($k = $kriteria ?? null)
<div class="grid gap-4 max-w-lg">
    <div class="grid grid-cols-3 gap-3">
        <div>
            <label class="block text-sm font-medium">Kode</label>
            <input name="kode_kriteria" value="{{ old('kode_kriteria', $k?->kode_kriteria) }}" required maxlength="10" placeholder="C1"
                   class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
        <div class="col-span-2">
            <label class="block text-sm font-medium">Nama kriteria</label>
            <input name="nama_kriteria" value="{{ old('nama_kriteria', $k?->nama_kriteria) }}" required
                   class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
    </div>
    <div class="grid grid-cols-3 gap-3">
        <div>
            <label class="block text-sm font-medium">Jenis</label>
            <select name="jenis" class="mt-1 w-full rounded border px-3 py-2 text-sm">
                @foreach (['benefit' => 'Benefit (makin besar makin baik)', 'cost' => 'Cost (makin kecil makin baik)'] as $v => $l)
                    <option value="{{ $v }}" @selected(old('jenis', $k?->jenis) === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium">Bobot (wj)</label>
            <input type="number" step="0.0001" min="0.0001" name="bobot" value="{{ old('bobot', $k?->bobot) }}" required
                   class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium">Urutan</label>
            <input type="number" min="0" name="urutan" value="{{ old('urutan', $k?->urutan) }}" placeholder="otomatis"
                   class="mt-1 w-full rounded border px-3 py-2 text-sm">
        </div>
    </div>
    <p class="-mt-2 text-xs text-slate-500">Bobot tidak harus berjumlah 1; sistem menormalisasi otomatis: Wj = wj / Σwj.</p>
    <div>
        <label class="block text-sm font-medium">Keterangan</label>
        <textarea name="keterangan" rows="3" class="mt-1 w-full rounded border px-3 py-2 text-sm">{{ old('keterangan', $k?->keterangan) }}</textarea>
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Simpan</button>
        <a href="{{ route('admin.kriteria.index') }}" class="rounded border px-4 py-2 text-sm hover:bg-slate-100">Batal</a>
    </div>
</div>
