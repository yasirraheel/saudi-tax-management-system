@extends('layouts.app')
@section('title', $account->bank_name.' - Banking - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $account->bank_name }}</h2><p>{{ $account->type }}{{ $account->account_last4 ? ' ····'.$account->account_last4 : '' }} · Balance in books SAR {{ number_format($account->balance, 2) }}</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.banking.transactions.create', $account->id) }}">+ Add Transaction</a><a class="btn btn-line btn-sm" href="{{ route('app.banking.import', $account->id) }}">Import Statement</a><a class="btn btn-line btn-sm" href="{{ route('app.banking.reconcile', $account->id) }}">Reconcile</a><a class="btn btn-line btn-sm" href="{{ route('app.banking.edit', $account->id) }}">Edit Account</a><form method="POST" action="{{ route('app.banking.destroy', $account->id) }}" onsubmit="return confirm('Delete this account and all its statement lines?')">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Balance in books</div><div class="val num">SAR {{ number_format($account->balance, 2) }}</div><div class="sub">Opening SAR {{ number_format($account->opening_balance, 2) }} plus counted lines</div></div>
        <div class="kpi"><div class="lbl">Money in (counted)</div><div class="val num">SAR {{ number_format($moneyIn, 2) }}</div><div class="sub">Categorized and matched lines</div></div>
        <div class="kpi"><div class="lbl">Money out (counted)</div><div class="val num">SAR {{ number_format(abs($moneyOut), 2) }}</div><div class="sub">Categorized and matched lines</div></div>
        <div class="kpi"><div class="lbl">Waiting for a decision</div><div class="val num">{{ $pending }}</div><div class="sub">Imported sum SAR {{ number_format($importPendingSum, 2) }} not in the books yet</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Description</th><th>Category / Match</th><th>Amount</th><th>Status</th><th></th></tr>
        @forelse($lines as $t)
        <tr>
          <td>{{ $t->date->format('d M Y') }}</td>
          <td>{{ $t->description }}@if($t->source === 'import') <span class="chip chip-n">Import</span>@elseif($t->source === 'payment') <span class="chip chip-c">Payment</span>@endif</td>
          <td>@if($t->matched_ref)<span class="chip chip-n">Matched: {{ $t->matched_ref }}</span>@elseif($t->category)<span class="chip chip-c">{{ $t->category }}</span>@else<span class="chip chip-o">Uncategorized</span>@endif</td>
          <td class="num"><b>{{ $t->amount < 0 ? '-' : '' }}SAR {{ number_format(abs($t->amount), 2) }}</b></td>
          <td>@if($t->reconciled_at)<span class="chip chip-c">Reconciled</span>@elseif($t->needsWork())<span class="chip chip-o">Needs work</span>@else<span class="chip chip-n">In books</span>@endif</td>
          <td style="white-space:nowrap">
            @if($t->source === 'payment')
            <span style="color:var(--muted)">via Payments</span>
            @elseif($t->matched_ref)
            <form method="POST" action="{{ route('app.banking.transactions.unmatch', $t->id) }}" style="display:inline">@csrf<button type="submit" style="background:none;border:0;padding:0;color:var(--cyan-d);cursor:pointer;font:inherit">Unmatch</button></form>
            @elseif($t->category)
            <form method="POST" action="{{ route('app.banking.transactions.uncategorize', $t->id) }}" style="display:inline">@csrf<button type="submit" style="background:none;border:0;padding:0;color:var(--cyan-d);cursor:pointer;font:inherit">Uncategorize</button></form>
            @else
            <form method="POST" action="{{ route('app.banking.transactions.categorize', $t->id) }}" style="display:inline-flex;gap:6px;align-items:center">@csrf<select name="category" style="max-width:170px">@foreach(($t->amount > 0 ? $categoriesIn : $categoriesOut) as $c)<option>{{ $c }}</option>@endforeach</select><button class="btn btn-line btn-sm" type="submit">Categorize</button></form>
            <a href="{{ route('app.banking.transactions.match', $t->id) }}">Match</a>
            @endif
            @if($t->source !== 'payment') · <form method="POST" action="{{ route('app.banking.transactions.destroy', $t->id) }}" style="display:inline" onsubmit="return confirm('Delete this statement line?')">@csrf @method('DELETE')<button type="submit" style="background:none;border:0;padding:0;color:var(--cyan-d);cursor:pointer;font:inherit">Delete</button></form>@endif
          </td>
        </tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">No statement lines yet. Import a statement or add a transaction by hand.</td></tr>
        @endforelse
      </table></div></div>

@endsection
