@extends('layouts.app')
@section('title', 'New contact - Mizan')
@section('content')

      <div class="page-head"><div><h2>New contact</h2><p>The VAT number must be the 15 digit number from the tax certificate.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.contacts.store') }}">
        @csrf
        <div class="field"><label>Company or person name</label><input class="input" type="text" name="name" value=""></div>
        <div class="grid2">
          <div class="field"><label>Type</label><select name="type"><option>Customer</option><option>Supplier</option><option>Both</option></select></div>
          <div class="field"><label>VAT number</label><input class="input" type="text" name="vat" value="" maxlength="15"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Email</label><input class="input" type="email" name="email" value=""></div>
          <div class="field"><label>Phone</label><input class="input" type="text" name="phone"></div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save contact</button><a class="btn btn-line" href="{{ route('app.contacts.index') }}">Cancel</a></div>
      </form>
      </div>

@endsection
