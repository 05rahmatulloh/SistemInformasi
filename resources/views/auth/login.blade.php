<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - SPK Beasiswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
<form method="POST" action="{{ route('login.store') }}" class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
    @csrf
    <h1 class="text-lg font-semibold">SPK Beasiswa Fakultas</h1>
    <p class="mb-4 text-sm text-slate-500">Masuk untuk melanjutkan</p>

    @if ($errors->any())
        <div class="mb-3 rounded bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <label class="block text-sm font-medium">Email</label>
    <input type="email" name="email" value="{{ old('email') }}" required autofocus
           class="mb-3 mt-1 w-full rounded border px-3 py-2 text-sm">
    <label class="block text-sm font-medium">Password</label>
    <input type="password" name="password" required class="mb-3 mt-1 w-full rounded border px-3 py-2 text-sm">
    <label class="mb-4 flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
    <button class="w-full rounded bg-slate-900 py-2 text-sm text-white hover:bg-slate-700">Masuk</button>
    <a href="{{ route('prediksi') }}" class="mt-3 block text-center text-sm text-blue-600 hover:underline">Prediksi Cepat (tanpa login)</a>
</form>
</body>
</html>
