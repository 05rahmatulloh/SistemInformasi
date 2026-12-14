<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prediksi Kelayakan Beasiswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 p-4">
<div class="mx-auto max-w-xl">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-lg font-semibold">Prediksi Kelayakan Beasiswa</h1>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="text-sm text-blue-600 hover:underline">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}</a>
    </div>

    @if (! $aktif)
        <div class="rounded-lg bg-white p-6 text-center text-slate-600 shadow">Layanan prediksi belum siap karena model belum dilatih. Silakan coba lagi nanti.</div>
    @else
        @if ($galat)
            <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $galat }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        @if ($hasil)
            <div class="mb-4 rounded-lg bg-white p-5 shadow">
                <div class="text-sm text-slate-500">Hasil prediksi</div>
                <div class="mt-1 text-2xl font-semibold {{ $hasil['label'] === 'Layak' ? 'text-emerald-700' : ($hasil['label'] === 'Dipertimbangkan' ? 'text-amber-700' : 'text-slate-700') }}">{{ $hasil['label'] }}</div>
                <div class="text-sm text-slate-600">Tingkat keyakinan {{ number_format($hasil['probability'] * 100, 1) }}%</div>
                <div class="mt-3 space-y-1">
                    @foreach ($hasil['probabilities'] as $lbl => $p)
                        <div class="flex items-center gap-2 text-xs"><span class="w-28">{{ $lbl }}</span>
                            <span class="h-2 flex-1 rounded bg-slate-100"><span class="block h-2 rounded bg-slate-700" style="width: {{ round($p * 100) }}%"></span></span>
                            <span class="w-10 text-right">{{ number_format($p * 100, 0) }}%</span></div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Prediksi ini bersifat pendukung dan bukan keputusan final panitia seleksi.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('prediksi.hitung') }}" class="rounded-lg bg-white p-5 shadow">
            @csrf
            <p class="mb-4 text-sm text-slate-600">Pilih nilai pelamar pada setiap kriteria. Anda tidak perlu mengisi bobot.</p>
            <div class="grid gap-4">
                @foreach ($kriterias as $k)
                    <div>
                        <label class="block text-sm font-medium">{{ $k->nama_kriteria }}</label>
                        <select name="skala[{{ $k->id }}]" required class="mt-1 w-full rounded border px-3 py-2 text-sm">
                            <option value="">- pilih -</option>
                            @foreach ($k->skalaPenilaians as $s)
                                <option value="{{ $s->id }}" @selected((string) old("skala.{$k->id}") === (string) $s->id)>{{ $s->deskripsi_rentang }} (nilai {{ $s->nilai_skala + 0 }})</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            <button class="mt-5 w-full rounded bg-slate-900 py-2 text-sm text-white hover:bg-slate-700">Prediksi</button>
        </form>
        <p class="mt-3 text-center text-xs text-slate-400">Model: {{ $aktif->nama_tampil }}, split {{ $aktif->rasio_split }}</p>
    @endif
</div>
</body>
</html>
