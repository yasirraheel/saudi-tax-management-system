        <div class="grid2">
          <div class="field"><label>Vendor</label><select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}" {{ ($bill->contact_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
          <div class="field"><label>Bill number</label><input value="{{ $bill->number ?? 'Auto, next in sequence' }}" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Bill date</label><input type="date" name="date" required value="{{ old('date', isset($bill) ? $bill->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Due date</label><input type="date" name="due_date" value="{{ old('due_date', isset($bill) && $bill->due_date ? $bill->due_date->toDateString() : now()->toDateString()) }}"></div>
        </div>
        <div class="grid3">
          <div class="field"><label>Order number</label><input name="order_number" value="{{ old('order_number', $bill->order_number ?? '') }}"></div>
          <div class="field"><label>Permit number</label><input name="permit_number" value="{{ old('permit_number', $bill->permit_number ?? '') }}"></div>
          <div class="field"><label>Subject</label><input name="subject" value="{{ old('subject', $bill->subject ?? '') }}"></div>
        </div>
@include('app.partials.lines-editor', ['editorLines' => isset($bill) ? $bill->lines->map(fn ($l) => ['item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity, 'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id])->all() : [], 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $bill->tax_mode ?? 'exclusive', 'editorPriceField' => 'cost_price'])
        <div class="grid2">
          <div class="field"><label>Discount level</label><select name="discount_level" id="billDiscLevel"><option value="line" {{ ($bill->discount_level ?? 'line') === 'line' ? 'selected' : '' }}>At line item level</option><option value="transaction" {{ ($bill->discount_level ?? '') === 'transaction' ? 'selected' : '' }}>At transaction level</option></select></div>
          <div class="field"><label>Transaction discount %</label><input type="number" step="0.01" min="0" max="100" name="discount_pct" id="billDiscPct" value="{{ old('discount_pct', $bill->discount_pct ?? 0) }}"></div>
        </div>
        <div class="field"><label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" name="discount_after_tax" id="billDiscAfterTax" value="1" style="width:auto" {{ ($bill->discount_after_tax ?? false) ? 'checked' : '' }}> Apply transaction discount after tax</label></div>
        <div class="field"><label>Notes</label><textarea name="notes" rows="2" placeholder="Internal notes, not shown on the PDF">{{ old('notes', $bill->notes ?? '') }}</textarea></div>
        <div class="field"><label>Terms and conditions</label><textarea name="terms_conditions" rows="2" placeholder="Optional">{{ old('terms_conditions', $bill->terms_conditions ?? '') }}</textarea></div>
