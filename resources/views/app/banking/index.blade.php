@extends('layouts.app')
@section('title', 'Banking - Mizan')
@section('content')

      <div class="page-head"><div><h2>Banking</h2><p>Your bank, card and cash accounts. Import a statement, then categorize or match each line and the books stay honest.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.banking.create') }}">+ Add account</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total balance in books</div><div class="val num">SAR {{ number_format($totalBalance, 2) }}</div><div class="sub">Across {{ $accounts->count() }} account(s)</div></div>
        <div class="kpi"><div class="lbl">Lines waiting</div><div class="val num">{{ $totalPending }}</div><div class="sub">Uncategorized and unmatched</div></div>
        <div class="kpi"><div class="lbl">This month</div><div class="val num">SAR {{ number_format($accounts->sum('monthIn') - $accounts->sum('monthOut'), 2) }}</div><div class="sub">Net counted movement</div></div>
      </div>

      @if($accounts->isEmpty())
      <div class="card" style="text-align:center;padding:38px 20px"><h3 style="margin-top:0">No bank accounts yet</h3><p style="color:var(--muted)">Add your first bank, card or cash account and start importing statements.</p><a class="btn btn-o" href="{{ route('app.banking.create') }}">+ Add account</a></div>
      @else
      <div class="bank-grid">
        @foreach($accounts as $a)
        <div class="bank-card">
          <div class="bank-card-top">
            <div class="bank-ico">{{ strtoupper(substr($a->bank_name, 0, 1)) }}</div>
            <div style="min-width:0">
              <div style="font-weight:800;font-size:16.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $a->bank_name }}</div>
              <div class="bank-meta">{{ $a->type }}@if($a->account_last4) ····{{ $a->account_last4 }}@endif</div>
            </div>
            <div class="sp" style="flex:1"></div>
            @if($a->pending > 0)<span class="chip chip-o">{{ $a->pending }} waiting</span>@else<span class="chip cg">All clear</span>@endif
          </div>
          <div class="bal num">SAR {{ number_format($a->balance, 2) }}</div>
          <div class="bank-meta">Balance in books · Last reconciled: {{ $a->lastReconciled ? \Illuminate\Support\Carbon::parse($a->lastReconciled)->format('d M Y') : 'never' }} · {{ $a->linesCount }} statement line(s)</div>
          <div class="bank-io">
            <span>In this month<b class="num" style="color:var(--cyan-d)">SAR {{ number_format($a->monthIn, 2) }}</b></span>
            <span>Out this month<b class="num">SAR {{ number_format($a->monthOut, 2) }}</b></span>
          </div>
          <div class="row-actions">
            <a class="btn btn-green btn-sm" href="{{ route('app.banking.show', $a->id) }}">Open account</a>
            <a class="btn btn-line btn-sm" href="{{ route('app.banking.import', $a->id) }}">Import statement</a>
            <a class="btn btn-line btn-sm" href="{{ route('app.banking.reconcile', $a->id) }}">Reconcile</a>
          </div>
        </div>
        @endforeach
      </div>
      @endif

@endsection
