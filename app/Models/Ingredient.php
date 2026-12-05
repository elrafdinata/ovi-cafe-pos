<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function isLow(): bool
    {
        return (float) $this->min_stock > 0 && (float) $this->stock <= (float) $this->min_stock;
    }
}
