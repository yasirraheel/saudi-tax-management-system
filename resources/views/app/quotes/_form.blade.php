        <div class="grid2">
          <div class="field"><label>Customer</label><select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}" {{ ($quote->contact_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
          <div class="field"><label>Quote number</label><input value="{{ $quote->number ?? 'Auto, next in sequence' }}" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Quote date</label><input type="date" name="date" required value="{{ old('date', isset($quote) ? $quote->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Expiry date</label><input type="date" name="expiry_date" value="{{ old('expiry_date', isset($quote) && $quote->expiry_date ? $quote->expiry_date->toDateString() : now()->addDays(30)->toDateString()) }}"></div>
        </div>
        <div class="field"><label>Reference</label><input name="reference" value="{{ old('reference', $quote->reference ?? '') }}" placeholder="Optional, for example the customer PO or enquiry number"></div>
        <div class="grid2">
          <div class="field"><label>Salesperson</label><input name="salesperson" value="{{ old('salesperson', $quote->salesperson ?? '') }}"></div>
          <div class="field"><label>Subject</label><input name="subject" value="{{ old('subject', $quote->subject ?? '') }}" placeholder="A line about this quote, shown on the document"></div>
        </div>
@include('app.partials.lines-editor', ['editorLines' => isset($quote) ? $quote->lines->map(fn ($l) => ['item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity, 'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id])->all() : [], 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $quote->tax_mode ?? 'exclusive', 'editorPriceField' => 'selling_price'])
        <div class="field"><label>Customer notes</label><textarea name="notes" rows="2" placeholder="Shown on the quote, optional">{{ old('notes', $quote->notes ?? '') }}</textarea></div>
        <div class="field"><label>Terms and conditions</label><textarea name="terms_conditions" rows="2" placeholder="Optional, printed on the quote">{{ old('terms_conditions', $quote->terms_conditions ?? '') }}</textarea></div>
