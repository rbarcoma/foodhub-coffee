@extends('adminlte::page')

@section('content')
{{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> --}}

<h3 class="mb-1 pt-2 font-weight-bold">Manage Inventory</h3>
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

{{-- summary of cards --}}
<div class="row g-3 mb-2">
    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-3">
            <div>
                <div class="small-muted">Total Inventory Value</div>
                <div style="font-size:1.4rem;font-weight:700">
                    ₱{{ number_format($totalValue, 2) }}
                </div>
            </div>
            <div class="kpi-icon"><i class="fas fa-wallet"></i></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-1">
            <div>
                <div class="small-muted">Total Available Items</div>
                <div style="font-size:1.4rem;font-weight:700">{{ $availableItems }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-box"></i></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-2">
            <div>
                <div class="small-muted">Low Stock Items</div>
                <div style="font-size:1.4rem;font-weight:700;color:#d39e00">{{ $lowStock }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-4">
            <div>
                <div class="small-muted">Out of Stock Items</div>
                <div style="font-size:1.4rem;font-weight:700;color:#d9534f">{{ $outStock }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-times"></i></div>
        </div>
    </div>
</div>

{{-- Inventory Items Table --}}

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex align-items-center">
        <h6 class="fw-bold m-0 flex-grow-1 font-weight-bold">Inventory Items Table</h6>
        <button class="btn btn-dark btn-sm px-3" data-toggle="modal" data-target="#addItemModal">
           + Add Item
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="inventoryTable" class="table table-bordered table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Item Category</th>
                        <th>Type</th>
                        <th>Quantity Unit</th>
                        <th>Total Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                        <th>Note</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item->item_category }}</td>
                            <td>{{ $item->type }}</td>
                            <td>{{ $item->quantity_unit }}</td>
                            <td>{{ number_format($item->total_stock, 2) }} {{ $item->quantity_unit }}</td>
                            <td>{{ $item->reorder_level }}</td>
                            <td>
                                @if($item->status === 'Available')
                                    <span class="badge bg-success">{{ $item->status }}</span>
                                @elseif($item->status === 'Low Stock')
                                    <span class="badge bg-warning text-dark">{{ $item->status }}</span>
                                @else
                                    <span class="badge bg-danger">{{ $item->status }}</span>
                                @endif
                            </td>
                            <td>{{ $item->note ?? '' }}</td>
                            <td>
                                <!-- EDIT -->
                                <button class="btn btn-sm btn-outline-primary"
                                        data-toggle="modal"
                                        data-target="#editItemModal{{ $item->id }}"> EDIT
                                </button>
                                <!-- DELETE BUTTON -->
                                <button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteItemModal{{ $item->id }}">
                                    DELETE
                                </button>
                            </td>
                        </tr>
                        {{-- START DELETE MODAL --}}
                        <div class="modal fade" id="deleteItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form action="{{ route('inventory.deleteItem', $item->id) }}" method="POST" class="d-inline"           >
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
                        {{-- END DELETE MODAL --}}
                        {{-- START EDIT PASSWORD CONFIRMATION MODAL --}}
                        {{-- <div class="modal fade" id="editItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form action="{{ route('inventory.verifyPassword', $item->id) }}" method="POST">
                                        @csrf
                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title">Confirm Edit</h5>
                                            <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <label for="form-label">
                                                Please input the password to proceed with <span class="text-primary">EDITING</span>
                                            </label>
                                            <div class="mb-2">
                                                <label class="form-label">Password</label>
                                                <input name="password" type="password" placeholder="Enter your password" required
                                                    class="form-control @error('password') is-invalid @enderror">
                                                @error('password')
                                                <div class="invalid-feedback">
                                                    {{ $message }}
                                                </div>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancel</button>
                                            <button class="btn btn-primary" type="submit">Proceed</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div> --}}
                        {{-- END EDIT PASSWORD CONFIRMATION MODAL --}}

                        <!-- EDIT MODAL -->
                        <div class="modal fade" id="editItemModal{{ $item->id }}" tabindex="-1"
                            aria-labelledby="editItemModalLabel{{ $item->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-md modal-dialog-centered">
                                <div class="modal-content border-0 shadow-sm">
                                    <form class="editItemForm" data-id="{{ $item->id }}" action="{{ route('inventory.updateItem', $item->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')

                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title" id="editItemModalLabel{{ $item->id }}">Edit Inventory Item</h5>
                                            <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Item Category</label>
                                                <input type="text" name="item_category" value="{{ $item->item_category }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Type</label>
                                                <input type="text" name="type" value="{{ $item->type }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Quantity Unit</label>
                                                <input type="text" name="quantity_unit" value="{{ $item->quantity_unit }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Total Stock</label>
                                                <input type="number" value="{{ $item->total_stock }}" class="form-control" disabled>

                                                <input type="hidden" name="absolute_total_stock" value="{{ $item->total_stock }}">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Reorder Level</label>
                                                <input type="number" name="reorder_level" value="{{ $item->reorder_level }}" class="form-control" min="1" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Note</label>
                                                <textarea name="note" class="form-control" placeholder="e.g. changes, corrections">{{ $item->note }}</textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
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


{{-- Most Used Stocks --}}
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body">

        <h6 class="font-weight-bold mb-3 ">Most Sold Stocks</h6>

        @php
            $stocks = $mostUsed->take(9)->values();
        @endphp

        <div class="row text-center">

            @for($col = 0; $col < 3; $col++)
                <div class="col-12 col-sm-6 col-lg-4">
                    @for($row = 0; $row < 3; $row++)
                        @php
                            $index = $col * 3 + $row;
                        @endphp

                        @if(isset($stocks[$index]))
                            <div class="mb-2">
                                <strong>{{ $index + 1 }}.</strong>
                                <span class="text-capitalize">{{ $stocks[$index]->item_category }}</span>

                                {{-- FIX: Display as float with 2 decimals --}}
                                <span class="text-muted">
                                    — {{ number_format($stocks[$index]->total_used, 2) }} used
                                </span>
                            </div>
                        @endif

                    @endfor
                </div>
            @endfor

        </div>

    </div>
</div>



{{-- Inventory Batch Items Table --}}

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0 flex-grow-1 font-weight-bold">Inventory Batch Items Table</h6>
        <button class="btn btn-dark btn-sm px-2" data-toggle="modal" data-target="#addBatchModal">
           + Add Batch Item
        </button>
    </div>
   <div class="card-body">
        <div class="table-responsive">
            <table id="inventoryBatchTable" class="table table-bordered table-striped align-middle">

                <thead class="table-light">
                    <tr>
                        <th>Item Category</th>
                        <th>Branch Title</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Supplier</th>
                        <th>Obtained Date</th>
                        <th>Expiry Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                        @foreach ($batches as $batch)
                            <tr>
                                <td>{{ $batch->item->item_category ?? '—' }}</td>
                                <td>{{ $batch->title }}</td>
                                <td>{{ number_format($batch->quantity, 2) }}</td>
                                <td>₱ {{ number_format($batch->unit_cost, 2) }}</td>
                                <td>{{ $batch->supplier ?? '—' }}</td>
                                <td>{{ $batch->obtained_date ? \Carbon\Carbon::parse($batch->obtained_date)->format('Y-m-d') : '—' }}</td>
                                <td>{{ $batch->expiry_date ? \Carbon\Carbon::parse($batch->expiry_date)->format('Y-m-d') : '—' }}</td>

                                <td>
                                    <!-- Edit Button -->
                                    <button class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#editBatchModal{{ $batch->id }}">
                                        EDIT
                                    </button>
                                    <!-- Delete Button -->
                                    <button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#deleteBatchModal{{ $batch->id }}" >DELETE</button>
                                </td>
                            </tr>

                            {{-- START DELETE MODAL --}}
                            <div class="modal fade" id="deleteBatchModal{{ $batch->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="{{ route('inventory.deleteBatch', $batch->id) }}" method="POST" class="d-inline"           >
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

                            <!-- EDIT MODAL  -->
                            <div class="modal fade" id="editBatchModal{{ $batch->id }}" tabindex="-1"
                                aria-labelledby="editBatchModalLabel{{ $batch->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow-sm">
                                        <form class="editItemForm" action="{{ route('inventory.updateBatch', $batch->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')

                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title">Edit Batch</h5>
                                                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Branch Title</label>
                                                    <input type="text" name="title" value="{{ $batch->title }}" class="form-control" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Quantity</label>
                                                    <input type="number" name="quantity" step="0.01" min="0" value="{{ $batch->quantity }}" class="form-control" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Unit Cost (₱)</label>
                                                    <input type="number" step="0.01" name="unit_cost" value="{{ $batch->unit_cost }}" class="form-control" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Supplier</label>
                                                    <select name="supplier" class="form-control">
                                                        <option value="">Select Supplier</option>
                                                        @foreach ($suppliers as $supplier)
                                                            <option value="{{ $supplier->company_name }}"
                                                                {{ $batch->supplier == $supplier->company_name ? 'selected' : '' }}>
                                                                {{ $supplier->company_name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Obtained Date</label>
                                                    <input type="date" name="obtained_date" value="{{ $batch->obtained_date }}" class="form-control">
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Expiry Date</label>
                                                    <input type="date" name="expiry_date" value="{{ $batch->expiry_date }}" class="form-control">
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Save Changes</button>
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


{{-- Inventory Activity Log Table --}}

{{-- <div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0 font-weight-bold">Inventory Activity Log Table</h6>
    </div>
    <div class="card-body">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-light">
                <tr>
                    <th>Log ID</th>
                    <th>Inventory ID</th>
                    <th>Batch ID</th>
                    <th>Staff ID</th>
                    <th>Action Type</th>
                    <th>Qty Changed</th>
                    <th>Prev Qty</th>
                    <th>New Qty</th>
                    <th>Unit Cost</th>
                    <th>Total Cost</th>
                    <th>Reason</th>
                    <th>Date Time</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td>{{ $log->id }}</td>
                        <td>{{ $log->inventory_id }}</td>
                        <td>{{ $log->batch_id }}</td>
                        <td>{{ $log->staff_id }}</td>
                        <td>{{ $log->action_type }}</td>
                        <td>{{ $log->quantity_changed }}</td>
                        <td>{{ $log->previous_quantity }}</td>
                        <td>{{ $log->new_quantity }}</td>
                        <td>{{ $log->unit_cost }}</td>
                        <td>{{ $log->total_cost }}</td>
                        <td>{{ $log->reason }}</td>
                        <td>{{ $log->date_time }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div> --}}

     {{-- ADD INVENTORY ITEM MODAL --}}

<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="addItemModalLabel">Add Inventory Item</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>
            <form action="{{ route('inventory.addItem') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Item Category</label>
                        <input type="text" name="item_category" class="form-control" placeholder="Item Category" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <input type="text" name="type" class="form-control" placeholder="Type of Product" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity Unit</label>
                        <input type="text" name="quantity_unit" class="form-control" placeholder="Quantity of Product" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reorder Level</label>
                        <input type="number" name="reorder_level" class="form-control" min="1" value="5" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-dark" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

    {{-- ADD INVENTORY BATCH MODAL --}}
<div class="modal fade" id="addBatchModal" tabindex="-1" aria-labelledby="addBatchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="addBatchModalLabel">Add Inventory Batch Item</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>
            <form action="{{ route('inventory.addBatch') }}" method="POST">
                @csrf
                <div class="modal-body">
                    {{-- <div class="mb-3">
                        <label class="form-label">Item Category</label>
                        <select name="item_id" class="form-select" required>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}">{{ $item->item_category }}</option>
                            @endforeach
                        </select>
                    </div> --}}


                    <div class="form-floating">
                        <div class="mb-3">
                            <label class="form-label">Item Category</label>
                            <select name="item_id" class="form-control" required>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">
                                        {{ $item->item_category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Branch Title</label>
                        <input type="text" name="title" class="form-control" placeholder="Enter batch title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" step="0.01" min="0" class="form-control" value="{{ old('quantity', isset($batch) ? $batch->quantity : '') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Unit Cost (₱)</label>
                        <input type="number" step="0.01" name="unit_cost" class="form-control" placeholder="Unit Cost of Product" required>
                    </div>
                    <div class="form-floating">
                        <div class="mb-3">
                            <label class="form-label">Supplier</label>
                            <select name="supplier" class="form-control">
                                <option value="">Select Supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->company_name }}">
                                        {{ $supplier->company_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Obtained Date</label>
                        <input type="date" name="obtained_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- GLOBAL CONFIRM PASSWORD MODAL -->
<div class="modal fade" id="confirmPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Confirm Changes</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p>Please enter your password to continue editing.</p>

                <div class="mb-2">
                    <label class="form-label">Password</label>
                    <input id="editConfirmPassword" type="password" class="form-control" placeholder="Enter yout password">
                    <small id="passwordError" class="text-danger d-none">Incorrect password.</small>
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" id="confirmPasswordBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>



@push('js')
{{-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add Item
    const addItemForm = document.getElementById('addItemForm');
    if (addItemForm) {
        addItemForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch("{{ route('inventory.addItem') }}", {
                method: "POST",
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: new FormData(this)
            }).then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Item added successfully!');
                    location.reload();
                }
            });
        });
    }

    // Add Batch
    const addBatchForm = document.getElementById('addBatchForm');
    if (addBatchForm) {
        addBatchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch("{{ route('inventory.addBatch') }}", {
                method: "POST",
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: new FormData(this)
            }).then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Batch added successfully!');
                    location.reload();
                }
            });
        });
    }

    // Add Supplier
    const addSupplierForm = document.getElementById('addSupplierForm');
    if (addSupplierForm) {
        addSupplierForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetch("{{ route('inventory.addSupplier') }}", {
                method: "POST",
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: new FormData(this)
            }).then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Supplier added successfully!');
                    location.reload();
                }
            });
        });
    }

    // delete item
     document.addEventListener('DOMContentLoaded', function() {
        var modalId = 'deleteItemModal{{ session('open_modal_id') }}';
        var modalElement = document.getElementById(modalId);
        if (modalElement) {
            var modal = new bootstrap.Modal(modalElement);
            modal.show();
        }
    });

    // Most Used Stocks Chart
    const ctx = document.getElementById('mostUsedChart');
    if (ctx) {
        const labels = @json($mostUsed->pluck('item.item_category'));
        const data = @json($mostUsed->pluck('total_quantity'));

        if (labels.length && data.length) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Quantity Used',
                        data: data,
                        backgroundColor: 'rgba(54, 162, 235, 0.5)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: { beginAtZero: true }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    }

    let pendingForm = null;

    $(document).ready(function () {

        // Intercept Edit Item form submit
        $(".editItemForm").on("submit", function (e) {
            e.preventDefault();

            pendingForm = this;

            // clear previous errors + password input
            $("#editConfirmPassword").val("");
            $("#passwordError").addClass("d-none");

            // show confirmation modal
            $("#confirmPasswordModal").modal("show");
        });

        // Handle confirm button click
        $("#confirmPasswordBtn").on("click", function () {

            let password = $("#editConfirmPassword").val().trim();
            if (!password) return;

            $.ajax({
                url: "{{ route('password.check') }}",
                method: "POST",
                data: {
                    _token: "{{ csrf_token() }}",
                    password: password
                },
                success: function (res) {
                    if (res.valid) {
                        pendingForm.submit(); // proceed with update
                    } else {
                        $("#passwordError").removeClass("d-none");
                    }
                }
            });
        });

    });



    $(function () {
        $('#inventoryTable').DataTable({
            responsive: true,
            autoWidth: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
            }
        });
    });

    $(function () {
        $('#inventoryBatchTable').DataTable({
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
    .kpi-2 { background:#fffeea; border:1px solid #696800; }
    .kpi-3 { background:#eaf3ff; border:1px solid #00478f; }
    .kpi-4 { background:#fff2f2; border:1px solid #770000; }

</style>


@endsection


