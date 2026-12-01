@extends('layouts.app')
@section('title', 'Add tax - Mizan')
@section('content')

      <div class="page-head"><div><h2>Add tax</h2><p>It becomes available in every VAT treatment dropdown right away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.taxes.store') }}">@csrf
        <div class="grid2">
          <div class="field"><label>Tax name</label><input name="name" required placeholder="e.g. VAT 15%"></div>
          <div class="field"><label>Rate %</label><input name="rate" type="number" step="0.01" min="0" max="100" required placeholder="15"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="category"><option value="standard">Standard rated</option><option value="zero">Zero rated</option><option value="exempt">Exempt</option></select></div>
          <div class="field"><label>Status</label><select name="is_active"><option value="1">Active</option><option value="0">Off</option></select></div>
        </div>
        <div class="field"><label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" name="is_default" value="1" style="width:auto"> Make this the default tax on new documents</label></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save tax</button><a class="btn btn-line" href="{{ route('app.taxes.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'taxes'])
@endsection
