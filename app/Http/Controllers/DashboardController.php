<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::now('Asia/Manila')->toDateString();
        $startOfDay = Carbon::now('Asia/Manila')->startOfDay();
        $endOfDay = Carbon::now('Asia/Manila')->endOfDay();

        // --- Today's sales & profit ---
        $todaysSalesQuery = Sale::whereDate('sale_date', $today);

        $todaysSalesAmount = (float) $todaysSalesQuery->sum('total_amount');
        $todaysCost = (float) $todaysSalesQuery->sum('total_cost');
        $todaysProfit = round($todaysSalesAmount - $todaysCost, 2);

        $totalInventoryValue = (float) InventoryBatch::sum(DB::raw('quantity * unit_cost'));

        // --- Low stock items count & list ---
        $lowStockItems = InventoryItem::whereColumn('total_stock', '<', 'reorder_level')
            ->orderBy('total_stock', 'asc')
            ->get();

        $lowStockCount = $lowStockItems->count();

        // --- Top 5 Products (by qty sold, last 30 days) ---
        $topProducts = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->whereBetween('s.sale_date', [Carbon::now()->subDays(30)->toDateString(), $today])
            ->select('p.id', 'p.name', DB::raw('SUM(si.quantity) as total_sold'), DB::raw('SUM(si.subtotal) as revenue'))
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        $recentSales = Sale::with('user')
            ->latest()
            ->take(6)
            ->get();

        $recentSalesRows = $recentSales->map(function ($s) {
            return (object)[
                'sale_code' => $s->sale_code,
                'staff' => $s->user?->name ?? 'N/A',
                'time' => Carbon::parse($s->sale_time)->format('h:i A'),
                'items' => $s->total_products,
                'amount' => number_format($s->total_amount, 2),
            ];
        });

        $expiringSoon = InventoryBatch::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [
                Carbon::now()->toDateString(),
                Carbon::now()->addDays(7)->toDateString()
            ])
            ->orderBy('expiry_date', 'asc')
            ->get();


        return view('dashboard.index', [
            'todaysSalesAmount' => $todaysSalesAmount,
            'todaysProfit' => $todaysProfit,
            'totalInventoryValue' => $totalInventoryValue,
            'lowStockCount' => $lowStockCount,
            'lowStockItems' => $lowStockItems,
            'topProducts' => $topProducts,
            'recentSalesRows' => $recentSalesRows,
            'expiringSoon' => $expiringSoon,
        ]);
    }
}
