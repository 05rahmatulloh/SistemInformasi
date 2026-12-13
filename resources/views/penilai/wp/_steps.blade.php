{{-- $d = hasil WpService::hitung() / detail(); baris alternatif boleh punya kunci 'label' --}}
@php
    $f = fn ($v, $n = 6) => number_format($v, $n, '.', '');
    $kri = $d['kriterias'];
    $alts = $d['alternatifs'];
    $urut = collect($alts)->sortBy('peringkat')->values();
    $adaLabel = isset($alts[0]['label']);
    $th = 'px-3 py-2 text-right';
@endphp

<section class="mb-8">
    <h2 class="mb-2 font-semibold">Langkah 1: Normalisasi bobot  <span class="font-normal text-slate-500">Wj = wj / Σwj, pangkat (+) untuk benefit dan (−) untuk cost</span></h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2 text-left">Kriteria</th><th class="px-3 py-2 text-left">Jenis</th><th class="{{ $th }}">Bobot wj</th><th class="{{ $th }}">Wj</th><th class="{{ $th }}">Pangkat</th></tr>
            </thead>
            <tbody class="divide-y">
            @foreach ($kri as $k)
                <tr>
                    <td class="px-3 py-2">{{ $k['kode'] }} - {{ $k['nama'] }}</td>
                    <td class="px-3 py-2">{{ $k['jenis'] }}</td>
                    <td class="{{ $th }}">{{ rtrim(rtrim($f($k['bobot'], 4), '0'), '.') }}</td>
                    <td class="{{ $th }}">{{ $f($k['W']) }}</td>
                    <td class="{{ $th }}">{{ $k['pangkat'] >= 0 ? '+' : '−' }}{{ $f(abs($k['pangkat'])) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-medium">
                <tr><td class="px-3 py-2" colspan="2">Jumlah</td>
                    <td class="{{ $th }}">{{ rtrim(rtrim($f(array_sum(array_column($kri, 'bobot')), 4), '0'), '.') }}</td>
                    <td class="{{ $th }}">{{ $f(array_sum(array_column($kri, 'W'))) }}</td><td></td></tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="mb-8">
    <h2 class="mb-2 font-semibold">Langkah 2: Matriks nilai Xij <span class="font-normal text-slate-500">(nilai skala yang dipilih penilai)</span></h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2 text-left">NIM</th><th class="px-3 py-2 text-left">Nama</th>
                @foreach ($kri as $k)<th class="{{ $th }}">{{ $k['kode'] }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y">
            @foreach ($alts as $a)
                <tr><td class="px-3 py-2">{{ $a['nim'] }}</td><td class="px-3 py-2">{{ $a['nama'] }}</td>
                @foreach ($kri as $k)<td class="{{ $th }}">{{ $f($a['x'][$k['id']], 2) }}</td>@endforeach</tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="mb-8">
    <h2 class="mb-2 font-semibold">Langkah 3: Vektor S <span class="font-normal text-slate-500">Si = Π Xij<sup>pangkat</sup> (tiap kolom = Xij<sup>pangkat</sup>)</span></h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2 text-left">NIM</th>
                @foreach ($kri as $k)<th class="{{ $th }}">{{ $k['kode'] }}<sup>{{ $k['pangkat'] >= 0 ? '+' : '−' }}{{ $f(abs($k['pangkat']), 4) }}</sup></th>@endforeach
                <th class="{{ $th }}">Si</th></tr>
            </thead>
            <tbody class="divide-y">
            @foreach ($alts as $a)
                <tr><td class="px-3 py-2">{{ $a['nim'] }}</td>
                @foreach ($kri as $k)<td class="{{ $th }}">{{ $f($a['faktor'][$k['id']]) }}</td>@endforeach
                <td class="{{ $th }} font-medium">{{ $f($a['S']) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-medium">
                <tr><td class="px-3 py-2" colspan="{{ count($kri) + 1 }}">Σ S</td><td class="{{ $th }}">{{ $f($d['totalS']) }}</td></tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="mb-8">
    <h2 class="mb-2 font-semibold">Langkah 4: Vektor V dan peringkat <span class="font-normal text-slate-500">Vi = Si / ΣS</span></h2>
    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-2 text-left">Peringkat</th><th class="px-3 py-2 text-left">NIM</th><th class="px-3 py-2 text-left">Nama</th>
                    <th class="{{ $th }}">Si</th><th class="{{ $th }}">Vi</th>@if ($adaLabel)<th class="px-3 py-2 text-left">Label</th>@endif</tr>
            </thead>
            <tbody class="divide-y">
            @foreach ($urut as $a)
                <tr>
                    <td class="px-3 py-2 font-medium">{{ $a['peringkat'] }}</td>
                    <td class="px-3 py-2">{{ $a['nim'] }}</td><td class="px-3 py-2">{{ $a['nama'] }}</td>
                    <td class="{{ $th }}">{{ $f($a['S']) }}</td><td class="{{ $th }}">{{ $f($a['V'], 8) }}</td>
                    @if ($adaLabel)
                        <td class="px-3 py-2"><span class="rounded px-2 py-0.5 text-xs
                            {{ $a['label'] === 'Layak' ? 'bg-emerald-100 text-emerald-800' : ($a['label'] === 'Dipertimbangkan' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">{{ $a['label'] }}</span></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-medium">
                <tr><td class="px-3 py-2" colspan="4">Σ V (harus = 1)</td><td class="{{ $th }}">{{ $f(array_sum(array_column($alts, 'V')), 8) }}</td>@if ($adaLabel)<td></td>@endif</tr>
            </tfoot>
        </table>
    </div>
</section>
