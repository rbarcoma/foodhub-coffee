@extends('adminlte::page')

@section('content')
<div class="container-fluid">
    <h3 class="mb-1 pt-2 font-weight-bold">Inventory History</h3>
    <p class="text-muted">Track Inventory Changes</p>

    {{-- INVENTORY ACTIVITY LOG TABLE SECTION --}}
    <h5 class="mb-3 font-weight-bold">Inventory Activity Log Table</h5>

    <div class="card p-3">
        <div class="table-responsive">
            <table id="InventoryLogHistory" class="table table-hover table-striped">
                <thead>
                    <tr>
                        <th>Movement ID</th>
                        <th>Item Name</th>
                        <th>Batch Name</th>
                        <th>Movement Type</th>
                        <th>Deduction/Add</th>
                        <th>Cost (Total)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->movement_id }}</td>
                        <td>{{ $log->item->item_category ?? 'Unknown' }}</td>
                        <td>{{ $log->batch->title ?? 'N/A' }}</td>
                        <td>
                            <span class="badge
                                {{ $log->movement_type == 'sale' ? 'bg-success' : '' }}
                                {{ $log->movement_type == 'add' ? 'bg-primary' : '' }}
                                {{ $log->movement_type == 'expired' ? 'bg-danger' : '' }}
                                {{ $log->movement_type == 'deduct' ? 'bg-warning' : '' }}
                            ">
                                {{ strtoupper($log->movement_type) }}
                            </span>
                        </td>
                        <td class="{{ $log->quantity_change < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $log->quantity_change }}
                        </td>
                        <td>₱ {{ number_format($log->cost, 2) }}</td>
                        <td>
                            <button class="btn btn-sm btn-dark"
                                    data-toggle="modal"
                                    data-target="#viewLogModal{{ $log->id }}">
                                View Details
                            </button>
                        </td>
                    </tr>

                    {{-- MODAL STRUCTURE (LILIPATIN NATIN SA LABAS NG TABLE PARA IWAS CONFLICT) --}}
                    @include('inventory.partials.log_modal', ['log' => $log])

                    @empty
                    <tr>
                        <td colspan="7" class="text-center">No inventory movements found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>


@push('js')
<script>
    $(function () {
        $('#InventoryLogHistory').DataTable({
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
