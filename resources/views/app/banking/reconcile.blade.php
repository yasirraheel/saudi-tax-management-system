@extends('layouts.app')
@section('title', 'Reconcile - Mizan')
@section('content')

      <div class="page-head"><div><h2>Reconcile {{ $account->bank_name }}</h2><p>Enter the ending balance from your real bank statement. If it matches the books up to that date, every counted line is marked reconciled.</p></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Balance in books (today)</div><div class="val num">SAR {{ number_format($account->balance, 2) }}</div><div class="sub">All counted lines</div></div>
        <div class="kpi"><div class="lbl">Unreconciled counted lines</div><div class="val num">{{ $unreconciled }}</div><div class="sub">Waiting for a clean statement match</div></div>
      </div>
      <div class="card form-card"><form method="POST" action="{{ route('app.banking.reconcile.process', $account->id) }}">@csrf
        <div class="grid2">
          <div class="field"><label>Statement date</label><input type="date" name="statement_date" required value="{{ now()->toDateString() }}"></div>
          <div class="field"><label>Statement ending balance (SAR)</label><input type="number" step="0.01" name="statement_balance" required placeholder="From the bank statement"></div>
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Reconcile</button><a class="btn btn-line" href="{{ route('app.banking.show', $account->id) }}">Cancel</a></div>
      </form></div>
      @if($history->count() > 0)
      <div class="card" style="margin-top:16px"><h3 style="margin-top:0">Reconciliation history</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Statement date</th><th>Statement balance</th><th>Book balance</th><th>Reconciled on</th></tr>
        @foreach($history as $r)<tr><td>{{ $r->statement_date->format('d M Y') }}</td><td class="num">SAR {{ number_format($r->statement_balance, 2) }}</td><td class="num">SAR {{ number_format($r->book_balance, 2) }}</td><td>{{ $r->created_at->format('d M Y') }}</td></tr>@endforeach
      </table></div></div>
      @endif


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
