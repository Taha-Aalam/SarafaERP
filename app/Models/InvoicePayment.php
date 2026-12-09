<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicePayment extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'invoice_id',
        'method',
        'amount',
        'reference_no',
        'paid_at',
        'received_by',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
