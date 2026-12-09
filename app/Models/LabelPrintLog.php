<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabelPrintLog extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'inventory_item_id',
        'user_id',
        'label_type',
        'copies',
    ];

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
