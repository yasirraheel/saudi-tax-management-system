        <div class="grid2">
          <div class="field"><label>Customer</label><select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}" {{ ($invoice->contact_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
          <div class="field"><label>Invoice number</label><input value="{{ $invoice->number ?? 'Auto, next in sequence' }}" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Invoice date</label><input type="date" name="date" required value="{{ old('date', isset($invoice) ? $invoice->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Due date</label><input type="date" name="due_date" value="{{ old('due_date', isset($invoice) && $invoice->due_date ? $invoice->due_date->toDateString() : now()->toDateString()) }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Invoice kind (ZATCA)</label><select name="invoice_kind"><option value="auto" {{ ($invoice->invoice_kind ?? 'auto') === 'auto' ? 'selected' : '' }}>Auto: standard if the customer has a VAT number, else simplified</option><option value="standard" {{ ($invoice->invoice_kind ?? '') === 'standard' ? 'selected' : '' }}>Standard tax invoice (B2B)</option><option value="simplified" {{ ($invoice->invoice_kind ?? '') === 'simplified' ? 'selected' : '' }}>Simplified tax invoice (B2C)</option></select></div>
          <div class="field"><label>Transaction type (ZATCA)</label><select name="transaction_type"><option value="standard" {{ ($invoice->transaction_type ?? 'standard') === 'standard' ? 'selected' : '' }}>Standard supply</option><option value="nominal" {{ ($invoice->transaction_type ?? '') === 'nominal' ? 'selected' : '' }}>Nominal supply</option><option value="export" {{ ($invoice->transaction_type ?? '') === 'export' ? 'selected' : '' }}>Export</option><option value="summary" {{ ($invoice->transaction_type ?? '') === 'summary' ? 'selected' : '' }}>Summary invoice</option></select></div>
        </div>
@include('app.partials.lines-editor', ['editorLines' => isset($invoice) ? $invoice->lines->map(fn ($l) => ['item_id' => $l->item_id, 'description' => $l->description, 'quantity' => (float) $l->quantity, 'rate' => (float) $l->rate, 'discount_pct' => (float) $l->discount_pct, 'tax_id' => $l->tax_id])->all() : [], 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $invoice->tax_mode ?? 'exclusive', 'editorPriceField' => 'selling_price'])
        <div class="field"><label>Notes</label><textarea name="notes" rows="2" placeholder="Shown on the invoice, optional">{{ old('notes', $invoice->notes ?? '') }}</textarea></div>
