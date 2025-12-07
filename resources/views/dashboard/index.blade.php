@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1 class="mb-1 font-weight-bold">Dashboard</h1>
    <p class="text-muted">Monitor your business performance at a glance</p>
@stop

@section('content')
    <style>
    /* quick local styles to match the pastel boxed style */
    .kpi-card {
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.03);
        display:flex;
        justify-content:space-between;
        align-items:center;
        min-height:86px;
    }
    .kpi-1 { background:#eaf9ee; border:1px solid #008a20; }
    .kpi-2 { background:#eaf3ff; border:1px solid #004080; }
    .kpi-3 { background:#faf0ff; border:1px solid #3b006e; }
    .kpi-4 { background:#fff2f2; border:1px solid #7e0000; }
/*
    .kpi-1 { background:#eaf9ee; border:1px solid #005312; }
    .kpi-2 { background:#fffeea; border:1px solid #696800; }
    .kpi-3 { background:#eaf3ff; border:1px solid #00478f; }
    .kpi-4 { background:#fff2f2; border:1px solid #770000; } */

    .kpi-icon {
        width:56px;height:56px;border-radius:8px;border:1px solid #1111;padding:6px; display:flex;align-items:center;justify-content:center;
        background:white;
    }
    .panel-box {
        border-radius:10px;border:1px solid #dcdcdc;padding:16px;background:#fff;
    }

    .top-list .list-item {
        padding:14px;border-bottom:1px solid #efefef;
    }

    .top-list .list-item:last-child{
        border-bottom:0;
    }

    .low-alert {
        background:#fff6f6;border:1px solid #f5d7d7;border-radius:10px;padding:12px;
    }

    .recent-table {
        border-radius:10px;border:1px solid #dcdcdc;padding:16px;background:#fff;
    }

    .small-muted {
        color:#777;font-size:0.9rem;
    }

    .low-stock-scroll {
        max-height: 320px; /* Adjust this until pantay height with Top 5 panel */
        overflow-y: auto;
        padding-right: 6px;
    }

    .low-stock-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .low-stock-scroll::-webkit-scrollbar-thumb {
        background: #d6bcbc;
        border-radius: 10px;
    }

    .low-stock-scroll::-webkit-scrollbar-thumb:hover {
        background: #b89e9e;
    }

    .low-stock-scroll {
        max-height: 375px;
    }

    .expiring-scroll {
        max-height: 320px; /* ~6 rows */
        overflow-y: auto;
        padding-right: 6px;
    }

    .expiring-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .expiring-scroll::-webkit-scrollbar-thumb {
        background: #cfcfcf;
        border-radius: 10px;
    }

    .expiring-scroll::-webkit-scrollbar-thumb:hover {
        background: #b1b1b1;
    }

    .expiring-scroll {
        max-height: 320px; /* ~6 rows */
        overflow-y: auto;
        padding-right: 6px;
    }

    .expiring-scroll::-webkit-scrollbar {
        width: 6px;
    }

    .expiring-scroll::-webkit-scrollbar-thumb {
        background: #cfcfcf;
        border-radius: 10px;
    }

    .expiring-scroll::-webkit-scrollbar-thumb:hover {
        background: #b1b1b1;
    }



</style>

<div class="container-fluid">

    {{-- KPI cards --}}
    <div class="row g-3 mb-2">
        <div class="col-md-3 mb-2">
            <div class="kpi-card kpi-1">
                <div>
                    <div class="small-muted">Today's Sales</div>
                    <div style="font-size:1.25rem;font-weight:600">₱{{ number_format($todaysSalesAmount,2) }}</div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2">
            <div class="kpi-card kpi-2">
                <div>
                    <div class="small-muted">Today's Profit</div>
                    <div style="font-size:1.25rem;font-weight:600">₱{{ number_format($todaysProfit,2) }}</div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2">
            <div class="kpi-card kpi-3">
                <div>
                    <div class="small-muted">Total Inventory Value</div>
                    <div style="font-size:1.25rem;font-weight:600">₱{{ number_format($totalInventoryValue,2) }}</div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-box"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-2">
            <div class="kpi-card kpi-4">
                <div>
                    <div class="small-muted">Low Stock Items</div>
                    <div style="font-size:1.25rem;font-weight:600;color:#d9534f">{{ $lowStockCount }}
                        <span class="ml-2 large-muted"  style="color:#d9534f;font-size:0.85rem">Alert</span>
                    </div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Panels: Left Top 5 & Right Low Stock --}}
    <div class="row g-3 mb-2">
        <div class="col-md-7">
            <div class="panel-box mb-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div style="font-weight:700">Top 5 Products (Last 30 days)</div>
                </div>
                <div class="top-list">
                    @forelse($topProducts as $p)
                        <div class="list-item d-flex justify-content-between align-items-center">
                            <div>
                                <div style="font-weight:600">{{ $p->name }}</div>
                                <div class="small-muted">{{ (int)$p->total_sold }} sold</div>
                            </div>
                            <div style="text-align:right;min-width:120px">
                                <div style="font-weight:600">₱{{ number_format($p->revenue ?? 0,2) }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="list-item text-center text-muted">No sales in the last 30 days.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="panel-box low-alert">
                <div style="font-weight:700;color:#c0392b">Low Stock Alerts</div>
                <div class="low-stock-scroll mt-3">
                    @if($lowStockItems->isEmpty())
                        <div class="text-muted">No low stock items.</div>
                    @else
                        @foreach($lowStockItems as $item)
                            <div class="mb-2" style="border:1px solid #f3d6d6;padding:10px;border-radius:6px;background:#fff;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div style="font-weight:600">{{ $item->item_category }}</div>
                                        <div class="small-muted">Reorder level: {{ $item->reorder_level }} {{ $item->quantity_unit }}</div>
                                    </div>
                                    <div style="text-align:right;color:#c0392b;font-weight:700">
                                        {{ $item->total_stock }} {{ $item->quantity_unit }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Expiring Soon Table (Next 7 Days) --}}
    <div class="row mb-3">
        <div class="col-12">
            <div class="recent-table">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div style="font-weight:700">Expiring Soon (Next 7 Days)</div>
                    <div class="small-muted">Expiration alerts</div>
                </div>

                <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                    <table class="table table-borderless">
                       <thead class="sticky-top bg-white">
                            <tr style="border-top:1px solid #eaeaea;border-bottom:1px solid #eaeaea;">
                                <th>Item</th>
                                <th>Branch Title</th>
                                <th>Quantity</th>
                                <th>Expiry Date</th>
                                <th>Days Left</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($expiringSoon as $b)
                                @php
                                    $daysLeft = \Carbon\Carbon::now()->diffInDays($b->expiry_date, false);

                                    // color highlight
                                    $color = $daysLeft <= 2 ? '#ff6b6b' : ($daysLeft <= 5 ? '#ffa502' : '#ffda79');
                                @endphp

                                <tr>
                                    <td>{{ $b->item->item_category ?? '—' }}</td>
                                    <td>{{ $b->title }}</td>
                                    <td>{{ number_format($b->quantity, 2) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($b->expiry_date)->format('Y-m-d') }}</td>
                                    <td style="font-weight:700; color: {{ $color }}">
                                        {{ $daysLeft }} day(s)
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        No items expiring within the next 7 days.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>
            </div>
        </div>
    </div>


    {{-- Recent Sales Table --}}
    <div class="row">
        <div class="col-12">
            <div class="recent-table">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div style="font-weight:700">Recent Sales</div>
                    <div class="small-muted">Latest transactions</div>
                </div>

                <div class="table-responsive">
                    <table class="table table-borderless">
                        <thead>
                            <tr style="border-top:1px solid #eaeaea;border-bottom:1px solid #eaeaea;">
                                <th>Sale ID</th>
                                <th>Staff</th>
                                <th>Time</th>
                                <th>Items</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSalesRows as $r)
                                <tr>
                                    <td>{{ $r->sale_code }}</td>
                                    <td>{{ $r->staff }}</td>
                                    <td>{{ $r->time }}</td>
                                    <td>{{ $r->items }}</td>
                                    <td>₱{{ $r->amount }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No recent sales</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>



    </div>

</div>
@stop

@section('js')
{{-- small js: nothing required --}}
@stop
