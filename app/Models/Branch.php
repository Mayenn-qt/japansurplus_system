<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = [
        'branch_name',
        'address',
        'phone',
        'email',
        'manager_name',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function productSets()
    {
        return $this->belongsToMany(ProductSet::class, 'product_set_branches')
            ->withPivot('quantity');
    }
}
