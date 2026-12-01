@php
  $c = $contact ?? null;
  $v = fn ($key, $default = '') => old($key, $c?->{$key} ?? $default);
  $typeVal = old('type', $c->type ?? ($presetType ?? 'Customer'));
  $persons = $c ? $c->persons : collect();
  $customFields = $c && is_array($c->custom_fields) ? $c->custom_fields : [];
@endphp
<div class="tabs" data-tabs>
  <button type="button" class="tab-btn on" data-tab="other">Other Details</button>
  <button type="button" class="tab-btn" data-tab="address">Address</button>
  <button type="button" class="tab-btn" data-tab="persons">Contact Persons</button>
  <button type="button" class="tab-btn" data-tab="custom">Custom Fields</button>
  <button type="button" class="tab-btn" data-tab="tags">Reporting Tags</button>
  <button type="button" class="tab-btn" data-tab="remarks">Remarks</button>
</div>

<div data-pane="other">
  <div class="grid2">
    <div class="field"><label>Contact kind</label><select name="type" id="contactType">
      <option value="Customer" {{ $typeVal === 'Customer' ? 'selected' : '' }}>Customer</option>
      <option value="Supplier" {{ $typeVal === 'Supplier' ? 'selected' : '' }}>Vendor (Supplier)</option>
      <option value="Both" {{ $typeVal === 'Both' ? 'selected' : '' }}>Both</option>
    </select></div>
    <div class="field" id="entityTypeWrap"><label>Customer Type</label>
      <div style="display:flex;gap:18px;align-items:center;min-height:50px">
        <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="entity_type" value="Business" {{ $v('entity_type', 'Business') !== 'Individual' ? 'checked' : '' }}> Business</label>
        <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="entity_type" value="Individual" {{ $v('entity_type') === 'Individual' ? 'checked' : '' }}> Individual</label>
      </div>
    </div>
  </div>
  <div class="grid3">
    <div class="field"><label>Primary contact salutation</label><select name="salutation"><option value="">Select</option>@foreach($salutations as $s)<option {{ $v('salutation') === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></div>
    <div class="field"><label>First name</label><input type="text" name="first_name" value="{{ $v('first_name') }}"></div>
    <div class="field"><label>Last name</label><input type="text" name="last_name" value="{{ $v('last_name') }}"></div>
  </div>
  <div class="grid2">
    <div class="field"><label>Company or person name *</label><input type="text" name="name" required value="{{ $v('name') }}"></div>
    <div class="field"><label>Display name *</label><input type="text" name="display_name" value="{{ $v('display_name') }}" placeholder="Name shown on documents"></div>
  </div>
  <div class="grid3">
    <div class="field"><label>Email address</label><input type="email" name="email" value="{{ $v('email') }}"></div>
    <div class="field"><label>Work phone</label><input type="text" name="phone" value="{{ $v('phone') }}" placeholder="+966"></div>
    <div class="field"><label>Mobile</label><input type="text" name="mobile" value="{{ $v('mobile') }}" placeholder="+966"></div>
  </div>
  <div class="grid3">
    <div class="field"><label>Skype name or number</label><input type="text" name="skype" value="{{ $v('skype') }}"></div>
    <div class="field"><label>Designation</label><input type="text" name="designation" value="{{ $v('designation') }}"></div>
    <div class="field"><label>Department</label><input type="text" name="department" value="{{ $v('department') }}"></div>
  </div>
  <div class="grid3">
    <div class="field"><label>Website URL</label><input type="text" name="website" value="{{ $v('website') }}"></div>
    <div class="field"><label>X (Twitter)</label><input type="text" name="social_x" value="{{ $v('social_x') }}" placeholder="https://x.com/"></div>
    <div class="field"><label>Facebook</label><input type="text" name="social_facebook" value="{{ $v('social_facebook') }}" placeholder="http://www.facebook.com/"></div>
  </div>
  <div class="grid3">
    <div class="field"><label>Tax treatment *</label><select name="tax_treatment">@foreach($taxTreatments as $t)<option {{ $v('tax_treatment', 'VAT Registered') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div>
    <div class="field"><label id="supplyPlaceLabel">Place of Supply *</label><select name="supply_place"><option value="">Select</option>@foreach($gcc as $g)<option {{ $v('supply_place', 'Saudi Arabia') === $g ? 'selected' : '' }}>{{ $g }}</option>@endforeach</select></div>
    <div class="field"><label>Currency</label><select name="currency">@foreach($currencies as $cur)<option {{ $v('currency', 'SAR') === $cur ? 'selected' : '' }}>{{ $cur }}</option>@endforeach</select></div>
  </div>
  <div class="grid3" id="buyerIdWrap">
    <div class="field"><label>Buyer ID type</label><select name="buyer_id_type"><option value="">Select</option>@foreach($buyerIdTypes as $b)<option {{ $v('buyer_id_type') === $b ? 'selected' : '' }}>{{ $b }}</option>@endforeach</select></div>
    <div class="field"><label>Buyer ID value</label><input type="text" name="buyer_id_value" value="{{ $v('buyer_id_value') }}"></div>
    <div class="field"><label>VAT number</label><input type="text" name="vat" value="{{ $v('vat_number') }}" maxlength="15" placeholder="15 digits, starts and ends with 3"></div>
  </div>
  <div class="grid3">
    <div class="field"><label id="ledgerLabel">Accounts Receivable account</label><select name="ledger_account_id"><option value="">Default account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ (string) $v('ledger_account_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }} ({{ $a->type }})</option>@endforeach</select></div>
    <div class="field"><label>Opening balance (SAR)</label><input type="number" step="0.01" min="0" name="opening_balance" value="{{ $v('opening_balance', '0') }}"></div>
    <div class="field"><label>Payment terms</label><select name="payment_terms">@foreach($paymentTerms as $t)<option {{ $v('payment_terms', 'Due on Receipt') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div>
  </div>
  <div class="grid2">
    <div class="field"><label>Contact language</label><select name="language">@foreach($languages as $l)<option {{ $v('language', 'English') === $l ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
    <div class="field"><label>Portal access</label>
      <label class="switch-row" style="min-height:50px"><input type="checkbox" name="portal_enabled" value="1" {{ $v('portal_enabled') ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span>Enable portal for this contact</span></label>
    </div>
  </div>
</div>

<div data-pane="address" hidden>
  <div class="grid2">
    <div>
      <h4 style="margin-bottom:12px">Billing Address</h4>
      <div class="field"><label>Attention</label><input type="text" name="attention" value="{{ $v('attention') }}"></div>
      <div class="grid2">
        <div class="field"><label>Country / Region</label><input type="text" name="country" value="{{ $v('country', 'Saudi Arabia') }}"></div>
        <div class="field"><label>Building number</label><input type="text" name="building_number" value="{{ $v('building_number') }}" maxlength="4"></div>
      </div>
      <div class="field"><label>Street</label><input type="text" name="street" value="{{ $v('street') }}"></div>
      <div class="grid2">
        <div class="field"><label>Additional number</label><input type="text" name="additional_number" value="{{ $v('additional_number') }}" maxlength="4"></div>
        <div class="field"><label>District</label><input type="text" name="district" value="{{ $v('district') }}"></div>
      </div>
      <div class="grid2">
        <div class="field"><label>City</label><input type="text" name="city" value="{{ $v('city') }}"></div>
        <div class="field"><label>State</label><input type="text" name="state" value="{{ $v('state') }}"></div>
      </div>
      <div class="grid3">
        <div class="field"><label>ZIP code</label><input type="text" name="postal_code" value="{{ $v('postal_code') }}" maxlength="5"></div>
        <div class="field"><label>Phone</label><input type="text" name="address_phone" value="{{ $v('address_phone') }}"></div>
        <div class="field"><label>Fax number</label><input type="text" name="fax" value="{{ $v('fax') }}"></div>
      </div>
    </div>
    <div>
      <h4 style="margin-bottom:12px">Shipping Address <a href="#" id="copyBilling" style="font-size:12.5px;font-weight:600">Copy billing address</a></h4>
      <div class="field"><label>Attention</label><input type="text" name="shipping_attention" value="{{ $v('shipping_attention') }}"></div>
      <div class="grid2">
        <div class="field"><label>Country / Region</label><input type="text" name="shipping_country" value="{{ $v('shipping_country') }}"></div>
        <div class="field"><label>Building number</label><input type="text" name="shipping_building_number" value="{{ $v('shipping_building_number') }}" maxlength="4"></div>
      </div>
      <div class="field"><label>Street</label><input type="text" name="shipping_street" value="{{ $v('shipping_street') }}"></div>
      <div class="grid2">
        <div class="field"><label>Additional number</label><input type="text" name="shipping_additional_number" value="{{ $v('shipping_additional_number') }}" maxlength="4"></div>
        <div class="field"><label>District</label><input type="text" name="shipping_district" value="{{ $v('shipping_district') }}"></div>
      </div>
      <div class="grid2">
        <div class="field"><label>City</label><input type="text" name="shipping_city" value="{{ $v('shipping_city') }}"></div>
        <div class="field"><label>State</label><input type="text" name="shipping_state" value="{{ $v('shipping_state') }}"></div>
      </div>
      <div class="grid3">
        <div class="field"><label>ZIP code</label><input type="text" name="shipping_postal_code" value="{{ $v('shipping_postal_code') }}" maxlength="5"></div>
        <div class="field"><label>Phone</label><input type="text" name="shipping_phone" value="{{ $v('shipping_phone') }}"></div>
        <div class="field"><label>Fax number</label><input type="text" name="shipping_fax" value="{{ $v('shipping_fax') }}"></div>
      </div>
    </div>
  </div>
</div>

<div data-pane="persons" hidden>
  <p style="color:var(--muted);margin-bottom:12px">People at this company you deal with. The primary contact above stays the main one.</p>
  <div class="tbl-wrap"><table class="data" id="personsTable">
    <tr><th>Salutation</th><th>First name</th><th>Last name</th><th>Email</th><th>Work phone</th><th>Mobile</th><th></th></tr>
    @foreach($persons as $p)
    <tr>
      <td><select name="person_salutation[]"><option value="">Select</option>@foreach($salutations as $s)<option {{ $p->salutation === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach</select></td>
      <td><input type="text" name="person_first[]" value="{{ $p->first_name }}"></td>
      <td><input type="text" name="person_last[]" value="{{ $p->last_name }}"></td>
      <td><input type="email" name="person_email[]" value="{{ $p->email }}"></td>
      <td><input type="text" name="person_phone[]" value="{{ $p->work_phone }}"></td>
      <td><input type="text" name="person_mobile[]" value="{{ $p->mobile }}"></td>
      <td><button type="button" class="act-btn danger person-del">Delete</button></td>
    </tr>
    @endforeach
    <tr>
      <td><select name="person_salutation[]"><option value="">Select</option>@foreach($salutations as $s)<option>{{ $s }}</option>@endforeach</select></td>
      <td><input type="text" name="person_first[]"></td>
      <td><input type="text" name="person_last[]"></td>
      <td><input type="email" name="person_email[]"></td>
      <td><input type="text" name="person_phone[]"></td>
      <td><input type="text" name="person_mobile[]"></td>
      <td><button type="button" class="act-btn danger person-del">Delete</button></td>
    </tr>
  </table></div>
  <button type="button" class="btn btn-line btn-sm" id="addPerson" style="margin-top:12px">+ Add contact person</button>
</div>

<div data-pane="custom" hidden>
  <p style="color:var(--muted);margin-bottom:12px">Extra information you want to store about this contact, as your own fields.</p>
  <div id="cfRows">
    @foreach($customFields as $k => $val)
    <div class="grid2 cf-row" style="margin-bottom:10px">
      <div class="field"><label>Field name</label><input type="text" name="cf_key[]" value="{{ $k }}"></div>
      <div class="field"><label>Value</label><input type="text" name="cf_value[]" value="{{ $val }}"></div>
    </div>
    @endforeach
    <div class="grid2 cf-row" style="margin-bottom:10px">
      <div class="field"><label>Field name</label><input type="text" name="cf_key[]" placeholder="For example: Trade licence no"></div>
      <div class="field"><label>Value</label><input type="text" name="cf_value[]"></div>
    </div>
  </div>
  <button type="button" class="btn btn-line btn-sm" id="addCf">+ Add custom field</button>
</div>

<div data-pane="tags" hidden>
  <div class="field"><label>Reporting tags</label><input type="text" name="tags" value="{{ $v('tags') }}" placeholder="Comma separated, for example: Retail, Riyadh, Key account"></div>
  <p style="color:var(--muted)">Associate tags to this contact to group and track them in reports.</p>
</div>

<div data-pane="remarks" hidden>
  <div class="field"><label>Remarks</label><textarea name="remarks" maxlength="500" rows="4" placeholder="Notes about this contact, max 500 characters">{{ $v('remarks') }}</textarea></div>
</div>

<script>
(function(){
  var typeSel = document.getElementById('contactType');
  function syncKind(){
    var isVendor = typeSel && typeSel.value === 'Supplier';
    var lbl = document.getElementById('supplyPlaceLabel');
    if (lbl) lbl.textContent = isVendor ? 'Source of Supply *' : 'Place of Supply *';
    var led = document.getElementById('ledgerLabel');
    if (led) led.textContent = isVendor ? 'Accounts Payable account' : 'Accounts Receivable account';
    var buyer = document.getElementById('buyerIdWrap');
    if (buyer) buyer.style.display = isVendor ? 'none' : '';
    var ent = document.getElementById('entityTypeWrap');
    if (ent) ent.style.display = isVendor ? 'none' : '';
  }
  if (typeSel) { typeSel.addEventListener('change', syncKind); syncKind(); }
  var copy = document.getElementById('copyBilling');
  if (copy) copy.addEventListener('click', function(e){
    e.preventDefault();
    var pairs = [['attention','shipping_attention'],['country','shipping_country'],['building_number','shipping_building_number'],['street','shipping_street'],['additional_number','shipping_additional_number'],['district','shipping_district'],['city','shipping_city'],['state','shipping_state'],['postal_code','shipping_postal_code'],['address_phone','shipping_phone'],['fax','shipping_fax']];
    pairs.forEach(function(pr){
      var from = document.querySelector('[name="' + pr[0] + '"]');
      var to = document.querySelector('[name="' + pr[1] + '"]');
      if (from && to) to.value = from.value;
    });
  });
  var addP = document.getElementById('addPerson');
  if (addP) addP.addEventListener('click', function(){
    var t = document.getElementById('personsTable');
    var row = t.rows[t.rows.length - 1].cloneNode(true);
    row.querySelectorAll('input').forEach(function(i){ i.value = ''; });
    row.querySelectorAll('select').forEach(function(s){ s.selectedIndex = 0; });
    t.appendChild(row);
  });
  document.addEventListener('click', function(e){
    if (e.target.classList && e.target.classList.contains('person-del')) {
      var tr = e.target.closest('tr');
      var t = document.getElementById('personsTable');
      if (tr && t && t.rows.length > 2) tr.remove();
      else if (tr) tr.querySelectorAll('input').forEach(function(i){ i.value = ''; });
    }
  });
  var addCf = document.getElementById('addCf');
  if (addCf) addCf.addEventListener('click', function(){
    var wrap = document.getElementById('cfRows');
    var row = wrap.querySelector('.cf-row').cloneNode(true);
    row.querySelectorAll('input').forEach(function(i){ i.value = ''; });
    wrap.appendChild(row);
  });
})();
</script>
