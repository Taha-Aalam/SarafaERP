<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTransaction extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'customer_id',
        'user_id',
        'points',
        'type',
        'reference',
        'description',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
