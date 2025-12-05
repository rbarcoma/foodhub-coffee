<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_category',
        'type',
        'quantity_unit',
        'total_stock',
        'reorder_level',
        'status',
    ];

    protected $casts = [
        'total_stock' => 'decimal:2',
        'reorder_level' => 'integer',
    ];

    public function batches()
    {
        return $this->hasMany(InventoryBatch::class, 'inventory_item_id');
    }

    public function logs()
    {
        return $this->hasMany(InventoryLog::class, 'inventory_id');
    }

    /**
     * Auto-update status based on total_stock and reorder_level.
     */
    public function updateStatus()
    {
        // Use float compare
        $stock = (float) $this->total_stock;
        $reorder = (float) $this->reorder_level;

        if ($stock <= 0) {
            $this->status = 'Out of Stock';
        } elseif ($stock < $reorder) {
            $this->status = 'Low Stock';
        } else {
            $this->status = 'Available';
        }

        $this->save();
    }
}
