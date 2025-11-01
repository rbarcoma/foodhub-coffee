<?php

namespace App\Exports;

use App\Models\Sale;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SalesExport implements FromCollection, WithHeadings
{
    protected $filter;

    public function __construct($filter = 'daily')
    {
        $this->filter = $filter;
    }

    public function collection()
    {
        $query = Sale::query();

        // Filter based on time period
        if ($this->filter === 'daily') {
            $query->whereDate('sale_date', Carbon::today('Asia/Manila'));
        }
        elseif ($this->filter === 'monthly') {
            // PDF. past 30 days
            $query->whereBetween('sale_date', [
                Carbon::now('Asia/Manila')->subDays(30)->toDateString(),
                Carbon::now('Asia/Manila')->toDateString(),
            ]);
        }
        elseif ($this->filter === 'yearly') {
            $query->whereYear('sale_date', Carbon::now('Asia/Manila')->year);
        }

        $sales = $query->orderBy('id', 'desc')->get();

        // Return columns
        return $sales->map(function ($sale) {
            return [
                'Sale ID' => $sale->sale_code,
                'Staff ID' => $sale->user_id,
                'Date' => Carbon::parse($sale->sale_date . ' ' . $sale->sale_time)->format('Y-m-d h:i A'),
                'Total Amount' => $sale->total_amount,
                'Total Cost' => $sale->total_cost,
                'Profit' => $sale->profit,
            ];
        });
    }

    public function headings(): array
    {
        return ['Sale ID', 'Staff ID', 'Date', 'Total Amount', 'Total Cost', 'Profit'];
    }
}
