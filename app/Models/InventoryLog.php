<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'movement_id', 'inventory_item_id', 'inventory_batch_id', 'user_id',
        'movement_type', 'quantity_change', 'cost',
        'old_quantity', 'new_quantity', 'reason', 'movement_date'
    ];

    public function item() {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function batch() {
        return $this->belongsTo(InventoryBatch::class, 'inventory_batch_id')->withDefault(['title' => 'N/A']);
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id')->withDefault(['name' => 'System']);
    }
}
