@can('inventory.purchase')
<div class="modal fade inventory-transaction" id="purchasesModal" tabindex="-1" aria-labelledby="purchasesTitle"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 id="purchasesTitle" class="modal-title">Receive Stock</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="transaction-errors alert alert-danger d-none" role="alert"></div><form action="{{ route('inventory.purchases.store') }}" method="POST">
                        @csrf

                        <div class="form-group">
                            <label for="supplier_id">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="form-control select2-supplier" required>
                                <option value="">Search or select supplier...</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            <div class="mt-1">
                                <a href="#" id="open-quick-add-supplier" class="small text-primary">
                                    <i class="fas fa-plus-circle mr-1"></i>Supplier not found? Quick Add
                                </a>
                            </div>
                        </div>

                        <!-- Quick Add Supplier Inline Panel -->
                        <div id="quick-add-supplier-panel" class="border rounded p-2 mb-3 bg-light" style="display:none;">
                            <div class="font-weight-bold text-primary small mb-2"><i class="fas fa-plus mr-1"></i>Add New Supplier</div>
                            <div class="input-group input-group-sm">
                                <input type="text" id="new_supplier_name" class="form-control" placeholder="Enter supplier name...">
                                <div class="input-group-append">
                                    <button type="button" id="save-quick-supplier" class="btn btn-primary btn-sm px-3">Save &amp; Select</button>
                                    <button type="button" id="cancel-quick-supplier" class="btn btn-light btn-sm px-2">Cancel</button>
                                </div>
                            </div>
                            <div id="quick-supplier-error" class="text-danger small mt-1" style="display:none;"></div>
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="invoice_number">Supplier Invoice No.</label>
                                    <input type="text" name="invoice_number" id="invoice_number" class="form-control">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="purchase_date">Received Date <span class="text-danger">*</span></label>
                                    <input type="date" name="purchase_date" id="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="dropdown-divider my-3"></div>
                        <h6 class="font-weight-bold text-muted mb-2">Replenish Items</h6>

                        <div id="p-items-wrapper">
                            <!-- Dynamic Row 1 -->
                            <div class="p-item-row border rounded p-2 mb-2 bg-light text-xs">
                                <div class="form-group mb-1">
                                    <label class="mb-0 font-weight-bold">Select Material Item</label>
                                    <select name="items[0][inventory_item_id]" class="form-control form-control-sm select2-item" required>
                                        <option value="">Search item by name or code...</option>
                                        @foreach($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->item_code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group mb-1">
                                            <label class="mb-0 font-weight-bold">Batch Number</label>
                                            <input type="text" name="items[0][batch_number]" class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group mb-1">
                                            <label class="mb-0 font-weight-bold">Expiry Date</label>
                                            <input type="date" name="items[0][expiry_date]" class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="mb-0 font-weight-bold">Qty Received</label>
                                            <input type="number" name="items[0][quantity]" class="form-control form-control-sm" required min="1">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="mb-0 font-weight-bold">Unit Cost (₹)</label>
                                            <input type="number" step="0.01" name="items[0][unit_cost]" class="form-control form-control-sm" required min="0.01">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-xs btn-outline-primary mt-2" id="add-row-btn">
                            <i class="fas fa-plus mr-1"></i> Add Another Row
                        </button>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold mt-4"><i class="fas fa-save mr-1"></i> Log Purchase Order</button>
                    </form></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button></div></div></div></div>
@endcan
