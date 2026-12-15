<?php

namespace App\Http\Controllers\Pimpinan;

use App\Exports\MultiSheetExport;
use App\Exports\SheetArray;
use App\Http\Controllers\Controller;
use App\Models\Alternatif;
use App\Models\BatchPerhitungan;
use App\Models\ModelEvaluation;
use App\Services\ModelTrainingService;
use App\Services\PerbandinganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

/** GET /pimpinan/ekspor/{jenis}/{format}  jenis: seleksi|evaluasi|perbandingan, format: pdf|excel|csv */
class EksporController extends Controller
{
    public function __construct(private ModelTrainingService $trainer, private PerbandinganService $banding) {}

    public function __invoke(Request $request, string $jenis, string $format)
    {
        [$nama, $view, $data, $sheets] = match ($jenis) {
            'seleksi' => $this->seleksi($request),
            'evaluasi' => $this->evaluasi($request),
            'perbandingan' => $this->perbandingan(),
        };
        $data['dicetakOleh'] = $request->user()->name;
        $data['waktu'] = now()->format('d/m/Y H:i');

        return match ($format) {
            'pdf' => Pdf::loadView($view, $data)->setPaper('a4', $jenis === 'seleksi' ? 'portrait' : 'landscape')->download("$nama.pdf"),
            'excel' => Excel::download(new MultiSheetExport($sheets), "$nama.xlsx"),
            'csv' => Excel::download($sheets[0], "$nama.csv", ExcelType::CSV),   // CSV = lembar utama saja
        };
    }

    private function seleksi(Request $r): array
    {
        $batch = $r->filled('batch') ? BatchPerhitungan::find($r->batch) : BatchPerhitungan::latest('id')->first();
        abort_unless($batch, 404, 'Belum ada perhitungan WP.');
        $batch->load('pembuat:id,name');

        $snaps = $this->trainer->fiturSnapshots($batch);
        $total = array_sum(array_map(fn ($s) => (float) $s->bobot, $snaps)) ?: 1;
        $kriterias = array_map(fn ($s) => [
            'kode' => $s->kriteria->kode_kriteria, 'nama' => $s->kriteria->nama_kriteria, 'jenis' => $s->jenis,
            'bobot' => (float) $s->bobot, 'W' => (float) $s->bobot / $total, 'pangkat' => $s->jenis === 'cost' ? -(float) $s->bobot / $total : (float) $s->bobot / $total,
        ], $snaps);

        $hasil = $batch->hasil()->orderBy('alternatif_id')->with('alternatif:id,nim,nama_mahasiswa,prodi,semester')->get();
        $jumlahLabel = $hasil->countBy('label_kelayakan');

        $peringkat = $hasil->map(fn ($h) => [$h->peringkat, $h->alternatif->nim, $h->alternatif->nama_mahasiswa, $h->alternatif->prodi,
            $h->alternatif->semester, (float) $h->vektor_s, (float) $h->vektor_v, $h->label_kelayakan])->values()->all();
        $sheets = [
            new SheetArray('Peringkat', ['Peringkat', 'NIM', 'Nama', 'Prodi', 'Semester', 'Vektor S', 'Vektor V', 'Label'], $peringkat),
            new SheetArray('Kriteria', ['Kode', 'Nama', 'Jenis', 'Bobot wj', 'Wj (normalisasi)', 'Pangkat'],
                array_map(fn ($k) => [$k['kode'], $k['nama'], $k['jenis'], $k['bobot'], $k['W'], $k['pangkat']], $kriterias)),
            new SheetArray('Info', ['Keterangan', 'Nilai'], [
                ['Batch', $batch->nama_batch], ['Dihitung', $batch->created_at->format('d/m/Y H:i')], ['Oleh', $batch->pembuat?->name],
                ['Ambang V Layak', (float) $batch->threshold_layak], ['Ambang V Dipertimbangkan', $batch->threshold_dipertimbangkan],
                ['Layak', $jumlahLabel['Layak'] ?? 0], ['Dipertimbangkan', $jumlahLabel['Dipertimbangkan'] ?? 0], ['Tidak Layak', $jumlahLabel['Tidak Layak'] ?? 0],
            ]),
        ];

        return ["seleksi-batch-{$batch->id}", 'exports.seleksi', compact('batch', 'kriterias', 'hasil', 'jumlahLabel'), $sheets];
    }

