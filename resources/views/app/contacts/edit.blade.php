@extends('layouts.app')
@section('title', 'Edit contact - Mizan')
@section('content')
      <div class="page-head"><div><h2>Edit contact</h2><p>The VAT number must be the 15 digit number from the tax certificate.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.contacts.update', $contact->name) }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Company or person name</label><input class="input" type="text" name="name" value="{{ $contact->name }}"></div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="type"><option {{ $contact->type === 'Customer' ? 'selected' : '' }}>Customer</option><option {{ $contact->type === 'Supplier' ? 'selected' : '' }}>Supplier</option><option {{ $contact->type === 'Both' ? 'selected' : '' }}>Both</option></select></div>
          <div class="field"><label>VAT number</label><input class="input" type="text" name="vat" value="{{ $contact->vat_number }}" maxlength="15"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Email</label><input class="input" type="email" name="email" value="{{ $contact->email }}"></div>
          <div class="field"><label>Phone</label><input class="input" type="text" name="phone" value="{{ $contact->phone }}"></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save contact</button><a class="btn btn-line" href="{{ route('app.contacts.index') }}">Cancel</a></div>
      </form>
      </div>
@endsection
