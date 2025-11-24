<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductRequirement extends Model
{
    protected $fillable = [
        'product_id',
        'inventory_item_id',
        'quantity_used',
        'requirement_code'
    ];

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(\App\Models\InventoryItem::class, 'inventory_item_id');
    }
}
