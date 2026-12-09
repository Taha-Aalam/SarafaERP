<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceModification extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'invoice_id',
        'user_id',
        'action',
        'details',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
