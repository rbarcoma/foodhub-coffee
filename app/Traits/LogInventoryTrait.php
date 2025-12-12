<?php

namespace App\Traits;

use App\Models\InventoryLog;

trait LogInventoryTrait
{
    public function createInventoryLog($itemId, $batchId, $type, $qtyChange, $cost, $oldQty, $newQty, $reason)
    {
        // Generate Unique ID like MVT20231012-001
        $mvtId = 'MVT' . now()->format('ymd-His') . rand(10,99);

        InventoryLog::create([
            'movement_id'       => $mvtId,
            'inventory_item_id' => $itemId,
            'inventory_batch_id'=> $batchId,
            'user_id'           => auth()->id(), // automatically gets logged in user or null
            'movement_type'     => $type,
            'quantity_change'   => $qtyChange,
            'cost'              => $cost,
            'old_quantity'      => $oldQty,
            'new_quantity'      => $newQty,
            'reason'            => $reason,
            'movement_date'     => now(),
        ]);
    }
}
