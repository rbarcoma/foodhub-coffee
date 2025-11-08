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

       $mostUsed = InventoryBatch::query()
            ->when(InventoryBatch::exists(), function ($query) {
                return $query->with('item')
                    ->whereNotNull('inventory_item_id')
                    ->selectRaw('inventory_item_id, SUM(quantity) as total_quantity')
                    ->groupBy('inventory_item_id')
                    ->orderByDesc('total_quantity')
                    ->take(10);
            })
            ->get() ?? collect();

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
            'total_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:1',
        ]);

        $item = InventoryItem::create($validated);
        $item->updateStatus();

        return redirect()->back()->with('success', ' Item added successfully!');
    }

    // ADD BATCH ITEM
    public function addBatch(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|exists:inventory_items,id',
            'title' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'obtained_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:obtained_date',
        ]);

        $batch = InventoryBatch::create([
            'inventory_item_id' => $validated['item_id'],
            'title' => $validated['title'],
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'],
            'supplier' => $validated['supplier'] ?? null,
            'obtained_date' => $validated['obtained_date'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,
        ]);

        $item = InventoryItem::find($validated['item_id']);
        $item->total_stock += $validated['quantity'];
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        return redirect()->back()->with('success', 'Batch added and inventory updated successfully!');
    }

    //  UPDATE ITEM
    public function updateItem(Request $request, $id)
    {
        $validated = $request->validate([
            'item_category' => 'required|string|max:255',
            'type' => 'required|string|max:255',
            'quantity_unit' => 'required|string|max:100',
            'total_stock' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:1',
        ]);

        $item = InventoryItem::findOrFail($id);
        $item->update($validated);
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        return redirect()->back()->with('success', 'Item updated successfully!');
    }



    //  UPDATE BATCH
    public function updateBatch(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'supplier' => 'nullable|string|max:255',
            'obtained_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:obtained_date',
        ]);

        $batch = InventoryBatch::findOrFail($id);
        $item = InventoryItem::find($batch->inventory_item_id);

        $oldQty = $batch->quantity;
        $newQty = $validated['quantity'];
        $diff = $newQty - $oldQty;

        $batch->update($validated);
        $item->total_stock += $diff;
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        return redirect()->back()->with('success', 'Batch and inventory updated successfully!');
    }

    // DELETE BATCH
    public function deleteBatch($id, Request $request)
    {
        $requestPassword = $request->password;
        $auth = Auth::user();

        if (!Hash::check($requestPassword, $auth->password)) {
            return redirect()->back()
                ->withErrors(['password' => 'Password did not match!'])
                ->with('password_error', 'Password did not match!');
        }

        $batch = InventoryBatch::findOrFail($id);
        $item = InventoryItem::find($batch->inventory_item_id);

        $item->total_stock -= $batch->quantity;
        if ($item->total_stock < 0) {
            $item->total_stock = 0;
        }

        $item->updateStatus();
        $this->refreshAffectedProducts($item);

        $batch->delete();

        return redirect()->back()->with('success', 'Batch deleted and inventory updated successfully!');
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
            return redirect()->route('inventory.index')
                ->withErrors(['password' => 'Password did not match!'])
                ->with('password_error', 'Password did not match!')
                ->with('open_modal_id', $id);
        }

        $item = InventoryItem::findOrFail($id);
        $item->delete();

        return redirect()->route('inventory.index')->with('success', 'Item deleted successfully!');
    }

    // PRE-UPDATE ITEM: Store edited data in session and open password modal
    public function preUpdateItem(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'item_category' => 'required|string|max:255',
                'type' => 'required|string|max:255',
                'quantity_unit' => 'required|string|max:100',
                'reorder_level' => 'required|integer|min:1',
            ]);

            // Store the edited data in session
            session(['edit_item_data' => $validated, 'edit_item_id' => $id]);

            // Redirect back to open the password modal
            return redirect()->back()->with('open_edit_password_modal', $id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withInput()->withErrors($e->errors())->with('open_edit_modal', $id);
        }
    }

    // VERIFY EDIT PASSWORD
    public function verifyEditPassword($id, Request $request)
    {
        $auth = Auth::user();

        if (!Hash::check($request->password, $auth->password)) {
            return redirect()
                ->route('inventory.index')
                ->withErrors(['password' => 'Password did not match!'])
                ->with('edit_password_error', 'Password did not match!')
                ->with('open_edit_password_modal', $id);
        }

        // Password correct, proceed to update
        $editData = session('edit_item_data');
        $editId = session('edit_item_id');

        if (!$editData || $editId != $id) {
            return redirect()->route('inventory.index')->with('error', 'Edit data not found.');
        }

        $item = InventoryItem::findOrFail($id);
        $item->update($editData);
        $item->updateStatus();

        $this->refreshAffectedProducts($item);

        // Clear session data
        session()->forget(['edit_item_data', 'edit_item_id']);

        return redirect()->route('inventory.index')->with('success', 'Item updated successfully!');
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

}
