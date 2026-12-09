<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchemeInstallment extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'gold_scheme_id',
        'installment_no',
        'amount',
        'due_date',
        'paid_date',
        'method',
        'receipt_no',
        'status',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'paid_date' => 'date'];
    }

    public function scheme()
    {
        return $this->belongsTo(GoldScheme::class, 'gold_scheme_id');
    }
}
