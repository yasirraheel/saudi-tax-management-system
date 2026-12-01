@extends('layouts.app')
@section('title', 'Accounting - Mizan')
@section('content')

      <div class="page-head"><div><h2>Accounting</h2><p>The double entry journal behind every screen. Debits always equal credits.</p></div></div>
      <div class="card"><h3>Journal · September 2026</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Reference</th><th>Account</th><th>Debit</th><th>Credit</th></tr>
        @foreach($journal as $j)
        <tr><td>{{ $j['date'] }}</td><td><b>{{ $j['ref'] }}</b></td><td>{{ $j['account'] }}</td><td class="num">{{ $j['debit'] ? 'SAR '.number_format($j['debit']) : '' }}</td><td class="num">{{ $j['credit'] ? 'SAR '.number_format($j['credit']) : '' }}</td></tr>
        @endforeach
        <tr><td colspan="3"><b>Total</b></td><td class="num"><b>SAR {{ number_format($totalDebit) }}</b></td><td class="num"><b>SAR {{ number_format($totalCredit) }}</b></td></tr>
      </table></div></div>

@endsection
