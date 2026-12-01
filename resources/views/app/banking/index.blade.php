@extends('layouts.app')
@section('title', 'Banking - Mizan')
@section('content')

      <div class="page-head"><div><h2>Banking</h2><p>{{ $account->bank_name ?? 'Bank' }} · Current account ····{{ $account->account_last4 ?? '' }}</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.banking.index') }}">Import statement</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Bank balance</div><div class="val num">SAR {{ number_format($account->balance ?? 0) }}</div><div class="sub">From the last statement import</div></div>
        <div class="kpi"><div class="lbl">Unreconciled lines</div><div class="val num">{{ $unmatched }}</div><div class="sub">Last import 2 hours ago</div></div>
      </div>
      <div class="card"><h3>Statement lines</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Description</th><th>Amount</th><th>Matched to</th></tr>
        @foreach($lines as $l)
        <tr><td>{{ $l['date'] }}</td><td>{{ $l['description'] }}</td><td class="num"><b>SAR {{ number_format($l['amount']) }}</b></td><td>@if($l['matched'])<span class="chip chip-n">{{ $l['matched'] }}</span>@else<span class="chip chip-o">Unmatched</span>@endif</td></tr>
        @endforeach
      </table></div></div>

@endsection
