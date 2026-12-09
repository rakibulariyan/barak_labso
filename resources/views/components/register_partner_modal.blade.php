@props([
    'types' => null,
    'modalId' => 'registerPartnerModal',
    'formId' => 'registerPartnerForm',
    'submitUrl' => null,
    'mode' => 'directory',
])

@php
    $partnerTypesList = $types ?? \App\Models\ReferralPartnerType::where('is_active', true)->orderBy('name')->get();
    $actionUrl = $submitUrl ?? route('partners.store');
    $isMobileRequired = $mode === 'directory';
@endphp

<div class="modal fade lis-partner-modal"
     id="{{ $modalId }}"
     tabindex="-1"
     role="dialog"
     aria-labelledby="{{ $modalId }}Title"
     aria-describedby="{{ $modalId }}Subtitle"
     aria-modal="true"
     data-backdrop="static"
     data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 760px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <!-- Compact Modal Header -->
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white flex-shrink-0"
                         style="width: 38px; height: 38px; font-size: 1rem;" aria-hidden="true">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-dark mb-0" id="{{ $modalId }}Title" style="font-size: 1.05rem;">
                            Register Referral Partner
                        </h5>
                        <p class="text-muted mb-0 small" id="{{ $modalId }}Subtitle" style="font-size: 0.8rem;">
                            Add a referring doctor, clinic, or hospital to the laboratory directory.
                        </p>
                    </div>
                </div>
                <button type="button"
                        class="close ml-2 js-partner-modal-close"
                        aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="{{ $formId }}"
                  action="{{ $actionUrl }}"
                  method="POST"
                  data-mode="{{ $mode }}"
                  novalidate>
                @csrf
                <input type="hidden" name="confirm_duplicate" class="js-confirm-duplicate" value="0">

                <div class="modal-body px-4 py-3" style="max-height: calc(100vh - 210px); overflow-y: auto;">
                    <!-- General / Server Error Alert -->
                    <div class="alert alert-danger py-2 px-3 small d-none js-partner-form-error" role="alert"></div>

                    <!-- Non-Blocking Duplicate Warning Banner -->
                    <div class="alert alert-warning py-2 px-3 small d-none js-partner-duplicate-warning" role="alert">
                        <div class="d-flex align-items-start justify-content-between flex-wrap" style="gap: 8px;">
                            <div>
                                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>
                                <strong class="js-duplicate-title">Possible duplicate partner detected:</strong>
                                <span class="js-duplicate-message"></span>
                            </div>
                            <button type="button" class="btn btn-warning btn-xs font-weight-bold js-confirm-duplicate-btn">
                                Confirm &amp; Register Anyway
                            </button>
                        </div>
                    </div>

                    <!-- Section 1: Partner Information -->
                    <div class="mb-3">
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-id-card mr-1 text-primary" aria-hidden="true"></i> Partner Information
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-2 mb-md-0">
                                <label for="{{ $modalId }}_name" class="small font-weight-semibold text-dark mb-1">
                                    Partner / Clinic Name <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       name="name"
                                       id="{{ $modalId }}_name"
                                       class="form-control form-control-sm js-partner-field"
                                       placeholder="e.g., Dr. Sameer Sharma / City Clinic"
                                       maxlength="255"
                                       required>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-5 js-partner-type-group">
                                <label for="{{ $modalId }}_partner_type_id" class="small font-weight-semibold text-dark mb-1">
                                    Partner Type <span class="text-danger" aria-hidden="true">*</span>
                                </label>
                                <select name="partner_type_id"
                                        id="{{ $modalId }}_partner_type_id"
                                        class="form-control form-control-sm js-partner-field"
                                        required>
                                    <option value="">Select Partner Type</option>
                                    @foreach($partnerTypesList as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Contact Information -->
                    <div class="mb-3">
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-address-book mr-1 text-primary" aria-hidden="true"></i> Contact Information
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label for="{{ $modalId }}_contact_person" class="small font-weight-semibold text-dark mb-1">
                                    Contact Person
                                </label>
                                <input type="text"
                                       name="contact_person"
                                       id="{{ $modalId }}_contact_person"
                                       class="form-control form-control-sm js-partner-field"
                                       placeholder="Receptionist, Manager, or Coordinator"
                                       maxlength="255">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="{{ $modalId }}_mobile" class="small font-weight-semibold text-dark mb-1">
                                    Mobile Number @if($isMobileRequired)<span class="text-danger" aria-hidden="true">*</span>@endif
                                </label>
                                <input type="text"
                                       name="mobile"
                                       id="{{ $modalId }}_mobile"
                                       class="form-control form-control-sm js-partner-field"
                                       placeholder="10-digit mobile number"
                                       maxlength="15"
                                       @if($isMobileRequired) required @endif>
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-2 mb-md-0">
                                <label for="{{ $modalId }}_email" class="small font-weight-semibold text-dark mb-1">
                                    Email Address
                                </label>
                                <input type="email"
                                       name="email"
                                       id="{{ $modalId }}_email"
                                       class="form-control form-control-sm js-partner-field"
                                       placeholder="partner@example.com"
                                       maxlength="255">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label for="{{ $modalId }}_address" class="small font-weight-semibold text-dark mb-1">
                                    Partner Address
                                </label>
                                <input type="text"
                                       name="address"
                                       id="{{ $modalId }}_address"
                                       class="form-control form-control-sm js-partner-field"
                                       placeholder="Clinic / Hospital address or locality">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Compact Informational Note -->
                    <div class="alert alert-light border py-2 px-3 mb-0 d-flex align-items-center" style="font-size: 0.78rem; color: #475569; background: #f8fafc;">
                        <i class="fas fa-info-circle text-primary mr-2 flex-shrink-0" aria-hidden="true"></i>
                        <span>Commission rates are not set during registration and can be configured afterward from the partner's configuration or profile page.</span>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-end" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3 js-partner-modal-close">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-semibold px-4 shadow-sm js-partner-submit-btn">
                        <span class="js-btn-label"><i class="fas fa-check mr-1" aria-hidden="true"></i> Register Partner</span>
                        <span class="js-btn-loading d-none">
                            <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Registering...
                        </span>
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
    function initPartnerModal(modalEl) {
        if (!modalEl || modalEl.dataset.initialized === '1') return;
        modalEl.dataset.initialized = '1';

        const form = modalEl.querySelector('form');
        const submitBtn = modalEl.querySelector('.js-partner-submit-btn');
        const btnLabel = modalEl.querySelector('.js-btn-label');
        const btnLoading = modalEl.querySelector('.js-btn-loading');
        const formErrorAlert = modalEl.querySelector('.js-partner-form-error');
        const dupWarning = modalEl.querySelector('.js-partner-duplicate-warning');
        const dupMessage = modalEl.querySelector('.js-duplicate-message');
        const dupConfirmBtn = modalEl.querySelector('.js-confirm-duplicate-btn');
        const dupInput = modalEl.querySelector('.js-confirm-duplicate');

        let isDirty = false;
        let isSubmitting = false;
        let lastTriggerEl = null;

        function clearErrors() {
            if (formErrorAlert) {
                formErrorAlert.classList.add('d-none');
                formErrorAlert.textContent = '';
            }
            if (dupWarning) {
                dupWarning.classList.add('d-none');
            }
            modalEl.querySelectorAll('.js-partner-field').forEach(function (field) {
                field.classList.remove('is-invalid');
                const fb = field.parentElement.querySelector('.invalid-feedback');
                if (fb) fb.textContent = '';
            });
        }

        function setFieldError(fieldName, message) {
            const field = form.querySelector('[name="' + fieldName + '"]');
            if (!field) return;
            field.classList.add('is-invalid');
            const fb = field.parentElement.querySelector('.invalid-feedback');
            if (fb) fb.textContent = message;
        }

        function setLoading(loading) {
            isSubmitting = loading;
            if (submitBtn) submitBtn.disabled = loading;
            if (btnLabel) btnLabel.classList.toggle('d-none', loading);
            if (btnLoading) btnLoading.classList.toggle('d-none', !loading);
        }

        function resetModalForm() {
            form.reset();
            if (dupInput) dupInput.value = '0';
            isDirty = false;
            clearErrors();
            setLoading(false);
        }

        function requestClose() {
            if (isSubmitting) return;
            if (!isDirty) {
                $(modalEl).modal('hide');
                return;
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Discard unsaved changes?',
                    text: 'You have entered partner details that have not been registered yet.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Discard & Close',
                    cancelButtonText: 'Continue Editing',
                    confirmButtonColor: '#d33',
                    reverseButtons: true,
                }).then(function (res) {
                    if (res.isConfirmed) {
                        isDirty = false;
                        $(modalEl).modal('hide');
                    }
                });
            } else if (window.confirm('You have unsaved partner details. Discard changes and close?')) {
                isDirty = false;
                $(modalEl).modal('hide');
            }
        }

        form.querySelectorAll('.js-partner-field').forEach(function (field) {
            field.addEventListener('input', function () {
                isDirty = true;
                if (dupInput) dupInput.value = '0';
                field.classList.remove('is-invalid');
            });
            field.addEventListener('change', function () {
                isDirty = true;
                if (dupInput) dupInput.value = '0';
                field.classList.remove('is-invalid');
            });
        });

        modalEl.querySelectorAll('.js-partner-modal-close').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                requestClose();
            });
        });

        // Backdrop click triggers safe close
        modalEl.addEventListener('mousedown', function (e) {
            if (e.target === modalEl) {
                requestClose();
            }
        });

        // Focus trapping & Escape key inside modal
        modalEl.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                requestClose();
                return;
            }
            if (e.key === 'Tab') {
                const focusables = Array.from(modalEl.querySelectorAll(
                    'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                )).filter(function (el) {
                    return el.offsetParent !== null;
                });
                if (focusables.length === 0) return;
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
        });

        $(modalEl).on('show.bs.modal', function (event) {
            lastTriggerEl = (event.relatedTarget && event.relatedTarget.focus)
                ? event.relatedTarget
                : document.activeElement;
            clearErrors();
        });

        $(modalEl).on('shown.bs.modal', function () {
            const firstInput = form.querySelector('input[name="name"]');
            if (firstInput) firstInput.focus();
        });

        $(modalEl).on('hidden.bs.modal', function () {
            resetModalForm();
            if (lastTriggerEl && typeof lastTriggerEl.focus === 'function') {
                lastTriggerEl.focus();
            }
            lastTriggerEl = null;
        });

        if (dupConfirmBtn) {
            dupConfirmBtn.addEventListener('click', function () {
                if (dupInput) dupInput.value = '1';
                form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            });
        }

        function validateClientSide() {
            let valid = true;
            let firstInvalid = null;

            const nameEl = form.querySelector('[name="name"]');
            const typeEl = form.querySelector('[name="partner_type_id"]');
            const mobileEl = form.querySelector('[name="mobile"]');
            const emailEl = form.querySelector('[name="email"]');

            if (nameEl && !nameEl.value.trim()) {
                setFieldError('name', 'Partner or clinic name is required.');
                valid = false;
                firstInvalid = firstInvalid || nameEl;
            }
            if (typeEl && !typeEl.value) {
                setFieldError('partner_type_id', 'Please select a partner type.');
                valid = false;
                firstInvalid = firstInvalid || typeEl;
            }
            if (mobileEl) {
                const mobVal = mobileEl.value.trim();
                if (mobileEl.hasAttribute('required') && !mobVal) {
                    setFieldError('mobile', 'Mobile number is required.');
                    valid = false;
                    firstInvalid = firstInvalid || mobileEl;
                } else if (mobVal && !/^[0-9+\-\s]{7,15}$/.test(mobVal)) {
                    setFieldError('mobile', 'Enter a valid mobile number (7–15 digits).');
                    valid = false;
                    firstInvalid = firstInvalid || mobileEl;
                }
            }
            if (emailEl && emailEl.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailEl.value.trim())) {
                setFieldError('email', 'Enter a valid email address.');
                valid = false;
                firstInvalid = firstInvalid || emailEl;
            }

            if (firstInvalid) firstInvalid.focus();
            return valid;
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (isSubmitting) return;

            clearErrors();
            if (!validateClientSide()) return;

            setLoading(true);
            const formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: formData,
            })
            .then(async function (res) {
                const data = await res.json().catch(function () { return {}; });
                if (res.ok && data.success) {
                    isDirty = false;
                    $(modalEl).modal('hide');

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || 'Referral Partner registered successfully.',
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true,
                        });
                    }

                    document.dispatchEvent(new CustomEvent('partnerRegistered', {
                        detail: {
                            partner: data.partner,
                            message: data.message,
                            modalId: modalEl.id,
                        }
                    }));
                    return;
                }

                if (res.status === 409 && data.duplicate_warning) {
                    if (dupMessage) dupMessage.textContent = data.message || 'A partner with matching details already exists.';
                    if (dupWarning) dupWarning.classList.remove('d-none');
                    return;
                }

                if (res.status === 422 && data.errors) {
                    let firstField = null;
                    Object.keys(data.errors).forEach(function (key) {
                        const msg = Array.isArray(data.errors[key]) ? data.errors[key][0] : data.errors[key];
                        setFieldError(key, msg);
                        if (!firstField) firstField = form.querySelector('[name="' + key + '"]');
                    });
                    if (firstField) firstField.focus();
                    return;
                }

                if (formErrorAlert) {
                    formErrorAlert.textContent = data.message || 'Unable to register referral partner. Please try again.';
                    formErrorAlert.classList.remove('d-none');
                }
            })
            .catch(function () {
                if (formErrorAlert) {
                    formErrorAlert.textContent = 'Network error occurred. Please check your connection and try again.';
                    formErrorAlert.classList.remove('d-none');
                }
            })
            .finally(function () {
                setLoading(false);
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.lis-partner-modal').forEach(initPartnerModal);
    });
})();
</script>
@endpush
@endonce
