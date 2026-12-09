@push('scripts')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css">
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2-supplier').select2({
        theme: 'bootstrap4',
        dropdownParent: $('#purchasesModal'),
        placeholder: 'Search or select active supplier...',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '{{ route("inventory.suppliers.search") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) { return { q: params.term || '' }; },
            processResults: function(data) { return { results: data.results || [] }; },
            cache: true
        }
    });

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

    function generatePurchaseIdemKey() {
        return 'pur-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    }

    function recalcPurchaseTotals() {
        var grand = 0;
        $('#p-items-wrapper .p-item-row').each(function() {
            var qty = parseFloat($(this).find('.js-row-qty').val() || '0');
            var cost = parseFloat($(this).find('.js-row-cost').val() || '0');
            var line = (qty > 0 && cost > 0) ? (qty * cost) : 0;
            grand += line;
            $(this).find('.js-row-total').text('₹' + line.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        });
        $('#purchaseGrandTotal').text('₹' + grand.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        var rowCount = $('#p-items-wrapper .p-item-row').length;
        $('#p-items-wrapper .remove-row-btn').toggleClass('d-none', rowCount <= 1);
    }

    $('#purchasesModal').on('show.bs.modal', function() {
        $('#purchaseIdempotencyKey').val(generatePurchaseIdemKey());
        $('#purchaseConfirmDuplicate').val('0');
        $('.js-purchase-dup-warning').addClass('d-none');
        recalcPurchaseTotals();
    });

    $(document).on('change', '.js-purchase-item-select', function() {
        var unit = $(this).find(':selected').data('unit') || '—';
        $(this).closest('.p-item-row').find('.js-row-unit').text(unit);
    });

    $(document).on('input', '.js-row-qty, .js-row-cost', recalcPurchaseTotals);

    $('#invoice_number, #supplier_id').on('input change', function() {
        $('#purchaseConfirmDuplicate').val('0');
        $('.js-purchase-dup-warning').addClass('d-none');
    });

    $(document).on('click', '.js-purchase-confirm-dup', function() {
        $('#purchaseConfirmDuplicate').val('1');
        $('.js-purchase-dup-warning').addClass('d-none');
        $('#recordPurchaseForm').trigger('submit');
    });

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
            data: { _token: '{{ csrf_token() }}', name: name },
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('Save &amp; Select');
                if (res.success) {
                    var newOption = new Option(res.name, res.id, true, true);
                    $('#supplier_id').append(newOption).trigger('change');
                    $('#new_supplier_name').val('');
                    $('#quick-add-supplier-panel').slideUp(200);
                    if (window.Swal) {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Supplier "' + res.name + '" added and selected.', showConfirmButton: false, timer: 2000 });
                    }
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

    $('#new_supplier_name').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#save-quick-supplier').trigger('click');
        }
    });

    var rowIndex = 1;
    var itemOptionsHtml = `<option value="">Search item by name or code...</option>` +
    @foreach($items as $item)
        `<option value="{{ $item->id }}" data-unit="{{ $item->unit }}">{{ $item->name }} ({{ $item->item_code }})</option>` +
    @endforeach
    ``;

    $('#add-row-btn').on('click', function() {
        var newRow = `
            <tr class="p-item-row">
                <td>
                    <select name="items[${rowIndex}][inventory_item_id]" class="form-control form-control-sm select2-item js-purchase-item-select" required>
                        ${itemOptionsHtml}
                    </select>
                </td>
                <td class="align-middle text-center">
                    <span class="badge badge-light border js-row-unit">—</span>
                </td>
                <td>
                    <input type="text" name="items[${rowIndex}][batch_number]" class="form-control form-control-sm" required placeholder="Batch #">
                </td>
                <td>
                    <input type="date" name="items[${rowIndex}][expiry_date]" class="form-control form-control-sm" required>
                </td>
                <td>
                    <input type="number" name="items[${rowIndex}][quantity]" class="form-control form-control-sm js-row-qty text-right" required min="1" placeholder="0">
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${rowIndex}][unit_cost]" class="form-control form-control-sm js-row-cost text-right" required min="0.01" placeholder="0.00">
                </td>
                <td class="align-middle text-right font-weight-semibold lis-mono js-row-total">₹0.00</td>
                <td class="align-middle text-center">
                    <button type="button" class="btn btn-xs btn-link text-danger remove-row-btn" title="Remove row" aria-label="Remove row">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `;
        var $newRow = $(newRow);
        $('#p-items-wrapper').append($newRow);
        initItemSelect2($newRow.find('.select2-item'));
        rowIndex++;
        recalcPurchaseTotals();
    });

    $(document).on('click', '.remove-row-btn', function() {
        $(this).closest('.p-item-row').remove();
        recalcPurchaseTotals();
    });
});
</script>
@endpush
