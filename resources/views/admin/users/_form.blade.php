@php($u = $user ?? null)
<div class="grid gap-4 max-w-lg">
    <div>
        <label class="block text-sm font-medium">Nama</label>
        <input name="name" value="{{ old('name', $u?->name) }}" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium">Email</label>
        <input type="email" name="email" value="{{ old('email', $u?->email) }}" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium">Role</label>
        <select name="role" class="mt-1 w-full rounded border px-3 py-2 text-sm">
            @foreach (['admin' => 'Admin', 'penilai' => 'Penilai', 'pimpinan' => 'Pimpinan'] as $v => $l)
                <option value="{{ $v }}" @selected(old('role', $u?->role) === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-sm font-medium">Password {{ $u ? '(kosongkan jika tidak diubah)' : '' }}</label>
        <input type="password" name="password" {{ $u ? '' : 'required' }} class="mt-1 w-full rounded border px-3 py-2 text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium">Konfirmasi password</label>
        <input type="password" name="password_confirmation" class="mt-1 w-full rounded border px-3 py-2 text-sm">
    </div>
    <div class="flex gap-2">
        <button class="rounded bg-slate-900 px-4 py-2 text-sm text-white hover:bg-slate-700">Simpan</button>
        <a href="{{ route('admin.users.index') }}" class="rounded border px-4 py-2 text-sm hover:bg-slate-100">Batal</a>
    </div>
</div>
