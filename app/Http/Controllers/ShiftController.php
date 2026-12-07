<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\CashMovement;
use App\Models\CashShift;
use App\Services\CashShiftService;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function index(CashShiftService $svc)
    {
        $current = CashShift::where('status', 'OPEN')->with('opener')->latest('id')->first();

        return view('shifts.index', [
            'current' => $current,
            'sum'     => $current ? $svc->summary($current) : null,
            'history' => CashShift::where('status', 'CLOSED')->with(['opener', 'closer'])->latest('id')->limit(30)->get(),
        ]);
    }

    public function open(Request $request, CashShiftService $svc)
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ], Msg::messages(), ['opening_cash' => 'Kas awal']);

        try {
            $svc->open((int) $data['opening_cash'], $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::log('shift.opened', 'Buka shift, kas awal Rp ' . number_format((int) $data['opening_cash'], 0, ',', '.'));

        return back()->with('success', 'Shift dibuka.');
    }

    public function show(CashShift $shift, CashShiftService $svc)
    {
        $shift->load(['opener', 'closer', 'movements.user']);

        return view('shifts.show', ['shift' => $shift, 'sum' => $svc->summary($shift)]);
    }

    public function movement(Request $request, CashShift $shift)
    {
        $data = $request->validate([
            'type'   => ['required', Rule::in(['IN', 'OUT'])],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'note'   => ['required', 'string', 'max:150'],
        ], Msg::messages(), ['type' => 'Jenis', 'amount' => 'Jumlah', 'note' => 'Keterangan']);

        if (! $shift->isOpen()) {
            return back()->with('error', 'Shift sudah ditutup.');
        }

        CashMovement::create([
            'cash_shift_id' => $shift->id,
            'type'          => $data['type'],
            'amount'        => (int) $data['amount'],
            'note'          => trim($data['note']),
            'user_id'       => $request->user()->id,
        ]);

        return back()->with('success', $data['type'] === 'IN' ? 'Kas masuk dicatat.' : 'Kas keluar dicatat.');
    }

    public function close(Request $request, CashShift $shift, CashShiftService $svc)
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'notes'        => ['nullable', 'string', 'max:200'],
        ], Msg::messages(), ['counted_cash' => 'Uang di laci', 'notes' => 'Catatan']);

        try {
            $svc->close($shift, (int) $data['counted_cash'], $data['notes'] ?? null, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        $shift->refresh();
        $diff = (int) $shift->difference;
        Audit::log('shift.closed', 'Tutup shift: ' . ($diff === 0 ? 'kas pas' : ($diff < 0 ? 'KURANG Rp ' : 'LEBIH Rp ') . number_format(abs($diff), 0, ',', '.')), $shift,
            ['expected' => (int) $shift->expected_cash, 'counted' => (int) $shift->counted_cash]);

        return redirect()->route('shifts.show', $shift)->with('success', 'Shift ditutup.');
    }
}
