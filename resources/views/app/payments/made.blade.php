@extends('layouts.app')
@section('title', 'Payments Made - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Payments Made</h2><p>Every payment you have made against supplier bills. Total paid: SAR {{ number_format($total, 2) }}.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.payments.create') }}">Record Payment</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Payment</th><th>Vendor</th><th>Bill</th><th>Mode</th><th>Account</th><th>Amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($payments as $p)
        <tr><td>{{ $p->date->format('d M Y') }}</td><td><b>#{{ $p->id }}</b></td><td>{{ $p->contact->name ?? '' }}</td><td>@if($p->bill)<a href="{{ route('app.purchases.show', $p->bill->number) }}">{{ $p->bill->number }}</a>@endif</td><td><span class="chip chip-n">{{ $p->mode }}</span></td><td>{{ $p->bankAccount->bank_name ?? '' }}</td><td class="num">SAR {{ number_format($p->amount, 2) }}</td><td class="num"><form method="POST" action="{{ route('app.payments.destroy', $p->id) }}" data-confirm="Delete this payment? The bill balance and status will be recalculated.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No payments made yet. Record a payment from a bill and it will appear here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'payments-made'])
@endsection
