<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OldGoldPurchase extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'receipt_no',
        'branch_id',
        'customer_id',
        'invoice_id',
        'item_description',
        'gross_weight',
        'stone_weight',
        'net_weight',
        'tested_purity',
        'purity_pct',
        'fine_gold_weight',
        'applied_rate',
        'deduction_pct',
        'melting_loss_pct',
        'valuation_amount',
        'settlement_type',
        'customer_declaration',
        'status',
        'refinery_name',
        'refinery_transfer_date',
        'approved_by',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'customer_declaration' => 'boolean',
            'refinery_transfer_date' => 'date',
        ];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
