@extends('layouts.app')
@section('title', 'Contacts - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $type === 'Customer' ? 'Customers' : ($type === 'Supplier' ? 'Vendors' : 'Contacts') }}</h2><p>{{ $type === 'Customer' ? 'Everyone you sell to, with VAT numbers and open receivables.' : ($type === 'Supplier' ? 'Everyone you buy from, with VAT numbers and open payables.' : 'Customers and suppliers, with VAT numbers and open balances.') }}</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.contacts.create', $type ? ['type' => $type] : []) }}">+ New {{ $type === 'Customer' ? 'customer' : ($type === 'Supplier' ? 'vendor' : 'contact') }}</a></div>
      <div style="display:flex;gap:8px;margin-bottom:14px">
        <a class="btn btn-sm {{ !$type ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index') }}">All contacts</a>
        <a class="btn btn-sm {{ $type === 'Customer' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', ['type' => 'Customer']) }}">Customers</a>
        <a class="btn btn-sm {{ $type === 'Supplier' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', ['type' => 'Supplier']) }}">Vendors</a>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Name</th><th>Type</th><th>VAT number</th><th>Email</th><th>Open balance</th><th style="text-align:right">Actions</th></tr>
        @foreach($contacts as $c)
        <tr><td><b>{{ $c['name'] }}</b></td><td>{{ $c['type'] }}</td><td class="num">{{ $c['vat'] }}</td><td>{{ $c['email'] }}</td><td class="num">SAR {{ number_format($c['balance']) }}</td><td style="white-space:nowrap"><a class="act-btn" href="{{ route('app.contacts.edit', $c['name']) }}">Edit</a> <form method="POST" action="{{ route('app.contacts.destroy', $c['name']) }}" style="display:inline" data-confirm="Delete this contact? Documents already issued keep their saved copy of the name where the database allows it.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @endforeach
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
