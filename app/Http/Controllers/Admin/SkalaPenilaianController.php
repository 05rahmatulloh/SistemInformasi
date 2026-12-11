<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SkalaRequest;
use App\Models\{Kriteria, Penilaian, SkalaPenilaian};

class SkalaPenilaianController extends Controller {
    public function index(Kriteria $kriteria) {
        $skalas = $kriteria->skalaPenilaians()->get();
        $dipakai = Penilaian::where('kriteria_id', $kriteria->id)
            ->selectRaw('skala_penilaian_id, count(*) as total')->groupBy('skala_penilaian_id')
            ->pluck('total', 'skala_penilaian_id');
        return view('admin.skala.index', compact('kriteria', 'skalas', 'dipakai'));
    }

    public function store(SkalaRequest $request, Kriteria $kriteria) {
        $kriteria->skalaPenilaians()->create($request->validated());
        return back()->with('success', 'Skala ditambahkan.');
    }

    public function update(SkalaRequest $request, Kriteria $kriteria, SkalaPenilaian $skala) {
        $this->pastikanMilik($kriteria, $skala);
        $skala->update($request->validated());
        return back()->with('success', 'Skala diperbarui.');
    }

    public function destroy(Kriteria $kriteria, SkalaPenilaian $skala) {
        $this->pastikanMilik($kriteria, $skala);
        if (Penilaian::where('skala_penilaian_id', $skala->id)->exists()) {
            return back()->withErrors(['delete' => 'Skala sudah dipakai pada penilaian, tidak dapat dihapus.']);
        }
        $skala->delete();
        return back()->with('success', 'Skala dihapus.');
    }

    private function pastikanMilik(Kriteria $kriteria, SkalaPenilaian $skala): void {
        abort_unless($skala->kriteria_id === $kriteria->id, 404);
    }
}
