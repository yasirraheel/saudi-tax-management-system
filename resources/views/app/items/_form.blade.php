        <div class="grid2">
          <div class="field"><label>Item name</label><input name="name" required value="{{ old('name', $item->name ?? '') }}" placeholder="e.g. Network installation"></div>
          <div class="field"><label>Name in Arabic (optional)</label><input name="name_ar" value="{{ old('name_ar', $item->name_ar ?? '') }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="type"><option value="Service" {{ ($item->type ?? 'Service') === 'Service' ? 'selected' : '' }}>Service</option><option value="Goods" {{ ($item->type ?? '') === 'Goods' ? 'selected' : '' }}>Goods</option></select></div>
          <div class="field"><label>Unit (optional)</label><input name="unit" value="{{ old('unit', $item->unit ?? '') }}" placeholder="e.g. hour, piece, roll"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Selling price (SAR)</label><input name="selling_price" type="number" step="0.01" min="0" required value="{{ old('selling_price', $item->selling_price ?? '') }}"></div>
          <div class="field"><label>Cost price (SAR)</label><input name="cost_price" type="number" step="0.01" min="0" value="{{ old('cost_price', $item->cost_price ?? '') }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Sales description</label><textarea name="description" rows="2">{{ old('description', $item->description ?? '') }}</textarea></div>
          <div class="field"><label>Purchase description</label><textarea name="purchase_description" rows="2">{{ old('purchase_description', $item->purchase_description ?? '') }}</textarea></div>
        </div>
        <div class="field"><label>Status</label><select name="is_active"><option value="1" {{ ($item->is_active ?? true) ? 'selected' : '' }}>Active</option><option value="0" {{ isset($item) && ! $item->is_active ? 'selected' : '' }}>Off</option></select></div>
