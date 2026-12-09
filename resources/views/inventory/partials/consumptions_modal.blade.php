@can('inventory.consume')
<div class="modal fade inventory-transaction" id="consumptionsModal" tabindex="-1" aria-labelledby="consumptionsTitle"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 id="consumptionsTitle" class="modal-title">Record Usage</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"><div class="transaction-errors alert alert-danger d-none" role="alert"></div><form action="{{ route('inventory.consumptions.store') }}" method="POST">
                        @csrf

                        <div class="form-group">
                            <label for="inventory_batch_id">Select Stock Batch <span class="text-danger">*</span></label>
                            <select name="inventory_batch_id" id="inventory_batch_id" class="form-control" required>
                                <option value="">Select Batch</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" data-qty="{{ $batch->quantity }}">
                                        {{ $batch->inventoryItem->name }} (Batch: {{ $batch->batch_number }} - Avail: {{ $batch->quantity }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="quantity">Quantity Consumed <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="quantity" class="form-control" required min="1">
                        </div>

                        <div class="form-group">
                            <label for="department_id">Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="form-control" required>
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reason">Reason / Purpose</label>
                            <input type="text" name="reason" id="reason" class="form-control" placeholder="CBC testing app, general laboratory usage...">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold"><i class="fas fa-save mr-1"></i> Log Consumption</button>
                    </form></div><div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button></div></div></div></div>
@endcan
