<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Product;
use App\Support\Msg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Resep per produk: bahan apa dan berapa banyak untuk SATU porsi (semua varian memakai resep yang sama). */
class RecipeController extends Controller
{
    public function show(Product $product)
    {
        $product->load('recipeItems.ingredient');

        return view('recipes.show', [
            'product'     => $product,
            'ingredients' => Ingredient::where('is_active', true)->orderBy('name')
                ->get(['id', 'name', 'unit', 'cost_per_unit']),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'items'                  => ['nullable', 'array', 'max:50'],
            'items.*.ingredient_id'  => ['nullable', 'exists:ingredients,id'],
            'items.*.qty'            => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ], array_merge(Msg::messages(), ['numeric' => 'Jumlah harus berupa angka.']),
           ['items.*.qty' => 'Jumlah', 'items.*.ingredient_id' => 'Bahan']);

        // Gabungkan baris dengan bahan yang sama
        $merged = [];
        foreach ($request->input('items', []) as $row) {
            $id  = (int) ($row['ingredient_id'] ?? 0);
            $qty = (float) ($row['qty'] ?? 0);
            if ($id > 0 && $qty > 0) {
                $merged[$id] = round(($merged[$id] ?? 0) + $qty, 3);
            }
        }

        DB::transaction(function () use ($product, $merged) {
            $product->recipeItems()->delete();
            foreach ($merged as $ingredientId => $qty) {
                $product->recipeItems()->create(['ingredient_id' => $ingredientId, 'qty' => $qty]);
            }
        });

        return back()->with('success', 'Resep disimpan.');
    }
}
