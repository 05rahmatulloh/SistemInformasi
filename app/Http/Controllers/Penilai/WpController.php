<?php
namespace App\Http\Controllers\Penilai;

use App\Http\Controllers\Controller;
use App\Models\{Alternatif, BatchPerhitungan, Kriteria};
use App\Services\WpService;
use Illuminate\Http\Request;

class WpController extends Controller {
    public function __construct(private WpService $wp) {}

    public function index() {
        $batches = BatchPerhitungan::with('pembuat:id,name')->withCount('hasil')->latest()->get();
        $siap = Alternatif::count();
        return view('penilai.wp.index', compact('batches', 'siap'));
    }

    public function hitung(Request $request) {
        $data = $request->validate([
            'nama_batch' => ['required', 'string', 'max:100'],
            'mode' => ['required', 'in:persentil,manual'],
            'persen_layak' => ['required_if:mode,persentil', 'nullable', 'integer', 'between:1,99'],
            'persen_dipertimbangkan' => ['nullable', 'integer', 'between:0,98'],
            'threshold_layak' => ['required_if:mode,manual', 'nullable', 'numeric', 'gt:0', 'lt:1'],
            'threshold_dipertimbangkan' => ['nullable', 'numeric', 'gt:0', 'lt:1'],
        ]);

        try {
            $batch = $this->wp->jalankan($request->user(), $data['nama_batch'], $data);
        } catch (\DomainException|\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['hitung' => $e->getMessage()]);
        }

        $resp = redirect()->route('penilai.wp.show', $batch)->with('success', 'Perhitungan WP selesai dan tersimpan sebagai batch baru.');
        if ($this->wp->dilewati) {
            $n = count($this->wp->dilewati);
            $resp->with('warning', "$n pelamar dilewati karena nilai belum lengkap: ".implode(', ', array_slice($this->wp->dilewati, 0, 10)).($n > 10 ? ', ...' : ''));
        }
        return $resp;
    }

    public function show(BatchPerhitungan $batch) {
        $d = $this->wp->detail($batch->load('pembuat:id,name'));
        $jumlahLabel = collect($d['alternatifs'])->countBy('label');
        return view('penilai.wp.show', compact('batch', 'd', 'jumlahLabel'));
    }

    /** Hanya admin (route di grup admin). Batch yang sudah dipakai evaluasi model tidak boleh dihapus. */
    public function destroy(BatchPerhitungan $batch) {
        if ($batch->evaluations()->exists()) {
            return back()->withErrors(['delete' => 'Batch sudah dipakai untuk pelatihan model, tidak dapat dihapus.']);
        }
        $batch->delete();
        return redirect()->route('penilai.wp.index')->with('success', 'Batch dihapus.');
    }

    /** Kalkulator WP tanpa menyimpan: pilih pelamar + (opsional) ubah bobot, untuk mencocokkan hitungan manual. */
    public function simulasi() {
        return view('penilai.wp.simulasi', $this->dataSimulasi() + ['d' => null]);
    }

    public function simulasiHitung(Request $request) {
        $kriterias = Kriteria::aktif()->get();
        $rules = ['alternatif_id' => ['required', 'array', 'min:2'], 'alternatif_id.*' => ['integer', 'exists:alternatifs,id']];
        foreach ($kriterias as $k) $rules["bobot.{$k->id}"] = ['required', 'numeric', 'gt:0'];
        $request->validate($rules, ['alternatif_id.min' => 'Pilih minimal 2 pelamar.', 'alternatif_id.required' => 'Pilih minimal 2 pelamar.']);

        try {
            [$kri, $alts] = $this->wp->susunInput($request->input('alternatif_id'), $request->input('bobot'));
            if (count($alts) < 2) throw new \DomainException('Minimal 2 pelamar terpilih harus bernilai lengkap.');
            $d = $this->wp->hitung($kri, $alts);
        } catch (\DomainException|\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['hitung' => $e->getMessage()]);
        }
        return view('penilai.wp.simulasi', $this->dataSimulasi() + ['d' => $d, 'dilewati' => $this->wp->dilewati]);
    }

    private function dataSimulasi(): array {
        return ['kriterias' => Kriteria::aktif()->get(), 'alternatifs' => Alternatif::orderBy('nim')->get(['id', 'nim', 'nama_mahasiswa']), 'dilewati' => []];
    }
}
