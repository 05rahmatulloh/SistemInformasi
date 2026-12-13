<?php
//halo
namespace App\Http\Controllers\Admin;

use App\Exports\AlternatifTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\AlternatifRequest;
use App\Imports\AlternatifImport;
use App\Models\{Alternatif, Kriteria};
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AlternatifController extends Controller {
    public function index(Request $request) {
        $alternatifs = Alternatif::query()
            ->withCount('penilaians') // satu query agregat, tanpa N+1
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('nim', 'like', "%$s%")->orWhere('nama_mahasiswa', 'like', "%$s%")))
            ->when($request->prodi, fn ($q, $p) => $q->where('prodi', $p))
            ->when($request->narasumber === 'terisi', fn ($q) => $q->whereNotNull('status_manual_narasumber'))
            ->when($request->narasumber === 'kosong', fn ($q) => $q->whereNull('status_manual_narasumber'))
            ->orderBy('nim')->paginate(20)->withQueryString();

        return view('admin.alternatif.index', [
            'alternatifs'   => $alternatifs,
            'total'         => Alternatif::count(),
            'narasumber'    => Alternatif::whereNotNull('status_manual_narasumber')->count(),
            'prodis'        => Alternatif::select('prodi')->distinct()->orderBy('prodi')->pluck('prodi'),
            'jumlahKriteria'=> Kriteria::aktif()->count(),
        ]);
    }

    public function create() { return view('admin.alternatif.create'); }

    public function store(AlternatifRequest $request) {
        Alternatif::create($request->validated());
        return redirect()->route('admin.alternatif.index')->with('success', 'Pelamar ditambahkan.');
    }

    public function edit(Alternatif $alternatif) { return view('admin.alternatif.edit', compact('alternatif')); }

    public function update(AlternatifRequest $request, Alternatif $alternatif) {
        $alternatif->update($request->validated());
        return redirect()->route('admin.alternatif.index')->with('success', 'Data pelamar diperbarui.');
    }

    public function destroy(Alternatif $alternatif) {
        $alternatif->delete(); // penilaian & hasil WP ikut terhapus (cascade)
        return back()->with('success', 'Pelamar dihapus beserta nilainya.');
    }

    public function template() {
        return Excel::download(new AlternatifTemplateExport, 'template-alternatif.xlsx');
    }

    public function import(Request $request) {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120']], [
            'file.required' => 'Pilih file Excel/CSV terlebih dahulu.',
            'file.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
            'file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        $import = new AlternatifImport();
        Excel::import($import, $request->file('file'));

        if ($import->errors) {
            return back()->with('import_errors', array_slice($import->errors, 0, 50))
                ->with('import_error_total', count($import->errors))
                ->withErrors(['file' => 'Import dibatalkan, tidak ada data yang disimpan. Perbaiki file lalu unggah ulang.']);
        }
        return redirect()->route('admin.alternatif.index')
            ->with('success', "Import selesai: {$import->created} pelamar baru, {$import->updated} diperbarui.");
    }

    /** Kosongkan semua pelamar (mis. membuang data dummy seeder sebelum import data asli). */
    public function destroyAll(Request $request) {
        $request->validate(['konfirmasi' => ['required', 'in:HAPUS SEMUA']], ['konfirmasi.in' => 'Ketik persis: HAPUS SEMUA']);
        Alternatif::query()->delete();
        return back()->with('success', 'Seluruh data pelamar beserta nilainya dikosongkan.');
    }
}
