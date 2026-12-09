<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'invoice_id',
        'inventory_item_id',
        'product_name',
        'metal_type',
        'purity',
        'gross_weight',
        'stone_weight',
        'net_weight',
        'metal_rate',
        'metal_value',
        'wastage_pct',
        'wastage_weight',
        'wastage_value',
        'making_charge_type',
        'making_charge_rate',
        'making_charge_amount',
        'stone_charge',
        'diamond_charge',
        'hallmark_charge',
        'other_charge',
        'discount',
        'taxable_value',
        'gst_rate',
        'gst_amount',
        'line_total',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
