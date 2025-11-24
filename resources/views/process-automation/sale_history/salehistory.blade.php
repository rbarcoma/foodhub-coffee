@extends('adminlte::page')

@section('title', 'Sale History')

@section('content')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<div class="container-fluid">

    <h3 class="mb-1 pt-2 font-weight-bold">Sale History</h3>
    <p class="text-muted">View past sales, daily summary, and export reports.</p>

    {{-- ========== DAILY SALE SUMMARY ========== --}}
    <div class="mt-4">
        <h4 class="mb-3 font-weight-bold">Daily Sale Summary</h4>

        <div class="row mb-4 g-3">
            <div class="col-md-4">
                <div class="card text-center p-3">
                    <h6 class="text-success">Total # of Sales</h6>
                    <h4 class="m-0 text-success">{{ $totalSales }}</h4>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card text-center p-3">
                    <h6 class="text-success">Top Selling Products</h6>
                    <ul class="list-unstyled m-0">
                        @forelse($topSelling as $p)
                            <li>{{ $p->product->name }} — {{ $p->total_sold }} sold</li>
                        @empty
                            <li class="text-muted">No data yet</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card text-center p-3">
                    <h6 class="text-success">Total Gross</h6>
                    <h4 class="m-0 text-success">₱ {{ number_format($totalGross, 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    {{-- ========== DAILY SALE HISTORY TABLE ========== --}}
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold">Daily Sale History Table</h6>

            <div class="d-flex gap-2">
                <form action="{{ route('sales.exportPDF') }}" method="GET">
                    <select name="filter" class="form-select form-select-sm d-inline w-auto">
                        <option value="daily">Daily</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <button class="btn btn-danger btn-sm">📄 PDF</button>
                </form>

                <form action="{{ route('sales.exportExcel') }}" method="GET">
                    <select name="filter" class="form-select form-select-sm d-inline w-auto">
                        <option value="daily">Daily</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <button class="btn btn-success btn-sm">📊 Excel</button>
                </form>
            </div>
        </div>

        <div class="card-body" id="salesData">
            {{-- TABLE --}}
            <div class="table-responsive">
                <table id="DailySaleHistoryTable" class="table table-bordered table-striped">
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
                                    <button class="btn btn-sm btn-dark" data-bs-toggle="modal"
                                        data-bs-target="#view{{ $s->id }}">View</button>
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
                                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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

                                <h6>Total Profit: ₱ {{ number_format($s->profit,2) }}</h6>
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
        $('#DailySaleHistoryTable').DataTable({
            responsive: true,
            autoWidth: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
            }
        });
    });
</script>
@endsection

@endsection
