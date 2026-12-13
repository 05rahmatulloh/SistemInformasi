<?php
use App\Http\Controllers\Admin\{AlternatifController, KriteriaController, SkalaPenilaianController, UserController};
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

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

        // Tahap 4: alternatif (route statis harus SEBELUM resource agar tidak tertangkap {alternatif})
        Route::get('alternatif/template', [AlternatifController::class, 'template'])->name('alternatif.template');
        Route::post('alternatif/import', [AlternatifController::class, 'import'])->name('alternatif.import');
        Route::delete('alternatif-semua', [AlternatifController::class, 'destroyAll'])->name('alternatif.destroy-all');
        Route::resource('alternatif', AlternatifController::class)->except('show')->parameters(['alternatif' => 'alternatif']);
    });

    // Tahap 5: group penilai (role:admin,penilai)
    // Tahap 7: group pimpinan (role:pimpinan,admin)
    // Tahap 7: GET/POST /prediksi (Mode Pengguna, tanpa login, throttle)
});
