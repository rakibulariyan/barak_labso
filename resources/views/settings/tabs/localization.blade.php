<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-globe text-primary mr-2"></i>Localization & Regional Defaults
            </h4>
            <p class="text-muted small mb-0">Configure primary financial currency, regional timestamp representation, and clinical calendar conventions.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="submit" form="form-localization" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Regional Preferences
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" id="form-localization" class="settings-form" data-section="localization">
    @csrf
    <input type="hidden" name="_section" value="localization">

    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-coins text-secondary mr-2"></i>Currency & Monetary Representation
            </h6>
            <span class="text-muted small">Standard symbol used across billing, test pricing, and financial ledgers</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="currency_symbol_loc" class="form-label-custom">Currency Symbol <span class="text-danger">*</span></label>
                        <input type="text" name="currency_symbol" id="currency_symbol_loc" class="form-control form-control-custom font-weight-bold" value="{{ old('currency_symbol', \App\Models\Setting::get('currency_symbol', '₹')) }}" required maxlength="8" placeholder="₹">
                        <small class="form-text text-muted">Prefixed before invoice line items and totals (e.g. ₹, $, €, £, AED).</small>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-3">
                        <label for="currency_code" class="form-label-custom">ISO Currency Code</label>
                        <select name="currency_code" id="currency_code" class="form-control form-control-custom">
                            @php $currCode = \App\Models\Setting::get('currency_code', 'INR'); @endphp
                            <option value="INR" {{ $currCode == 'INR' ? 'selected' : '' }}>INR — Indian Rupee (₹)</option>
                            <option value="USD" {{ $currCode == 'USD' ? 'selected' : '' }}>USD — US Dollar ($)</option>
                            <option value="EUR" {{ $currCode == 'EUR' ? 'selected' : '' }}>EUR — Euro (€)</option>
                            <option value="GBP" {{ $currCode == 'GBP' ? 'selected' : '' }}>GBP — British Pound (£)</option>
                            <option value="BDT" {{ $currCode == 'BDT' ? 'selected' : '' }}>BDT — Bangladeshi Taka (৳)</option>
                            <option value="AED" {{ $currCode == 'AED' ? 'selected' : '' }}>AED — UAE Dirham (د.إ)</option>
                        </select>
                        <small class="form-text text-muted">Three-letter standard monetary notation for electronic accounting.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-clock text-secondary mr-2"></i>Date & Time Conventions
            </h6>
            <span class="text-muted small">Standard calendar and clock formatting rendered on audit trails and test sheets</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="app_timezone_loc" class="form-label-custom">System Timezone <span class="text-danger">*</span></label>
                        @php $tz = \App\Models\Setting::get('app_timezone', config('app.timezone', 'Asia/Kolkata')); @endphp
                        <select name="app_timezone" id="app_timezone_loc" class="form-control form-control-custom" required>
                            <option value="Asia/Kolkata" {{ $tz == 'Asia/Kolkata' ? 'selected' : '' }}>Asia/Kolkata (UTC +05:30 — IST)</option>
                            <option value="Asia/Dhaka" {{ $tz == 'Asia/Dhaka' ? 'selected' : '' }}>Asia/Dhaka (UTC +06:00 — BST)</option>
                            <option value="Asia/Dubai" {{ $tz == 'Asia/Dubai' ? 'selected' : '' }}>Asia/Dubai (UTC +04:00 — GST)</option>
                            <option value="UTC" {{ $tz == 'UTC' ? 'selected' : '' }}>UTC (Coordinated Universal Time)</option>
                            <option value="Europe/London" {{ $tz == 'Europe/London' ? 'selected' : '' }}>Europe/London (UTC +00:00 / +01:00)</option>
                            <option value="America/New_York" {{ $tz == 'America/New_York' ? 'selected' : '' }}>America/New_York (UTC -05:00 — EST)</option>
                        </select>
                        <small class="form-text text-muted">Offset for accession and collection timestamps.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-3 mb-md-0">
                        <label for="date_format_loc" class="form-label-custom">Date Format <span class="text-danger">*</span></label>
                        @php $df = \App\Models\Setting::get('date_format', 'd-m-Y'); @endphp
                        <select name="date_format" id="date_format_loc" class="form-control form-control-custom" required>
                            <option value="d-m-Y" {{ $df == 'd-m-Y' ? 'selected' : '' }}>DD-MM-YYYY (e.g. {{ date('d-m-Y') }})</option>
                            <option value="d/m/Y" {{ $df == 'd/m/Y' ? 'selected' : '' }}>DD/MM/YYYY (e.g. {{ date('d/m/Y') }})</option>
                            <option value="d M Y" {{ $df == 'd M Y' ? 'selected' : '' }}>DD Mon YYYY (e.g. {{ date('d M Y') }})</option>
                            <option value="Y-m-d" {{ $df == 'Y-m-d' ? 'selected' : '' }}>YYYY-MM-DD (e.g. {{ date('Y-m-d') }})</option>
                        </select>
                        <small class="form-text text-muted">Representation across all patient receipts and reports.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="time_format_loc" class="form-label-custom">Time Notation <span class="text-danger">*</span></label>
                        @php $tf = \App\Models\Setting::get('time_format', 'h:i A'); @endphp
                        <select name="time_format" id="time_format_loc" class="form-control form-control-custom" required>
                            <option value="h:i A" {{ $tf == 'h:i A' ? 'selected' : '' }}>12-Hour 12h (e.g. {{ date('h:i A') }})</option>
                            <option value="H:i" {{ $tf == 'H:i' ? 'selected' : '' }}>24-Hour 24h (e.g. {{ date('H:i') }})</option>
                        </select>
                        <small class="form-text text-muted">Sample collection clock notation.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
