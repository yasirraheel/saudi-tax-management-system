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
      <div class="card empty-state">
        <div class="empty-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5L12 4l9 5.5"/><path d="M4.5 9.5V20h15V9.5"/><path d="M9.5 20v-5.5h5V20"/><path d="M2.5 20h19"/></svg></div>
        <div class="empty-title">No bank accounts yet</div>
        <p class="empty-sub">Add your first bank, card or cash account and start importing statements. Categorize or match each line here and the books stay honest.</p>
        <a class="btn btn-o" href="{{ route('app.banking.create') }}">+ Add account</a>
      </div>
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


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
