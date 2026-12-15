<?php

namespace App\Http\Controllers;

<<<<<<< HEAD
use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\User;
use App\Services\MlClient;

class DashboardController extends Controller
{
    public function __invoke(MlClient $ml)
    {
=======
use App\Models\{Alternatif, Kriteria, User};
use App\Services\MlClient;

class DashboardController extends Controller {
    public function __invoke(MlClient $ml) {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $user = auth()->user();
        $stat = [
            'user' => User::count(),
            'kriteria' => Kriteria::aktif()->count(),
            'alternatif' => Alternatif::count(),
        ];
        // Status koneksi API ML hanya untuk admin (di-cache 30 detik; tidak pernah menimbulkan error 500)
        $mlStatus = $user->role === 'admin' ? $ml->status() : null;
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return view("dashboard.{$user->role}", compact('stat', 'mlStatus'));
    }
}
