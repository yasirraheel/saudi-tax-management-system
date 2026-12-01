@extends('layouts.app')
@section('title', 'Banking - Mizan')
@section('content')

      <div class="page-head"><div><h2>Banking</h2><p>Your bank, card and cash accounts. Import a statement, then categorize or match each line and the books stay honest.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.banking.create') }}">+ Add account</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total balance in books</div><div class="val num">SAR {{ number_format($totalBalance, 2) }}</div><div class="sub">Across {{ $accounts->count() }} account(s)</div></div>
        <div class="kpi"><div class="lbl">Lines waiting</div><div class="val num">{{ $totalPending }}</div><div class="sub">Uncategorized and unmatched</div></div>
      </div>
      <div class="grid2">
        @forelse($accounts as $a)
        <div class="card">
          <div style="display:flex;gap:10px;align-items:flex-start"><div><h3 style="margin:0">{{ $a->bank_name }}</h3><p style="color:var(--muted);margin:4px 0 0">{{ $a->type }}{{ $a->account_last4 ? ' ····'.$a->account_last4 : '' }}</p></div><div class="sp" style="flex:1"></div>@if($a->pending > 0)<span class="chip chip-o">{{ $a->pending }} waiting</span>@else<span class="chip chip-c">All clear</span>@endif</div>
          <div class="val num" style="font-size:26px;margin:12px 0 2px">SAR {{ number_format($a->balance, 2) }}</div>
          <p style="color:var(--muted);margin:0 0 12px">Balance in books · Last reconciled: {{ $a->lastReconciled ? \Illuminate\Support\Carbon::parse($a->lastReconciled)->format('d M Y') : 'never' }}</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn btn-green btn-sm" href="{{ route('app.banking.show', $a->id) }}">Open account</a><a class="btn btn-line btn-sm" href="{{ route('app.banking.import', $a->id) }}">Import statement</a><a class="btn btn-line btn-sm" href="{{ route('app.banking.reconcile', $a->id) }}">Reconcile</a></div>
        </div>
        @empty
        <div class="card"><h3 style="margin-top:0">No accounts yet</h3><p style="color:var(--muted)">Add your first bank account and its opening balance, then import a statement or add transactions by hand.</p><a class="btn btn-green" href="{{ route('app.banking.create') }}">+ Add account</a></div>
        @endforelse
      </div>

@endsection
