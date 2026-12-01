@extends('layouts.app')
@section('title', 'Match statement line - Mizan')
@section('content')

      <div class="page-head"><div><h2>Match statement line</h2><p>{{ $line->date->format('d M Y') }} · {{ $line->description }} · <b>{{ $line->amount < 0 ? '-' : '' }}SAR {{ number_format(abs($line->amount), 2) }}</b>. Pick the payment already recorded in the books for this line. The payment already moved the balance, so matching never counts it twice.</p></div></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Payment</th><th>Document</th><th>Contact</th><th>Amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($candidates as $p)
        <tr><td>{{ $p->date->format('d M Y') }}</td><td><b>#{{ $p->id }}</b> · {{ $p->mode }}</td><td>{{ $p->invoice->number ?? $p->bill->number ?? '' }}</td><td>{{ $p->contact->name ?? '' }}</td><td class="num">SAR {{ number_format($p->amount, 2) }}</td><td class="num"><form method="POST" action="{{ route('app.banking.transactions.match.store', $line->id) }}">@csrf<input type="hidden" name="payment_id" value="{{ $p->id }}"><button class="btn btn-green btn-sm" type="submit">Match</button></form></td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:26px">No unmatched payment on this account fits this line yet. Record the payment from its invoice or bill first, then match.</td></tr>
        @endforelse
      </table></div></div>
      <p><a href="{{ route('app.banking.show', $line->bank_account_id) }}">Back to the account</a></p>


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
