<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PDF;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\SalesExport;

class SaleHistoryController extends Controller
{
    public function index(Request $request)
    {
        // SUMMARY CARDS
        $totalSales = Sale::count();
        $totalGross = Sale::sum('total_amount');

        $topSelling = SaleItem::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(3)
            ->get();

        // MAIN QUERY - NEWEST FIRST
        $query = Sale::with('user')->orderBy('id', 'DESC');
        // pwede rin: ->latest();

        // SEARCH
        if ($request->filled('search')) {
            $query->where('sale_code', 'like', "%{$request->search}%");
        }

        // GET ALL SALES (NO PAGINATION)
        $sales = $query->get();

        // RETURN VIEW
        return view('process-automation.sale_history.salehistory', compact(
            'totalSales',
            'totalGross',
            'topSelling',
            'sales'
        ));

    }

    public function exportSaleDetailsPDF($id)
    {
        $sale = Sale::with(['items.product', 'user'])->findOrFail($id);

        $pdf = PDF::loadView('process-automation.sale_history.sale_details_pdf', compact('sale'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("sale_details_{$sale->sale_code}.pdf");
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

        $pdf = PDF::loadView('process-automation.sale_history.export_pdf', compact('sales', 'filter'))->setPaper('a4', 'portrait');

        return $pdf->download("sales_report_{$filter}.pdf");
    }

    // Export as Excel
    public function exportExcel(Request $request)
    {
        $filter = $request->get('filter', 'daily');
        return Excel::download(new SalesExport($filter), "sales_report_{$filter}.xlsx");
    }
}
