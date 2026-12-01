@extends('layouts.admin')
@section('title', 'Plans - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Plans</h2><p>Prices and limits shown on the public pricing page.</p></div></div>
      <div style="margin-bottom:14px"><a class="btn btn-green" href="{{ route('admin.plans.create') }}">+ New plan</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Plan</th><th>Price / month</th><th>Limits</th><th style="text-align:right">Actions</th></tr>
        @foreach($plans as $p)
        <tr><td><b>{{ $p['name'] }}</b></td><td class="num">SAR {{ $p['price'] }}</td><td>{{ $p['companies'] }}</td><td><a class="act-btn" href="{{ route('admin.plans.edit', $p['name']) }}">Edit</a></td></tr>
        @endforeach
      </table></div></div>

@endsection
