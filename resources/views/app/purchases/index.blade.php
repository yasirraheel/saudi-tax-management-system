@extends('layouts.app')
@section('title', 'Purchases - Mizan')
@section('content')
@php($chip = ['Posted' => 'chip-n', 'Ready to post' => 'chip-n', 'Draft' => 'chip-c', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Purchases</h2><p>Supplier bills. Input VAT is tracked on every bill.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.purchases.create') }}">+ New bill</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Number</th><th>Supplier</th><th>Date</th><th>Net</th><th>VAT</th><th>Total</th><th>Status</th></tr>
        @foreach($bills as $b)
        <tr><td><b>{{ $b['number'] }}</b></td><td>{{ $b['contact'] }}</td><td>{{ $b['date'] }}</td><td class="num">SAR {{ number_format($b['net']) }}</td><td class="num">SAR {{ number_format($b['vat']) }}</td><td class="num"><b>SAR {{ number_format($b['gross']) }}</b></td><td><span class="chip {{ $chip[$b['status']] ?? 'chip-c' }}">{{ $b['status'] }}</span></td></tr>
        @endforeach
      </table></div></div>

@endsection
