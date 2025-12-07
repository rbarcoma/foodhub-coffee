@extends('adminlte::page')

@section('content')
{{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> --}}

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

  <div class="row mb-2 g-3">

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-1">
            <div>
                <div class="small-muted">Total Products</div>
                <div style="font-size:1.4rem;font-weight:700">{{ $totalProducts }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-box"></i></div>
        </div>
    </div>

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-2">
            <div>
                <div class="small-muted">Avg Profit Margin</div>
                <div style="font-size:1.4rem;font-weight:700">{{ number_format($avgProfitMargin,2) }}%</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-percentage"></i></div>
        </div>
    </div>

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-3">
            <div>
                <div class="small-muted">Available Products</div>
                <div style="font-size:1.4rem;font-weight:700">{{ $availableProducts }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-4">
            <div>
                <div class="small-muted">Unavailable Products</div>
                <div style="font-size:1.4rem;font-weight:700;color:#d9534f">{{ $unavailableProducts }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-times-circle"></i></div>
        </div>
    </div>

</div>


  {{-- Product List --}}
  <div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center">
        <h6 class="fw-bold m-0 flex-grow-1 font-weight-bold">Product List Table</h6>
        <button class="btn btn-dark btn-sm px-3" data-toggle="modal" data-target="#addProductModal">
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

                <button class="btn btn-sm btn-outline-secondary me-1" data-toggle="modal" data-target="#viewProductModal{{ $product->id }}">VIEW</button>
                {{-- <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete product?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">DELETE</button>
                </form> --}}
                <button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteProductModal{{ $product->id }}" >DELETE</button>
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
                      <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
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
                      <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancel</button>
                      <button class="btn btn-danger" type="submit">Proceed</button>
                   </div>
                 </form>
                </div>
              </div>
            </div>
            {{-- DELETE MODAL END --}}

            @endforeach

          </tbody>
        </table>

        {{-- Put AFTER your product table (outside the table) --}}
@foreach($products as $product)
  <!-- VIEW (readonly) modal -->
  <div class="modal fade" id="viewProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content" style="border-radius:12px;">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Product Details</h5>
          <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <p class="text-muted mb-3">view or edit this product</p>

          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label">Product Name</label>
              <input type="text" class="form-control" value="{{ $product->name }}" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label">Selling Price</label>
              <input type="text" class="form-control" value="{{ number_format($product->price,2) }}" readonly>
            </div>
          </div>

          <div class="p-3 mt-2" style="border:2px solid #2b5aa3; border-radius:6px;">
            <h6 class="fw-bold">Ingredient Requirements</h6>
            <table class="table table-sm mb-0">
              <thead>
                <tr><th>Ingredient</th><th>Quantity Required</th></tr>
              </thead>
              <tbody>
                @forelse($product->requirements as $req)
                  <tr>
                    <td>{{ $req->inventoryItem->item_category ?? 'Unknown' }}</td>
                    <td>{{ $req->quantity_used }} {{ $req->inventoryItem->quantity_unit ?? '' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="2" class="text-center text-muted">No ingredient requirements</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-3">
            <label class="form-label">Status</label>
            <input type="text" class="form-control w-auto" value="{{ $product->status }}" readonly>
          </div>
        </div>

        <div class="modal-footer d-flex">
          <button class="btn btn-dark  border" data-dismiss="modal">Close</button>
          <button class="btn btn-primary" data-dismiss="modal" data-toggle="modal" data-target="#editProductModal{{ $product->id }}">Edit Product</button>
        </div>
      </div>
    </div>
  </div>

    <!-- EDIT modal (per-product) -->
    <div class="modal fade" id="editProductModal{{ $product->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius:12px;">
                <form class="edit-product-form" id="editProductForm{{ $product->id }}" method="POST" action="{{ route('products.req.update', $product->id) }}">
                @csrf
                @method('PUT')

                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">Edit Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $product->name }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Selling Price</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="{{ $product->price }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cost</label>
                        <input type="number" step="0.01" name="cost" class="form-control" value="{{ $product->cost }}" required>
                    </div>
                    </div>

                    <div class="p-3 mt-2" style="border:2px solid #2b5aa3; border-radius:6px;">
                    <h6 class="fw-bold">Ingredient Requirements</h6>

                    <table class="table table-sm">
                        <thead><tr><th style="width:65%;">Ingredient</th><th style="width:20%;">Quantity</th><th style="width:15%;"></th></tr></thead>
                        <tbody id="requirementRows-{{ $product->id }}">
                        {{-- Render existing requirements as rows for edit --}}
                        @foreach($product->requirements as $req)
                            <tr>
                            <td>
                                <input type="hidden" name="inventory_item_id[]" value="{{ $req->inventory_item_id }}">
                                <div class="d-flex align-items-center">
                                <div>{{ $req->inventoryItem->item_category ?? 'Unknown' }}</div>
                                <div class="text-muted ms-2 small">({{ $req->inventoryItem->quantity_unit ?? '' }})</div>
                                </div>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="quantity_used[]" class="form-control form-control-sm" value="{{ $req->quantity_used }}" required>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-danger remove-row">Remove</button>
                            </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>

                    <!-- add-row controls -->
                    <div class="d-flex gap-2 mt-2">
                        <select class="form-control form-control-sm w-50 req-select-inventory mr-3 ml-3" data-target="{{ $product->id }}">
                        @foreach($inventoryItems as $it)
                            <option value="{{ $it->id }}" data-label="{{ $it->item_category }}" data-unit="{{ $it->quantity_unit }}">
                            {{ $it->item_category }} ({{ $it->quantity_unit }}) — stock: {{ $it->total_stock }}
                            </option>
                        @endforeach
                        </select>

                        <input type="number" step="0.001" class="form-control form-control-sm w-25 req-qty mr-3" placeholder="Quantity" data-target="{{ $product->id }}">

                        <button type="button" class="btn btn-outline-dark btn-sm btn-add-ingredient" data-target="{{ $product->id }}">+ Add Ingredient</button>
                    </div>
                    </div>

                    <div class="row mt-3">
                    <div class="col-md-6">
                        <label class="form-label ">Change Description <small class="text-danger">*</small></label>
                        <textarea name="change_description" class="form-control" rows="3" required placeholder="e.g. Increase Selling Price"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control form-control h-30 w-100 req-select-inventory ml-10" required>
                            <option value="Available" {{ $product->status=='Available' ? 'selected' : '' }}>Available</option>
                            {{-- <option value="Unavailable" {{ $product->status=='Unavailable' ? 'selected' : '' }}>Unavailable</option> --}}
                            <option value="Discontinued" {{ $product->status=='Discontinued' ? 'selected' : '' }}>Discontinued</option>
                        </select>
                    </div>
                    </div>
                </div>

                <div class="modal-footer d-flex">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>

                    <!-- Save triggers password modal flow -->
                    <button type="button" class="btn btn-success btn-save-changes" data-product="{{ $product->id }}">Save Changes</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach

      </div>
    </div>
  </div>

<!-- Add Product Modal (updated) -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="addProductForm" action="{{ route('products.store') }}" method="POST">
        @csrf

        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title">Add New Product</h5>
          <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Product Name</label>
                    <input type="text"  id="productName" name="name" class="form-control" placeholder="Enter Product Name" required>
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
                        {{-- @empty
                        <tr>
                            <td colspan="2" class="text-center text-muted">No ingredient requirements</td>
                        </tr> --}}
                    </thead>
                    <tbody id="requirementRows">
                    </tbody>
                </table>
            </div>
            <!-- Proper row input section -->
            <div class="d-flex gap-2 mt-2">
                <!-- Ingredient -->
                <select id="reqSelectInventory" class="form-control form-control-sm w-50">
                    @foreach($inventoryItems as $it)
                        <option value="{{ $it->id }}"
                            data-label="{{ $it->item_category }}"
                            data-unit="{{ $it->quantity_unit }}">
                            {{ $it->item_category }} ({{ $it->quantity_unit }}) — stock: {{ $it->total_stock }}
                        </option>

                    @endforeach
                </select>
                <input id="reqQty" type="number" step="0.001" class="form-control form-control-sm w-25 ml-2" placeholder="Qty">
                <button id="addRequirementRow" type="button" class="btn btn-outline-dark btn-sm ml-2">
                    + Add Ingredient
                </button>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancel</button>
            <button class="btn btn-success" type="submit">Save Product</button>
        </div>

      </form>
    </div>
  </div>
</div>

<!-- GLOBAL PASSWORD CONFIRMATION MODAL -->
<div class="modal fade" id="confirmEditPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Confirm Changes</h5>
                <button class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p>Please enter your password to continue editing this product.</p>

                <input type="password" id="editConfirmPassword" class="form-control"
                       placeholder="Enter password">

                <small id="passwordError" class="text-danger d-none">
                    Incorrect password.
                </small>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" id="confirmPasswordBtn">Confirm</button>
            </div>

        </div>
    </div>
</div>



@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {

    /* =========================================================
       SECTION 1 — ADD PRODUCT MODAL (existing functionality)
       Handles:
       #addRequirementRow
       #reqSelectInventory
       #reqQty
       #requirementRows
    ========================================================= */
    const addBtn = document.getElementById('addRequirementRow');
    const selectInventory = document.getElementById('reqSelectInventory');
    const qtyInput = document.getElementById('reqQty');
    const rowsTbody = document.getElementById('requirementRows');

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

        tr.querySelector('.remove-row').addEventListener('click', () => tr.remove());
        return tr;
    }

    if (addBtn) {
        addBtn.addEventListener('click', () => {
            const selected = selectInventory.options[selectInventory.selectedIndex];
            const invId = selectInventory.value;
            const label = selected ? selected.dataset.label : '';
            const unit = selected ? selected.dataset.unit : '';
            const qty = qtyInput.value || '';

            if (!invId) return alert('Please select an ingredient.');
            if (!qty || parseFloat(qty) <= 0) return alert('Please enter a valid quantity.');

            const row = createRow(invId, label, unit, qty);
            rowsTbody.appendChild(row);

            selectInventory.selectedIndex = 0;
            qtyInput.value = '';
        });
    }

    /* =========================================================
       SECTION 2 — EDIT PRODUCT MODAL (per-product dynamic rows)
       .btn-add-ingredient
       .req-select-inventory
       .req-qty
       #requirementRows-{id}
    ========================================================= */

    document.querySelectorAll('.btn-add-ingredient').forEach(btn => {
        btn.addEventListener('click', () => {
            const pid = btn.dataset.target;
            const select = document.querySelector('.req-select-inventory[data-target="'+pid+'"]');
            const qtyField = document.querySelector('.req-qty[data-target="'+pid+'"]');
            const tbody = document.getElementById('requirementRows-' + pid);

            const invId = select.value;
            const label = select.options[select.selectedIndex]?.dataset.label || '';
            const unit  = select.options[select.selectedIndex]?.dataset.unit  || '';
            const qty   = qtyField.value;

            if (!invId) return alert("Please select an ingredient.");
            if (!qty || parseFloat(qty) <= 0) return alert("Please enter a valid quantity.");

            // 🔥 UPDATED DUPLICATE CHECKER — INSERT HERE
            const exists = [...tbody.querySelectorAll('input[name="inventory_item_id[]"]')]
                .some(i => Number(i.value) === Number(invId));
            if (exists) return alert("Ingredient already added.");

            // Continue normal append
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="inventory_item_id[]" value="${invId}">
                    <div class="d-flex align-items-center">
                        <div>${label}</div>
                        <div class="text-muted ms-2 small">(${unit})</div>
                    </div>
                </td>
                <td>
                    <input type="number" step="0.001" name="quantity_used[]"
                        class="form-control form-control-sm" value="${qty}" required>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-row">Remove</button>
                </td>
            `;

            tbody.appendChild(tr);

            select.selectedIndex = 0;
            qtyField.value = '';
        });
    });


    // Allow removal of pre-rendered rows
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-row')) {
            e.target.closest('tr').remove();
        }
    });


    /* =========================================================
       SECTION 3 — SAVE CHANGES → PASSWORD CONFIRMATION
    ========================================================= */
    /* =========================================================
    SECTION 3 — SAVE CHANGES → PASSWORD CONFIRMATION
    ========================================================= */

    let activeEditForm = null; // store current product form

    document.querySelectorAll('.btn-save-changes').forEach(btn => {
        btn.addEventListener('click', function() {

            const pid = this.dataset.product;
            activeEditForm = document.getElementById('editProductForm' + pid);

            // OPEN PASSWORD MODAL
            document.getElementById('editConfirmPassword').value = "";
            document.getElementById('passwordError').classList.add('d-none');

            $('#confirmEditPasswordModal').modal('show');
        });
    });


    // Confirm button inside modal
    document.getElementById('confirmPasswordBtn').addEventListener('click', function () {

        const password = document.getElementById('editConfirmPassword').value;

        if (!password.trim()) {
            document.getElementById('passwordError').innerText = "Password required.";
            document.getElementById('passwordError').classList.remove('d-none');
            return;
        }

        // AJAX password check
        fetch("{{ route('check.password') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({ password: password })
        })
        .then(res => res.json())
        .then(data => {
            if (data.valid) {

                // CLOSE MODAL
                $('#confirmEditPasswordModal').modal('hide');

                // SUBMIT THE FORM
                if (activeEditForm) {
                    activeEditForm.submit();
                }

            } else {
                // WRONG PASSWORD
                document.getElementById('passwordError').innerText = "Incorrect password.";
                document.getElementById('passwordError').classList.remove('d-none');
            }
        })
        .catch(err => console.error(err));
    });


    /* =========================================================
       SECTION 4 — DATATABLES
    ========================================================= */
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

<script>
document.getElementById('productName').addEventListener('input', function () {
    this.value = this.value.replace(/[^A-Za-z\s]/g, '');
});
</script>

@endpush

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

.kpi-3 { background:#eaf9ee; border:1px solid #008b21; }
.kpi-1 { background:#eaf3ff; border:1px solid #00478f; }
.kpi-2 { background:#faf0ff; border:1px solid #460083; }
.kpi-4 { background:#fff2f2; border:1px solid #a10000; }
</style>


@endsection
