<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'code',
        'default_making_charge_type',
        'default_making_charge_value',
        'default_wastage_pct',
        'gst_rate',
    ];

    public function subcategories()
    {
        return $this->hasMany(Subcategory::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
