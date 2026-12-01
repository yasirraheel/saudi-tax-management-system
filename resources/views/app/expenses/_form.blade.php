@php
  $e = $expense ?? null;
  $eLines = $e ? $e->lines : collect();
  $isItemized = $eLines->count() > 0;
  $defaultTaxId = $taxes->firstWhere('is_default', true)?->id ?? $taxes->first()?->id;
@endphp
        <div class="grid3">
          <div class="field"><label>Date *</label><input type="date" name="date" required value="{{ old('date', $e ? $e->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Reference number</label><input type="text" name="reference" value="{{ old('reference', $e->reference ?? '') }}"></div>
          <div class="field"><label>Paid through *</label><select name="bank_account_id"><option value="">Petty Cash</option>@foreach($bankAccounts as $a)<option value="{{ $a->id }}" {{ (string) old('bank_account_id', $e->bank_account_id ?? '') === (string) $a->id ? 'selected' : '' }}>{{ $a->bank_name }}{{ $a->account_last4 ? ' ····' . $a->account_last4 : '' }}</option>@endforeach</select></div>
        </div>

        <div id="singleMode">
          <div class="grid3">
            <div class="field"><label>Expense account *</label><select name="account_id" id="singleAccount"><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ (string) old('account_id', $e->account_id ?? '') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach</select></div>
            <div class="field"><label>Amount *</label><input type="number" step="0.01" min="0" name="amount" id="singleAmount" value="{{ old('amount', $e && !$isItemized ? $e->gross : '') }}"></div>
            <div class="field"><label>Tax</label><select name="tax_id"><option value="">No tax</option>@foreach($taxes as $t)<option value="{{ $t->id }}" {{ (string) old('tax_id', $e->tax_id ?? $defaultTaxId) === (string) $t->id ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
          </div>
          <div class="field"><label>Amount is</label>
            <div style="display:flex;gap:18px;align-items:center;min-height:50px">
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="amount_is" value="exclusive" {{ old('amount_is', 'exclusive') !== 'inclusive' ? 'checked' : '' }}> Tax Exclusive</label>
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="amount_is" value="inclusive" {{ old('amount_is') === 'inclusive' ? 'checked' : '' }}> Tax Inclusive</label>
              <span style="flex:1"></span>
              <a href="#" id="toItemize" style="font-weight:600">Itemize</a>
            </div>
          </div>
        </div>

        <div id="itemizeMode" style="display:none">
          <input type="hidden" name="itemize" id="itemizeFlag" value="0">
          <div class="tbl-wrap"><table class="data" id="expLines">
            <tr><th>Expense account</th><th>Notes</th><th>Tax</th><th style="text-align:right">Amount</th><th></th></tr>
            @foreach($eLines as $l)
            <tr>
              <td><select name="lines[{{ $loop->index }}][account_id]"><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ $l->account_id === $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach</select></td>
              <td><input type="text" name="lines[{{ $loop->index }}][notes]" value="{{ $l->notes }}"></td>
              <td><select name="lines[{{ $loop->index }}][tax_id]"><option value="">No tax</option>@foreach($taxes as $t)<option value="{{ $t->id }}" {{ $l->tax_id === $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></td>
              <td><input type="number" step="0.01" min="0" name="lines[{{ $loop->index }}][amount]" class="exp-line-amount" value="{{ $l->total_amount }}" style="text-align:right"></td>
              <td><button type="button" class="act-btn danger exp-line-del">Delete</button></td>
            </tr>
            @endforeach
            <tr class="exp-line-row">
              <td><select name="lines[{{ $eLines->count() }}][account_id]"><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></td>
              <td><input type="text" name="lines[{{ $eLines->count() }}][notes]"></td>
              <td><select name="lines[{{ $eLines->count() }}][tax_id]"><option value="">No tax</option>@foreach($taxes as $t)<option value="{{ $t->id }}" {{ $t->id === $defaultTaxId ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select></td>
              <td><input type="number" step="0.01" min="0" name="lines[{{ $eLines->count() }}][amount]" class="exp-line-amount" style="text-align:right"></td>
              <td><button type="button" class="act-btn danger exp-line-del">Delete</button></td>
            </tr>
          </table></div>
          <div style="display:flex;gap:12px;align-items:center;margin-top:12px;flex-wrap:wrap">
            <button type="button" class="btn btn-line btn-sm" id="addExpLine">+ Add new row</button>
            <span style="color:var(--muted)">Expense total: <b id="expTotal">0.00</b></span>
            <span style="flex:1"></span>
            <a href="#" id="toSingle" style="font-weight:600">Back to single expense view</a>
          </div>
          <div class="field" style="margin-top:12px"><label>Amounts above are</label>
            <div style="display:flex;gap:18px;align-items:center">
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="amount_is" value="exclusive" class="itemize-mode-radio" checked> Tax Exclusive</label>
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="amount_is" value="inclusive" class="itemize-mode-radio"> Tax Inclusive</label>
            </div>
          </div>
        </div>

        <div class="grid4" style="margin-top:6px">
          <div class="field"><label>Vendor</label><select name="vendor_id"><option value="">Select vendor</option>@foreach($vendors as $vd)<option value="{{ $vd->id }}" {{ (string) old('vendor_id', $e->vendor_id ?? '') === (string) $vd->id ? 'selected' : '' }}>{{ $vd->display_name ?: $vd->name }}</option>@endforeach</select></div>
          <div class="field"><label>Paid to (if no vendor)</label><input type="text" name="paid_to" value="{{ old('paid_to', $e->paid_to ?? '') }}" placeholder="Supplier or shop name"></div>
          <div class="field"><label>Customer name (billable)</label><select name="customer_id"><option value="">Not billable</option>@foreach($customers as $cu)<option value="{{ $cu->id }}" {{ (string) old('customer_id', $e->customer_id ?? '') === (string) $cu->id ? 'selected' : '' }}>{{ $cu->display_name ?: $cu->name }}</option>@endforeach</select></div>
          <div class="field"><label>Project</label><select name="project_id"><option value="">No project</option>@foreach($projects ?? [] as $pj)<option value="{{ $pj->id }}" {{ (string) old('project_id', $e->project_id ?? '') === (string) $pj->id ? 'selected' : '' }}>{{ $pj->name }}</option>@endforeach</select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Tax treatment</label><select name="tax_treatment"><option value="">Select</option>@foreach($taxTreatments as $t)<option {{ old('tax_treatment', $e->tax_treatment ?? '') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div>
          <div class="field"><label>Place of supply</label><select name="place_of_supply"><option value="">Select</option>@foreach($gcc as $g)<option {{ old('place_of_supply', $e->place_of_supply ?? 'Saudi Arabia') === $g ? 'selected' : '' }}>{{ $g }}</option>@endforeach</select></div>
        </div>
        <div class="field"><label>Receipt</label><input type="file" name="receipt">@if($e && $e->receipt_path)<p style="color:var(--muted);font-size:12.5px;margin:6px 0 0">A receipt is already attached. Uploading a new one replaces it.</p>@endif</div>
        <script>
        (function(){
          var single = document.getElementById('singleMode');
          var item = document.getElementById('itemizeMode');
          var flag = document.getElementById('itemizeFlag');
          function setMode(itemized){
            single.style.display = itemized ? 'none' : '';
            item.style.display = itemized ? '' : 'none';
            flag.value = itemized ? '1' : '0';
            // Disabled fields are not submitted: keep the inactive mode out of the payload.
            single.querySelectorAll('input, select').forEach(function(el){ el.disabled = itemized; });
            item.querySelectorAll('input, select').forEach(function(el){ if (!el.classList.contains('itemize-mode-radio')) el.disabled = !itemized; });
            recalc();
          }
          function recalc(){
            var t = 0;
            document.querySelectorAll('.exp-line-amount').forEach(function(i){ t += parseFloat(i.value || '0') || 0; });
            var el = document.getElementById('expTotal');
            if (el) el.textContent = t.toFixed(2);
          }
          document.querySelectorAll('.exp-line-amount').forEach(function(i){ i.addEventListener('input', recalc); });
          var toI = document.getElementById('toItemize');
          var toS = document.getElementById('toSingle');
          if (toI) toI.addEventListener('click', function(ev){ ev.preventDefault(); setMode(true); });
          if (toS) toS.addEventListener('click', function(ev){ ev.preventDefault(); setMode(false); });
          var add = document.getElementById('addExpLine');
          if (add) add.addEventListener('click', function(){
            var t = document.getElementById('expLines');
            var rows = t.querySelectorAll('tr.exp-line-row, tr');
            var last = t.rows[t.rows.length - 1];
            var clone = last.cloneNode(true);
            var idx = t.rows.length;
            clone.querySelectorAll('input').forEach(function(i){ i.value = ''; });
            clone.querySelectorAll('[name]').forEach(function(el){
              el.name = el.name.replace(/lines\[\d+\]/, 'lines[' + idx + ']');
              if (el.classList.contains('exp-line-amount')) el.addEventListener('input', recalc);
            });
            t.appendChild(clone);
          });
          document.addEventListener('click', function(ev){
            if (ev.target.classList && ev.target.classList.contains('exp-line-del')) {
              var tr = ev.target.closest('tr');
              var t = document.getElementById('expLines');
              if (tr && t && t.rows.length > 2) { tr.remove(); recalc(); }
            }
          });
          // Keep the two amount_is radio groups in sync.
          document.querySelectorAll('.itemize-mode-radio').forEach(function(r){
            r.addEventListener('change', function(){
              document.querySelectorAll('input[name="amount_is"]').forEach(function(x){ if (x.value === r.value) x.checked = true; });
            });
          });
          setMode({{ $isItemized ? 'true' : 'false' }});
        })();
        </script>
