<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Services\OrderWorkflow;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index()
    {
        $tables = DiningTable::with([
            'orders' => fn ($q) => $q->whereIn('status', OrderWorkflow::ACTIVE)->latest(),
        ])->orderBy('id')->get();

        return view('tables.index', ['tables' => $tables]);
    }

    /** Halaman cetak QR untuk semua meja aktif. */
    public function qr()
    {
        return view('tables.qr', [
            'tables' => DiningTable::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:30', 'unique:dining_tables,label'],
        ], Msg::messages(), ['label' => 'Nama meja']);

        DiningTable::create([
            'label'    => trim($data['label']),
            'status'   => 'AVAILABLE',
            'qr_token' => Str::random(40),
        ]);

        return back()->with('success', 'Meja ditambahkan.');
    }

    public function update(Request $request, DiningTable $table)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:30', Rule::unique('dining_tables', 'label')->ignore($table->id)],
        ], Msg::messages(), ['label' => 'Nama meja']);

        $table->update(['label' => trim($data['label'])]);

        return back()->with('success', 'Nama meja disimpan.');
    }

    public function status(Request $request, DiningTable $table)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['AVAILABLE', 'OCCUPIED', 'CLEANING'])],
        ], Msg::messages(), ['status' => 'Status']);

        if ($data['status'] === 'AVAILABLE') {
            $hasActive = $table->orders()->whereIn('status', OrderWorkflow::ACTIVE)->exists();
            if ($hasActive) {
                return back()->with('error', 'Meja ini masih punya pesanan aktif. Selesaikan atau batalkan pesanannya dulu.');
            }
        }

        $table->update(['status' => $data['status']]);

        return back()->with('success', 'Status meja diperbarui.');
    }

    public function toggle(DiningTable $table)
    {
        $table->update(['is_active' => ! $table->is_active]);

        return back()->with('success', $table->is_active ? 'Meja diaktifkan.' : 'Meja dinonaktifkan (tidak muncul di kasir).');
    }

    public function destroy(DiningTable $table)
    {
        if ($table->orders()->exists()) {
            return back()->with('error', 'Meja ini pernah dipakai pesanan, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }

        $table->delete();

        return back()->with('success', 'Meja dihapus.');
    }
}
