@extends('adminlte::page')

@section('title', 'Sale History')

@section('content')
<div class="container-fluid">

    <h3 class="mb-1 pt-2 font-weight-bold">Sale History</h3>
    <p class="text-muted">View past sales, daily summary, and export reports.</p>

    {{-- ========== DAILY SALE SUMMARY ========== --}}
    <h4 class="mb-3 font-weight-bold">Daily Sale Summary</h4>
    <div class="row mb-4 g-3">

        <div class="col-md-4 mb-2">
            <div class="kpi-card kpi-1">
                <div>
                    <div class="small-muted">Total # of Sales</div>
                    <div style="font-size:1.4rem;font-weight:700">{{ $totalSales }}</div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4 mb-2">
            <div class="kpi-card kpi-2">
                <div>
                    <div class="small-muted">Top Selling Products</div>
                    <ul class="m-0 p-0" style="list-style:none;font-size:0.9rem">
                        @forelse($topSelling as $p)
                            <li class="font-weight-bold">{{ $p->product->name }} — {{ $p->total_sold }} sold</li>
                        @empty
                            <li class="text-muted">No data yet</li>
                        @endforelse
                    </ul>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-2">
            <div class="kpi-card kpi-3">
                <div>
                    <div class="small-muted">Total Gross</div>
                    <div style="font-size:1.4rem;font-weight:700">
                        ₱{{ number_format($totalGross, 2) }}
                    </div>
                </div>
                <div class="kpi-icon">
                    <i class="fas fa-coins"></i>
                </div>
            </div>
        </div>
    </div>


    {{-- ========== DAILY SALE HISTORY TABLE ========== --}}
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold">Daily Sale History Table</h6>
            <div class="dropdown">
                <button class="btn btn-dark dropdown-toggle" type="button" data-toggle="dropdown">
                    Export Reports
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header fw-bold">PDF</li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportPDF', ['filter' => 'daily']) }}">PDF Daily</a></li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportPDF', ['filter' => 'monthly']) }}">PDF Monthly</a></li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportPDF', ['filter' => 'yearly']) }}">PDF Yearly</a></li>

                    <li><hr class="dropdown-divider"></li>
                    <li class="dropdown-header fw-bold">Excel</li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportExcel', ['filter' => 'daily']) }}">Excel Daily</a></li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportExcel', ['filter' => 'monthly']) }}">Excel Monthly</a></li>
                    <li><a class="dropdown-item" href="{{ route('sales.exportExcel', ['filter' => 'yearly']) }}">Excel Yearly</a></li>
                </ul>
            </div>
        </div>
        <div class="card-body" id="salesData">
            {{-- TABLE --}}
            <div class="table-responsive">
                <table id="SaleHistoryTable" class="table table-bordered table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Sale ID</th>
                            <th>Staff</th>
                            <th>Sale Date</th>
                            <th>Sale Time</th>
                            <th>Total Amount</th>
                            <th>Total Cost</th>
                            <th>Profit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($sales as $s)
                            <tr>
                                <td>{{ $s->sale_code }}</td>
                                <td>{{ $s->user->name ?? 'N/A' }}</td>
                                <td>{{ $s->sale_date }}</td>
                                <td>{{ \Carbon\Carbon::parse($s->sale_time)->format('h:i A') }}</td>
                                <td>₱ {{ number_format($s->total_amount, 2) }}</td>
                                <td>₱ {{ number_format($s->total_cost, 2) }}</td>
                                <td>₱ {{ number_format($s->profit, 2) }}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary me-1" data-toggle="modal"
                                        data-target="#view{{ $s->id }}">View</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted">No records found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- MODALS (MUST BE INSIDE THIS DIV FOR AJAX PAGINATION) --}}
            @foreach($sales as $s)
                <div class="modal fade" id="view{{ $s->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">

                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title">Sale Details — {{ $s->sale_code }}</h5>
                                <button class="btn-close btn-close-white" data-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">
                                <p><strong>Cashier:</strong> {{ $s->user->name ?? 'N/A' }}</p>
                                <p><strong>Date:</strong> {{ $s->sale_date }} |
                                <strong>Time:</strong> {{ $s->sale_time }}</p>
                                <hr>

                                @php
                                    $items = App\Models\SaleItem::where('sale_id', $s->id)->with('product')->get();
                                @endphp

                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product</th>
                                            <th>Qty</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($items as $i)
                                            <tr>
                                                <td>{{ $i->product->name }}</td>
                                                <td>{{ $i->quantity }}</td>
                                                <td>₱ {{ number_format($i->price,2) }}</td>
                                                <td>₱ {{ number_format($i->subtotal,2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                    <a href="{{ route('sale.details.exportPDF', $s->id) }}"
   class="btn btn-danger">
   Export PDF
</a>

                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div> {{-- END #salesData --}}
    </div>


@section('js')
<script>
    $(function () {
        $('#SaleHistoryTable').DataTable({
            responsive: true,
            autoWidth: true,
            pageLength: 10,
            ordering: true,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
            }
        });
    });
</script>
@endsection

<style>
    .kpi-card {
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.03);
        display:flex;
        justify-content:space-between;
        align-items:center;
        min-height:86px;
    }

    .kpi-icon {
        width:56px;
        height:56px;
        border-radius:8px;
        border:1px solid #dcdcdc;
        padding:6px;
        display:flex;
        align-items:center;
        justify-content:center;
        background:white;
        font-size:22px;
    }

    .kpi-1 { background:#eaf9ee; border:1px solid #005312; }
    .kpi-3 { background:#eaf3ff; border:1px solid #00478f; }
    .kpi-2 { background:#faf0ff; border:1px solid #460083; }
    .kpi-4 { background:#fff2f2; border:1px solid #ffd9d9; }
</style>


@endsection
