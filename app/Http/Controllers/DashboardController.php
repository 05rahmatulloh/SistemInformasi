<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\User;
use App\Services\MlClient;

class DashboardController extends Controller
{
    public function __invoke(MlClient $ml)
    {
        $user = auth()->user();
        $stat = [
            'user' => User::count(),
            'kriteria' => Kriteria::aktif()->count(),
            'alternatif' => Alternatif::count(),
        ];
        // Status koneksi API ML hanya untuk admin (di-cache 30 detik; tidak pernah menimbulkan error 500)
        $mlStatus = $user->role === 'admin' ? $ml->status() : null;

        return view("dashboard.{$user->role}", compact('stat', 'mlStatus'));
    }
}
