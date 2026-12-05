<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\EscPos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrinterController extends Controller
{
    public function index()
    {
        return view('printers.index', [
            'paper' => Setting::get('paper_width', '58') === '80' ? 80 : 58,
            'cfg'   => [
                'testUrl' => url('/app/printers/test') . '/',
            ],
        ]);
    }

    /** Data tes cetak (kind = receipt | kot). */
    public function test(string $kind)
    {
        abort_unless(in_array($kind, ['receipt', 'kot'], true), 404);

        $paper = Setting::get('paper_width', '58') === '80' ? 80 : 58;
        $title = $kind === 'kot' ? 'TES KOT' : 'TES STRUK';

        return response()->json([
            'ok'   => true,
            'jobs' => [[
                'doc'  => $kind === 'kot' ? 'KOT' : 'RECEIPT',
                'data' => EscPos::test($paper, $title),
            ]],
        ]);
    }

    /** Ukuran kertas (khusus Owner). */
    public function paper(Request $request)
    {
        $data = $request->validate([
            'paper' => ['required', Rule::in(['58', '80'])],
        ]);

        Setting::put('paper_width', $data['paper']);

        return back()->with('success', 'Ukuran kertas disimpan: ' . $data['paper'] . ' mm.');
    }
}
