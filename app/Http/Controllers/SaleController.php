<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\InventoryItem; // used to update stock via product requirements
use Illuminate\Support\Str;
use DB;

class SaleController extends Controller
{
    // show create sale page
    public function index()
    {
        // ✅ 1. Get available products (excluding discontinued)
        $products = \App\Models\Product::where('status', '!=', 'Discontinued')->get();

        // ✅ 2. Get session cart
        $cart = session()->get('sale_cart', []);

        // ✅ 3. Compute sale summary totals
        $totalProducts = collect($cart)->sum('quantity');
        $totalAmount = collect($cart)->sum('subtotal');
        $totalCost = collect($cart)->sum(function($item) {
            return ($item['cost'] ?? 0) * $item['quantity'];
        });

        // ✅ 4. Fetch recent completed sales for Daily Sale History Table
        $sales = \App\Models\Sale::with('user')->latest()->take(10)->get();

        // ✅ 5. Compute summary card data (Daily Summary)
        $totalSales = $sales->count(); // total number of sales
        $totalGross = $sales->sum('total_amount'); // total gross amount
        $topSelling = \DB::table('sale_items')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->select('products.name', \DB::raw('SUM(sale_items.quantity) as total_sold'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_sold')
            ->take(3)
            ->get();

        // ✅ 6. Return everything to sales.create view
        return view('sales.create', compact(
            'products',
            'cart',
            'totalProducts',
            'totalAmount',
            'totalCost',
            'sales',
            'totalSales',
            'totalGross',
            'topSelling'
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

        // if product exists in cart, increase quantity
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
                'sale_date' => now()->toDateString(),
                'sale_time' => now()->toTimeString(),
            ]);

            // create sale_items and update inventory per product requirements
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

                // reduce inventory based on product requirements (if any)
                foreach ($prod->requirements as $req) {
                    $inv = $req->inventoryItem;
                    if ($inv) {
                        // required quantity = requirement.quantity_used * number of product units sold
                        $deduct = $req->quantity_used * $c['quantity'];
                        $inv->total_stock = max(0, $inv->total_stock - $deduct);
                        $inv->save();
                    }
                }

                // after adjusting batches/items, refresh product availability (if implemented)
                if (method_exists($prod, 'refreshAvailability')) {
                    $prod->refreshAvailability();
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

    // optional: simple history view
    public function history()
    {
        $sales = Sale::with('user')->latest()->paginate(20);
        return view('sales.history', compact('sales'));
    }
}
