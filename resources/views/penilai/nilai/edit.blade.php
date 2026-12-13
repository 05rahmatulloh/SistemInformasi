@extends('layouts.app')
@section('title', 'Nilai ' . $alternatif->nim)
@section('heading', 'Penilaian: ' . $alternatif->nama_mahasiswa . ' (' . $alternatif->nim . ')')
@section('content')
<a href="{{ route('penilai.alternatif.index') }}" class="mb-4 inline-block text-sm text-blue-600 hover:underline">&larr; Kembali ke daftar</a>

@if ($kriterias->isEmpty())
    <div class="rounded bg-amber-50 p-4 text-sm text-amber-800">Belum ada kriteria aktif. Minta admin menambahkan kriteria dan skalanya.</div>
@else
<form method="POST" action="{{ route('penilai.nilai.update', $alternatif) }}" class="max-w-2xl rounded-lg bg-white p-5 shadow-sm">
    @csrf @method('PUT')
    <p class="mb-4 text-sm text-slate-600">{{ $alternatif->prodi }}, semester {{ $alternatif->semester }}. Pilih skala untuk setiap kriteria.</p>
    <div class="grid gap-5">
    @foreach ($kriterias as $k)
        @php($sel = old("skala.{$k->id}", $nilai[$k->id]->skala_penilaian_id ?? null))
        <div>
            <label class="block text-sm font-medium">{{ $k->kode_kriteria }} - {{ $k->nama_kriteria }}
                <span class="ml-1 rounded px-2 py-0.5 text-xs {{ $k->jenis === 'benefit' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $k->jenis }}</span>
                <span class="text-xs font-normal text-slate-500">Wj = {{ $total > 0 ? number_format($k->bobot / $total, 4) : '-' }}</span>
            </label>
            @if ($k->skalaPenilaians->isEmpty())
                <div class="mt-1 text-sm text-red-600">Kriteria ini belum punya skala. Hubungi admin.</div>
            @else
                <div class="mt-1 grid gap-2 sm:grid-cols-2">
                    <select name="skala[{{ $k->id }}]" required class="rounded border px-3 py-2 text-sm">
                        <option value="">- pilih skala -</option>
                        @foreach ($k->skalaPenilaians as $s)
                            <option value="{{ $s->id }}" @selected((string) $sel === (string) $s->id)>{{ $s->nilai_skala + 0 }} - {{ $s->deskripsi_rentang }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="any" name="nilai_aktual[{{ $k->id }}]" placeholder="Nilai asli (opsional, mis. IPK 3.62)"
                           value="{{ old("nilai_aktual.{$k->id}", isset($nilai[$k->id]) && $nilai[$k->id]->nilai_aktual !== null ? $nilai[$k->id]->nilai_aktual + 0 : '') }}"
                           class="rounded border px-3 py-2 text-sm">
                </div>
            @endif
        </div>
    @endforeach
    </div>
    <div class="mt-6 flex flex-wrap gap-2">
        <button class="rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Simpan</button>
        <button name="lanjut" value="1" class="rounded border px-4 py-2 text-sm hover:bg-slate-100">Simpan &amp; lanjut ke pelamar berikutnya</button>
    </div>
</form>
@endif
@endsection
