        <div class="grid2">
          <div class="field"><label>Customer</label><select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}" {{ ($challan->contact_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
          <div class="field"><label>Challan number</label><input value="{{ $challan->number ?? 'Auto, next in sequence' }}" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Challan date</label><input type="date" name="date" required value="{{ old('date', isset($challan) ? $challan->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Reference</label><input name="reference" value="{{ old('reference', $challan->reference ?? '') }}" placeholder="Optional, for example the order or trip number"></div>
        </div>
@include('app.partials.lines-editor', ['editorLines' => isset($challan) ? $challan->lines->map(fn ($l) => ['item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity, 'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id])->all() : [], 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $challan->tax_mode ?? 'exclusive', 'editorPriceField' => 'selling_price'])
        <div class="field"><label>Notes</label><textarea name="notes" rows="2" placeholder="Shown on the challan, optional">{{ old('notes', $challan->notes ?? '') }}</textarea></div>
