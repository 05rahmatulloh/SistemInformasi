<?php
<<<<<<< HEAD

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Models\BatchPerhitungan;
use App\Models\HasilWp;
use App\Models\ModelEvaluation;
use Illuminate\Http\Request;

class RingkasanController extends Controller
{
    public function __invoke(Request $request)
    {
=======
namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Models\{BatchPerhitungan, HasilWp, ModelEvaluation};
use Illuminate\Http\Request;

class RingkasanController extends Controller {
    public function __invoke(Request $request) {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $batches = BatchPerhitungan::latest()->get(['id', 'nama_batch', 'created_at']);
        $batch = $request->filled('batch') ? (BatchPerhitungan::find($request->batch) ?? $batches->first()) : $batches->first();
        $batch = $batch ? BatchPerhitungan::find($batch->id) : null;

<<<<<<< HEAD
        $ranking = null;
        $jumlahLabel = collect();
=======
        $ranking = null; $jumlahLabel = collect();
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        if ($batch) {
            $jumlahLabel = HasilWp::where('batch_perhitungan_id', $batch->id)->selectRaw('label_kelayakan, count(*) as total')
                ->groupBy('label_kelayakan')->pluck('total', 'label_kelayakan');
            $ranking = $batch->hasil()->orderBy('alternatif_id')->with('alternatif:id,nim,nama_mahasiswa,prodi')
                ->when($request->label, fn ($q, $l) => $q->where('label_kelayakan', $l))
                ->paginate(25)->withQueryString();
        }

        $aktif = ModelEvaluation::best()->first();
        $runId = ModelEvaluation::runAktif();
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return view('pimpinan.ringkasan', [
            'batches' => $batches, 'batch' => $batch, 'ranking' => $ranking, 'jumlahLabel' => $jumlahLabel,
            'aktif' => $aktif, 'grafik' => ModelEvaluation::dataGrafik($runId),
        ]);
    }
}
