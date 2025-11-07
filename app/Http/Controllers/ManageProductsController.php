<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductRequirement;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
        $inventoryItems = InventoryItem::all();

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
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'status' => 'nullable|string|in:Available',
        ]);

        // Default status = Available
        $validated['status'] = $validated['status'] ?? 'Available';

        $product = Product::create($validated);

        // Only refresh availability if method exists AND requirements exist
        if (method_exists($product, 'refreshAvailability') && $product->requirements()->exists()) {
            $product->refreshAvailability();
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'product' => $product]);
        }

        return redirect()->back()->with('success', 'Product added successfully!');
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

    // REQUIREMENTS CRUD
    // Add Requirement
    public function addRequirement(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_used' => 'required|numeric|min:0.0001',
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

    // Update Requirement
    public function updateRequirement(Request $request, $id)
    {
        $req = ProductRequirement::findOrFail($id);

        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_used' => 'required|numeric|min:0.0001',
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
