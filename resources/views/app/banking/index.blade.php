@extends('layouts.app')
@section('title', 'Banking - Mizan')
@section('content')

      <div class="page-head"><div><h2>Banking</h2><p>Al Rajhi Bank · Current account ····4417</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.banking.index') }}">Import statement</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Bank balance</div><div class="val num">SAR 184,250</div><div class="sub">Ledger balance SAR 181,900</div></div>
        <div class="kpi"><div class="lbl">Unreconciled lines</div><div class="val num">7</div><div class="sub">Last import 2 hours ago</div></div>
      </div>
      <div class="card"><h3>Statement lines</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Description</th><th>Amount</th><th>Matched to</th></tr>
        @foreach($lines as $l)
        <tr><td>{{ $l['date'] }}</td><td>{{ $l['description'] }}</td><td class="num"><b>SAR {{ number_format($l['amount']) }}</b></td><td>@if($l['matched'])<span class="chip chip-n">{{ $l['matched'] }}</span>@else<span class="chip chip-o">Unmatched</span>@endif</td></tr>
        @endforeach
      </table></div></div>

@endsection
