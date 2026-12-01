@extends('layouts.app')
@section('title', 'Edit tax - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit tax</h2><p>Changes apply to new documents. Documents already saved keep the rate they were saved with.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.taxes.update', $tax->id) }}">@csrf @method('PUT')
        <div class="grid2">
          <div class="field"><label>Tax name</label><input name="name" required value="{{ $tax->name }}"></div>
          <div class="field"><label>Rate %</label><input name="rate" type="number" step="0.01" min="0" max="100" required value="{{ $tax->rate }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="category"><option value="standard" {{ $tax->category === 'standard' ? 'selected' : '' }}>Standard rated</option><option value="zero" {{ $tax->category === 'zero' ? 'selected' : '' }}>Zero rated</option><option value="exempt" {{ $tax->category === 'exempt' ? 'selected' : '' }}>Exempt</option></select></div>
          <div class="field"><label>Status</label><select name="is_active"><option value="1" {{ $tax->is_active ? 'selected' : '' }}>Active</option><option value="0" {{ $tax->is_active ? '' : 'selected' }}>Off</option></select></div>
        </div>
        <div class="field"><label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" name="is_default" value="1" style="width:auto" {{ $tax->is_default ? 'checked' : '' }}> Make this the default tax on new documents</label></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.taxes.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'taxes'])
@endsection
