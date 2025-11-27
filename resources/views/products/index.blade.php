@extends('adminlte::page')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<div class="container-fluid">
  <h3 class="mb-1 pt-2 font-weight-bold">Manage Products</h3>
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

  {{-- Summary cards --}}
  <div class="row mb-4 g-3">
    <div class="col-md-3">
      <div class="card p-3">
        <h6 class="text-success">Total Products</h6>
        <h4 class="m-0 text-success">{{ $totalProducts }}</h4>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h6 class="text-success">Avg Profit Margin</h6>
        <h4 class="m-0 text-success">{{ number_format($avgProfitMargin,2) }}%</h4>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h6 class="text-success">Available Products</small>
        <h4 class="m-0 text-success">{{ $availableProducts }}</h4>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h6 class="text-danger">Unavailable Products</h6>
        <h4 class="m-0 text-danger">{{ $unavailableProducts }}</h4>
      </div>
    </div>
  </div>

  {{-- Product List --}}
  <div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center">
        <h6 class="fw-bold m-0 flex-grow-1 font-weight-bold">Product List Table</h6>
        <button class="btn btn-dark btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addProductModal">
            + Add Product
        </button>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table id="ProductListTable" class="table table-striped table-bordered align-middle" id="productsTable">
          <thead class="table-light">
            <tr>
              <th>Name</th>
              <th>Price</th>
              <th>Cost</th>
              <th>Status</th>
              <th>Profit</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="productsTbody">
            @foreach($products as $product)
            <tr data-name="{{ strtolower($product->name) }}" id="product-row-{{ $product->id }}">
              <td>{{ $product->name }}</td>
              <td>₱ {{ number_format($product->price,2) }}</td>
              <td>₱ {{ number_format($product->cost,2) }}</td>
              <td>
                @if($product->status === 'Available')
                  <span class="badge bg-success">Available</span>
                @elseif($product->status === 'Unavailable')
                  <span class="badge bg-danger">Unavailable</span>
                @else
                  <span class="badge bg-secondary">Discontinued</span>
                @endif
              </td>
              <td>₱ {{ number_format($product->profit,2) }}</td>
              <td>
                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editProductModal{{ $product->id }}">EDIT</button>
                {{-- <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete product?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">DELETE</button>
                </form> --}}
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteProductModal{{ $product->id }}" >DELETE</button>
              </td>
            </tr>

            {{-- DELETE MODAL START --}}
            <div class="modal fade" id="deleteProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                 <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="d-inline"           >
                  @csrf
                  @method('DELETE')
                  <div class="modal-header bg-dark text-white">
                      <h5 class="modal-title">Delete Product</h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body">
                    <label for="form-label">
                      Please Input the password to proceed in <span class="text-danger ">DELETION</span>
                    </label>
                     <div class="mb-2">
                        <label class="form-label">Password</label>
                        <input name="password" type="password" placeholder="Enter your password" required class="form-control @error('password') is-invalid @enderror" >
                         @error('password')
                              <div class="invalid-feedback">
                                  {{ $message }}
                              </div>
                          @enderror
                      </div>
                  </div>
                   <div class="modal-footer">
                      <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
                      <button class="btn btn-danger" type="submit">Proceed</button>
                   </div>
                 </form>
                </div>
              </div>
            </div>
            {{-- DELETE MODAL END --}}

            {{-- Edit Product Modal (per-product) --}}
            <div class="modal fade" id="editProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form action="{{ route('products.update', $product->id) }}" method="POST" class="edit-product-form">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-dark text-white">
                      <h5 class="modal-title">Edit Product</h5>
                      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input name="name" class="form-control" value="{{ $product->name }}" required>
                      </div>
                      <div class="mb-2 row">
                        <div class="col">
                          <label class="form-label">Price</label>
                          <input type="number" step="0.01" name="price" class="form-control" value="{{ $product->price }}" required>
                        </div>
                        <div class="col">
                          <label class="form-label">Cost</label>
                          <input type="number" step="0.01" name="cost" class="form-control" value="{{ $product->cost }}" required>
                        </div>
                      </div>

                      {{-- status choices on edit: Available | Discontinued --}}
                      <div class="mb-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                          <option value="Available" {{ $product->status=='Available' ? 'selected' : '' }}>Available</option>
                          <option value="Discontinued" {{ $product->status=='Discontinued' ? 'selected' : '' }}>Discontinued</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
                      <button class="btn btn-dark" type="submit">Save Changes</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- Product Requirements
  <div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center">
      <h6 class="fw-bold m-0 flex-grow-1 font-weight-bold">Product Requirement Table</h6>
        <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#addRequirementModal">
            + Add Requirement
        </button>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead class="table-light">
            <tr>
              <th>Requirement ID</th>
              <th>Product</th>
              <th>Quantity Used</th>
              <th>Inventory Item Used</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($requirements as $req)
              <tr>
                <td>{{ $req->requirement_code }}</td>
                <td>{{ $req->product->name }}</td>
                <td>{{ $req->quantity_used }}</td>
                <td>{{ $req->inventoryItem->item_category ?? '-' }}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editReqModal{{ $req->id }}">EDIT</button>
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRequirementModal{{ $req->id }}">DELETE</button>
                </td>
              </tr>

              START DELETE MODAL
              <div class="modal fade" id="deleteRequirementModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="{{ route('products.req.delete', $req->id) }}" method="POST" class="d-inline"           >
                            @csrf
                            @method('DELETE')
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title">Delete Product</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <label for="form-label">
                                    Please Input the password to proceed in <span class="text-danger ">DELETION</span>
                                </label>
                                <div class="mb-2">
                                    <label class="form-label">Password</label>
                                    <input name="password" type="password" placeholder="Enter your password" required class="form-control @error('password') is-invalid @enderror" >
                                    @error('password')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
                                <button class="btn btn-danger" type="submit">Proceed</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

              Edit Requirement Modal
              <div class="modal fade" id="editReqModal{{ $req->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content">
                    <form action="{{ route('products.req.update', $req->id) }}" method="POST">
                      @csrf
                      @method('PUT')
                      <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title">Edit Requirement</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <div class="mb-2">
                          <label class="form-label">Inventory Item</label>
                          <select name="inventory_item_id" class="form-select" required>
                            @foreach($inventoryItems as $it)
                              <option value="{{ $it->id }}" {{ $req->inventory_item_id == $it->id ? 'selected' : '' }}>{{ $it->item_category }}</option>
                            @endforeach
                          </select>
                        </div>
                        <div class="mb-2">
                          <label class="form-label">Quantity Used</label>
                          <input name="quantity_used" type="number" step="0.001" class="form-control" value="{{ $req->quantity_used }}" required>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
                        <button class="btn btn-dark" type="submit">Save</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>

            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div> --}}
