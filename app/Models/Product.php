<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'is_sold_out' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function modifierGroups()
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifier_groups');
    }

    /** Alamat gambar (lewat rute /media/products/...), atau null jika belum ada. */
    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path
            ? route('media.product', basename($this->image_path))
            : null;
    }
}
