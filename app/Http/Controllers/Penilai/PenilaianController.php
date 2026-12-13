<?php
namespace App\Http\Controllers\Penilai;

use App\Http\Controllers\Controller;
use App\Models\{Alternatif, Kriteria, Penilaian};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenilaianController extends Controller {
    public function index(Request $request) {
        $ids = Kriteria::aktif()->pluck('id')->all();
        $alternatifs = Alternatif::query()
            ->withCount(['penilaians as nilai_count' => fn ($q) => $q->whereIn('kriteria_id', $ids)])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nim', 'like', "%$s%")->orWhere('nama_mahasiswa', 'like', "%$s%")))
            ->when($request->status === 'belum', fn ($q) => $q->whereHas('penilaians', fn ($p) => $p->whereIn('kriteria_id', $ids), '<', count($ids)))
            ->orderBy('nim')->paginate(20)->withQueryString();

        return view('penilai.alternatif.index', ['alternatifs' => $alternatifs, 'jumlahKriteria' => count($ids)]);
    }

    public function edit(Alternatif $alternatif) {
        $kriterias = Kriteria::aktif()->with('skalaPenilaians')->get();
        $total = $kriterias->sum('bobot');
        $nilai = $alternatif->penilaians()->get()->keyBy('kriteria_id');
        return view('penilai.nilai.edit', compact('alternatif', 'kriterias', 'nilai', 'total'));
    }

    public function update(Request $request, Alternatif $alternatif) {
        $kriterias = Kriteria::aktif()->get();
        $rules = []; $names = [];
        foreach ($kriterias as $k) {
            // skala yang dipilih wajib milik kriteria tersebut
            $rules["skala.{$k->id}"] = ['required', Rule::exists('skala_penilaians', 'id')->where('kriteria_id', $k->id)];
            $rules["nilai_aktual.{$k->id}"] = ['nullable', 'numeric', 'between:-9999999999,9999999999'];
            $names["skala.{$k->id}"] = "skala {$k->kode_kriteria}";
            $names["nilai_aktual.{$k->id}"] = "nilai aktual {$k->kode_kriteria}";
        }
        $request->validate($rules, ['skala.*.required' => 'Pilih skala untuk :attribute.', 'skala.*.exists' => 'Skala :attribute tidak valid.'], $names);

        DB::transaction(function () use ($request, $alternatif, $kriterias) {
            foreach ($kriterias as $k) {
                Penilaian::updateOrCreate(
                    ['alternatif_id' => $alternatif->id, 'kriteria_id' => $k->id],
                    ['skala_penilaian_id' => $request->input("skala.{$k->id}"),
                     'nilai_aktual' => $request->input("nilai_aktual.{$k->id}") ?: null,
                     'penilai_id' => $request->user()->id]
                );
            }
        });

        if ($request->has('lanjut')) {
            $ids = $kriterias->pluck('id')->all();
            $next = Alternatif::where('nim', '>', $alternatif->nim)
                ->whereHas('penilaians', fn ($p) => $p->whereIn('kriteria_id', $ids), '<', count($ids))
                ->orderBy('nim')->first();
            if ($next) return redirect()->route('penilai.nilai.edit', $next)->with('success', "Nilai {$alternatif->nim} tersimpan. Lanjut ke pelamar berikutnya.");
        }
        return redirect()->route('penilai.alternatif.index')->with('success', "Nilai {$alternatif->nim} tersimpan.");
    }
}
