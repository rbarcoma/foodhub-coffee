<div class="modal fade" id="viewLogModal{{ $log->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Product Inventory Change - {{ $log->movement_id }}</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Top Summary --}}
                <div class="row mb-3 pb-3 border-bottom">
                    <div class="col-md-4 text-center">
                        <small class="text-muted ">Change QTY</small>
                        <h4 class="{{ $log->quantity_change < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $log->quantity_change }}
                        </h4>
                    </div>
                    <div class="col-md-4 text-center">
                        <small class="text-muted">Old Total QTY</small>
                        <h4>{{ $log->old_quantity }}</h4>
                    </div>
                    <div class="col-md-4 text-center">
                        <small class="text-muted">New Total QTY</small>
                        <h4>{{ $log->new_quantity }}</h4>
                    </div>
                </div>

                <p><strong>Reason/Notes:</strong></p>
                <div class="p-2 border rounded mb-4 bg-light">
                    {{ $log->reason ?? 'N/A' }}
                </div>

                {{-- Detailed Breakdown --}}
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Item Name:</dt>
                            <dd class="col-sm-8">{{ $log->item->item_category ?? 'Unknown' }}</dd>

                            <dt class="col-sm-4">Batch Name:</dt>
                            <dd class="col-sm-8">{{ $log->batch->title ?? 'N/A' }}</dd>

                            <dt class="col-sm-5">Movement Type:</dt>
                            <dd class="col-sm-6">{{ strtoupper($log->movement_type) }}</dd>
                        </dl>
                    </div>

                    <div class="col-md-6">
                        <dl class="row">
                            <dt class="col-sm-4">Item ID:</dt>
                            <dd class="col-sm-8">{{ $log->inventory_item_id }}</dd>

                            <dt class="col-sm-4">Batch ID:</dt>
                            <dd class="col-sm-8">{{ $log->inventory_batch_id ?? 'N/A' }}</dd>

                            <dt class="col-sm-4">Total Cost:</dt>
                            <dd class="col-sm-8">₱ {{ number_format($log->cost, 2) }}</dd>
                        </dl>
                    </div>
                </div>

                <hr>
                <p class="text-left">
                    <small>Movement Date/Time:</small> <strong>{{ $log->movement_date }}</strong>
                    |<small>Logged By:</small> <strong>{{ $log->user->name ?? 'System' }}</strong>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
