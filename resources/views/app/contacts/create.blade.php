@extends('layouts.app')
@section('title', 'New contact - Mizan')
@section('content')

      <div class="page-head"><div><h2>New contact</h2><p>The VAT number must be the 15 digit number from the tax certificate.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.contacts.store') }}">
        @csrf
        <div class="field"><label>Company or person name</label><input class="input" type="text" name="name" value=""></div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="type"><option {{ ($presetType ?? 'Customer') === 'Customer' ? 'selected' : '' }}>Customer</option><option {{ ($presetType ?? '') === 'Supplier' ? 'selected' : '' }}>Supplier</option><option {{ ($presetType ?? '') === 'Both' ? 'selected' : '' }}>Both</option></select></div>
          <div class="field"><label>VAT number</label><input class="input" type="text" name="vat" value="" maxlength="15"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Email</label><input class="input" type="email" name="email" value=""></div>
          <div class="field"><label>Phone</label><input class="input" type="text" name="phone"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>City</label><input class="input" type="text" name="city"></div>
          <div class="field"><label>District</label><input class="input" type="text" name="district"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Street</label><input class="input" type="text" name="street"></div>
          <div class="field"><label>Building number</label><input class="input" type="text" name="building_number"></div>
        </div>
        <div class="field"><label>Postal code</label><input class="input" type="text" name="postal_code"><p style="color:var(--muted);font-size:12.5px;margin:6px 0 0">The address is needed on standard (B2B) Fatoora invoices.</p></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save contact</button><a class="btn btn-line" href="{{ route('app.contacts.index') }}">Cancel</a></div>
      </form>
      </div>


      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
