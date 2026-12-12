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
            'labelFeed'  => max(0, min(8, (int) Setting::get('label_feed', (string) EscPos::LABEL_FEED))),   // Langkah 14b
            'labelStyle' => Setting::get('label_style', 'full') === 'compact' ? 'compact' : 'full',          // Langkah 14b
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
                    'data' => EscPos::labelTest(
                        Setting::get('label_paper_width', '58') === '80' ? 80 : 58,
                        $store,
                        max(0, min(8, (int) Setting::get('label_feed', (string) EscPos::LABEL_FEED))),
                        Setting::get('label_style', 'full') === 'compact' ? 'compact' : 'full'
                    ),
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
            'label_feed'  => ['nullable', 'integer', 'min:0', 'max:8'],            // Langkah 14b
            'label_style' => ['nullable', Rule::in(['full', 'compact'])],          // Langkah 14b
        ]);

        Setting::put('paper_width', $data['paper']);
        if (! empty($data['label_paper'])) {
            Setting::put('label_paper_width', $data['label_paper']);
        }

        if (array_key_exists('label_feed', $data) && $data['label_feed'] !== null) {
            Setting::put('label_feed', (string) (int) $data['label_feed']);
        }
        if (! empty($data['label_style'])) {
            Setting::put('label_style', $data['label_style']);
        }

        return back()->with('success', 'Ukuran kertas disimpan: struk ' . $data['paper'] . ' mm'
            . (! empty($data['label_paper']) ? ', label ' . $data['label_paper'] . ' mm' : '') . '.');
    }
}
