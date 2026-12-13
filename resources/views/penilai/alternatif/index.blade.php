@extends('layouts.app')
@section('title', 'Input Penilaian')
@section('heading', 'Input Penilaian Pelamar')
@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Cari NIM/nama" class="rounded border px-3 py-1.5 text-sm">
    <select name="status" class="rounded border px-3 py-1.5 text-sm">
        <option value="">Semua pelamar</option>
        <option value="belum" @selected(request('status') === 'belum')>Nilai belum lengkap</option>
    </select>
    <button class="rounded border px-3 py-1.5 text-sm hover:bg-slate-100">Terapkan</button>
</form>

<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-2">NIM</th><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Prodi</th>
                <th class="px-4 py-2 text-center">Nilai terisi</th><th class="px-4 py-2 text-right">Aksi</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($alternatifs as $a)
            @php($lengkap = $jumlahKriteria > 0 && $a->nilai_count >= $jumlahKriteria)
            <tr>
                <td class="px-4 py-2">{{ $a->nim }}</td>
                <td class="px-4 py-2">{{ $a->nama_mahasiswa }}</td>
                <td class="px-4 py-2">{{ $a->prodi }}</td>
                <td class="px-4 py-2 text-center">
                    <span class="rounded px-2 py-0.5 text-xs {{ $lengkap ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $a->nilai_count }}/{{ $jumlahKriteria }}</span>
                </td>
                <td class="px-4 py-2 text-right">
                    <a href="{{ route('penilai.nilai.edit', $a) }}" class="text-blue-600 hover:underline">{{ $lengkap ? 'Ubah nilai' : 'Isi nilai' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Tidak ada pelamar.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $alternatifs->links() }}</div>
@endsection
