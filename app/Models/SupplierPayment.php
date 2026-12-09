<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'supplier_id',
        'purchase_invoice_id',
        'amount',
        'method',
        'reference_no',
        'payment_date',
        'notes',
    ];

    protected function casts(): array
    {
        return ['payment_date' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }
}
