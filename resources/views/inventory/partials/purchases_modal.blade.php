@can('inventory.purchase')
<div class="modal fade inventory-transaction" id="purchasesModal" tabindex="-1" aria-labelledby="purchasesTitle" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 1100px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white flex-shrink-0" style="width: 36px; height: 36px;" aria-hidden="true">
                        <i class="fas fa-truck-loading"></i>
                    </div>
                    <div>
                        <h5 id="purchasesTitle" class="modal-title font-weight-bold text-dark mb-0" style="font-size: 1.05rem;">Record Purchase &amp; Receive Stock</h5>
                        <p class="text-muted small mb-0">Log supplier invoice details and receive stock batches atomically.</p>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>

            <form action="{{ route('inventory.purchases.store') }}" method="POST" id="recordPurchaseForm">
                @csrf
                <input type="hidden" name="idempotency_key" id="purchaseIdempotencyKey" value="">
                <input type="hidden" name="confirm_duplicate" id="purchaseConfirmDuplicate" value="0">

                <div class="modal-body px-4 py-3" style="max-height: 70vh; overflow-y: auto;">
                    <div class="transaction-errors alert alert-danger d-none py-2 px-3 small" role="alert"></div>

                    <div class="alert alert-warning d-none py-2 px-3 small js-purchase-dup-warning" role="alert">
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                            <div>
                                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>
                                <span class="js-purchase-dup-msg"></span>
                            </div>
                            <button type="button" class="btn btn-warning btn-xs font-weight-bold js-purchase-confirm-dup">Confirm &amp; Receive Anyway</button>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-5 mb-2 mb-md-0">
                            <label for="supplier_id" class="small font-weight-semibold text-dark mb-1">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="form-control form-control-sm select2-supplier" required>
                                <option value="">Search or select supplier...</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            <div class="mt-1">
                                <a href="#" id="open-quick-add-supplier" class="small text-primary font-weight-semibold">
                                    <i class="fas fa-plus-circle mr-1" aria-hidden="true"></i>Supplier not found? Quick Add
                                </a>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2 mb-md-0">
                            <label for="invoice_number" class="small font-weight-semibold text-dark mb-1">Supplier Invoice No.</label>
                            <input type="text" name="invoice_number" id="invoice_number" class="form-control form-control-sm" placeholder="Optional supplier invoice #">
                        </div>
                        <div class="col-md-3">
                            <label for="purchase_date" class="small font-weight-semibold text-dark mb-1">Received Date <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" id="purchase_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <!-- Quick Add Supplier Inline Panel -->
                    <div id="quick-add-supplier-panel" class="border rounded p-2 mb-3 bg-light" style="display:none;">
                        <div class="font-weight-bold text-primary small mb-2"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Add New Supplier</div>
                        <div class="input-group input-group-sm">
                            <input type="text" id="new_supplier_name" class="form-control" placeholder="Enter supplier name...">
                            <div class="input-group-append">
                                <button type="button" id="save-quick-supplier" class="btn btn-primary btn-sm px-3">Save &amp; Select</button>
                                <button type="button" id="cancel-quick-supplier" class="btn btn-light btn-sm px-2">Cancel</button>
                            </div>
                        </div>
                        <div id="quick-supplier-error" class="text-danger small mt-1" style="display:none;"></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-muted text-uppercase mb-0" style="font-size: 0.75rem; letter-spacing: 0.6px;">
                            <i class="fas fa-boxes mr-1 text-primary" aria-hidden="true"></i> Line Items
                        </h6>
                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-semibold" id="add-row-btn">
                            <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add Item Row
                        </button>
                    </div>

                    <div class="table-responsive border rounded">
                        <table class="table table-sm mb-0" id="purchase-items-entry-table">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th style="min-width: 220px;">Item <span class="text-danger">*</span></th>
                                    <th style="width: 75px;">Unit</th>
                                    <th style="width: 130px;">Batch No. <span class="text-danger">*</span></th>
                                    <th style="width: 135px;">Expiry Date <span class="text-danger">*</span></th>
                                    <th style="width: 90px;">Qty <span class="text-danger">*</span></th>
                                    <th style="width: 110px;">Unit Cost (₹) <span class="text-danger">*</span></th>
                                    <th class="text-right" style="width: 110px;">Line Total</th>
                                    <th class="text-center" style="width: 44px;"></th>
                                </tr>
                            </thead>
                            <tbody id="p-items-wrapper">
                                <tr class="p-item-row">
                                    <td>
                                        <select name="items[0][inventory_item_id]" class="form-control form-control-sm select2-item js-purchase-item-select" required>
                                            <option value="">Search item by name or code...</option>
                                            @foreach($items as $item)
                                                <option value="{{ $item->id }}" data-unit="{{ $item->unit }}">{{ $item->name }} ({{ $item->item_code }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-light border js-row-unit">—</span>
                                    </td>
                                    <td>
                                        <input type="text" name="items[0][batch_number]" class="form-control form-control-sm" required placeholder="Batch #">
                                    </td>
                                    <td>
                                        <input type="date" name="items[0][expiry_date]" class="form-control form-control-sm" required>
                                    </td>
                                    <td>
                                        <input type="number" name="items[0][quantity]" class="form-control form-control-sm js-row-qty text-right" required min="1" placeholder="0">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="items[0][unit_cost]" class="form-control form-control-sm js-row-cost text-right" required min="0.01" placeholder="0.00">
                                    </td>
                                    <td class="align-middle text-right font-weight-semibold lis-mono js-row-total">₹0.00</td>
                                    <td class="align-middle text-center">
                                        <button type="button" class="btn btn-xs btn-link text-danger remove-row-btn d-none" title="Remove row" aria-label="Remove row">
                                            <i class="fas fa-times" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Sticky Footer -->
                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                    <div class="font-weight-bold text-dark">
                        Grand Purchase Total: <span class="text-success h6 mb-0 font-weight-bold lis-mono" id="purchaseGrandTotal">₹0.00</span>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm font-weight-semibold px-4 shadow-sm">
                            <i class="fas fa-save mr-1" aria-hidden="true"></i> Save &amp; Receive Stock
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
