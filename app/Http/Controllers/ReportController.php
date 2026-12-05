<?php

namespace App\Http\Controllers;

use App\Services\SalesReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfDay();
        $to   = $request->filled('to')   ? Carbon::parse($request->query('to'))->endOfDay()     : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return view('reports.index', [
            'from'  => $from,
            'to'    => $to,
            'r'     => SalesReport::summary($from, $to),
            'quick' => [
                'Hari ini'  => [now()->toDateString(), now()->toDateString()],
                'Kemarin'   => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
                '7 hari'    => [now()->subDays(6)->toDateString(), now()->toDateString()],
                'Bulan ini' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            ],
        ]);
    }
}
