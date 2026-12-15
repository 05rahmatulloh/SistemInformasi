<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Services\PerbandinganService;

class PerbandinganController extends Controller
{
    public function __invoke(PerbandinganService $svc)
    {
        return view('pimpinan.perbandingan', $svc->susun());
    }
}
