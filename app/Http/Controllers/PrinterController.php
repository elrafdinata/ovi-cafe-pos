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
            'labelPaper' => Setting::get('label_paper_width', '58') === '80' ? 80 : 58,   // Langkah 14a
            'cfg'   => [
                'testUrl' => url('/app/printers/test') . '/',
            ],
        ]);
    }

    /** Data tes cetak (kind = receipt | kot | label). */
    public function test(string $kind)
    {
        abort_unless(in_array($kind, ['receipt', 'kot', 'label'], true), 404);

        if ($kind === 'label') {
            $store = ['name' => (string) Setting::get('store_name', 'OVI CAFE'), 'social' => \App\Support\Store::social()];

            return response()->json([
                'ok'   => true,
                'jobs' => [[
                    'doc'  => 'LABEL',
                    'data' => EscPos::labelTest(Setting::get('label_paper_width', '58') === '80' ? 80 : 58, $store),
                ]],
            ]);
        }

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
            'paper'       => ['required', Rule::in(['58', '80'])],
            'label_paper' => ['nullable', Rule::in(['58', '80'])],   // Langkah 14a
        ]);

        Setting::put('paper_width', $data['paper']);
        if (! empty($data['label_paper'])) {
            Setting::put('label_paper_width', $data['label_paper']);
        }

        return back()->with('success', 'Ukuran kertas disimpan: struk ' . $data['paper'] . ' mm'
            . (! empty($data['label_paper']) ? ', label ' . $data['label_paper'] . ' mm' : '') . '.');
    }
}
