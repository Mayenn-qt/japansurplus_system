<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductSet extends Model
{
    protected $fillable = ['product_id', 'name', 'description', 'set_price', 'photos'];

    protected $casts = [
        'set_price' => 'decimal:2',
        'photos' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function items()
    {
        return $this->hasMany(ProductSetItem::class);
    }

    public function getItemsPerBundleAttribute(): int
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->get();

        return (int) ($items->firstWhere('product_id', $this->product_id)?->quantity ?? 1);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'product_set_branches')
            ->withPivot('quantity');
    }
}
