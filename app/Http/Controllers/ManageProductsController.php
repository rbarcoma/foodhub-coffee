<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductRequirement;
use App\Models\InventoryItem;
use App\Models\ProductHistoryLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;


class ManageProductsController extends Controller
{
    public function index()
    {
        $products = Product::with(['requirements.inventoryItem'])->get();
        $requirements = ProductRequirement::with('product', 'inventoryItem')->get();

        // Summary cards
        $totalProducts = $products->count();
        $availableProducts = $products->where('status', 'Available')->count();
        $unavailableProducts = $products->where('status', 'Unavailable')->count();
        $avgProfitMargin = round($products->avg(fn($p) => $p->profit_margin) ?? 0, 2);

        // Inventory items for requirement modal
        $inventoryItems = InventoryItem::where('total_stock', '>', 0)->get();

        return view('products.index', compact(
            'products',
            'requirements',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'avgProfitMargin',
            'inventoryItems'
        ));
    }

    // Store New Product ( for default status = Available)
    // inside ManageProductsController

    public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'cost' => 'required|numeric|min:0',
        'inventory_item_id.*' => 'nullable|integer|exists:inventory_items,id',
        'quantity_used.*' => 'nullable|numeric|min:0',
    ]);

    DB::beginTransaction();
    try {

        // 1) Create the new product
        $product = Product::create([
            'name' => $request->name,
            'price' => $request->price,
            'cost' => $request->cost,
            'status' => 'Available',
        ]);

        // 2) Loop through ingredient requirements
        $inventoryIds = $request->inventory_item_id ?? [];
        $quantities   = $request->quantity_used ?? [];

        $historyRequirements = []; // for history log only

        for ($i = 0; $i < count($inventoryIds); $i++) {

            $invId = $inventoryIds[$i];
            $qty   = $quantities[$i];

            if (!$invId || !$qty) continue;

            $inventory = InventoryItem::find($invId);

            if (!$inventory) continue;

            // 2A: Create ProductRequirement record
            ProductRequirement::create([
                'product_id' => $product->id,
                'inventory_item_id' => $invId,
                'quantity_used' => $qty,
                'requirement_code' => 'PREQ-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT)
            ]);

            // 2B: Deduct stock
            $inventory->total_stock -= $qty;
            if ($inventory->total_stock < 0) {
                $inventory->total_stock = 0;
            }
            $inventory->updateStatus();  // updates Available / Low Stock / Out of Stock
            $inventory->save();

            // 2C: Prepare history log requirement entry
            $historyRequirements[] = [
                'item' => $inventory->item_category,
                'qty_used' => $qty,
                'unit' => $inventory->quantity_unit
            ];
        }

        // 3) Save Product History Log
        ProductHistoryLog::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'action_type' => 'Add',
            'reason' => 'New product added',
            'user_id' => Auth::id(),
            'requirements' => $historyRequirements
        ]);

        DB::commit();
        return redirect()->route('products.index')->with('success', 'Product added successfully!');

    } catch (\Throwable $e) {
        DB::rollBack();
        return redirect()->back()->with('error', $e->getMessage());
    }
}

public function showHistory()
    {
        // ALL LOGS (latest first)
        $logs = ProductHistoryLog::with('user')->orderBy('created_at', 'desc')->get();

        // Total changes this month
        $totalChangesThisMonth = ProductHistoryLog::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // Last change employee
        $lastLog = ProductHistoryLog::orderBy('created_at', 'desc')->first();
        $lastEmployee = $lastLog?->user?->name ?? 'N/A';
        $lastDate = $lastLog?->created_at?->format('Y-m-d H:i') ?? 'N/A';

        // Most frequently updated product
        $frequent = ProductHistoryLog::select('product_name', DB::raw('COUNT(*) as count'))
            ->groupBy('product_name')
            ->orderBy('count', 'desc')
            ->first();

        $topProduct = $frequent->product_name ?? 'N/A';
        $topProductCount = $frequent->count ?? 0;

        return view('products-history.history', compact(
            'logs',
            'totalChangesThisMonth',
            'lastEmployee',
            'lastDate',
            'topProduct',
            'topProductCount'
        ));
    }

    // Update Product ( for available or discontinued only)
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'status' => ['required', Rule::in(['Available', 'Discontinued'])],
        ]);

        $product->update($validated);

        // Only refresh if not discontinued
        if ($product->status !== 'Discontinued' && method_exists($product, 'refreshAvailability')) {
            $product->refreshAvailability();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'product' => $product]);
        }

        return redirect()->back()->with('success', 'Product updated successfully!');
    }

    // Delete Product
    public function destroy($id, Request $request)
    {
        // dd($id);
        // dd($request);

        $requestpassword = $request->password;
        $auth = Auth::user();
        $authPassword = $auth->password;


        if (!Hash::check($requestpassword, $authPassword)) {
            return redirect()->route('products.index')
                ->withErrors(['password' => 'Password did not match!'])
                ->with('password_error', 'Password did not match!');
        }


        $product = Product::findOrFail($id);
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }

    // Add Requirement
    public function addRequirement(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_used' => 'required|numeric|min:1',
        ]);

        $req = ProductRequirement::create([
            'product_id' => $validated['product_id'],
            'inventory_item_id' => $validated['inventory_item_id'],
            'quantity_used' => $validated['quantity_used'],
            'requirement_code' => 'PREQ-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT),
        ]);

        // Refresh product availability
        if (method_exists($req->product, 'refreshAvailability')) {
            $req->product->refreshAvailability();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'requirement' => $req]);
        }

        return redirect()->back()->with('success', 'Requirement added successfully!');
    }

    public function showHistoryDetails($id)
    {
        $log = ProductHistoryLog::findOrFail($id);

        return response()->json([
            'id' => $log->id,
            'product_name' => $log->product_name,
            'action_type' => $log->action_type,
            'reason' => $log->reason,
            'date' => $log->created_at->format('Y-m-d H:i:s'),
            'requirements' => $log->requirements ?? []
        ]);
    }


    // Update Requirement
    public function updateRequirement(Request $request, $id)
    {
        $req = ProductRequirement::findOrFail($id);

        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_used' => 'required|numeric|min:1',
        ]);

        $req->update($validated);

        if (method_exists($req->product, 'refreshAvailability')) {
            $req->product->refreshAvailability();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'requirement' => $req]);
        }

        return redirect()->back()->with('success', 'Requirement updated successfully!');
    }

    // Delete Requirement

    public function deleteRequirement($id, Request $request)
    {
        $requestPassword = $request->password;
        $auth = Auth::user();

        if (!Hash::check($requestPassword, $auth->password)) {
            return redirect()->route('products.index')
                ->withErrors(['password' => 'Password did not match!'])
                ->with('password_error', 'Password did not match!');
        }

        $requirement = ProductRequirement::findOrFail($id);
        $requirement->delete();

        return redirect()->route('products.index')->with('success', 'Requirement deleted successfully!');
    }

}