</div>

<!-- Add Product Modal (updated) -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="addProductForm" action="{{ route('products.store') }}" method="POST">
        @csrf

        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Add New Product</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">

          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label">Product Name</label>
              <input type="text" name="name" class="form-control" placeholder="Enter Product Name" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Price</label>
              <input type="number" name="price" step="0.01" class="form-control" placeholder="Enter Price" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Cost</label>
              <input type="number" name="cost" step="0.01" class="form-control" placeholder="Enter Cost" required>
            </div>
          </div>

          <input type="hidden" name="status" value="Available">

          <hr>

          <h6 class="fw-bold mb-2 font-weight-bold">Ingredient Requirements</h6>

          <div class="table-responsive">
            <table class="table table-sm table-bordered" id="requirementsTable">
              <thead class="table-light">
                <tr>
                  <th style="width:65%;">Ingredient</th>
                  <th style="width:20%;">Quantity</th>
                  <th style="width:15%;"></th>
                </tr>
              </thead>
              <tbody id="requirementRows">
                <!-- dynamic rows inserted here -->
              </tbody>
            </table>
          </div>

          <div class="d-flex gap-2">
            <select id="reqSelectInventory" class="form-select form-select-sm w-50">
              <option value="">Select ingredient...</option>
              @foreach($inventoryItems as $it)
                <option value="{{ $it->id }}" data-label="{{ $it->item_category }}" data-unit="{{ $it->quantity_unit }}">
                  {{ $it->item_category }} ({{ $it->quantity_unit }}) — stock: {{ $it->total_stock }}
                </option>
              @endforeach
            </select>

            <input id="reqQty" type="number" step="0.001" class="form-control form-control-sm w-25" placeholder="Qty">

            <button id="addRequirementRow" type="button" class="btn btn-outline-dark btn-sm">+ Add Ingredient</button>
          </div>

        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-dark" type="submit">Save Product</button>
        </div>

      </form>
    </div>
  </div>
