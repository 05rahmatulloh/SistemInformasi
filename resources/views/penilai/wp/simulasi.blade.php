@extends('layouts.app')
@section('title', 'Kalkulator WP')
@section('heading', 'Kalkulator WP (tidak disimpan)')
@section('content')
<a href="{{ route('penilai.wp.index') }}" class="mb-4 inline-block text-sm text-blue-600 hover:underline">&larr; Kembali</a>
<p class="mb-4 max-w-3xl text-sm text-slate-600">Pilih pelamar dan (jika perlu) ubah bobot, lalu bandingkan angka di sini dengan hitungan manual Anda. Hasil tidak disimpan dan tidak mengubah bobot kriteria.</p>

<form method="POST" action="{{ route('penilai.wp.simulasi.hitung') }}" class="mb-8 rounded-lg bg-white p-5 shadow-sm">
    @csrf
    <div class="grid gap-6 md:grid-cols-2">
        <div>
            <h2 class="mb-2 text-sm font-semibold">Bobot (wj)</h2>
            @foreach ($kriterias as $k)
                <div class="mb-2 flex items-center gap-3">
                    <label class="w-56 text-sm">{{ $k->kode_kriteria }} - {{ $k->nama_kriteria }} <span class="text-xs text-slate-500">({{ $k->jenis }})</span></label>
                    <input type="number" step="any" min="0.0001" name="bobot[{{ $k->id }}]" value="{{ old("bobot.{$k->id}", $k->bobot + 0) }}" required class="w-28 rounded border px-2 py-1 text-sm">
                </div>
            @endforeach
        </div>
        <div>
            <h2 class="mb-2 text-sm font-semibold">Pelamar (minimal 2)</h2>
            <div class="max-h-64 overflow-y-auto rounded border p-2 text-sm">
                @foreach ($alternatifs as $a)
                    <label class="flex items-center gap-2 py-0.5">
                        <input type="checkbox" name="alternatif_id[]" value="{{ $a->id }}" @checked(in_array($a->id, (array) old('alternatif_id', [])))>
                        {{ $a->nim }} - {{ $a->nama_mahasiswa }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>
    <button class="mt-4 rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Hitung</button>
</form>

@if ($d)
    @if (! empty($dilewati))
        <div class="mb-4 rounded bg-amber-50 p-3 text-sm text-amber-800">Dilewati (nilai belum lengkap): {{ implode(', ', $dilewati) }}</div>
    @endif
    @include('penilai.wp._steps', ['d' => $d])
@endif
@endsection
