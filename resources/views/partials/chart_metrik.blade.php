{{-- $grafik = ModelEvaluation::dataGrafik(), $canvasId --}}
@if (count($grafik['labels']))
    <div class="rounded-lg bg-white p-4 shadow-sm"><canvas id="{{ $canvasId }}" height="110"></canvas></div>
    @once
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    @endonce
    <script>
        (function () {
            var warna = ['#0f172a', '#2563eb', '#16a34a', '#d97706'];
            var ds = @json($grafik['datasets']).map(function (d, i) { d.backgroundColor = warna[i % warna.length]; return d; });
            new Chart(document.getElementById('{{ $canvasId }}'), {
                type: 'bar',
                data: { labels: @json($grafik['labels']), datasets: ds },
                options: { responsive: true, scales: { y: { min: 0, max: 1 } }, plugins: { legend: { position: 'bottom' } } }
            });
        })();
    </script>
@else
    <div class="rounded-lg bg-white p-6 text-center text-sm text-slate-400 shadow-sm">Belum ada hasil pelatihan model.</div>
@endif
