<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = [
        'user_id', 'branch_id', 'order_type', 'subtotal',
        'discount', 'discount_id', 'discount_authorized_by', 'total_amount', 'money_received', 'change', 'is_suki'
    ];

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function discountRule()
    {
        return $this->belongsTo(Discount::class, 'discount_id');
    }

    public function discountAuthorizedBy()
    {
        return $this->belongsTo(User::class, 'discount_authorized_by');
    }
}