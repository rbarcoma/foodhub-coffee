@extends('adminlte::page')

@section('title', 'Suppliers')

@section('content_header')
    <h1>Suppliers</h1>
    <p class="text-muted">See who supplies our stocks</p>
@stop

@section('content')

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

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0">Supplier Details Table</h6>
        <button class="btn btn-dark btn-sm" data-toggle="modal" data-target="#addSupplierModal">
            + Add New Supplier
        </button>
    </div>

    <div class="card-body">
        <table id="SupplierDetailsTable" class="table table-bordered table-striped align-middle">
            <thead class="table-light">
                <tr>
                    <th>Company Name</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th width="160">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($suppliers as $supplier)
                    <tr>
                        <td>{{ $supplier->company_name }}</td>
                        <td>{{ $supplier->contact }}</td>
                        <td>{{ $supplier->email }}</td>
                        <td>{{ $supplier->address }}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-toggle="modal"
                                data-target="#editSupplierModal{{ $supplier->id }}">
                                EDIT
                            </button>

                            <button class="btn btn-sm btn-outline-danger" data-toggle="modal"
                                data-target="#deleteSupplierModal{{ $supplier->id }}">
                                DELETE
                            </button>
                        </td>
                    </tr>

                    {{-- EDIT SUPPLIER MODAL --}}
                    <div class="modal fade" id="editSupplierModal{{ $supplier->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('suppliers.update', $supplier->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="modal-header bg-dark text-white">
                                        <h5 class="modal-title">Edit Supplier</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="mb-2">
                                            <label class="form-label">Company Name</label>
                                            <input type="text" name="company_name" class="form-control"
                                                value="{{ $supplier->company_name }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label">Contact</label>
                                            <input type="text" name="contact" class="form-control"
                                                value="{{ $supplier->contact }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label">Email</label>
                                            <input type="email" name="email" class="form-control"
                                                value="{{ $supplier->email }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label">Address</label>
                                            <input type="text" name="address" class="form-control"
                                                value="{{ $supplier->address }}" required>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-dark">Save</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- DELETE SUPPLIER MODAL --}}
                    <div class="modal fade" id="deleteSupplierModal{{ $supplier->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <form action="{{ route('suppliers.destroy', $supplier->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')

                                    <div class="modal-header bg-dark text-white">
                                        <h5 class="modal-title">Delete Supplier</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <p>Please enter your password to confirm <span class="text-danger">DELETION</span>.</p>

                                        <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-danger">Delete</button>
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

{{-- ADD SUPPLIER MODAL (FIXED + OUTSIDE FOREACH) --}}
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="addSupplierModalLabel">Add New Supplier</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form action="{{ route('suppliers.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Company Name</label>
                        <input type="text" name="company_name" class="form-control" placeholder="Enter Company Name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Contact</label>
                        <input type="text" name="contact" class="form-control" placeholder="Enter Contact" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Enter Email" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Enter Address" required></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>


@push('js')
<script>
    $(function () {
        $('#SupplierDetailsTable').DataTable({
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
@endpush

@endsection
