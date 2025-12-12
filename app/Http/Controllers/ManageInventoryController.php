<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InventoryItem;
use App\Models\InventoryBatch;
use App\Models\Supplier;
use App\Models\InventoryLog;
use App\Models\ProductRequirement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class ManageInventoryController extends Controller
{
    public function index()
    {
        $items = InventoryItem::with('batches')->get();
        $batches = InventoryBatch::with('item')->get();
        $suppliers = Supplier::all();
        $logs = InventoryLog::latest()->get();

        //    if ($items->isNotEmpty()) {
        //         foreach ($items as $item) {
        //             $item->updateStatus();
        //         }
        //     }
        // now compute summary cards purely by item->status
        // $totalValue = $batches->sum(fn($b) => $b->quantity * $b->unit_cost);
        // $availableItems = $items->where('status', 'Available')->count();
        // $lowStock = $items->where('status', 'Low Stock')->count();
        // $outStock = $items->where('status', 'Out of Stock')->count();

        // $mostUsed = InventoryBatch::with('item')
        //     ->selectRaw('inventory_item_id, SUM(quantity) as total_quantity')
        //     ->groupBy('inventory_item_id')
        //     ->orderByDesc('total_quantity')
        //     ->take(10)
        //     ->get();


          if ($items->isNotEmpty()) {
        foreach ($items as $item) {
            $item->updateStatus();
        }
    }

        $totalValue = $batches->isNotEmpty()
            ? $batches->sum(fn($b) => $b->quantity * $b->unit_cost)
            : 0;

        $availableItems = $items->isNotEmpty()
            ? $items->where('status', 'Available')->count()
            : 0;

        $lowStock = $items->isNotEmpty()
            ? $items->where('status', 'Low Stock')->count()
            : 0;

        $outStock = $items->isNotEmpty()
            ? $items->where('status', 'Out of Stock')->count()
            : 0;

        $mostUsed = InventoryLog::where('movement_type', 'sale')
            ->join('inventory_items', 'inventory_logs.inventory_item_id', '=', 'inventory_items.id')
            ->select(
                'inventory_items.id',
                'inventory_items.item_category',
                DB::raw('SUM(ABS(inventory_logs.quantity_change)) as total_used')
            )
            ->groupBy('inventory_items.id', 'inventory_items.item_category')
            ->orderByDesc('total_used')
            ->take(10)
            ->get();


        $uniqueSuppliers = $batches->pluck('supplier')->filter()->unique();

        return view('inventory.index', compact(
            'items', 'batches', 'suppliers', 'logs',
            'totalValue', 'availableItems', 'lowStock', 'outStock', 'mostUsed', 'uniqueSuppliers'
        ));
    }

    //  Helper
    protected function refreshAffectedProducts(InventoryItem $item)
    {
        $reqs = ProductRequirement::where('inventory_item_id', $item->id)->with('product')->get();
        foreach ($reqs as $r) {
            if ($r->product && method_exists($r->product, 'refreshAvailability')) {
                $r->product->refreshAvailability();
            }
        }
    }

    //  ADD INVENTORY ITEM
    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'item_category' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'quantity_unit' => 'required|string|max:100',
            'reorder_level' => 'required|integer|min:1',
        ]);

        $item = InventoryItem::create([
            'item_category' => $validated['item_category'],
            'type' => $validated['type'],
            'quantity_unit' => $validated['quantity_unit'],
            'reorder_level' => $validated['reorder_level'],
            'total_stock' => 0,
            'status' => 'Out of Stock',
        ]);

        $item->updateStatus();

        return redirect()->back()->with('success', ' Item added successfully!');
    }

    // ADD BATCH ITEM
    public function addBatch(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|exists:inventory_items,id',
            'title' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'required|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'obtained_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:obtained_date',
        ]);

        $batch = InventoryBatch::create([
            'inventory_item_id' => $validated['item_id'],
            'title' => $validated['title'],
            'quantity' => round((float)$validated['quantity'], 2),
            'unit_cost' => round((float)$validated['unit_cost'], 2),
            'supplier' => $validated['supplier'] ?? '',
            'obtained_date' => $validated['obtained_date'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,
        ]);

        $item = InventoryItem::find($validated['item_id']);
        $oldTotal = $item->total_stock; // RECORD OLD TOTAL

        $item->total_stock = round((float)$item->total_stock + (float)$validated['quantity'], 2);
        $item->save();
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        // --- AUTO LOG (ADD) ---
        $this->createInventoryLog(
            $item->id,
            $batch->id,
            'add',
            $batch->quantity,
            ($batch->quantity * $batch->unit_cost),
            $oldTotal,
            $item->total_stock,
            "Added new batch: " . $batch->title
        );



        return redirect()->back()->with('success', 'Batch added successfully!');
    }

    // UPDATE ITEM
    public function updateItem(Request $request, $id)
    {
        $validated = $request->validate([
            'item_category' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'quantity_unit' => 'required|string|max:100',
            'absolute_total_stock' => 'required|numeric|min:0',
            'reorder_level' => 'required|integer|min:1',
            'note' => 'nullable|string',
        ]);

        $item = InventoryItem::findOrFail($id);

        $item->item_category = $validated['item_category'];
        $item->type = $validated['type'];
        $item->quantity_unit = $validated['quantity_unit'];
        $item->reorder_level = $validated['reorder_level'];
        $item->note = $validated['note'] ?? null;

        $item->total_stock = round((float)$validated['absolute_total_stock'], 2);

        $item->updateStatus();
        $item->save();
        $this->refreshAffectedProducts($item);

        return redirect()->back()->with('success', 'Item updated successfully!');
    }


    //  UPDATE BATCH
    public function updateBatch(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0.00',
            'unit_cost' => 'required|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'obtained_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:obtained_date',
        ]);

        $batch = InventoryBatch::findOrFail($id);
        $item = InventoryItem::find($batch->inventory_item_id);

        $oldQty = (float)$batch->quantity;
        $newQty = (float)$validated['quantity'];
        $diff = round($newQty - $oldQty, 2);

        $batch->update([
            'title'        => $validated['title'],
            'quantity'     => round($newQty, 2),
            'unit_cost'    => round($validated['unit_cost'], 2),
            'supplier'     => $validated['supplier'] ?? $batch->supplier,
            'obtained_date'=> $validated['obtained_date'] ?? $batch->obtained_date,
            'expiry_date'  => $validated['expiry_date'] ?? $batch->expiry_date,
        ]);

        $item->total_stock = round((float)$item->total_stock + $diff, 2);
        if ($item->total_stock < 0) $item->total_stock = 0.00;
        $item->save();
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        return redirect()->back()->with('success', 'Batch updated successfully!');
    }

    public function deductBatch(Request $request)
    {
        $validated = $request->validate([
            'batch_id' => 'required|exists:inventory_batches,id',
            'quantity' => 'required|numeric|min:0.01',
            'reason'   => 'required|string|max:255',
        ]);

        $batch = InventoryBatch::findOrFail($validated['batch_id']);
        $item = InventoryItem::find($batch->inventory_item_id);

        if ($batch->quantity < $validated['quantity']) {
            return redirect()->back()->with('error', 'Insufficient batch quantity.');
        }

        $oldTotal = $item->total_stock;
        $deductQty = round((float)$validated['quantity'], 2);

        // Deduct from Batch
        $batch->quantity = round($batch->quantity - $deductQty, 2);
        $batch->save();

        // Deduct from Main Item
        $item->total_stock = max(0, round($item->total_stock - $deductQty, 2));
        $item->save();
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        // --- AUTO LOG (DEDUCT) ---
        $this->createInventoryLog(
            $item->id,
            $batch->id,
            'deduct',
            -$deductQty,
            ($deductQty * $batch->unit_cost),
            $oldTotal,
            $item->total_stock,
            $validated['reason']
        );

        return redirect()->back()->with('success', 'Stock deducted successfully!');
    }

    public function historyLogs(Request $request)
    {
        // Make sure to import the InventoryLog model at the top: use App\Models\InventoryLog;
        $query = \App\Models\InventoryLog::with(['item', 'batch', 'user'])->latest();

        // Add search filter if needed
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where('movement_id', 'like', "%$search%")
                ->orWhereHas('item', function($q) use ($search){
                    $q->where('item_category', 'like', "%$search%");
                });
        }

        // Filter by type
        if ($request->has('type') && $request->type != 'all') {
            $query->where('movement_type', $request->type);
        }

        $logs = $query->paginate(15);

        return view('inventory.history', compact('logs'));
    }

    // DELETE BATCH
    public function deleteBatch($id, Request $request)
    {
        $requestPassword = $request->password;
        $auth = Auth::user();

        if (!Hash::check($requestPassword, $auth->password)) {
            return redirect()->back()->with('error', 'Password did not match!');
        }

        $batch = InventoryBatch::findOrFail($id);
        $item = InventoryItem::find($batch->inventory_item_id);

        $item->total_stock = round((float)$item->total_stock - (float)$batch->quantity, 2);
        if ($item->total_stock < 0) $item->total_stock = 0.00;
        $item->save();
        $item->updateStatus();

        $batch->delete();

        return redirect()->back()->with('success', 'Batch deleted successfully!');
    }

    //  ADD SUPPLIER
    public function addSupplier(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        Supplier::create($validated);
        return redirect()->back()->with('success', ' Supplier added successfully!');
    }

    //  DELETE INVENTORY ITEMS
    public function deleteItem($id, Request $request)
    {
        $requestPassword = $request->password;
        $auth = Auth::user();
        $authPassword = $auth->password;

        if (!Hash::check($requestPassword, $auth->password)) {
            return redirect()->back()->with('error', 'Incorrect password.')->with('open_modal_id', $id);
        }

        $item = InventoryItem::findOrFail($id);
        $item->delete();

        return redirect()->route('inventory.index')->with('success', 'Item deleted successfully!');
    }

    // // EDIT INVENTORY ITEM MODAL VERIFY PASSWORD
    public function verifyPassword($id, Request $request)
    {
        $auth = Auth::user();

        if (!Hash::check($request->password, $auth->password)) {
            return redirect()
                ->route('inventory.index')
                ->withErrors(['password' => 'Password did not match!'])
                ->with('edit_password_error', 'Password did not match!')
                ->with('open_password_modal_id', $id);
        }

        return redirect()->route('inventory.index')->with('open_password_modal_id', $id);
    }


    public function updateSupplier(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->update($request->only(['company_name', 'contact', 'email', 'address']));

        return redirect()->back()->with('success', 'Supplier updated successfully!');
    }

    public function deleteSupplier($id, Request $request)
    {
        $auth = Auth::user();
        $requestPassword = $request->password;

        if (!Hash::check($requestPassword, $auth->password)) {
            return redirect()->back()
                ->withErrors(['password' => 'Password did not match!'])
                ->with('open_supplier_modal_id', $id);
        }

        $supplier = Supplier::findOrFail($id);
        $supplier->delete();

        return redirect()->back()->with('success', 'Supplier deleted successfully!');
    }

    protected function createInventoryLog(
        $inventoryItemId,
        $batchId,
        $movementType,
        $quantity,
        $value,
        $oldTotal,
        $newTotal,
        $remarks = null
    ) {
        return InventoryLog::create([
            'movement_id'        => uniqid('MVT'), // REQUIRED, UNIQUE
            'inventory_item_id'  => $inventoryItemId,
            'inventory_batch_id' => $batchId,
            'user_id'            => Auth::id(),

            // MATCH MIGRATION COLUMNS
            'movement_type'      => $movementType,
            'quantity_change'    => $quantity,
            'cost'               => $value,
            'old_quantity'       => $oldTotal,
            'new_quantity'       => $newTotal,
            'reason'             => $remarks,
            'movement_date'      => now(),
        ]);
    }


}
