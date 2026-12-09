<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiamondStone extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'stone_code',
        'stone_type',
        'shape',
        'cut',
        'color',
        'clarity',
        'carat_weight',
        'certificate_no',
        'certification_lab',
        'certificate_file',
        'supplier_id',
        'inventory_item_id',
        'cost_price',
        'selling_price',
        'setting_charge',
        'status',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
