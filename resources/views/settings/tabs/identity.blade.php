<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-id-card text-primary mr-2"></i>Lab Identity
            </h4>
            <p class="text-muted small mb-0">Configure the laboratory identity and contact information used throughout the application and diagnostic documents.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="button" class="btn btn-outline-secondary btn-sm px-3 reset-tab-btn" data-section="identity">
                <i class="fas fa-undo mr-1"></i> Reset
            </button>
            <button type="submit" form="form-identity" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold ml-1">
                <i class="fas fa-check mr-1"></i> Save Identity
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" id="form-identity" class="settings-form" data-section="identity">
    @csrf
    <input type="hidden" name="_section" value="identity">

    <!-- Section 1: Application Identity -->
    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-building text-secondary mr-2"></i>Application Identity
            </h6>
            <span class="text-muted small">Branding names used across the system, portals, and reports</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group mb-3">
                        <label for="site_title" class="form-label-custom">Application Name <span class="text-danger">*</span></label>
                        <input type="text" name="site_title" id="site_title" class="form-control form-control-custom" value="{{ old('site_title', \App\Models\Setting::get('site_title', 'Barak PathLab')) }}" required placeholder="e.g. Barak PathLab">
                        <small class="form-text text-muted">Used in the application sidebar, login page and browser title.</small>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group mb-3">
                        <label for="lab_name" class="form-label-custom">Diagnostic / Laboratory Name <span class="text-danger">*</span></label>
                        <input type="text" name="lab_name" id="lab_name" class="form-control form-control-custom" value="{{ old('lab_name', \App\Models\Setting::get('lab_name', 'Barak Pathology Lab')) }}" required placeholder="e.g. Barak Pathology Lab">
                        <small class="form-text text-muted">Printed on clinical reports, tax invoices, and legal test sheets.</small>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group mb-3">
                        <label for="lab_short_name" class="form-label-custom">Short Code / Acronym</label>
                        <input type="text" name="lab_short_name" id="lab_short_name" class="form-control form-control-custom text-uppercase" value="{{ old('lab_short_name', \App\Models\Setting::get('lab_short_name', 'BLP')) }}" placeholder="e.g. BLP" maxlength="10">
                        <small class="form-text text-muted">For tokens & badges.</small>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group mb-0">
                        <label for="lab_tagline" class="form-label-custom">Laboratory Tagline / Service Description</label>
                        <input type="text" name="lab_tagline" id="lab_tagline" class="form-control form-control-custom" value="{{ old('lab_tagline', \App\Models\Setting::get('lab_tagline', '')) }}" placeholder="e.g. ISO 15189:2022 Accredited Diagnostic & Pathology Centre">
                        <small class="form-text text-muted">Displayed under the laboratory name on report letterheads.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="lab_reg_number" class="form-label-custom">Laboratory Registration No.</label>
                        <input type="text" name="lab_reg_number" id="lab_reg_number" class="form-control form-control-custom" value="{{ old('lab_reg_number', \App\Models\Setting::get('lab_reg_number', '')) }}" placeholder="e.g. REG/LAB/2026/001">
                        <small class="form-text text-muted">Official clinical establishment / NABL reg. no.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Contact Information -->
    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-phone-alt text-secondary mr-2"></i>Contact Information
            </h6>
            <span class="text-muted small">Public communication details displayed on invoices and report headers</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="lab_phone" class="form-label-custom">Contact Phone <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-right-0"><i class="fas fa-phone text-muted small"></i></span>
                            </div>
                            <input type="text" name="lab_phone" id="lab_phone" class="form-control form-control-custom border-left-0" value="{{ old('lab_phone', \App\Models\Setting::get('lab_phone', '+91 98765 43210')) }}" required placeholder="+91 98765 43210">
                        </div>
                        <small class="form-text text-muted">Primary patient helpline number.</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="lab_email" class="form-label-custom">Support Email <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-right-0"><i class="fas fa-envelope text-muted small"></i></span>
                            </div>
                            <input type="email" name="lab_email" id="lab_email" class="form-control form-control-custom border-left-0" value="{{ old('lab_email', \App\Models\Setting::get('lab_email', 'contact@baraklab.com')) }}" required placeholder="contact@baraklab.com">
                        </div>
                        <small class="form-text text-muted">Email for electronic reports and dispatch.</small>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label for="lab_website" class="form-label-custom">Website</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-right-0"><i class="fas fa-globe text-muted small"></i></span>
                            </div>
                            <input type="text" name="lab_website" id="lab_website" class="form-control form-control-custom border-left-0" value="{{ old('lab_website', \App\Models\Setting::get('lab_website', 'https://labs.barakwebsoft.com')) }}" placeholder="https://labs.barakwebsoft.com">
                        </div>
                        <small class="form-text text-muted">Official web portal or online test booking URL.</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label for="lab_emergency_phone" class="form-label-custom">Emergency / Helpdesk Number</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light border-right-0"><i class="fas fa-ambulance text-muted small"></i></span>
                            </div>
                            <input type="text" name="lab_emergency_phone" id="lab_emergency_phone" class="form-control form-control-custom border-left-0" value="{{ old('lab_emergency_phone', \App\Models\Setting::get('lab_emergency_phone', '')) }}" placeholder="+91 00000 00000">
                        </div>
                        <small class="form-text text-muted">24x7 emergency sample collection desk.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Laboratory Address -->
    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-map-marker-alt text-secondary mr-2"></i>Laboratory Address
            </h6>
            <span class="text-muted small">Physical centre location printed on headers and invoice slips</span>
        </div>
        <div class="card-body">
            <div class="form-group mb-3">
                <label for="lab_address" class="form-label-custom">Clinic / Laboratory Address <span class="text-danger">*</span></label>
                <textarea name="lab_address" id="lab_address" rows="3" class="form-control form-control-custom" required placeholder="Building, Street, Landmark, Area">{{ old('lab_address', \App\Models\Setting::get('lab_address', '123 Medical Blvd, Health City')) }}</textarea>
                <small class="form-text text-muted">Detailed premises address.</small>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="lab_city" class="form-label-custom">City</label>
                        <input type="text" name="lab_city" id="lab_city" class="form-control form-control-custom" value="{{ old('lab_city', \App\Models\Setting::get('lab_city', 'Kolkata')) }}" placeholder="e.g. Kolkata">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="lab_state" class="form-label-custom">State / Province</label>
                        <input type="text" name="lab_state" id="lab_state" class="form-control form-control-custom" value="{{ old('lab_state', \App\Models\Setting::get('lab_state', 'West Bengal')) }}" placeholder="e.g. West Bengal">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="lab_pincode" class="form-label-custom">Postal / Pincode</label>
                        <input type="text" name="lab_pincode" id="lab_pincode" class="form-control form-control-custom" value="{{ old('lab_pincode', \App\Models\Setting::get('lab_pincode', '700001')) }}" placeholder="e.g. 700001">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 4: Regional Settings -->
    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-globe-asia text-secondary mr-2"></i>Regional & Format Defaults
            </h6>
            <span class="text-muted small">Financial currency symbol and regional timestamp conventions</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-2">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="currency_symbol" class="form-label-custom">Currency Symbol <span class="text-danger">*</span></label>
                        <input type="text" name="currency_symbol" id="currency_symbol" class="form-control form-control-custom font-weight-bold" value="{{ old('currency_symbol', \App\Models\Setting::get('currency_symbol', '₹')) }}" required maxlength="8">
                        <small class="form-text text-muted">Prefixed on prices.</small>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="currency_code" class="form-label-custom">Currency Code</label>
                        @php $currCode = \App\Models\Setting::get('currency_code', 'INR'); @endphp
                        <select name="currency_code" id="currency_code" class="form-control form-control-custom">
                            <option value="INR" {{ $currCode == 'INR' ? 'selected' : '' }}>INR (₹)</option>
                            <option value="USD" {{ $currCode == 'USD' ? 'selected' : '' }}>USD ($)</option>
                            <option value="EUR" {{ $currCode == 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                            <option value="GBP" {{ $currCode == 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                            <option value="BDT" {{ $currCode == 'BDT' ? 'selected' : '' }}>BDT (৳)</option>
                            <option value="AED" {{ $currCode == 'AED' ? 'selected' : '' }}>AED (د.إ)</option>
                        </select>
                        <small class="form-text text-muted">ISO 4217 code.</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="app_timezone" class="form-label-custom">Timezone</label>
                        <select name="app_timezone" id="app_timezone" class="form-control form-control-custom">
                            @php
                                $tz = \App\Models\Setting::get('app_timezone', config('app.timezone', 'Asia/Kolkata'));
                            @endphp
                            <option value="Asia/Kolkata" {{ $tz == 'Asia/Kolkata' ? 'selected' : '' }}>Asia/Kolkata (IST +5:30)</option>
                            <option value="Asia/Dhaka" {{ $tz == 'Asia/Dhaka' ? 'selected' : '' }}>Asia/Dhaka (BST +6:00)</option>
                            <option value="Asia/Dubai" {{ $tz == 'Asia/Dubai' ? 'selected' : '' }}>Asia/Dubai (GST +4:00)</option>
                            <option value="UTC" {{ $tz == 'UTC' ? 'selected' : '' }}>UTC (Coordinated Universal)</option>
                            <option value="America/New_York" {{ $tz == 'America/New_York' ? 'selected' : '' }}>America/New_York (EST)</option>
                            <option value="Europe/London" {{ $tz == 'Europe/London' ? 'selected' : '' }}>Europe/London (GMT)</option>
                        </select>
                        <small class="form-text text-muted">Server & timestamp offset.</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="date_format" class="form-label-custom">Date Format</label>
                        @php
                            $df = \App\Models\Setting::get('date_format', 'd-m-Y');
                        @endphp
                        <select name="date_format" id="date_format" class="form-control form-control-custom">
                            <option value="d-m-Y" {{ $df == 'd-m-Y' ? 'selected' : '' }}>DD-MM-YYYY (e.g. 04-10-2026)</option>
                            <option value="d/m/Y" {{ $df == 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY (e.g. 04/10/2026)</option>
                            <option value="d M Y" {{ $df == 'd M Y' ? 'selected' : '' }}>DD Mon YYYY (e.g. 04 Oct 2026)</option>
                            <option value="Y-m-d" {{ $df == 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD (e.g. 2026-10-04)</option>
                        </select>
                        <small class="form-text text-muted">Display date representation.</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label for="time_format" class="form-label-custom">Time Format</label>
                        @php
                            $tf = \App\Models\Setting::get('time_format', 'h:i A');
                        @endphp
                        <select name="time_format" id="time_format" class="form-control form-control-custom">
                            <option value="h:i A" {{ $tf == 'h:i A' ? 'selected' : '' }}>12-Hour (e.g. 09:45 PM)</option>
                            <option value="H:i" {{ $tf == 'H:i' ? 'selected' : '' }}>24-Hour (e.g. 21:45)</option>
                        </select>
                        <small class="form-text text-muted">Clock notation on slips.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
