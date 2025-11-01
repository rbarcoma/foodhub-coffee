@extends('adminlte::page')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<div class="container-fluid">
<h3 class="mb-1 pt-2 font-weight-bold">Create Sales</h3>
  <p class="text-muted">Welcome to this beautiful panel.</p>

  {{-- ========== CREATE SALE SECTION ========== --}}
  <div class="row g-3">
    {{-- LEFT: Create Sale --}}
    <div class="col-md-8">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="m-0">Create Sale</h6>
        </div>

        <div class="card-body">
          {{-- Add product form --}}
          <form action="{{ route('sales.add') }}" method="POST" class="row g-2 mb-3">
            @csrf
            <div class="col-md-7">
              <select name="product_id" class="form-select" required>
                @foreach($products as $p)
                  <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-cost="{{ $p->cost }}">
                    {{ $p->name }} — ₱{{ number_format($p->price,2) }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <input type="number" name="quantity" class="form-control" min="1" value="1" required>
            </div>
            <div class="col-md-2">
              <button class="btn btn-dark w-100" type="submit">+ Add to Sale</button>
            </div>
          </form>

          {{-- Transaction list table --}}
          <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>Product</th>
                  <th>Price</th>
                  <th>Qty</th>
                  <th>Subtotal</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($cart as $i => $item)
                  <tr>
                    <td>{{ $item['name'] }}</td>
                    <td>₱ {{ number_format($item['price'],2) }}</td>
                    <td>{{ $item['quantity'] }}</td>
                    <td>₱ {{ number_format($item['subtotal'],2) }}</td>
                    <td>
                      <form action="{{ route('sales.remove', $i) }}" method="POST" style="display:inline">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Remove item?')">Remove</button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="text-center text-muted">No items in transaction</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    {{-- RIGHT: Sale Summary --}}
    <div class="col-md-4">
      <div class="card">
        <div class="card-header">
          <h6 class="m-0">Sale Summary</h6>
        </div>
        <div class="card-body">
          <p class="mb-1"><small class="text-muted">Cashier</small><br>{{ Auth::user()->name }}</p>
          <p class="mb-1"><small class="text-muted">Items</small><br>{{ $totalProducts ?? 0 }}</p>
          <p class="mb-1"><small class="text-muted">Total Amount</small><br><strong>₱ {{ number_format($totalAmount ?? 0,2) }}</strong></p>
          <p class="mb-1"><small class="text-muted">Total Cost</small><br>₱ {{ number_format($totalCost ?? 0,2) }}</p>
          <p class="mb-3"><small class="text-muted">Profit</small><br>₱ {{ number_format(($totalAmount - $totalCost) ?? 0,2) }}</p>

          <form action="{{ route('sales.complete') }}" method="POST" class="mb-2">
            @csrf
            <button class="btn btn-success w-100" type="submit" {{ empty($cart) ? 'disabled' : '' }}>Complete Sale</button>
          </form>

          <form action="{{ route('sales.reset') }}" method="POST">
            @csrf
            <button class="btn btn-outline-secondary w-100" type="submit" {{ empty($cart) ? 'disabled' : '' }}>Reset Transaction</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  {{-- ========== DAILY SALES REPORT SECTION ========== --}}
  <div class="mt-5 pt-3">
    <h4 class="mb-3 font-weight-bold">Daily Sale Summary</h4>

    {{-- Summary Cards --}}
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
              <li>{{ $p->name }} — {{ $p->total_sold }} sold</li>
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

    {{-- Sale History Table --}}
<div class="card shadow-sm">
    <div class="card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center w-100">
        <h6 class="m-0 font-weight-bold">Daily Sale History Table</h6>
            <div class="d-flex justify-content-end mb-3">
                <form action="{{ route('sales.exportPDF') }}" method="GET" class="me-2">
                    <select name="filter" class="form-select form-select-sm d-inline w-auto">
                        <option value="daily">Daily</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <button type="submit" class="btn btn-danger btn-sm">📄 Export PDF</button>
                </form>
                <form action="{{ route('sales.exportExcel') }}" method="GET">
                    <select name="filter" class="form-select form-select-sm d-inline w-auto">
                        <option value="daily">Daily</option>
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <button type="submit" class="btn btn-success btn-sm">📊 Export Excel</button>
                </form>
            </div>
        </div>
    </div>

  <div class="card-body">
    <!-- Filters -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
      <form method="GET" class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 small text-muted">Show</label>
        <select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
          <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
          <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
          <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
        </select>
        <span class="small text-muted">entries</span>
      </form>

      <form method="GET" class="d-flex align-items-center gap-2">
        <label class="form-label mb-0 small text-muted">Search:</label>
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search sales..."
               value="{{ request('search') }}">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Go</button>
      </form>
    </div>

    <!-- Table -->
    <div class="table-responsive">
      <table class="table table-striped table-bordered align-middle">
        <thead class="table-light">
          <tr>
            <th>Sale ID</th>
            <th>Staff ID</th>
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
              <td>{{ $s->user->id ?? 'N/A' }}</td>
              <td>{{ \Carbon\Carbon::parse($s->sale_date)->format('Y-m-d') }}</td>
              <td>{{ \Carbon\Carbon::parse($s->sale_time)->timezone('Asia/Manila')->format('h:i:s A') }}</td>
              <td>₱ {{ number_format($s->total_amount, 2) }}</td>
              <td>₱ {{ number_format($s->total_cost, 2) }}</td>
              <td>₱ {{ number_format($s->profit, 2) }}</td>
              <td>
                <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal"
                        data-bs-target="#viewSale{{ $s->id }}">View</button>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted">No records found</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-between align-items-center mt-3 small text-muted flex-wrap gap-2">
      <div>
        <h6>{{ $sales->links('pagination::bootstrap-5') }}</h6>
      </div>
    </div>
  </div>
</div>

{{-- ================= MODALS (moved outside table to fix layout) ================= --}}
@foreach($sales as $s)
<div class="modal fade" id="viewSale{{ $s->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Sale Details — {{ $s->sale_code }}</h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Cashier:</strong> {{ $s->user->name ?? 'N/A' }} (ID: {{ $s->user->id ?? 'N/A' }})</p>
                <p><strong>Date:</strong> {{ $s->sale_date }} | <strong>Time:</strong> {{ $s->sale_time }}</p>
                <hr>
                @php
                    $items = \App\Models\SaleItem::where('sale_id', $s->id)->with('product')->get();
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
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Total Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $i)
                        <tr>
                            <td>₱ {{ number_format($s->profit,2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endforeach

  </div> {{-- END DAILY SALES SECTION --}}
</div> {{-- END CONTAINER --}}

@push('scripts')
<script> document.addEventListener('DOMContentLoaded', function(){
    // 🔍 Filter sales table
const search = document.getElementById('saleSearch');
    if (search) { search.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        document.querySelectorAll('#salesTable tr').forEach(row => { const match = row.dataset.search || '';
        row.style.display = match.includes(query) ? '' : 'none';
    });
 });
} // 💡 Optional: Product price preview

 const productSelect = document.querySelector('select[name="product_id"]');
 if (productSelect) { productSelect.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex]; const price = opt.getAttribute('data-price');
        if (price) console.log(Selected product: ₱${price});
        });
    }
}); </script> @endpush



@endsection
