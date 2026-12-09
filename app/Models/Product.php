<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'sku',
        'name',
        'description',
        'category_id',
        'subcategory_id',
        'product_type',
        'metal_type',
        'purity',
        'making_charge_type',
        'making_charge_value',
        'wastage_pct',
        'gst_rate',
        'supplier_id',
        'image_path',
        'status',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }
}
