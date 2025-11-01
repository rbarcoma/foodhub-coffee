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
use DB;
use PDF;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SalesExport;

class SaleController extends Controller
{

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

                //  Reduce inventory only once per requirement
                foreach ($prod->requirements as $req) {
                    $inv = $req->inventoryItem;
                    if ($inv) {
                        $deduct = $req->quantity_used * $c['quantity'];
                        $inv->total_stock = max(0, $inv->total_stock - $deduct);
                        $inv->save();

                        // Update ALL related products that use this inventory item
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
            }

            DB::commit();
            session()->forget('sale_cart');

            return redirect()->route('sales.create')->with('success','Sale completed successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('sales.create')->with('error','Failed to complete sale: '.$e->getMessage());
        }
    }

    // simple history view
    public function history()
    {
        $sales = Sale::with('user')->latest()->paginate(20);
        return view('sales.create', compact('sales'));
    }

    // Export as PDF
    public function exportPDF(Request $request)
    {
        $filter = $request->get('filter', 'daily');
        $query = Sale::query();

        // Filter based on time period
        if ($filter === 'daily') {
            $query->whereDate('sale_date', Carbon::today('Asia/Manila'));
        }
        elseif ($filter === 'monthly') {
            $query->whereBetween('sale_date', [
                Carbon::now('Asia/Manila')->subDays(30)->toDateString(),
                Carbon::now('Asia/Manila')->toDateString(),
            ]);
        }
        elseif ($filter === 'yearly') {
            $query->whereYear('sale_date', Carbon::now('Asia/Manila')->year);
        }
        elseif ($filter === 'all') {
            // walang filter
        }
        $sales = $query->orderBy('id', 'desc')->get();

        $pdf = PDF::loadView('sales.export_pdf', compact('sales', 'filter'))->setPaper('a4', 'portrait');

        return $pdf->download("sales_report_{$filter}.pdf");
    }

    // Export as Excel
    public function exportExcel(Request $request)
    {
        $filter = $request->get('filter', 'daily');
        return Excel::download(new SalesExport($filter), "sales_report_{$filter}.xlsx");
    }

}
