@extends('adminlte::page')

@section('content')

<div class="container-fluid">
<h3 class="mb-1 pt-2 font-weight-bold">Create Sales</h3>
  <p class="text-muted">Welcome to this beautiful panel.</p>
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true" class="text-light">&times;</span>
        </button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true" class="text-light">&times;</span>
        </button>
    </div>
@endif

  {{-- ========== CREATE SALE SECTION ========== --}}
  <div class="row g-3">
    {{-- LEFT: Create Sale --}}
    <div class="col-md-8">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h6 class="m-0">Create Sale</h6>
        </div>
        <div class="card-body">
          <form action="{{ route('sales.add') }}" method="POST" class="row g-2 mb-3">
          @csrf
            <div class="col-md-7">
                <select name="product_id" class="form-control product-select" required>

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
            <table class="table table-sm table-bordered align-middle mb-5">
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
                    <button class="btn btn-success w-100" type="submit" onclick="return confirm('Are you sure you want to complete this sale?')"
                        {{ empty($cart) ? 'disabled' : '' }}>
                        Complete Sale
                    </button>
                </form>
                <form action="{{ route('sales.reset') }}" method="POST">
                    @csrf
                    <button class="btn btn-outline-secondary w-100" type="submit" onclick="return confirm('Do you want to reset this transaction?')"
                        {{ empty($cart) ? 'disabled' : '' }}>
                        Reset Transaction
                    </button>
                </form>
            </div>
        </div>
    </div>
  </div>
</div> {{-- END CONTAINER --}}

@push('scripts')
{{--
<script src="https://code.jquery.com/jquery-3.6.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> --}}

<script>
    $(document).ready(function () {
        $('select[name="product_id"]').select2({
            placeholder: "Search product...",
            width: '100%'
        });
    });
</script>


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
    });
</script>


@endpush



@push('css')
{{-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> --}}
<style>
    /* Upgraded look ng Select2 */
    .select2-container--default .select2-selection--single {
        height: 38px;
        padding: 5px 8px;
        border: 1px solid #ced4da;
        border-radius: 4px;
    }
    .select2-container--default .select2-selection__arrow {
        height: 36px;
        right: 8px;
    }
</style>
@endpush


@endsection
