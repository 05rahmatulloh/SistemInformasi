@extends('layouts.app')
@section('title', 'Manajemen User')
@section('heading', 'Manajemen User')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama/email" class="rounded border px-3 py-1.5 text-sm">
        <select name="role" class="rounded border px-3 py-1.5 text-sm">
            <option value="">Semua role</option>
            @foreach (['admin','penilai','pimpinan'] as $r)
                <option value="{{ $r }}" @selected(request('role') === $r)>{{ ucfirst($r) }}</option>
            @endforeach
        </select>
        <button class="rounded border px-3 py-1.5 text-sm hover:bg-slate-100">Cari</button>
    </form>
    <a href="{{ route('admin.users.create') }}" class="rounded bg-slate-900 px-4 py-1.5 text-sm text-white hover:bg-slate-700">+ Tambah</a>
</div>

<div class="overflow-x-auto rounded-lg bg-white shadow-sm">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-100 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-2">Nama</th><th class="px-4 py-2">Email</th><th class="px-4 py-2">Role</th><th class="px-4 py-2 text-right">Aksi</th></tr>
        </thead>
        <tbody class="divide-y">
        @forelse ($users as $u)
            <tr>
                <td class="px-4 py-2">{{ $u->name }}</td>
                <td class="px-4 py-2">{{ $u->email }}</td>
                <td class="px-4 py-2"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $u->role }}</span></td>
                <td class="px-4 py-2 text-right whitespace-nowrap">
                    <a href="{{ route('admin.users.edit', $u) }}" class="text-blue-600 hover:underline">Ubah</a>
                    @if ($u->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline"
                              onsubmit="return confirm('Hapus akun ini?')">
                            @csrf @method('DELETE')
                            <button class="ml-3 text-red-600 hover:underline">Hapus</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
