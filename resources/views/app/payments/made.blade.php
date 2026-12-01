@extends('layouts.app')
@section('title', 'Payments Made - Mizan')
@section('content')
      <div class="page-head"><div><h2>Payments Made</h2><p>Every payment you have made to vendors. One payment can settle several bills, and the unused part stays as credit with that vendor. Total paid: SAR {{ number_format($total, 2) }}.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.payments.create', ['kind' => 'made']) }}">Record Payment</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Payment #</th><th>Reference #</th><th>Vendor name</th><th>Bill#</th><th>Mode</th><th>Status</th><th>Amount</th><th>Unused amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($payments as $p)
        @php $unused = $p->unused(); $docs = $p->allocations->map(fn ($a) => $a->bill?->number)->filter()->implode(', '); @endphp
        <tr><td>{{ $p->date->format('d M Y') }}</td><td><b>{{ $p->number ?? $p->id }}</b></td><td>{{ $p->reference }}</td><td>{{ $p->contact->display_name ?? ($p->contact->name ?? '') }}</td><td>{{ $docs ?: ($p->bill->number ?? '') }}</td><td><span class="chip chip-n">{{ $p->mode }}</span></td><td>Paid</td><td class="num">SAR {{ number_format($p->amount, 2) }}</td><td class="num">{{ $unused > 0 ? 'SAR ' . number_format($unused, 2) : '' }}</td><td style="white-space:nowrap;text-align:right"><form method="POST" action="{{ route('app.payments.destroy', $p->id) }}" style="display:inline" data-confirm="Delete this payment? The allocations will be reversed and bill balances recalculated.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:26px">No payments made yet. Record a payment and it will appear here.</td></tr>
        @endforelse
      </table></div></div>

      @include('app.partials.module-guide', ['guide' => 'payments-made'])
@endsection
