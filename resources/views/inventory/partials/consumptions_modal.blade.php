@can('inventory.consume')
<div class="modal fade inventory-transaction" id="consumptionsModal" tabindex="-1" aria-labelledby="consumptionsTitle" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 700px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white flex-shrink-0" style="width: 36px; height: 36px;" aria-hidden="true">
                        <i class="fas fa-dolly-flatbed"></i>
                    </div>
                    <div>
                        <h5 id="consumptionsTitle" class="modal-title font-weight-bold text-dark mb-0" style="font-size: 1.05rem;">Record Material Usage</h5>
                        <p class="text-muted small mb-0">Deduct stock from an eligible batch (earliest expiry recommended via FEFO).</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>

            <form action="{{ route('inventory.consumptions.store') }}" method="POST" id="recordConsumptionForm">
                @csrf
                <input type="hidden" name="idempotency_key" id="consumptionIdempotencyKey" value="">

                <div class="modal-body px-4 py-3" style="max-height: 72vh; overflow-y: auto;">
                    <div class="transaction-errors alert alert-danger d-none py-2 px-3 small" role="alert"></div>

                    <div class="form-group mb-2">
                        <label for="consumptionBatchSearch" class="small font-weight-semibold text-dark mb-1">Search Usable Batch (FEFO Order)</label>
                        <input type="text" id="consumptionBatchSearch" class="form-control form-control-sm" placeholder="Filter by item name, code, or batch number...">
                    </div>

                    <div class="form-group mb-3">
                        <label for="inventory_batch_id" class="small font-weight-semibold text-dark mb-1">
                            Stock Batch <span class="text-danger">*</span>
                        </label>
                        <select name="inventory_batch_id" id="inventory_batch_id" class="form-control form-control-sm" required>
                            <option value="">Select Batch</option>
                            @php $seenFefoItems = []; @endphp
                            @foreach($batches as $batch)
                                @php
                                    $isFefo = ! isset($seenFefoItems[$batch->inventory_item_id]);
                                    $seenFefoItems[$batch->inventory_item_id] = true;
                                    $unit = $batch->inventoryItem?->unit ?? '';
                                    $expLabel = $batch->expiry_date ? $batch->expiry_date->format('d M Y') : 'No expiry';
                                @endphp
                                <option value="{{ $batch->id }}"
                                        data-qty="{{ $batch->quantity }}"
                                        data-unit="{{ $unit }}"
                                        data-expiry="{{ $expLabel }}"
                                        data-cost="{{ $batch->cost ?? '' }}">
                                    {{ $batch->inventoryItem?->name ?? 'Item' }} (Batch: {{ $batch->batch_number }} | Exp: {{ $expLabel }} | Avail: {{ $batch->quantity }} {{ $unit }}){{ $isFefo ? ' [FEFO]' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Batch Info & Real-Time Movement Summary -->
                    <div class="row bg-light border rounded py-2 px-2 mx-0 mb-3 small text-center d-none" id="consumptionMovementSummary">
                        <div class="col-3 border-right">
                            <div class="text-muted">Expiry</div>
                            <div class="font-weight-semibold text-dark" id="cmExpiry">—</div>
                        </div>
                        <div class="col-3 border-right">
                            <div class="text-muted">Current Stock</div>
                            <div class="font-weight-bold text-dark lis-mono" id="cmCurrentStock">0</div>
                        </div>
                        <div class="col-3 border-right">
                            <div class="text-muted">Consumed</div>
                            <div class="font-weight-bold text-danger lis-mono" id="cmConsumed">0</div>
                        </div>
                        <div class="col-3">
                            <div class="text-muted">Remaining</div>
                            <div class="font-weight-bold text-success lis-mono" id="cmRemaining">0</div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="quantity" class="small font-weight-semibold text-dark mb-1">
                                Quantity Consumed <span class="text-muted font-weight-normal" id="cmUnitHint"></span> <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="quantity" id="quantity" class="form-control form-control-sm lis-mono font-weight-bold" required min="1" step="1" placeholder="Enter integer quantity">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="department_id" class="small font-weight-semibold text-dark mb-1">
                                Department <span class="text-danger">*</span>
                            </label>
                            <select name="department_id" id="department_id" class="form-control form-control-sm" required>
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="reason" class="small font-weight-semibold text-dark mb-1">Reason / Purpose</label>
                        <input type="text" name="reason" id="reason" class="form-control form-control-sm" maxlength="255" placeholder="CBC testing, analyzer calibration, general lab usage...">
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-end" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-semibold px-4 shadow-sm">
                        <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Record Consumption
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
(function () {
    const modal = document.getElementById('consumptionsModal');
    if (!modal) return;

    const batchSelect = document.getElementById('inventory_batch_id');
    const batchSearch = document.getElementById('consumptionBatchSearch');
    const qtyInput = document.getElementById('quantity');
    const summaryBox = document.getElementById('consumptionMovementSummary');
    const idemInput = document.getElementById('consumptionIdempotencyKey');
    let batchSearchTimer = null;

    function updateSummary() {
        const opt = batchSelect.options[batchSelect.selectedIndex];
        if (!opt || !opt.value) {
            summaryBox.classList.add('d-none');
            qtyInput.removeAttribute('max');
            document.getElementById('cmUnitHint').textContent = '';
            return;
        }
        const avail = parseInt(opt.dataset.qty || '0', 10);
        const unit = opt.dataset.unit || '';
        const exp = opt.dataset.expiry || 'No expiry';
        const used = parseInt(qtyInput.value || '0', 10);
        const rem = Math.max(0, avail - (used > 0 ? used : 0));

        qtyInput.setAttribute('max', String(avail));
        document.getElementById('cmUnitHint').textContent = unit ? '(' + unit + ')' : '';
        document.getElementById('cmExpiry').textContent = exp;
        document.getElementById('cmCurrentStock').textContent = avail + (unit ? ' ' + unit : '');
        document.getElementById('cmConsumed').textContent = (used > 0 ? used : 0) + (unit ? ' ' + unit : '');
        document.getElementById('cmRemaining').textContent = rem + (unit ? ' ' + unit : '');
        summaryBox.classList.remove('d-none');
    }

    batchSelect.addEventListener('change', updateSummary);
    qtyInput.addEventListener('input', updateSummary);

    if (batchSearch) {
        batchSearch.addEventListener('input', function () {
            clearTimeout(batchSearchTimer);
            const q = this.value.trim();
            batchSearchTimer = setTimeout(function () {
                fetch("{{ route('inventory.consumptions.batches.search') }}?q=" + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                })
                .then(r => r.json())
                .then(data => {
                    const currentVal = batchSelect.value;
                    batchSelect.innerHTML = '<option value="">Select Batch</option>';
                    (data.results || []).forEach(b => {
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = b.text;
                        opt.dataset.qty = b.quantity;
                        opt.dataset.unit = b.unit;
                        opt.dataset.expiry = b.expiry_date;
                        if (String(b.id) === String(currentVal)) opt.selected = true;
                        batchSelect.appendChild(opt);
                    });
                    updateSummary();
                });
            }, 250);
        });
    }

    $(modal).on('show.bs.modal', function () {
        if (idemInput) idemInput.value = 'con-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
        updateSummary();
    });
    $(modal).on('hidden.bs.modal', function () {
        if (batchSearch) batchSearch.value = '';
        summaryBox.classList.add('d-none');
    });
})();
</script>
@endpush
@endonce
@endcan
