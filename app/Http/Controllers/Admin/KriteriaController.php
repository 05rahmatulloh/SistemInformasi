<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KriteriaRequest;
use App\Models\Kriteria;

class KriteriaController extends Controller {
    public function index() {
        $kriterias = Kriteria::withCount('skalaPenilaians')->orderBy('urutan')->orderBy('id')->get();
        $totalAktif = $kriterias->where('is_active', true)->sum('bobot');
        return view('admin.kriteria.index', compact('kriterias', 'totalAktif'));
    }

    public function create() { return view('admin.kriteria.create'); }

    public function store(KriteriaRequest $request) {
        $data = $request->validated();
        $data['urutan'] = $data['urutan'] ?? ((int) Kriteria::max('urutan') + 1);
        $kriteria = Kriteria::create($data);
        return redirect()->route('admin.kriteria.skala.index', $kriteria)
            ->with('success', 'Kriteria dibuat. Lanjutkan dengan mengisi skala penilaiannya.');
    }

    public function edit(Kriteria $kriteria) { return view('admin.kriteria.edit', compact('kriteria')); }

    public function update(KriteriaRequest $request, Kriteria $kriteria) {
        $kriteria->update($request->validated());
        return redirect()->route('admin.kriteria.index')->with('success', 'Kriteria diperbarui.');
    }

    /** Aktif/nonaktif: kriteria nonaktif tidak ikut perhitungan WP, tetapi data penilaian tetap utuh. */
    public function toggle(Kriteria $kriteria) {
        $kriteria->update(['is_active' => ! $kriteria->is_active]);
        return back()->with('success', 'Kriteria '.$kriteria->kode_kriteria.($kriteria->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function destroy(Kriteria $kriteria) {
        if ($kriteria->penilaians()->exists()) {
            return back()->withErrors(['delete' => 'Kriteria sudah dipakai pada penilaian. Nonaktifkan saja agar data lama tetap aman.']);
        }
        if (\App\Models\BatchKriteriaSnapshot::where('kriteria_id', $kriteria->id)->exists()) {
            return back()->withErrors(['delete' => 'Kriteria tercatat pada batch perhitungan WP, tidak dapat dihapus. Nonaktifkan saja.']);
        }
        $kriteria->delete(); // skala ikut terhapus (cascade)
        return back()->with('success', 'Kriteria dihapus.');
    }
}
