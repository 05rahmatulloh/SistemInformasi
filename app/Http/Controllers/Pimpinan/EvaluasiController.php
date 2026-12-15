<?php
<<<<<<< HEAD

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Models\Alternatif;
use App\Models\ModelEvaluation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluasiController extends Controller
{
    public function index(Request $request)
    {
=======
namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Models\{Alternatif, ModelEvaluation};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluasiController extends Controller {
    public function index(Request $request) {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $runs = ModelEvaluation::select('run_id', 'batch_perhitungan_id', DB::raw('max(id) as terakhir'), DB::raw('max(created_at) as waktu'))
            ->whereNotNull('run_id')->groupBy('run_id', 'batch_perhitungan_id')->orderByDesc('terakhir')->get();
        $runId = $request->input('run', ModelEvaluation::runAktif());

        $evaluations = $runId ? ModelEvaluation::where('run_id', $runId)->with('batch:id,nama_batch')->orderBy('rasio_split')->orderBy('nama_model')->get() : collect();
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return view('pimpinan.evaluasi.index', [
            'runs' => $runs, 'runId' => $runId, 'evaluations' => $evaluations, 'grafik' => ModelEvaluation::dataGrafik($runId),
        ]);
    }

<<<<<<< HEAD
    public function show(ModelEvaluation $evaluation)
    {
        $evaluation->load('kelas', 'batch:id,nama_batch');
        $salah = $evaluation->salah_klasifikasi ?? [];
        $alts = Alternatif::whereIn('id', collect($salah)->pluck('id'))->get(['id', 'nim', 'nama_mahasiswa'])->keyBy('id');

=======
    public function show(ModelEvaluation $evaluation) {
        $evaluation->load('kelas', 'batch:id,nama_batch');
        $salah = $evaluation->salah_klasifikasi ?? [];
        $alts = Alternatif::whereIn('id', collect($salah)->pluck('id'))->get(['id', 'nim', 'nama_mahasiswa'])->keyBy('id');
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return view('pimpinan.evaluasi.show', compact('evaluation', 'salah', 'alts'));
    }
}
