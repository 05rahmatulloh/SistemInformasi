<?php

namespace App\Http\Controllers\Penilai;

use App\Exports\PenilaianTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\PenilaianImport;
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PenilaianImportController extends Controller
{
    public function index()
    {
        $kriterias = Kriteria::aktif()->with('skalaPenilaians')->get();
        $total = Alternatif::count();
        $terisi = Penilaian::selectRaw('kriteria_id, count(*) as c')->groupBy('kriteria_id')->pluck('c', 'kriteria_id');
        $kurang = $kriterias->mapWithKeys(fn ($k) => [$k->id => max(0, $total - ($terisi[$k->id] ?? 0))]);

        return view('penilai.import', compact('kriterias', 'kurang', 'total'));
    }

    public function template()
    {
        $kode = Kriteria::aktif()->pluck('kode_kriteria')->all();
        $pelamar = Alternatif::orderBy('nim')->get(['nim', 'nama_mahasiswa'])->map(fn ($a) => ['nim' => $a->nim, 'nama' => $a->nama_mahasiswa])->all();

        return Excel::download(new PenilaianTemplateExport($kode, $pelamar), 'template-penilaian.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120']], [
            'file.required' => 'Pilih file Excel/CSV terlebih dahulu.', 'file.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);
        $import = new PenilaianImport($request->user());
        Excel::import($import, $request->file('file'));

        if ($import->errors) {
            return back()->with('import_errors', array_slice($import->errors, 0, 50))->with('import_error_total', count($import->errors))
                ->withErrors(['file' => 'Import dibatalkan, tidak ada nilai yang disimpan. Perbaiki file lalu unggah ulang.']);
        }

        return redirect()->route('penilai.import.index')->with('success', "Import selesai: {$import->dibuat} nilai baru, {$import->diperbarui} diperbarui.");
    }

    /** Isi nilai default hanya untuk pelamar yang BELUM punya nilai pada kriteria ini (tidak menimpa nilai yang ada). */
    public function isiMassal(Request $request, Kriteria $kriteria)
    {
        abort_unless($kriteria->is_active, 404);
        $data = $request->validate(['skala_id' => ['required', Rule::exists('skala_penilaians', 'id')->where('kriteria_id', $kriteria->id)]],
            ['skala_id.required' => 'Pilih skala yang akan diterapkan.', 'skala_id.exists' => 'Skala tidak valid untuk kriteria ini.']);

        $ids = Alternatif::whereDoesntHave('penilaians', fn ($q) => $q->where('kriteria_id', $kriteria->id))->pluck('id');
        $now = now();
        $uid = $request->user()->id;
        DB::transaction(function () use ($ids, $kriteria, $data, $now, $uid) {
            foreach ($ids->chunk(500) as $chunk) {
                Penilaian::insert($chunk->map(fn ($id) => ['alternatif_id' => $id, 'kriteria_id' => $kriteria->id,
                    'skala_penilaian_id' => $data['skala_id'], 'penilai_id' => $uid, 'created_at' => $now, 'updated_at' => $now])->all());
            }
        });

        return back()->with('success', "{$ids->count()} pelamar diisi nilai default untuk {$kriteria->kode_kriteria}. Koreksi per pelamar atau lewat import.");
    }
}