</div>


{{-- Add Requirement  Modal
<div class="modal fade" id="addRequirementModal" tabindex="-1" aria-labelledby="addRequirementLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="addRequirementForm" action="{{ route('products.req.add') }}" method="POST">
        @csrf
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="addRequirementLabel">Add Product Requirement</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">Product</label>
            <select name="product_id" class="form-select" required>
              @foreach($products as $p)
                <option value="{{ $p->id }}">{{ $p->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Inventory Item</label>
            <select name="inventory_item_id" class="form-select" required>
              @foreach($inventoryItems as $it)
                <option value="{{ $it->id }}">{{ $it->item_category }} ({{ $it->quantity_unit }})</option>
              @endforeach
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label">Quantity Used</label>
            <input type="number" step="0.001" name="quantity_used" placeholder="Quantity Used" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
          <button class="btn btn-dark" type="submit">Save Requirement</button>
        </div>
      </form>
    </div>
  </div>
</div> --}}



@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {

    /* =========================================================
       DYNAMIC INGREDIENT REQUIREMENTS (FINAL MERGED VERSION)
       ---------------------------------------------------------
       Uses:
       #addRequirementRow     → ADD BUTTON
       #reqSelectInventory    → SELECT INGREDIENT
       #reqQty                → QUANTITY INPUT
       #requirementRows       → TABLE BODY
    ========================================================= */

    const addBtn = document.getElementById('addRequirementRow');
    const selectInventory = document.getElementById('reqSelectInventory');
    const qtyInput = document.getElementById('reqQty');
    const rowsTbody = document.getElementById('requirementRows');

    // Function to create a table row
    function createRow(invId, label, unit, qty) {
        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td>
                <input type="hidden" name="inventory_item_id[]" value="${invId}">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">${label}</div>
                    <div class="text-muted ms-3 small">(${unit})</div>
                </div>
            </td>

            <td>
                <input type="number" step="0.001" name="quantity_used[]"
                    class="form-control form-control-sm"
                    value="${qty}" required>
            </td>

            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger remove-row">
                    Remove
                </button>
            </td>
        `;

        // Add delete button event
        tr.querySelector('.remove-row').addEventListener('click', () => tr.remove());

        return tr;
    }

    // ADD ROW event
    if (addBtn) {
        addBtn.addEventListener('click', () => {

            const selected = selectInventory.options[selectInventory.selectedIndex];
            const invId = selectInventory.value;
            const label = selected ? selected.dataset.label : '';
            const unit = selected ? selected.dataset.unit : '';
            const qty = qtyInput.value || '';

            // Validate inventory item
            if (!invId) {
                alert('Please select an ingredient.');
                return;
            }

            // Validate quantity
            if (!qty || parseFloat(qty) <= 0) {
                alert('Please enter a valid quantity.');
                return;
            }

            // Create row
            const row = createRow(invId, label, unit, qty);
            rowsTbody.appendChild(row);

            // Reset UI
            selectInventory.selectedIndex = 0;
            qtyInput.value = '';
        });
    }

    $(function () {
        $('#ProductListTable').DataTable({
            responsive: true,
            autoWidth: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
            }
        });
    });

});
</script>
@endpush


@endsection