    private function evaluasi(Request $r): array
    {
        $runId = $r->input('run', ModelEvaluation::runAktif());
        abort_unless($runId, 404, 'Belum ada pelatihan model.');
        $evals = ModelEvaluation::where('run_id', $runId)->with('kelas', 'batch:id,nama_batch')->orderBy('rasio_split')->orderBy('nama_model')->get();
        abort_if($evals->isEmpty(), 404, 'Pelatihan tidak ditemukan.');

        $alts = Alternatif::whereIn('id', $evals->flatMap(fn ($e) => collect($e->salah_klasifikasi ?? [])->pluck('id'))->unique())
            ->get(['id', 'nim', 'nama_mahasiswa'])->keyBy('id');
        $labels = $evals->first()->confusion_matrix['labels'] ?? [];

        $ringkas = $evals->map(fn ($e) => [$e->nama_tampil, $e->rasio_split, $e->random_state, $e->jumlah_data_latih, $e->jumlah_data_uji,
            $e->accuracy, $e->precision_macro, $e->recall_macro, $e->f1_macro, $e->is_best ? 'Ya' : ''])->all();
        $perKelas = [];
        $matriks = [];
        $salah = [];
        foreach ($evals as $e) {
            foreach ($e->kelas as $c) {
                $perKelas[] = [$e->nama_tampil, $e->rasio_split, $c->label, (float) $c->precision, (float) $c->recall, (float) $c->f1_score, $c->support];
            }
            foreach (($e->confusion_matrix['matrix'] ?? []) as $i => $row) {
                $matriks[] = array_merge([$e->nama_tampil, $e->rasio_split, $labels[$i] ?? $i], $row);
            }
            foreach (($e->salah_klasifikasi ?? []) as $s) {
                $a = $alts[$s['id']] ?? null;
                $salah[] = [$e->nama_tampil, $e->rasio_split, $a?->nim ?? ('#'.$s['id']), $a?->nama_mahasiswa, $s['aktual'], $s['prediksi'], (float) $s['keyakinan']];
            }
        }
        $sheets = [
            new SheetArray('Ringkasan Model', ['Model', 'Split', 'random_state', 'Data latih', 'Data uji', 'Accuracy', 'Precision (makro)', 'Recall (makro)', 'F1 (makro)', 'Model aktif'], $ringkas),
            new SheetArray('Per Kelas', ['Model', 'Split', 'Kelas', 'Precision', 'Recall', 'F1', 'Support'], $perKelas),
            new SheetArray('Confusion Matrix', array_merge(['Model', 'Split', 'Aktual'], array_map(fn ($l) => "Prediksi $l", $labels)), $matriks),
            new SheetArray('Data Salah', ['Model', 'Split', 'NIM', 'Nama', 'Aktual', 'Prediksi', 'Keyakinan'], $salah),
        ];

        return ['evaluasi-'.substr($runId, 0, 8), 'exports.evaluasi', compact('evals', 'alts', 'labels'), $sheets];
    }

    private function perbandingan(): array
    {
        $d = $this->banding->susun();
        abort_unless($d['aktif'] ?? null, 404, 'Belum ada model aktif.');
        $rows = array_map(fn ($b) => [$b['alt']->nim, $b['alt']->nama_mahasiswa, $b['manual'], $b['wp'], $b['prediksi'], $b['prob'],
            $b['cocok_model'] === null ? '' : ($b['cocok_model'] ? 'Ya' : 'Tidak'), $b['cocok_wp'] ? 'Ya' : 'Tidak'], array_values($d['baris']));
        $sheets = [
            new SheetArray('Perbandingan', ['NIM', 'Nama', 'Narasumber', 'Label WP', 'Prediksi model', 'Keyakinan', 'Model = narasumber', 'WP = narasumber'], $rows),
            new SheetArray('Ringkasan', ['Keterangan', 'Nilai'], [
                ['Model aktif', $d['aktif']->nama_tampil.' ('.$d['aktif']->rasio_split.')'], ['Jumlah data uji banding', $d['n']],
                ['Kecocokan model dengan narasumber (%)', $d['persenModel']], ['Kecocokan label WP dengan narasumber (%)', $d['persenWp']],
            ]),
        ];

        return ['uji-banding-narasumber', 'exports.perbandingan', $d, $sheets];
    }
}
