@push('scripts')
<script>
$(function() {
 let transactionOpener;
 $('.inventory-transaction').on('show.bs.modal', function(){transactionOpener=document.activeElement;}).on('hidden.bs.modal', function(){if(transactionOpener) transactionOpener.focus();});
 $('.inventory-transaction form').on('input change', function(){ $(this).data('dirty',true); });
 $('.inventory-transaction').on('hide.bs.modal', function(e){ const form=$(this).find('form'); if(form.data('saving') || (form.data('dirty') && !confirm('Discard unsaved changes?'))) e.preventDefault(); });
 $('.inventory-transaction form').on('submit', function(e) {
  e.preventDefault(); const form=$(this), modal=form.closest('.modal'), errors=modal.find('.transaction-errors');
  if(form.data('saving')) return;
  form.data('saving',true).find('[type=submit]').prop('disabled',true); errors.empty().addClass('d-none');
  $.ajax({url:this.action,method:'POST',data:form.serialize(),headers:{Accept:'application/json'}}).done(function(data){
   form.data({dirty:false,saving:false}); modal.modal('hide');
   if(window.performSearch && ($('#stockResults').length || $('#purchasesResults').length || $('#consumptionsResults').length)) {performSearch(); form[0].reset(); form.find('.p-item-row').slice(1).remove(); form.find('select').trigger('change'); form.data('dirty',false);} else {location.reload();}
   if(window.Swal) Swal.fire({toast:true,position:'top-end',icon:'success',title:data.message,showConfirmButton:false,timer:3000});
  }).fail(function(xhr){if(xhr.status===409 && xhr.responseJSON?.duplicate_warning){modal.find('.js-purchase-dup-msg').text(xhr.responseJSON.message); modal.find('.js-purchase-dup-warning').removeClass('d-none'); return;} errors.removeClass('d-none'); const messages=xhr.responseJSON?.errors; if(messages) Object.values(messages).flat().forEach(message=>$('<div>').text(message).appendTo(errors)); else errors.text(xhr.responseJSON?.message || 'Unable to save. Please try again.');})
  .always(function(){form.data('saving',false).find('[type=submit]').prop('disabled',false);});
 });
});
</script>
@endpush
@push('styles')
<style>.inventory-transaction .modal-dialog{max-width:720px}.inventory-transaction .modal-body{max-height:75vh;overflow:auto}@media(max-width:575px){.inventory-transaction .modal-dialog{margin:0;min-height:100vh}.inventory-transaction .modal-content{min-height:100vh;border-radius:0}.inventory-transaction .modal-body{max-height:none}.inventory-transaction .modal-footer{margin-top:auto}}</style>
@endpush
