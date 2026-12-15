<?php
<<<<<<< HEAD

namespace App\Http\Controllers;

use App\Exceptions\MlException;
use App\Models\Kriteria;
use App\Models\ModelEvaluation;
use App\Models\PredictionLog;
use App\Models\SkalaPenilaian;
use App\Services\MlClient;
use App\Services\ModelTrainingService;
=======
namespace App\Http\Controllers;

use App\Exceptions\MlException;
use App\Models\{Kriteria, ModelEvaluation, PredictionLog, SkalaPenilaian};
use App\Services\{MlClient, ModelTrainingService};
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Mode Pengguna: tanpa login, tanpa bobot. Pengguna hanya memilih nilai tiap kriteria. */
<<<<<<< HEAD
class PrediksiController extends Controller
{
    public function __construct(private MlClient $ml, private ModelTrainingService $trainer) {}

    private function konteks(): array
    {
        $aktif = ModelEvaluation::best()->with('batch')->first();
        if (! $aktif) {
            return ['aktif' => null, 'kriterias' => collect()];
        }

        $snaps = $this->trainer->fiturSnapshots($aktif->batch);
        $kriterias = Kriteria::with('skalaPenilaians')->whereIn('id', array_map(fn ($s) => $s->kriteria_id, $snaps))->get()->keyBy('id');

        return ['aktif' => $aktif, 'kriterias' => collect($snaps)->map(fn ($s) => $kriterias[$s->kriteria_id] ?? null)->filter()->values()];
    }

    public function show()
    {
        return view('prediksi.index', $this->konteks() + ['hasil' => null, 'galat' => null]);
    }

    public function hitung(Request $request)
    {
        $k = $this->konteks();
        if (! $k['aktif']) {
            return view('prediksi.index', $k + ['hasil' => null, 'galat' => null]);
        }
=======
class PrediksiController extends Controller {
    public function __construct(private MlClient $ml, private ModelTrainingService $trainer) {}

    private function konteks(): array {
        $aktif = ModelEvaluation::best()->with('batch')->first();
        if (! $aktif) return ['aktif' => null, 'kriterias' => collect()];

        $snaps = $this->trainer->fiturSnapshots($aktif->batch);
        $kriterias = Kriteria::with('skalaPenilaians')->whereIn('id', array_map(fn ($s) => $s->kriteria_id, $snaps))->get()->keyBy('id');
        return ['aktif' => $aktif, 'kriterias' => collect($snaps)->map(fn ($s) => $kriterias[$s->kriteria_id] ?? null)->filter()->values()];
    }

    public function show() {
        return view('prediksi.index', $this->konteks() + ['hasil' => null, 'galat' => null]);
    }

    public function hitung(Request $request) {
        $k = $this->konteks();
        if (! $k['aktif']) return view('prediksi.index', $k + ['hasil' => null, 'galat' => null]);
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1

        $rules = [];
        foreach ($k['kriterias'] as $kr) {
            $rules["skala.{$kr->id}"] = ['required', Rule::exists('skala_penilaians', 'id')->where('kriteria_id', $kr->id)];
        }
        $request->validate($rules, ['skala.*.required' => 'Pilih nilai untuk setiap kriteria.', 'skala.*.exists' => 'Pilihan tidak valid.']);

        $skala = SkalaPenilaian::whereIn('id', array_values($request->input('skala')))->get()->keyBy('id');
        $values = [];
<<<<<<< HEAD
        foreach ($k['kriterias'] as $kr) {
            $values[$kr->kode_kriteria] = (float) $skala[$request->input("skala.{$kr->id}")]->nilai_skala;
        }
=======
        foreach ($k['kriterias'] as $kr) $values[$kr->kode_kriteria] = (float) $skala[$request->input("skala.{$kr->id}")]->nilai_skala;
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1

        try {
            $hasil = $this->ml->predict($values);
        } catch (MlException $e) {
            return response()->view('prediksi.index', $k + ['hasil' => null, 'galat' => $e->getMessage()], 503);
        }

        PredictionLog::create([
            'model_evaluation_id' => $k['aktif']->id, 'input_values' => $values, 'label_prediksi' => $hasil['label'],
            'probabilitas' => $hasil['probability'], 'user_id' => $request->user()?->id, 'ip_address' => $request->ip(),
        ]);
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return view('prediksi.index', $k + ['hasil' => $hasil, 'galat' => null]);
    }
}
