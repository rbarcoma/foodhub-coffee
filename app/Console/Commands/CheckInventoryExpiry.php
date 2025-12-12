<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryLog; // Or use Trait if you prefer
use Carbon\Carbon;

class CheckInventoryExpiry extends Command
{
    protected $signature = 'inventory:check-expiry';
    protected $description = 'Auto deduct expired items';

    public function handle()
    {
        $today = Carbon::now()->toDateString();
        $expiredBatches = InventoryBatch::where('expiry_date', '<', $today)
                            ->where('quantity', '>', 0)->get();

        foreach ($expiredBatches as $batch) {
            $item = InventoryItem::find($batch->inventory_item_id);
            if(!$item) continue;

            $expiredQty = $batch->quantity;
            $cost = $expiredQty * $batch->unit_cost;
            $oldTotal = $item->total_stock;

            // Zero Batch
            $batch->quantity = 0;
            $batch->save();

            // Deduct Item
            $item->total_stock = max(0, $item->total_stock - $expiredQty);
            $item->save();
            $item->updateStatus();

            // Manual Log creation (since traits are for controllers usually)
            $mvtId = 'EXP' . now()->format('ymdHis') . $batch->id;
            InventoryLog::create([
                'movement_id'       => $mvtId,
                'inventory_item_id' => $item->id,
                'inventory_batch_id'=> $batch->id,
                'user_id'           => null, // System
                'movement_type'     => 'expired',
                'quantity_change'   => -$expiredQty,
                'cost'              => $cost,
                'old_quantity'      => $oldTotal,
                'new_quantity'      => $item->total_stock,
                'reason'            => 'Expired on ' . $batch->expiry_date,
                'movement_date'     => now(),
            ]);

            $this->info("Expired batch {$batch->id} processed.");
        }
    }
}
