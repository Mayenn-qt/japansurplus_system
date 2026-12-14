<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'category_id',
        'price',
        'supplier_price',
        'sale_price',
        'image',
        'reorder_level',
        'condition',
        'location',
        'location_tag_id',
        'remarks',
        'date_last_sold',
        'production_date',
    ];

    protected $casts = [
        'date_last_sold' => 'datetime',
        'production_date' => 'date',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->oldest();
    }

    public function sets()
    {
        return $this->hasMany(ProductSet::class);
    }

    public function locationTag()
    {
        return $this->belongsTo(LocationTag::class);
    }

    public function scopeWhereBundleAvailableAtBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->whereExists(function ($availableBundle) use ($branchId) {
            $availableBundle->selectRaw('1')
                ->from('product_sets')
                ->join('product_set_items', 'product_set_items.product_set_id', '=', 'product_sets.id')
                ->join('inventories', function ($inventoryJoin) use ($branchId) {
                    $inventoryJoin->on('inventories.product_id', '=', 'products.id')
                        ->whereColumn('inventories.current_stock', '>=', 'product_set_items.quantity');

                    if ($branchId) {
                        $inventoryJoin->where('inventories.branch_id', $branchId);
                    }
                })
                ->whereColumn('product_sets.product_id', 'products.id')
                ->whereColumn('product_set_items.product_id', 'products.id');
        });
    }

    public function scopeWhereNoBundleAvailableAtBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->whereNotExists(function ($availableBundle) use ($branchId) {
            $availableBundle->selectRaw('1')
                ->from('product_sets')
                ->join('product_set_items', 'product_set_items.product_set_id', '=', 'product_sets.id')
                ->join('inventories', function ($inventoryJoin) use ($branchId) {
                    $inventoryJoin->on('inventories.product_id', '=', 'products.id')
                        ->whereColumn('inventories.current_stock', '>=', 'product_set_items.quantity');

                    if ($branchId) {
                        $inventoryJoin->where('inventories.branch_id', $branchId);
                    }
                })
                ->whereColumn('product_sets.product_id', 'products.id')
                ->whereColumn('product_set_items.product_id', 'products.id');
        });
    }
}