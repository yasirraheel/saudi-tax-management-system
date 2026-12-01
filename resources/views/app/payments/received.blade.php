@extends('layouts.app')
@section('title', 'Payments Received - Mizan')
@section('content')
      <div class="page-head"><div><h2>Payments Received</h2><p>Every payment your customers have made. One payment can settle several invoices, and the unused part stays as the customer's credit. Total received: SAR {{ number_format($total, 2) }}.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.payments.create', ['kind' => 'received']) }}">Record Payment</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Payment #</th><th>Reference number</th><th>Customer name</th><th>Invoice#</th><th>Mode</th><th>Amount</th><th>Unused amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($payments as $p)
        @php $unused = $p->unused(); $docs = $p->allocations->map(fn ($a) => $a->invoice?->number)->filter()->implode(', '); @endphp
        <tr><td>{{ $p->date->format('d M Y') }}</td><td><b>{{ $p->number ?? $p->id }}</b></td><td>{{ $p->reference }}</td><td>{{ $p->contact->display_name ?? ($p->contact->name ?? '') }}</td><td>{{ $docs ?: ($p->invoice->number ?? '') }}</td><td><span class="chip chip-n">{{ $p->mode }}</span></td><td class="num">SAR {{ number_format($p->amount, 2) }}</td><td class="num">{{ $unused > 0 ? 'SAR ' . number_format($unused, 2) : '' }}</td><td style="white-space:nowrap;text-align:right"><form method="POST" action="{{ route('app.payments.destroy', $p->id) }}" style="display:inline" data-confirm="Delete this payment? The allocations will be reversed and invoice balances recalculated.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">No payments received yet. Record a payment and it will appear here.</td></tr>
        @endforelse
      </table></div></div>

      @include('app.partials.module-guide', ['guide' => 'payments-received'])
@endsection
