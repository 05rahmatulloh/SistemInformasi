<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SPK Beasiswa') - SPK Beasiswa Fakultas</title>
    {{-- CDN dipakai agar langsung jalan. Untuk produksi, ganti dengan Vite + Tailwind. --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800">
@php
    $role = auth()->user()->role;
    // [label, nama route, role yang boleh, pola route aktif]
    $menu = [
        ['Dashboard', 'dashboard', ['admin','penilai','pimpinan'], 'dashboard'],
        ['Manajemen User', 'admin.users.index', ['admin'], 'admin.users.*'],
        ['Kriteria & Skala', 'admin.kriteria.index', ['admin'], 'admin.kriteria.*'],
        ['Data Pelamar', 'admin.alternatif.index', ['admin'], 'admin.alternatif.*'],
        ['Input Penilaian', 'penilai.alternatif.index', ['admin','penilai'], ['penilai.alternatif.*', 'penilai.nilai.*']],
        ['Import Penilaian', 'penilai.import.index', ['admin','penilai'], 'penilai.import.*'],
        ['Perhitungan WP', 'penilai.wp.index', ['admin','penilai'], 'penilai.wp.*'],
        ['Model ML', 'admin.model.index', ['admin'], 'admin.model.*'],
        ['Ringkasan', 'pimpinan.ringkasan', ['admin','pimpinan'], 'pimpinan.ringkasan'],
        ['Evaluasi Model', 'pimpinan.evaluasi.index', ['admin','pimpinan'], 'pimpinan.evaluasi.*'],
        ['Uji Banding Narasumber', 'pimpinan.perbandingan', ['admin','pimpinan'], 'pimpinan.perbandingan'],
        ['Prediksi Cepat', 'prediksi', ['admin','penilai','pimpinan'], 'prediksi*'],
        // Tahap berikutnya menambah menu: Kriteria, Alternatif, Penilaian, WP, Model ML, Evaluasi, dst.
    ];
    $roleLabel = ['admin' => 'Admin', 'penilai' => 'Penilai', 'pimpinan' => 'Pimpinan'][$role];
@endphp
<div class="min-h-screen md:flex">
    <aside class="md:w-64 bg-slate-900 text-slate-100 md:min-h-screen">
        <div class="px-5 py-4 border-b border-slate-700">
            <div class="font-semibold">SPK Beasiswa</div>
            <div class="text-xs text-slate-400">Seleksi Internal Fakultas</div>
        </div>
        <nav class="p-3 flex md:block gap-1 overflow-x-auto">
            @foreach ($menu as [$label, $route, $roles, $pattern])
                @if (in_array($role, $roles))
                    <a href="{{ route($route) }}"
                       class="block whitespace-nowrap rounded px-3 py-2 text-sm hover:bg-slate-800 {{ request()->routeIs(...(array) $pattern) ? 'bg-slate-800 font-medium' : '' }}">{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="flex-1 min-w-0">
        <header class="bg-white border-b px-5 py-3 flex items-center justify-between">
            <h1 class="font-semibold">@yield('heading')</h1>
            <div class="flex items-center gap-3 text-sm">
                <span>{{ auth()->user()->name }} <span class="ml-1 rounded bg-slate-100 px-2 py-0.5 text-xs">{{ $roleLabel }}</span></span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded border px-3 py-1 hover:bg-slate-100">Keluar</button>
                </form>
            </div>
        </header>
        <main class="p-5">
            @if (session('success'))
                <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-4 rounded border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-800">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
