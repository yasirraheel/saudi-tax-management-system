@extends('layouts.app')
@section('title', 'Credit Notes - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Credit Notes</h2><p>Credits you issued to customers. A note applies to its invoice first, and any rest stays as open credit.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.credit-notes.create') }}">+ New credit note</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Credit notes</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">Issued so far</div></div>
        <div class="kpi"><div class="lbl">Total credited</div><div class="val num">SAR {{ number_format($stats['total'], 2) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Open credit</div><div class="val num">SAR {{ number_format($stats['open'], 2) }}</div><div class="sub">Still available to apply</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Credit note</th><th>Customer</th><th>Invoice</th><th>Status</th><th>Amount</th><th>Balance</th><th style="text-align:right">Actions</th></tr>
        @forelse($notes as $n)
        <tr><td>{{ $n->date->format('d M Y') }}</td><td><a href="{{ route('app.credit-notes.show', $n->number) }}"><b>{{ $n->number }}</b></a></td><td>{{ $n->contact->name ?? '' }}</td><td>{{ $n->invoice->number ?? '' }}</td><td><span class="chip {{ $chip[$n->status] ?? 'chip-n' }}">{{ $n->status }}</span></td><td class="num">SAR {{ number_format($n->gross, 2) }}</td><td class="num">SAR {{ number_format($n->balance(), 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.credit-notes.show', $n->number) }}">View</a> <form method="POST" action="{{ route('app.credit-notes.destroy', $n->number) }}" style="display:inline" data-confirm="Delete credit note {{ $n->number }}? Its applications will be reversed.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No credit notes yet. Create one from an invoice, or start one here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'credit-notes'])
@endsection
