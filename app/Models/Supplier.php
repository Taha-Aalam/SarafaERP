<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'gstin',
        'address',
        'category',
        'credit_days',
        'credit_limit',
        'opening_balance',
        'is_active',
    ];

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function purchaseInvoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }
}
