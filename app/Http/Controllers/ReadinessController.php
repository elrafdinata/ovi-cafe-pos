<?php

namespace App\Http\Controllers;

use App\Services\ReadinessService;

class ReadinessController extends Controller
{
    public function index()
    {
        $checks = ReadinessService::checks();

        return view('readiness.index', [
            'checks' => $checks,
            'ok'     => collect($checks)->where('level', 'ok')->count(),
            'warn'   => collect($checks)->where('level', 'warn')->count(),
            'fail'   => collect($checks)->where('level', 'fail')->count(),
        ]);
    }
}
