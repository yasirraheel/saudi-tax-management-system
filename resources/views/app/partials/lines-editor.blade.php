@php
  $editorLines = $editorLines ?? [];
  $editorTaxMode = $editorTaxMode ?? 'exclusive';
  $priceField = $editorPriceField ?? 'selling_price';
  $taxData = $editorTaxes->mapWithKeys(fn ($t) => [$t->id => ['rate' => (float) $t->rate, 'name' => $t->name]]);
  $itemData = $editorItems->mapWithKeys(fn ($i) => [$i->id => ['name' => $i->name, 'price' => (float) ($i->{$priceField} ?? $i->selling_price ?? 0), 'desc' => $priceField === 'cost_price' ? ($i->purchase_description ?? $i->description ?? '') : ($i->description ?? ''), 'tax' => $i->tax_id ?? null]]);
  $defaultTaxId = $editorTaxes->firstWhere('is_default', true)?->id ?? $editorTaxes->first()?->id;
@endphp
      <div class="field"><label>Item tax preference</label>
        <div style="display:flex;gap:16px;align-items:center">
          <label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="radio" name="tax_mode" value="exclusive" style="width:auto" {{ $editorTaxMode !== 'inclusive' ? 'checked' : '' }}> Tax Exclusive</label>
          <label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="radio" name="tax_mode" value="inclusive" style="width:auto" {{ $editorTaxMode === 'inclusive' ? 'checked' : '' }}> Tax Inclusive</label>
        </div>
        <p style="color:var(--muted);font-size:12.5px;margin:6px 0 0">Exclusive: VAT is added on top of your prices. Inclusive: your prices already contain the VAT, it is split back out.</p>
      </div>

      <div class="dl-wrap"><div class="dl">
        <div class="dl-row dl-head"><span>Item</span><span>Description</span><span>Qty</span><span>Rate</span><span>Disc %</span><span>Tax</span><span style="text-align:end">Amount</span><span></span></div>
        <div id="dlRows">
        @foreach($editorLines as $li => $line)
          <div class="dl-row">
            <select name="lines[{{ $li }}][item_id]" class="dl-item"><option value="">Select item</option>@foreach($editorItems as $i)<option value="{{ $i->id }}" {{ ($line['item_id'] ?? null) == $i->id ? 'selected' : '' }}>{{ $i->name }}</option>@endforeach</select>
            <input name="lines[{{ $li }}][description]" class="dl-desc" value="{{ $line['description'] ?? '' }}" placeholder="Description">
            <input name="lines[{{ $li }}][quantity]" class="dl-qty" type="number" step="0.01" min="0" value="{{ $line['quantity'] ?? 1 }}">
            <input name="lines[{{ $li }}][rate]" class="dl-rate" type="number" step="0.01" min="0" value="{{ $line['rate'] ?? 0 }}">
            <input name="lines[{{ $li }}][discount_pct]" class="dl-disc" type="number" step="0.01" min="0" max="100" value="{{ $line['discount_pct'] ?? 0 }}">
            <select name="lines[{{ $li }}][tax_id]" class="dl-tax"><option value="">No tax</option>@foreach($editorTaxes as $t)<option value="{{ $t->id }}" {{ ($line['tax_id'] ?? $defaultTaxId) == $t->id ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select>
            <span class="dl-amt num">SAR 0.00</span>
            <button type="button" class="dl-remove" aria-label="Remove line">×</button>
          </div>
        @endforeach
        </div>
        <template id="dlTemplate">
          <div class="dl-row">
            <select name="lines[__IDX__][item_id]" class="dl-item"><option value="">Select item</option>@foreach($editorItems as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
            <input name="lines[__IDX__][description]" class="dl-desc" placeholder="Description">
            <input name="lines[__IDX__][quantity]" class="dl-qty" type="number" step="0.01" min="0" value="1">
            <input name="lines[__IDX__][rate]" class="dl-rate" type="number" step="0.01" min="0" value="0">
            <input name="lines[__IDX__][discount_pct]" class="dl-disc" type="number" step="0.01" min="0" max="100" value="0">
            <select name="lines[__IDX__][tax_id]" class="dl-tax"><option value="">No tax</option>@foreach($editorTaxes as $t)<option value="{{ $t->id }}" {{ $t->id == $defaultTaxId ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select>
            <span class="dl-amt num">SAR 0.00</span>
            <button type="button" class="dl-remove" aria-label="Remove line">×</button>
          </div>
        </template>
        <button type="button" class="btn btn-line btn-sm" id="dlAdd">+ Add line</button>
      </div></div>

      <div class="dl-totals">
        <div class="dl-trow"><span>Sub Total</span><b class="num" id="dlSubtotal">SAR 0.00</b></div>
        <div id="dlTaxLines"></div>
        <div class="dl-trow" id="dlDiscountRow" style="display:none"><span id="dlDiscountLabel">Discount</span><b class="num" id="dlDiscount">SAR 0.00</b></div>
        <div class="dl-trow dl-grand"><span>Total (SAR)</span><b class="num" id="dlTotal">SAR 0.00</b></div>
      </div>

<script>
(function () {
  var TAXES = @json($taxData);
  var ITEMS = @json($itemData);
  var rowsBox = document.getElementById('dlRows');
  var nextIdx = rowsBox.querySelectorAll('.dl-row').length;
  function stampIndex(row) { row.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace('__IDX__', nextIdx); }); nextIdx++; }
  function money(n) { return 'SAR ' + n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
  function r2(n) { return Math.round((n + Number.EPSILON) * 100) / 100; }
  function taxMode() { var el = document.querySelector('input[name="tax_mode"]:checked'); return el ? el.value : 'exclusive'; }

  function recalc() {
    var sub = 0, taxTotal = 0, groups = {};
    rowsBox.querySelectorAll('.dl-row').forEach(function (row) {
      var qty = parseFloat(row.querySelector('.dl-qty').value) || 0;
      var rate = parseFloat(row.querySelector('.dl-rate').value) || 0;
      var disc = parseFloat(row.querySelector('.dl-disc').value) || 0;
      var taxId = row.querySelector('.dl-tax').value;
      var tr = taxId && TAXES[taxId] ? TAXES[taxId].rate : 0;
      var base = qty * rate * (1 - disc / 100), net, tax;
      if (taxMode() === 'inclusive' && tr > 0) { net = base / (1 + tr / 100); tax = base - net; }
      else { net = base; tax = base * tr / 100; }
      net = r2(net); tax = r2(tax);
      row.querySelector('.dl-amt').textContent = money(r2(net + tax));
      sub += net; taxTotal += tax;
      var key = String(tr);
      if (!groups[key]) groups[key] = {name: taxId && TAXES[taxId] ? TAXES[taxId].name : 'No tax', rate: tr, taxable: 0, tax: 0};
      groups[key].taxable += net; groups[key].tax += tax;
    });
    sub = r2(sub); taxTotal = r2(taxTotal);
    document.getElementById('dlSubtotal').textContent = money(sub);
    var html = '';
    Object.values(groups).forEach(function (g) {
      if (g.rate > 0) html += '<div class="dl-trow"><span>' + g.name + ' on ' + money(r2(g.taxable)) + '</span><b class="num">' + money(r2(g.tax)) + '</b></div>';
    });
    document.getElementById('dlTaxLines').innerHTML = html;
    var total = r2(sub + taxTotal);
    // Bill transaction level discount (controls only exist on the bill form)
    var lvl = document.getElementById('billDiscLevel'), pctEl = document.getElementById('billDiscPct'), afterEl = document.getElementById('billDiscAfterTax');
    var dRow = document.getElementById('dlDiscountRow');
    if (lvl && pctEl && lvl.value === 'transaction' && parseFloat(pctEl.value) > 0) {
      var pct = parseFloat(pctEl.value), discAmt;
      if (afterEl && afterEl.checked) { discAmt = r2(total * pct / 100); }
      else { discAmt = r2(sub * pct / 100); var newSub = r2(sub - discAmt); var newTax = sub > 0 ? r2(taxTotal * newSub / sub) : 0; document.getElementById('dlSubtotal').textContent = money(newSub); total = r2(newSub + newTax); }
      document.getElementById('dlDiscountLabel').textContent = 'Discount (' + pct + '%)';
      document.getElementById('dlDiscount').textContent = '- ' + money(discAmt);
      dRow.style.display = '';
    } else if (dRow) { dRow.style.display = 'none'; }
    document.getElementById('dlTotal').textContent = money(total);
  }

  function bindRow(row) {
    row.querySelector('.dl-item').addEventListener('change', function () {
      var it = ITEMS[this.value];
      if (it) {
        row.querySelector('.dl-rate').value = it.price;
        var desc = row.querySelector('.dl-desc');
        if (!desc.value) desc.value = it.desc || it.name;
        if (it.tax) {
          var taxSel = row.querySelector('.dl-tax');
          if (taxSel) { taxSel.value = it.tax; taxSel.dispatchEvent(new Event('change', { bubbles: true })); }
        }
      }
      recalc();
    });
    row.querySelector('.dl-remove').addEventListener('click', function () {
      if (rowsBox.querySelectorAll('.dl-row').length > 1) { row.remove(); recalc(); }
    });
    row.querySelectorAll('input, select').forEach(function (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); });
  }

  rowsBox.querySelectorAll('.dl-row').forEach(bindRow);
  if (rowsBox.querySelectorAll('.dl-row').length === 0) {
    var first = document.getElementById('dlTemplate').content.firstElementChild.cloneNode(true);
    stampIndex(first);
    rowsBox.appendChild(first); bindRow(first);
  }
  document.getElementById('dlAdd').addEventListener('click', function () {
    var row = document.getElementById('dlTemplate').content.firstElementChild.cloneNode(true);
    stampIndex(row);
    rowsBox.appendChild(row); bindRow(row); recalc();
  });
  document.querySelectorAll('input[name="tax_mode"]').forEach(function (el) { el.addEventListener('change', recalc); });
  ['billDiscLevel', 'billDiscPct', 'billDiscAfterTax'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) { el.addEventListener('input', recalc); el.addEventListener('change', recalc); }
  });
  recalc();
})();
</script>
