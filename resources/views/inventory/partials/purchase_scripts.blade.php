@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css">
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {

    // Initialise Select2 on supplier dropdown
    $('.select2-supplier').select2({
        theme: 'bootstrap4',
        dropdownParent: $('#purchasesModal'),
        placeholder: 'Search or select supplier...',
        allowClear: true,
        width: '100%'
    });

    // Initialise Select2 on the first (static) item dropdown
    function initItemSelect2($el) {
        $el.select2({
            theme: 'bootstrap4',
        dropdownParent: $('#purchasesModal'),
            placeholder: 'Search item by name or code...',
            allowClear: true,
            width: '100%'
        });
    }
    initItemSelect2($('.select2-item'));

    // Toggle quick-add panel
    $('#open-quick-add-supplier').on('click', function(e) {
        e.preventDefault();
        $('#quick-add-supplier-panel').slideToggle(200);
        $('#new_supplier_name').focus();
    });

    $('#cancel-quick-supplier').on('click', function() {
        $('#quick-add-supplier-panel').slideUp(200);
        $('#new_supplier_name').val('');
        $('#quick-supplier-error').hide();
    });

    // Save new supplier via AJAX and auto-select in dropdown
    $('#save-quick-supplier').on('click', function() {
        const name = $.trim($('#new_supplier_name').val());
        if (!name) {
            $('#quick-supplier-error').text('Supplier name is required.').show();
            return;
        }
        $('#quick-supplier-error').hide();
        const $btn = $(this).prop('disabled', true).text('Saving...');

        $.ajax({
            url: '{{ route("inventory.suppliers.quick-add") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                name: name
            },
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('Save &amp; Select');
                if (res.success) {
                    var newOption = new Option(res.name, res.id, true, true);
                    $('#supplier_id').append(newOption).trigger('change');

                    $('#new_supplier_name').val('');
                    $('#quick-add-supplier-panel').slideUp(200);

                    const Toast = Swal.mixin({
                        toast: true, position: 'top-end',
                        showConfirmButton: false, timer: 2000, timerProgressBar: true
                    });
                    Toast.fire({ icon: 'success', title: 'Supplier "' + res.name + '" added and selected.' });
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('Save &amp; Select');
                let msg = 'Failed to add supplier.';
                if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.name) {
                    msg = xhr.responseJSON.errors.name[0];
                }
                $('#quick-supplier-error').text(msg).show();
            }
        });
    });

    // Allow Enter key to submit quick-add
    $('#new_supplier_name').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#save-quick-supplier').trigger('click');
        }
    });

    // Existing item rows
    var rowIndex = 1;
    var itemOptionsHtml = `<option value="">Search item by name or code...</option>` +
    @foreach($items as $item)
        `<option value="{{ $item->id }}">{{ $item->name }} ({{ $item->item_code }})</option>` +
    @endforeach
    ``;

    $('#add-row-btn').click(function() {
        var newRow = `
            <div class="p-item-row border rounded p-2 mb-2 bg-light text-xs position-relative">
                <button type="button" class="close text-danger remove-row-btn" style="position: absolute; right: 5px; top: 2px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="form-group mb-1">
                    <label class="mb-0 font-weight-bold">Select Material Item</label>
                    <select name="items[${rowIndex}][inventory_item_id]" class="form-control form-control-sm select2-item" required>
                        ${itemOptionsHtml}
                    </select>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-1">
                            <label class="mb-0 font-weight-bold">Batch Number</label>
                            <input type="text" name="items[${rowIndex}][batch_number]" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-1">
                            <label class="mb-0 font-weight-bold">Expiry Date</label>
                            <input type="date" name="items[${rowIndex}][expiry_date]" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label class="mb-0 font-weight-bold">Qty Received</label>
                            <input type="number" name="items[${rowIndex}][quantity]" class="form-control form-control-sm" required min="1">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label class="mb-0 font-weight-bold">Unit Cost (₹)</label>
                            <input type="number" step="0.01" name="items[${rowIndex}][unit_cost]" class="form-control form-control-sm" required min="0.01">
                        </div>
                    </div>
                </div>
            </div>
        `;
        var $newRow = $(newRow);
        $('#p-items-wrapper').append($newRow);
        // Reinitialise Select2 on the newly added item dropdown
        initItemSelect2($newRow.find('.select2-item'));
        rowIndex++;
    });

    $(document).on('click', '.remove-row-btn', function() {
        $(this).closest('.p-item-row').remove();
    });
});
</script>
@endpush
