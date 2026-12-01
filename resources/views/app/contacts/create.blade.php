@extends('layouts.app')
@section('title', 'New contact - Mizan')
@section('content')

      <div class="page-head"><div><h2>New {{ ($presetType ?? 'Customer') === 'Supplier' ? 'vendor' : 'customer' }}</h2><p>The VAT number must be the 15 digit number from the tax certificate. Tax treatment and a full billing address are required before this contact can be used on a Fatoora invoice.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.contacts.store') }}">
        @csrf
        @include('app.contacts._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"><button class="btn btn-o" type="submit">Save contact</button><a class="btn btn-line" href="{{ route('app.contacts.index') }}">Cancel</a></div>
      </form>
      </div>

      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
