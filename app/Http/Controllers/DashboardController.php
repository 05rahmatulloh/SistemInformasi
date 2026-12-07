<?php
namespace App\Http\Controllers;

use App\Models\{Alternatif, Kriteria, User};

class DashboardController extends Controller {
    public function __invoke() {
        $user = auth()->user();
        // Tahap 5-7 akan mengisi statistik WP & ML. Sementara: ringkasan data dasar.
        $stat = [
            'user'       => User::count(),
            'kriteria'   => Kriteria::aktif()->count(),
            'alternatif' => Alternatif::count(),
        ];
        return view("dashboard.{$user->role}", compact('stat'));
    }
}
