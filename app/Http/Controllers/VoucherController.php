<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Support\Audit;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    private function attributes(): array
    {
        return [
            'code'         => 'Kode voucher',
            'name'         => 'Nama promo',
            'type'         => 'Jenis potongan',
            'value'        => 'Nilai potongan',
            'min_purchase' => 'Minimal belanja',
            'max_discount' => 'Batas potongan',
            'starts_on'    => 'Tanggal mulai',
            'ends_on'      => 'Tanggal berakhir',
            'usage_limit'  => 'Kuota',
        ];
    }

    private function messages(): array
    {
        return array_merge(Msg::messages(), [
            'alpha_dash'        => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
            'min.string'        => ':attribute minimal :min karakter.',
            'date'              => ':attribute tidak valid.',
            'after_or_equal'    => ':attribute tidak boleh sebelum tanggal mulai.',
        ]);
    }

    private function rules(?int $ignoreId, bool $withCode): array
    {
        $rules = [
            'name'         => ['required', 'string', 'max:80'],
            'type'         => ['required', Rule::in(['PERCENT', 'NOMINAL'])],
            'value'        => ['required', 'integer', 'min:1', 'max:1000000000'],
            'min_purchase' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'max_discount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'starts_on'    => ['nullable', 'date'],
            'ends_on'      => ['nullable', 'date', 'after_or_equal:starts_on'],
            'usage_limit'  => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
        if ($withCode) {
            $rules['code'] = ['required', 'alpha_dash', 'min:3', 'max:20', Rule::unique('vouchers', 'code')->ignore($ignoreId)];
        }

        return $rules;
    }

    public function index()
    {
        return view('vouchers.index', [
            'vouchers' => Voucher::orderByDesc('is_active')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null, true), $this->messages(), $this->attributes());

        if ($data['type'] === 'PERCENT' && (int) $data['value'] > 100) {
            return back()->withInput()->with('error', 'Potongan persen maksimal 100.');
        }

        $v = Voucher::create([
            'code'         => strtoupper($data['code']),
            'name'         => trim($data['name']),
            'type'         => $data['type'],
            'value'        => (int) $data['value'],
            'min_purchase' => (int) ($data['min_purchase'] ?? 0),
            'max_discount' => ! empty($data['max_discount']) ? (int) $data['max_discount'] : null,
            'starts_on'    => $data['starts_on'] ?? null,
            'ends_on'      => $data['ends_on'] ?? null,
            'usage_limit'  => $data['usage_limit'] ?? null,
        ]);

        Audit::log('voucher.created', 'Buat voucher ' . $v->code, $v);

        return back()->with('success', 'Voucher dibuat.');
    }

    public function update(Request $request, Voucher $voucher)
    {
        $data = $request->validate($this->rules($voucher->id, false), $this->messages(), $this->attributes());

        if ($data['type'] === 'PERCENT' && (int) $data['value'] > 100) {
            return back()->withInput()->with('error', 'Potongan persen maksimal 100.');
        }

        $voucher->update([
            'name'         => trim($data['name']),
            'type'         => $data['type'],
            'value'        => (int) $data['value'],
            'min_purchase' => (int) ($data['min_purchase'] ?? 0),
            'max_discount' => ! empty($data['max_discount']) ? (int) $data['max_discount'] : null,
            'starts_on'    => $data['starts_on'] ?? null,
            'ends_on'      => $data['ends_on'] ?? null,
            'usage_limit'  => $data['usage_limit'] ?? null,
        ]);

        Audit::log('voucher.updated', 'Ubah voucher ' . $voucher->code, $voucher);

        return back()->with('success', 'Voucher disimpan.');
    }

    public function toggle(Voucher $voucher)
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        Audit::log('voucher.toggled', ($voucher->is_active ? 'Aktifkan' : 'Nonaktifkan') . ' voucher ' . $voucher->code, $voucher);

        return back()->with('success', $voucher->is_active ? 'Voucher diaktifkan.' : 'Voucher dinonaktifkan.');
    }
}
