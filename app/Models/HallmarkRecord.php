<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HallmarkRecord extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'inventory_item_id',
        'center_name',
        'dispatch_date',
        'receipt_date',
        'huid',
        'purity_verified',
        'charges',
        'status',
        'document_path',
        'notes',
    ];

    protected function casts(): array
    {
        return ['dispatch_date' => 'date', 'receipt_date' => 'date'];
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
