@extends('layouts.app')
@section('title', 'Trial Balance - Mizan')
@section('content')

      <div class="page-head"><div><h2>Trial balance</h2><p>Every account with journal activity, straight from the ledger. When both sides agree, the books are in balance.</p></div></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Account</th><th>Type</th><th>Debit</th><th>Credit</th></tr>
        @forelse($rows as $r)
        <tr><td><a href="{{ route('app.accounting.accounts.ledger', $r['account']->id) }}"><b>{{ $r['account']->name }}</b></a></td><td>{{ $r['account']->type }}</td><td class="num">{{ $r['debitSide'] > 0 ? 'SAR '.number_format($r['debitSide'], 2) : '' }}</td><td class="num">{{ $r['creditSide'] > 0 ? 'SAR '.number_format($r['creditSide'], 2) : '' }}</td></tr>
        @empty
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No journal activity yet.</td></tr>
        @endforelse
        <tr><td colspan="2"><b>Total</b></td><td class="num"><b>SAR {{ number_format($totalDebit, 2) }}</b></td><td class="num"><b>SAR {{ number_format($totalCredit, 2) }}</b></td></tr>
      </table></div>
      @if(round($totalDebit, 2) === round($totalCredit, 2))<p style="margin:14px 0 0"><span class="chip chip-c">In balance</span></p>@endif
      </div>


      @include('app.partials.module-guide', ['guide' => 'trial-balance'])
@endsection
