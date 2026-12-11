<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    private const KEYS = [
        'store_name', 'store_address', 'store_phone', 'opening_hours', 'about_text',
        'tax_percent', 'service_percent', 'paper_width', 'order_number_prefix',
        'receipt_footer', 'qris_note', 'transfer_note',
    ];

    public function index()
    {
        $values = [];
        foreach (self::KEYS as $k) {
            $values[$k] = Setting::get($k, '');
        }
        $values['allow_negative_stock'] = Setting::get('allow_negative_stock', '0');
        $values['online_ordering'] = Setting::get('online_ordering', '1');
        $values['pos_mode'] = Setting::get('pos_mode', 'quick') === 'table' ? 'table' : 'quick';

        return view('settings.index', ['v' => $values]);
    }

    public function update(Request $request)
    {
        $messages = array_merge(Msg::messages(), [
            'numeric'   => ':attribute harus berupa angka.',
            'alpha_num' => ':attribute hanya boleh huruf dan angka.',
        ]);

        $attributes = [
            'store_name'          => 'Nama toko',
            'store_address'       => 'Alamat',
            'store_phone'         => 'Telepon',
            'opening_hours'       => 'Jam buka',
            'about_text'          => 'Tentang kafe',
            'tax_percent'         => 'Pajak (%)',
            'service_percent'     => 'Service charge (%)',
            'paper_width'         => 'Ukuran kertas',
            'order_number_prefix' => 'Awalan nomor pesanan',
            'receipt_footer'      => 'Kalimat penutup struk',
            'qris_note'           => 'Catatan QRIS',
            'transfer_note'       => 'Catatan transfer',
        ];

        $data = $request->validate([
            'store_name'          => ['required', 'string', 'max:80'],
            'store_address'       => ['nullable', 'string', 'max:200'],
            'store_phone'         => ['nullable', 'string', 'max:40'],
            'opening_hours'       => ['nullable', 'string', 'max:120'],
            'about_text'          => ['nullable', 'string', 'max:600'],
            'tax_percent'         => ['required', 'numeric', 'min:0', 'max:100'],
            'service_percent'     => ['required', 'numeric', 'min:0', 'max:100'],
            'paper_width'         => ['required', Rule::in(['58', '80'])],
            'order_number_prefix' => ['required', 'alpha_num', 'max:10'],
            'receipt_footer'      => ['nullable', 'string', 'max:120'],
            'qris_note'           => ['nullable', 'string', 'max:200'],
            'transfer_note'       => ['nullable', 'string', 'max:200'],
        ], $messages, $attributes);

        foreach (self::KEYS as $k) {
            Setting::put($k, (string) ($data[$k] ?? ''));
        }
        Setting::put('allow_negative_stock', $request->boolean('allow_negative_stock') ? '1' : '0');
        Setting::put('online_ordering', $request->boolean('online_ordering') ? '1' : '0');
        Setting::put('pos_mode', $request->input('pos_mode') === 'table' ? 'table' : 'quick');

        Audit::log('settings.updated', 'Ubah pengaturan toko (pajak ' . ($data['tax_percent'] ?? 0) . '%, service ' . ($data['service_percent'] ?? 0) . '%, pesanan online ' . ($request->boolean('online_ordering') ? 'buka' : 'tutup') . ')');

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
