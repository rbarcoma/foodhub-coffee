@extends('adminlte::page')

@section('title', 'Products History Logs')

@section('content')

<div class="container-fluid">

    <h3 class="mb-1 pt-2 font-weight-bold">Products History Logs</h3>
    <p class="text-muted">See what changed in your product states</p>

    {{-- SUMMARY CARDS --}}
    <div class="row mb-2 g-3">

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-1">
            <div>
                <div class="small-muted">Product Changes This Month</div>
                <div style="font-size:1.4rem;font-weight:700">{{ $totalChangesThisMonth }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-history"></i></div>
        </div>
    </div>

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-2">
            <div>
                <div class="small-muted">Last Change Employee</div>
                <div style="font-size:1.3rem;font-weight:700">{{ $lastEmployee }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-user-edit"></i></div>
        </div>
    </div>

    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-3">
            <div>
                <div class="small-muted">Last Change Date</div>
                <div style="font-size:1.2rem;font-weight:700">{{ $lastDate }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-calendar-day"></i></div>
        </div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="kpi-card kpi-4">
            <div>
                <div class="small-muted">Most Updated Product</div>
                <div style="font-size:1.2rem;font-weight:700">{{ $topProduct }}</div>
            </div>
            <div class="kpi-icon"><i class="fas fa-star"></i></div>
        </div>
    </div>
</div>


    {{-- TABLE --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="m-0 fw-bold">Product History Logs</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="ProductHistoryLogs" class="table table-striped table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Employee</th>
                            <th>Action Type</th>
                            <th>Reason</th>
                            <th>Date Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="logsTbody">
                        @foreach($logs as $log)
                            <tr data-search="{{ strtolower($log->product_name . ' ' . $log->user->name . ' ' . $log->action_type) }}">
                                <td>PRODHIS-{{ str_pad($log->id, 4, '0', STR_PAD_LEFT) }}</td>
                                <td>{{ $log->product_name }}</td>
                                <td>{{ $log->user->name }}</td>
                                <td>{{ $log->action_type }}</td>
                                <td>{{ $log->reason }}</td>
                                <td>{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                <td>
                                    <button class="btn btn-sm btn-dark view-details"
                                        data-id="{{ $log->id }}">
                                        View Details
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>
                <!-- VIEW DETAILS MODAL -->
<div class="modal fade" id="historyDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">

            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="detailsTitle">Product Details</h5>
                <button class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div class="mb-3">
                    <label class="form-label fw-bold">Change Description</label>
                    <textarea id="detailsReason" class="form-control" readonly></textarea>
                </div>

                <h6 class="fw-bold mt-3">Ingredient Requirements Used</h6>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Ingredient</th>
                            <th>Quantity Used</th>
                            <th>Unit</th>
                        </tr>
                    </thead>
                    <tbody id="detailsRequirements"></tbody>
                </table>

                <div class="mt-3">
                    <label class="form-label fw-bold">Change Date Time</label>
                    <input id="detailsDate" class="form-control" readonly>
                </div>

            </div>

            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>

        </div>
    </div>
</div>

            </div>
        </div>
    </div>

</div>

{{-- SEARCH SCRIPT --}}
@section('js')
<script>
document.addEventListener('DOMContentLoaded', function() {

    /* ----------------------------------
       VIEW DETAILS BUTTON (NEW)
    ----------------------------------*/
    document.querySelectorAll('.view-details').forEach(btn => {

        btn.addEventListener('click', function () {
            let id = this.dataset.id;

            fetch(`/product-history/${id}`)
                .then(res => res.json())
                .then(data => {

                    // Title
                    document.getElementById('detailsTitle').innerText =
                        `Product Details - PRODHIS-${String(data.id).padStart(4, '0')}`;

                    // Reason
                    document.getElementById('detailsReason').value = data.reason;

                    // Date time
                    document.getElementById('detailsDate').value = data.date;

                    // Requirements
                    let tbody = document.getElementById('detailsRequirements');
                    tbody.innerHTML = "";

                    if (data.requirements && data.requirements.length > 0) {
                        data.requirements.forEach(r => {
                            tbody.innerHTML += `
                                <tr>
                                    <td>${r.item}</td>
                                    <td>${r.qty_used}</td>
                                    <td>${r.unit}</td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML =
                            `<tr><td colspan="3" class="text-center text-muted">No requirements</td></tr>`;
                    }

                    // Show modal
                    let modal = new bootstrap.Modal(
                        document.getElementById('historyDetailsModal')
                    );
                    modal.show();
                });
        });

    });

    $(function () {
        $('#ProductHistoryLogs').DataTable({
            order: [], // DataTable will NOT override your backend sorting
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
    .kpi-2 { background:#fffeea; border:1px solid #696800; }
    .kpi-3 { background:#faf0ff; border:1px solid #39006b; }
    .kpi-4 { background:#eaf3ff; border:1px solid #00478f; }
</style>

@endsection
