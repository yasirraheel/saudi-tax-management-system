@extends('layouts.app')
@section('title', 'Currency Adjustments - Mizan')
@section('content')
      <div class="page-head"><div><h2>Currency Adjustments</h2><p>Exchange differences booked by hand: a positive amount is a gain, a negative amount is a loss. Each one posts a balanced journal against the Exchange Gain or Loss account.</p></div></div>
      <form class="card" method="post" action="{{ route('app.accounting.currency-adjustments.store') }}" style="margin-bottom:16px">
        @csrf
        <div class="grid3">
          <div class="field"><label>Date *</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
          <div class="field"><label>Currency *</label><input name="currency" required placeholder="USD" maxlength="10"></div>
          <div class="field"><label>Exchange rate *</label><input type="number" step="0.000001" min="0" name="exchange_rate" required value="1"></div>
        </div>
        <div class="grid3">
          <div class="field"><label>Gain or loss amount (SAR) *</label><input type="number" step="0.01" name="amount" required placeholder="Gain positive, loss negative"></div>
          <div class="field"><label>Against account *</label><select name="account_id" required>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->type }})</option>@endforeach</select></div>
          <div class="field"><label>Notes</label><input name="notes"></div>
        </div>
        <button class="btn btn-green" style="margin-top:12px">Make adjustment</button>
      </form>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Currency</th><th class="num">Rate</th><th>Account</th><th class="num">Gain or loss</th><th>Notes</th><th></th></tr>
        @forelse($rows as $r)
          <tr><td>{{ $r->date->format('d M Y') }}</td><td>{{ $r->currency }}</td><td class="num">{{ number_format($r->exchange_rate, 4) }}</td><td>{{ $r->account->name ?? '' }}</td><td class="num">SAR {{ number_format($r->amount, 2) }}</td><td>{{ $r->notes }}</td>
          <td class="act-btn"><form method="post" action="{{ route('app.accounting.currency-adjustments.destroy', $r->id) }}" onsubmit="return confirm('Remove this adjustment and reverse its journal?')">@csrf @method('delete')<button class="btn btn-line btn-sm">Delete</button></form></td></tr>
        @empty
          <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No currency adjustments yet.</td></tr>
        @endforelse
      </table></div></div>
      @include('app.partials.module-guide', ['guide' => 'accounting'])
@endsection
