<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\InventoryItem;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\ProductRequirement;
use App\Models\InventoryLog;
use App\Traits\LogInventoryTrait;
use App\Models\InventoryBatch;
use PDF;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SalesExport;

class SaleController extends Controller
{
    use LogInventoryTrait; 

    public function index(Request $request)
    {
        $products = Product::where('status', '!=', 'Discontinued')->get();

        // Get cart and totals
        $cart = session()->get('sale_cart', []);
        $totalProducts = collect($cart)->sum('quantity');
        $totalAmount = collect($cart)->sum('subtotal');
        $totalCost = collect($cart)->sum(fn($i) => ($i['cost'] ?? 0) * $i['quantity']);

        $query = Sale::with('user')->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('sale_code', 'like', "%{$search}%")
                ->orWhere('total_amount', 'like', "%{$search}%")
                ->orWhere('profit', 'like', "%{$search}%")
                ->orWhereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%");
                });
            });
        }

        $perPage = $request->input('per_page', 10);

        // Filter (daily/monthly/yearly)
        if ($request->filled('filter')) {
            if ($request->filter === 'daily') {
                $query->whereDate('sale_date', now()->toDateString());
            } elseif ($request->filter === 'monthly') {
                $query->whereMonth('sale_date', now()->month);
            } elseif ($request->filter === 'yearly') {
                $query->whereYear('sale_date', now()->year);
            }
        }

        // Apply pagination
        $sales = $query->paginate($perPage)->appends($request->query());

        // Global stats
        $totalSales = Sale::count();
        $totalGross = Sale::sum('total_amount');
        $topSelling = DB::table('sale_items')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->select('products.name', DB::raw('SUM(sale_items.quantity) as total_sold'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->take(3)
            ->get();

        return view('sales.create', compact(
            'products', 'cart', 'totalProducts', 'totalAmount', 'totalCost',
            'sales', 'totalSales', 'totalGross', 'topSelling'
        ));
    }


    // add product to session cart
    public function addToSale(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1'
        ]);

        $product = Product::findOrFail($data['product_id']);
        $qty = (int)$data['quantity'];

        $cart = session()->get('sale_cart', []);

        $found = false;
        foreach ($cart as &$item) {
            if ($item['product_id'] == $product->id) {
                $item['quantity'] += $qty;
                $item['subtotal'] = round($item['price'] * $item['quantity'], 2);
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            $cart[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => (float)$product->price,
                'cost' => (float)$product->cost,
                'quantity' => $qty,
                'subtotal' => round($product->price * $qty, 2),
            ];
        }

        session(['sale_cart' => $cart]);

        return redirect()->route('sales.create')->with('success','Added to sale');
    }

    // remove from cart by index
    public function removeFromSale(Request $request, $index)
    {
        $cart = session()->get('sale_cart', []);
        if (isset($cart[$index])) {
            array_splice($cart, $index, 1);
            session(['sale_cart' => $cart]);
        }
        return redirect()->route('sales.create');
    }

    // reset/clear cart
    public function resetTransaction()
    {
        session()->forget('sale_cart');
        return redirect()->route('sales.create');
    }

    // complete sale: persist sale + sale_items, update inventory based on product requirements
    public function completeSale(Request $request)
    {
        $cart = session()->get('sale_cart', []);
        if (empty($cart)) {
            return redirect()->route('sales.create')->with('error','No items in transaction.');
        }

        DB::beginTransaction();
        try {
            $insufficients = [];

            foreach ($cart as $c) {
                $prod = Product::with('requirements.inventoryItem')->find($c['product_id']);
                if (!$prod) {
                    $insufficients[] = "Product not found (ID {$c['product_id']})";
                    continue;
                }

                foreach ($prod->requirements as $req) {
                    $inv = $req->inventoryItem;
                    if (!$inv) {
                        $insufficients[] = "{$prod->name}: missing ingredient (inventory id {$req->inventory_item_id})";
                        continue;
                    }

                    $needed = $req->quantity_used * $c['quantity'];
                    if ($inv->total_stock < $needed) {
                        $insufficients[] = "{$prod->name} needs {$needed} {$inv->quantity_unit} of {$inv->item_category} (available: {$inv->total_stock})";
                    }
                }
            }

            if (!empty($insufficients)) {
                DB::rollBack();
                $msg = "Cannot complete sale. Insufficient stock for: " . implode(' ; ', $insufficients);
                return redirect()->route('sales.create')->with('error', $msg);
            }

            $totalProducts = collect($cart)->sum('quantity');
            $totalAmount = collect($cart)->sum('subtotal');
            $totalCost = collect($cart)->sum(function($it){
                return ($it['cost'] ?? 0) * $it['quantity'];
            });

            $sale = Sale::create([
                'sale_code' => 'SALE-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4)),
                'user_id' => Auth::id(),
                'total_products' => $totalProducts,
                'total_amount' => $totalAmount,
                'total_cost' => $totalCost,
                'profit' => $totalAmount - $totalCost,
                'sale_date' => Carbon::now('Asia/Manila')->toDateString(),
                'sale_time' => Carbon::now('Asia/Manila')->format('H:i:s'),
            ]);

            foreach ($cart as $c) {
                $prod = Product::with('requirements.inventoryItem')->find($c['product_id']);

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $prod->id,
                    'quantity' => $c['quantity'],
                    'price' => $c['price'],
                    'cost' => $c['cost'],
                    'subtotal' => $c['subtotal'],
                ]);

                foreach ($prod->requirements as $req) {
                    $inv = $req->inventoryItem;
                    if (!$inv) continue;

                    $neededQty = $req->quantity_used * $c['quantity'];

                    // --- FIFO BATCH DEDUCTION START ---
                    // Kunin ang mga batches na may laman pa, unahin ang malapit ma-expire
                    $batches = InventoryBatch::where('inventory_item_id', $inv->id)
                                ->where('quantity', '>', 0)
                                ->orderBy('expiry_date', 'asc')
                                ->orderBy('obtained_date', 'asc')
                                ->get();

                    $remainingNeeded = $neededQty;

                    foreach ($batches as $batch) {
                        if ($remainingNeeded <= 0) break;

                        // Determine kung ilan ang kukunin sa batch na ito
                        $pull = min($batch->quantity, $remainingNeeded);
                        $oldBatchQty = $batch->quantity; // for reference only if needed
                        $oldItemTotal = $inv->total_stock;
                        // Update Batch
                        $batch->quantity -= $pull;
                        $batch->save();
                        // Update Main Item & Log AGAD (Per batch log ito para accurate ang tracking)
                        // Note: Update natin ang inv total stock per pull para tugma ang logs
                        $inv->total_stock = max(0, $inv->total_stock - $pull);
                        $inv->save();
                        // Log Sale
                        $this->createInventoryLog(
                            $inv->id,
                            $batch->id,
                            'sale',
                            -$pull,
                            ($pull * $batch->unit_cost),
                            $oldItemTotal,
                            $inv->total_stock,
                            "Sold via Sale: " . $sale->sale_code
                        );
                        $remainingNeeded -= $pull;
                    }

                    // Ensure status update
                    if (method_exists($inv, 'updateStatus')) {
                        $inv->updateStatus();
                    }
                    // Refresh affected products availability
                    $affectedProducts = \App\Models\Product::whereHas('requirements', function ($q) use ($inv) {
                        $q->where('inventory_item_id', $inv->id);
                    })->get();

                    foreach ($affectedProducts as $affected) {
                        if (method_exists($affected, 'refreshAvailability')) {
                            $affected->refreshAvailability();
                        }
                    }
                }
            }

            DB::commit();
            session()->forget('sale_cart');

            return redirect()->route('sales.create')->with('success','Sale completed successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('sales.create')->with('error','Failed to complete sale: '.$e->getMessage());
        }
    }


    protected function deductInventoryForSale(int $productId, float $soldQty)
    {
        DB::transaction(function () use ($productId, $soldQty) {
            $requirements = ProductRequirement::where('product_id', $productId)
                ->with('inventoryItem')
                ->get();

            foreach ($requirements as $req) {
                $inventoryItem = $req->inventoryItem;
                if (!$inventoryItem) continue;

                // total quantity to subtract = quantity_used * soldQty
                $toSubtract = round((float)$req->quantity_used * $soldQty, 2);

                // update inventory item
                $inventoryItem->total_stock = round((float)$inventoryItem->total_stock - $toSubtract, 2);
                if ($inventoryItem->total_stock < 0) $inventoryItem->total_stock = 0.00;

                $inventoryItem->save();
                $inventoryItem->updateStatus();

                // Optionally create a log entry
                InventoryLog::create([
                    'inventory_id' => $inventoryItem->id,
                    'change' => -$toSubtract,
                    'notes' => "Sale deduction for product {$productId} (sold qty: {$soldQty})",
                    'user_id' => auth()->id(),
                ]);
            }
        });
    }



    // simple history view
    public function history()
    {
        $sales = Sale::with('user')->latest()->paginate(20);
        return view('sales.create', compact('sales'));
    }


}
