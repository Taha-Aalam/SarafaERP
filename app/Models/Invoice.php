<?php

namespace App\Models;

use App\Models\Concerns\BelongsToActorBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'invoice_no',
        'branch_id',
        'customer_id',
        'salesperson_id',
        'cashier_id',
        'invoice_type',
        'gst_type',
        'subtotal',
        'making_total',
        'stone_total',
        'discount_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'round_off',
        'old_gold_deduction',
        'old_gold_purchase_id',
        'advance_adjusted',
        'advance_custom_order_id',
        'scheme_adjusted',
        'gold_scheme_id',
        'grand_total',
        'paid_amount',
        'balance_due',
        'status',
        'notes',
        'billed_at',
    ];

    use BelongsToActorBranch;
    use SoftDeletes;

    protected function casts(): array
    {
        return ['billed_at' => 'datetime'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesperson()
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function modifications()
    {
        return $this->hasMany(InvoiceModification::class);
    }
}
