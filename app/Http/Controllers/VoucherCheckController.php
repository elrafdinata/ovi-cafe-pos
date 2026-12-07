<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Services\VoucherService;
use Illuminate\Http\Request;

/** Cek voucher untuk tampilan (kasir dan website). Pemeriksaan resmi tetap dilakukan saat pesanan disimpan. */
class VoucherCheckController extends Controller
{
    public function check(Request $request, VoucherService $vouchers)
    {
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ], [
            'code.required' => 'Isi kode voucher.',
        ]);

        try {
            $r = $vouchers->preview($data['code'], (int) $data['subtotal']);
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'discount' => $r['discount'], 'label' => $r['label']]);
    }
}
