@extends('layouts.app')
@section('title', 'Contacts - Mizan')
@section('content')

      <div class="page-head"><div><h2>Contacts</h2><p>Customers and suppliers, with VAT numbers and open balances.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.contacts.create') }}">+ New contact</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Name</th><th>Type</th><th>VAT number</th><th>Email</th><th>Open balance</th><th></th></tr>
        @foreach($contacts as $c)
        <tr><td><b>{{ $c['name'] }}</b></td><td>{{ $c['type'] }}</td><td class="num">{{ $c['vat'] }}</td><td>{{ $c['email'] }}</td><td class="num">SAR {{ number_format($c['balance']) }}</td><td><a href="{{ route('app.contacts.edit', $c['name']) }}">Edit</a></td></tr>
        @endforeach
      </table></div></div>

@endsection
