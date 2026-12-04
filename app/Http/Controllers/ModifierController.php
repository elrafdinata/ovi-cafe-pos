<?php

namespace App\Http\Controllers;

use App\Models\ModifierGroup;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ModifierController extends Controller
{
    public function index()
    {
        return view('modifiers.index', [
            'groups' => ModifierGroup::with('modifiers')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $group = ModifierGroup::create($this->groupFields($request, $data));
            $this->saveItems($group, (string) $request->input('items', ''));
        });

        return back()->with('success', 'Grup topping ditambahkan.');
    }

    public function update(Request $request, ModifierGroup $group)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $group, $data) {
            $group->update($this->groupFields($request, $data));
            $this->saveItems($group, (string) $request->input('items', ''));
        });

        return back()->with('success', 'Grup topping disimpan.');
    }

    public function destroy(ModifierGroup $group)
    {
        // Pesanan lama aman: nama & harga topping sudah disalin ke pesanan.
        $group->delete();
        return back()->with('success', 'Grup topping dihapus.');
    }

    // ------------------------------------------------------------------

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'       => ['required', 'string', 'max:60'],
            'max_select' => ['required', 'integer', 'min:1', 'max:20'],
            'items'      => ['nullable', 'string', 'max:3000'],
        ], Msg::messages(), Msg::attributes());
    }

    private function groupFields(Request $request, array $data): array
    {
        return [
            'name'        => trim($data['name']),
            'is_required' => $request->boolean('is_required'),
            'max_select'  => (int) $data['max_select'],
        ];
    }

    /** Satu baris = satu pilihan, format: "Nama | harga". Contoh: "Extra Shot | 5000". */
    private function saveItems(ModifierGroup $group, string $text): void
    {
        $group->modifiers()->delete();

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $name  = $parts[0] ?? '';
            $price = (int) preg_replace('/[^\d]/', '', $parts[1] ?? '0');
            if ($name === '') {
                continue;
            }
            $group->modifiers()->create([
                'name'  => mb_substr($name, 0, 60),
                'price' => $price,
            ]);
        }
    }
}
