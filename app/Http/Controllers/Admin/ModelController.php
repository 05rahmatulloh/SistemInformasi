<?php
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
namespace App\Http\Controllers\Admin;

use App\Exceptions\MlException;
use App\Http\Controllers\Controller;
<<<<<<< HEAD
use App\Models\BatchPerhitungan;
use App\Models\ModelEvaluation;
use App\Services\MlClient;
use App\Services\ModelTrainingService;
use Illuminate\Http\Request;

class ModelController extends Controller
{
    public function __construct(private MlClient $ml, private ModelTrainingService $trainer) {}

    public function index()
    {
        return view('admin.model.index', [
            'status' => $this->ml->status(),
            'batches' => BatchPerhitungan::withCount('hasil')->latest()->get(),
            'riwayat' => ModelEvaluation::with('batch:id,nama_batch')->latest('id')->limit(30)->get(),
            'minimal' => (int) config('ml.min_records'),
        ]);
    }

    public function train(Request $request)
    {
        $data = $request->validate([
            'batch_id' => ['required', 'exists:batch_perhitungans,id'],
            'split' => ['required', 'in:70:30,80:20,keduanya'],
=======
use App\Models\{BatchPerhitungan, ModelEvaluation};
use App\Services\{MlClient, ModelTrainingService};
use Illuminate\Http\Request;

class ModelController extends Controller {
    public function __construct(private MlClient $ml, private ModelTrainingService $trainer) {}

    public function index() {
        return view('admin.model.index', [
            'status'   => $this->ml->status(),
            'batches'  => BatchPerhitungan::withCount('hasil')->latest()->get(),
            'riwayat'  => ModelEvaluation::with('batch:id,nama_batch')->latest('id')->limit(30)->get(),
            'minimal'  => (int) config('ml.min_records'),
        ]);
    }

    public function train(Request $request) {
        $data = $request->validate([
            'batch_id'     => ['required', 'exists:batch_perhitungans,id'],
            'split'        => ['required', 'in:70:30,80:20,keduanya'],
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
            'random_state' => ['required', 'integer', 'between:0,2147483647'],
        ], ['random_state.required' => 'Isi random_state (angka bulat, mis. 3 digit terakhir NIM).']);

        @set_time_limit(180);
        try {
            $hasil = $this->trainer->latih($request->user(), BatchPerhitungan::findOrFail($data['batch_id']), $data['split'], (int) $data['random_state']);
        } catch (MlException $e) {   // termasuk MlUnavailableException: layanan Python mati -> pesan, bukan error 500
            return back()->withInput()->withErrors(['ml' => $e->getMessage()]);
        }

        $aktif = collect($hasil['evaluations'])->firstWhere('is_best', true);
        $resp = redirect()->route('admin.model.index')->with('success', sprintf(
            'Pelatihan selesai. Model aktif: %s (split %s, F1 makro %.4f, akurasi %.4f).',
            $aktif?->nama_tampil, $aktif?->rasio_split, $aktif?->f1_macro, $aktif?->accuracy
        ));
<<<<<<< HEAD
        if ($hasil['peringatan']) {
            $resp->with('warning', implode(' | ', $hasil['peringatan']));
        }

=======
        if ($hasil['peringatan']) $resp->with('warning', implode(' | ', $hasil['peringatan']));
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return $resp;
    }
}
