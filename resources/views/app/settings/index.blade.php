@extends('layouts.app')
@section('title', 'Settings - Mizan')
@section('content')

      <div class="page-head"><div><h2>Settings</h2><p>Company profile, tax details and app preferences.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Company name</label><input class="input" type="text" name="company" value="{{ $company->name }}"></div>
        <div class="grid2">
          <div class="field"><label>VAT number</label><input class="input" type="text" name="vat" value="{{ $company->vat_number }}" maxlength="15"></div>
          <div class="field"><label>City</label><input class="input" type="text" name="city" value="{{ $company->city }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Default language</label><select name="language"><option>English</option><option>Arabic</option></select></div>
          <div class="field"><label>Currency</label><select name="currency"><option>Saudi Riyal (SAR)</option></select></div>
        </div>
        <div class="field"><label>Financial year starts</label><select name="fy"><option>1 January</option><option>1 April</option><option>1 July</option></select></div>
        <div class="grid2">
          <div class="field"><label>CR number</label><input class="input" type="text" name="cr_number" value="{{ $company->cr_number }}"></div>
          <div class="field"><label>Postal code</label><input class="input" type="text" name="postal_code" value="{{ $company->postal_code }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Street</label><input class="input" type="text" name="street" value="{{ $company->street }}"></div>
          <div class="field"><label>Building number</label><input class="input" type="text" name="building_number" value="{{ $company->building_number }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>District</label><input class="input" type="text" name="district" value="{{ $company->district }}"></div>
          <div class="field"><label>Short address (national address code)</label><input class="input" type="text" name="fatoora_short_address" value="{{ $company->fatoora_short_address }}" placeholder="For example RRRD2929"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Fatoora environment</label><select name="fatoora_env"><option value="sandbox" {{ $company->fatoora_env === 'sandbox' ? 'selected' : '' }}>Developer sandbox (test OTPs)</option><option value="simulation" {{ $company->fatoora_env === 'simulation' ? 'selected' : '' }}>Simulation (real VAT, test portal)</option><option value="production" {{ $company->fatoora_env === 'production' ? 'selected' : '' }}>Production (live)</option></select></div>
          <div class="field"><label>EGS unit name</label><input class="input" type="text" name="fatoora_egs_name" value="{{ $company->fatoora_egs_name }}" placeholder="Shown as the CSR common name"></div>
        </div>
        <div class="field"><label>Business category</label><input class="input" type="text" name="fatoora_business_category" value="{{ $company->fatoora_business_category }}" placeholder="For example Information Technology"></div>
        <button class="btn btn-o" type="submit">Save settings</button>
      </form>
      </div>

      <div class="card form-card" style="margin-top:16px">
        <h3 style="margin-top:0">Fatoora e-invoicing (ZATCA)</h3>
        <p style="color:var(--muted)">Onboarding connects this company to ZATCA. Save the company address above first, it goes into the CSR and every invoice XML. The OTP comes from the Fatoora portal for your VAT number (sandbox OTPs come from the developer portal).</p>
        <div style="display:grid;gap:12px">
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <b style="min-width:230px">1. Key pair and CSR</b>
            @if($company->fatoora_csr)<span class="chip chip-c">Ready</span>@else<span class="chip chip-o">Not generated</span>@endif
            <form method="POST" action="{{ route('app.fatoora.keys') }}" style="display:inline" data-confirm="Generate a new key pair and CSR? A CSID issued for an older CSR will stop matching this key.">@csrf<button class="btn btn-line btn-sm" type="submit">{{ $company->fatoora_csr ? 'Regenerate' : 'Generate' }}</button></form>
          </div>
          @if($company->fatoora_csr)<div class="field" style="margin:0"><label>CSR (sent to ZATCA in step 2)</label><textarea rows="4" readonly>{{ $company->fatoora_csr }}</textarea></div>@endif
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <b style="min-width:230px">2. Compliance CSID</b>
            @if($company->fatoora_compliance_token)<span class="chip chip-c">Received</span>@else<span class="chip chip-o">Pending</span>@endif
            <form method="POST" action="{{ route('app.fatoora.compliance') }}" style="display:inline-flex;gap:8px;align-items:center">@csrf<input class="input" type="text" name="otp" placeholder="OTP from Fatoora portal" style="max-width:210px" required><button class="btn btn-line btn-sm" type="submit">Request compliance CSID</button></form>
          </div>
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <b style="min-width:230px">3. Compliance check</b>
            <span style="color:var(--muted);font-size:13px">Sends a sample standard invoice, simplified invoice and credit note.</span>
            <form method="POST" action="{{ route('app.fatoora.compliance-check') }}" style="display:inline">@csrf<button class="btn btn-line btn-sm" type="submit">Run compliance check</button></form>
          </div>
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <b style="min-width:230px">4. Production CSID</b>
            @if($company->fatoora_production_token)<span class="chip chip-c">Received</span>@else<span class="chip chip-o">Pending</span>@endif
            <form method="POST" action="{{ route('app.fatoora.production') }}" style="display:inline">@csrf<button class="btn btn-line btn-sm" type="submit">Request production CSID</button></form>
          </div>
        </div>
        <p style="color:var(--muted);font-size:13px;margin-bottom:0">Once the production CSID is in, issued invoices and credit notes are signed automatically, and the Send to ZATCA button on each document clears or reports it. Invoices issued before onboarding keep their Phase 1 QR.</p>
      </div>

@endsection
