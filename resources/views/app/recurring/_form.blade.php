@php
  $p = $profile ?? null;
  $pLines = $p ? collect($p->lineRows())->map(fn ($r) => ['item_id' => $r['item_id'] ?? null, 'description' => $r['description'] ?? '', 'quantity' => (float) ($r['quantity'] ?? 1), 'rate' => (float) ($r['rate'] ?? 0), 'discount_pct' => (float) ($r['discount_pct'] ?? 0), 'tax_id' => $r['tax_id'] ?? null])->all() : [];
@endphp
        <div class="grid2">
          <div class="field"><label>Recurring type</label><select name="type" id="recType">
            <option value="invoice" {{ ($p->type ?? ($presetType ?? 'invoice')) === 'invoice' ? 'selected' : '' }}>Recurring Invoice</option>
            <option value="bill" {{ ($p->type ?? ($presetType ?? '')) === 'bill' ? 'selected' : '' }}>Recurring Bill</option>
            <option value="expense" {{ ($p->type ?? ($presetType ?? '')) === 'expense' ? 'selected' : '' }}>Recurring Expense</option>
          </select></div>
          <div class="field"><label>Profile name</label><input name="name" required value="{{ old('name', $p->name ?? '') }}" placeholder="For example: Monthly hosting retainer"></div>
        </div>

        <div id="secDoc">
          <div class="field"><label id="recContactLabel">Customer</label><select name="contact_id">@foreach($contacts as $c)<option value="{{ $c->id }}" {{ ($p->contact_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->type }})</option>@endforeach</select></div>
          <div id="secBillDisc" style="display:none">
            <div class="grid2">
              <div class="field"><label>Discount level</label><select name="discount_level" id="billDiscLevel"><option value="line" {{ ($p->discount_level ?? 'line') === 'line' ? 'selected' : '' }}>At line item level</option><option value="transaction" {{ ($p->discount_level ?? '') === 'transaction' ? 'selected' : '' }}>At transaction level</option></select></div>
              <div class="field"><label>Transaction discount %</label><input type="number" step="0.01" min="0" max="100" name="discount_pct" id="billDiscPct" value="{{ old('discount_pct', $p->discount_pct ?? 0) }}"></div>
            </div>
            <div class="field"><label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="checkbox" name="discount_after_tax" id="billDiscAfterTax" value="1" style="width:auto" {{ ($p->discount_after_tax ?? false) ? 'checked' : '' }}> Apply discount after tax</label></div>
          </div>
@include('app.partials.lines-editor', ['editorLines' => $pLines, 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $p->tax_mode ?? 'exclusive', 'editorPriceField' => 'selling_price'])
        </div>

        <div id="secExpense" style="display:none">
          <div class="grid2">
            <div class="field"><label>Paid to</label><input name="paid_to" value="{{ old('paid_to', $p->paid_to ?? '') }}" placeholder="For example: Saudi Telecom"></div>
            <div class="field"><label>Category</label><input name="category" list="recCategories" value="{{ old('category', $p->category ?? '') }}" placeholder="For example: Utilities"><datalist id="recCategories">@foreach($categories as $cat)<option value="{{ $cat }}">@endforeach</datalist></div>
          </div>
          <div class="grid2">
            <div class="field"><label>Amount (including VAT)</label><input type="number" step="0.01" min="0" name="gross_amount" value="{{ old('gross_amount', $p->gross_amount ?? 0) }}"></div>
            <div class="field"><label>Tax</label><select name="tax_id"><option value="">No tax</option>@foreach($taxes as $t)<option value="{{ $t->id }}" {{ ($p->tax_id ?? null) == $t->id ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
          </div>
        </div>

        <div class="grid2">
          <div class="field"><label>Repeat every</label><div style="display:flex;gap:8px"><input type="number" name="frequency_every" min="1" max="365" value="{{ old('frequency_every', $p->frequency_every ?? 1) }}" style="width:90px"><select name="frequency_unit"><option value="day" {{ ($p->frequency_unit ?? 'month') === 'day' ? 'selected' : '' }}>Day(s)</option><option value="week" {{ ($p->frequency_unit ?? '') === 'week' ? 'selected' : '' }}>Week(s)</option><option value="month" {{ ($p->frequency_unit ?? 'month') === 'month' ? 'selected' : '' }}>Month(s)</option><option value="year" {{ ($p->frequency_unit ?? '') === 'year' ? 'selected' : '' }}>Year(s)</option></select></div></div>
          <div class="field"><label>Start date</label><input type="date" name="starts_on" required value="{{ old('starts_on', $p ? $p->starts_on->toDateString() : now()->toDateString()) }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>End date (optional)</label><input type="date" name="ends_on" value="{{ old('ends_on', $p && $p->ends_on ? $p->ends_on->toDateString() : '') }}"><p style="color:var(--muted);font-size:12.5px;margin:6px 0 0">Leave empty to run until you pause or delete the profile.</p></div>
          <div class="field"><label>Stop after this many runs (optional)</label><input type="number" name="occurrences_limit" min="1" max="1000" value="{{ old('occurrences_limit', $p->occurrences_limit ?? '') }}"></div>
        </div>
        <div class="field"><label>Notes</label><textarea name="notes" rows="2" placeholder="Copied onto every generated document, optional">{{ old('notes', $p->notes ?? '') }}</textarea></div>

<script>
(function () {
  var type = document.getElementById('recType');
  var secDoc = document.getElementById('secDoc');
  var secExpense = document.getElementById('secExpense');
  var secBillDisc = document.getElementById('secBillDisc');
  var contactLabel = document.getElementById('recContactLabel');
  function apply() {
    var v = type.value;
    secDoc.style.display = v === 'expense' ? 'none' : '';
    secExpense.style.display = v === 'expense' ? '' : 'none';
    secBillDisc.style.display = v === 'bill' ? '' : 'none';
    contactLabel.textContent = v === 'bill' ? 'Vendor' : 'Customer';
    if (v !== 'bill') { var lvl = document.getElementById('billDiscLevel'); if (lvl) { lvl.value = 'line'; lvl.dispatchEvent(new Event('change', {bubbles: true})); } }
  }
  type.addEventListener('change', apply);
  if (window.__csSync) { /* custom dropdown dispatches change on the native select, this listener already covers it */ }
  apply();
})();
</script>
