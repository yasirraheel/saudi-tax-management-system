@extends('layouts.app')
@section('title', 'Settings - Mizan')
@section('content')

      <div class="page-head"><div><h2>Settings</h2><p>Company profile, tax details and app preferences.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Company name</label><input class="input" type="text" name="company" value="{{ $company->name }}"></div>
        <div class="grid2">
          <div class="field"><label>VAT number</label><input class="input" type="text" name="vat" value="{{ $company->vat_number }}" maxlength="15"></div>
          <div class="field"><label>City</label><input class="input" type="text" name="city" value="{{ $company->city }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Default language</label><select name="language"><option>English</option><option>Arabic</option></select></div>
          <div class="field"><label>Currency</label><select name="currency"><option>Saudi Riyal (SAR)</option></select></div>
        </div>
        <div class="field"><label>Financial year starts</label><select name="fy"><option>1 January</option><option>1 April</option><option>1 July</option></select></div>
        <button class="btn btn-o" type="submit">Save settings</button>
      </form>
      </div>

@endsection
