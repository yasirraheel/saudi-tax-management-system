@php
  $it = $item ?? null;
  $salesOn = old('sales_info', $it->sales_info ?? true);
  $purchaseOn = old('purchase_info', $it->purchase_info ?? true);
@endphp
        <div class="grid2">
          <div class="field"><label>Item name *</label><input name="name" required value="{{ old('name', $it->name ?? '') }}" placeholder="In primary language"></div>
          <div class="field"><label>Name in Arabic (secondary language)</label><input name="name_ar" value="{{ old('name_ar', $it->name_ar ?? '') }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Type</label>
            <div style="display:flex;gap:18px;align-items:center;min-height:50px">
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="type" value="Goods" id="typeGoods" {{ old('type', $it->type ?? 'Goods') === 'Goods' ? 'checked' : '' }}> Goods</label>
              <label style="display:flex;gap:7px;align-items:center;font-weight:600;margin:0"><input type="radio" name="type" value="Service" id="typeService" {{ old('type', $it->type ?? '') === 'Service' ? 'checked' : '' }}> Service</label>
            </div>
          </div>
          <div class="field"><label>Unit</label><select name="unit"><option value="">Select or leave blank</option>@foreach($units as $u)<option {{ old('unit', $it->unit ?? '') === $u ? 'selected' : '' }}>{{ $u }}</option>@endforeach</select></div>
        </div>
        <div class="field" id="digitalWrap" style="display:none"><label class="switch-row"><input type="checkbox" name="is_digital_service" value="1" {{ old('is_digital_service', $it->is_digital_service ?? false) ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span>It is a digital service</span></label></div>

        <div style="border-top:1px solid var(--line);margin-top:8px;padding-top:16px">
          <label class="switch-row" style="margin-bottom:14px"><input type="checkbox" name="sales_info" value="1" id="salesToggle" {{ $salesOn ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span><b>Sales Information</b></span></label>
          <div id="salesSection">
            <div class="grid3">
              <div class="field"><label>Selling price (SAR) *</label><input name="selling_price" type="number" step="0.01" min="0" value="{{ old('selling_price', $it->selling_price ?? '') }}"></div>
              <div class="field"><label>Account *</label><select name="sales_account_id"><option value="">Sales (default)</option>@foreach($incomeAccounts as $a)<option value="{{ $a->id }}" {{ (string) old('sales_account_id', $it->sales_account_id ?? '') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach</select></div>
              <div class="field"><label>Tax</label><select name="tax_id"><option value="">No default tax</option>@foreach($taxes as $t)<option value="{{ $t->id }}" {{ (string) old('tax_id', $it->tax_id ?? '') === (string) $t->id ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
            </div>
            <div class="field"><label>Sales description</label><textarea name="description" rows="2">{{ old('description', $it->description ?? '') }}</textarea></div>
          </div>
        </div>

        <div style="border-top:1px solid var(--line);margin-top:8px;padding-top:16px">
          <label class="switch-row" style="margin-bottom:14px"><input type="checkbox" name="purchase_info" value="1" id="purchaseToggle" {{ $purchaseOn ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span><b>Purchase Information</b></span></label>
          <div id="purchaseSection">
            <div class="grid3">
              <div class="field"><label>Cost price (SAR) *</label><input name="cost_price" type="number" step="0.01" min="0" value="{{ old('cost_price', $it->cost_price ?? '') }}"></div>
              <div class="field"><label>Account *</label><select name="purchase_account_id"><option value="">Cost of Goods Sold (default)</option>@foreach($expenseAccounts as $a)<option value="{{ $a->id }}" {{ (string) old('purchase_account_id', $it->purchase_account_id ?? '') === (string) $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach</select></div>
              <div class="field"><label>Preferred vendor</label><select name="preferred_vendor_id"><option value="">None</option>@foreach($vendors as $vd)<option value="{{ $vd->id }}" {{ (string) old('preferred_vendor_id', $it->preferred_vendor_id ?? '') === (string) $vd->id ? 'selected' : '' }}>{{ $vd->display_name ?: $vd->name }}</option>@endforeach</select></div>
            </div>
            <div class="field"><label>Purchase description</label><textarea name="purchase_description" rows="2">{{ old('purchase_description', $it->purchase_description ?? '') }}</textarea></div>
          </div>
        </div>

        <div class="field" style="margin-top:14px;max-width:340px"><label>Status</label><select name="is_active"><option value="1" {{ ($it->is_active ?? true) ? 'selected' : '' }}>Active</option><option value="0" {{ isset($it) && ! $it->is_active ? 'selected' : '' }}>Inactive</option></select></div>
        <script>
        (function(){
          function syncType(){
            var svc = document.getElementById('typeService');
            var w = document.getElementById('digitalWrap');
            if (w) w.style.display = svc && svc.checked ? '' : 'none';
          }
          ['typeGoods','typeService'].forEach(function(id){
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', syncType);
          });
          syncType();
          function bindToggle(id, section){
            var t = document.getElementById(id);
            var s = document.getElementById(section);
            if (!t || !s) return;
            function apply(){ s.style.display = t.checked ? '' : 'none'; }
            t.addEventListener('change', apply); apply();
          }
          bindToggle('salesToggle', 'salesSection');
          bindToggle('purchaseToggle', 'purchaseSection');
        })();
        </script>
