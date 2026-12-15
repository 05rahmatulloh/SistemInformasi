<?php
<<<<<<< HEAD

use App\Http\Controllers\Admin\AlternatifController;
use App\Http\Controllers\Admin\KriteriaController;
use App\Http\Controllers\Admin\ModelController;
use App\Http\Controllers\Admin\SkalaPenilaianController;
use App\Http\Controllers\Admin\UserController;
=======
use App\Http\Controllers\Admin\{AlternatifController, KriteriaController, ModelController, SkalaPenilaianController, UserController};
use App\Http\Controllers\Pimpinan\{EvaluasiController, PerbandinganController, RingkasanController};
use App\Http\Controllers\PrediksiController;
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Penilai\PenilaianController;
use App\Http\Controllers\Penilai\PenilaianImportController;
use App\Http\Controllers\Penilai\WpController;
use App\Http\Controllers\Pimpinan\EksporController;
use App\Http\Controllers\Pimpinan\EvaluasiController;
use App\Http\Controllers\Pimpinan\PerbandinganController;
use App\Http\Controllers\Pimpinan\RingkasanController;
use App\Http\Controllers\PrediksiController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Mode Pengguna: tanpa login, dibatasi laju
Route::get('/prediksi', [PrediksiController::class, 'show'])->name('prediksi');
Route::post('/prediksi', [PrediksiController::class, 'hitung'])->middleware('throttle:30,1')->name('prediksi.hitung');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except('show');

        // Tahap 3: kriteria & skala penilaian (nama parameter diset eksplisit karena "kriteria" sudah bentuk jamak)
        Route::resource('kriteria', KriteriaController::class)->except('show')->parameters(['kriteria' => 'kriteria']);
        Route::patch('kriteria/{kriteria}/toggle', [KriteriaController::class, 'toggle'])->name('kriteria.toggle');
        Route::resource('kriteria.skala', SkalaPenilaianController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kriteria' => 'kriteria', 'skala' => 'skala']);

        Route::delete('wp/{batch}', [WpController::class, 'destroy'])->name('wp.destroy');

        // Tahap 7: model ML
        Route::get('model', [ModelController::class, 'index'])->name('model.index');
        Route::post('model/train', [ModelController::class, 'train'])->name('model.train');

        // Tahap 4: alternatif (route statis harus SEBELUM resource agar tidak tertangkap {alternatif})
        Route::get('alternatif/template', [AlternatifController::class, 'template'])->name('alternatif.template');
        Route::post('alternatif/import', [AlternatifController::class, 'import'])->name('alternatif.import');
        Route::delete('alternatif-semua', [AlternatifController::class, 'destroyAll'])->name('alternatif.destroy-all');
        Route::resource('alternatif', AlternatifController::class)->except('show')->parameters(['alternatif' => 'alternatif']);
    });

    // Tahap 5: input penilaian & perhitungan WP (admin juga boleh membantu menilai)
    Route::middleware('role:admin,penilai')->prefix('penilai')->name('penilai.')->group(function () {
        Route::get('alternatif', [PenilaianController::class, 'index'])->name('alternatif.index');
        // Tahap 8: import penilaian massal (rute statis sebelum rute berparameter)
        Route::get('import', [PenilaianImportController::class, 'index'])->name('import.index');
        Route::get('import/template', [PenilaianImportController::class, 'template'])->name('import.template');
        Route::post('import', [PenilaianImportController::class, 'import'])->name('import.store');
        Route::post('import/massal/{kriteria}', [PenilaianImportController::class, 'isiMassal'])->name('import.massal');

        Route::get('alternatif/{alternatif}/nilai', [PenilaianController::class, 'edit'])->name('nilai.edit');
        Route::put('alternatif/{alternatif}/nilai', [PenilaianController::class, 'update'])->name('nilai.update');

        Route::get('wp', [WpController::class, 'index'])->name('wp.index');
        Route::post('wp/hitung', [WpController::class, 'hitung'])->name('wp.hitung');
        Route::get('wp-simulasi', [WpController::class, 'simulasi'])->name('wp.simulasi');
        Route::post('wp-simulasi', [WpController::class, 'simulasiHitung'])->name('wp.simulasi.hitung');
        Route::get('wp/{batch}', [WpController::class, 'show'])->name('wp.show');
    });
    // Tahap 7: dashboard, evaluasi model, uji banding narasumber
    Route::middleware('role:pimpinan,admin')->prefix('pimpinan')->name('pimpinan.')->group(function () {
        Route::get('ringkasan', RingkasanController::class)->name('ringkasan');
        Route::get('evaluasi', [EvaluasiController::class, 'index'])->name('evaluasi.index');
        Route::get('evaluasi/{evaluation}', [EvaluasiController::class, 'show'])->name('evaluasi.show');
        Route::get('perbandingan', PerbandinganController::class)->name('perbandingan');
<<<<<<< HEAD
        Route::get('ekspor/{jenis}/{format}', EksporController::class)->name('ekspor')
            ->where('jenis', 'seleksi|evaluasi|perbandingan')->where('format', 'pdf|excel|csv');
=======
        // Tahap 8: ekspor PDF/Excel
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
    });
});
