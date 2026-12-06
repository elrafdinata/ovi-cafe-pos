<?php

namespace App\Http\Controllers;

use App\Services\FinanceReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index()
    {
        return view('finance.index', [
            'r' => FinanceReport::profit(now()->startOfMonth(), now()->endOfDay()),
        ]);
    }

    public function profit(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : now()->startOfMonth();
        $to   = $request->filled('to')   ? Carbon::parse($request->query('to'))->endOfDay()     : now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return view('finance.profit', [
            'from'  => $from,
            'to'    => $to,
            'r'     => FinanceReport::profit($from, $to),
            'quick' => [
                'Hari ini'    => [now()->toDateString(), now()->toDateString()],
                '7 hari'      => [now()->subDays(6)->toDateString(), now()->toDateString()],
                'Bulan ini'   => [now()->startOfMonth()->toDateString(), now()->toDateString()],
                'Bulan lalu'  => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            ],
        ]);
    }
}
