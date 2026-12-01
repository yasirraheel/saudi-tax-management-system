@extends('layouts.app')
@section('title', 'Expenses - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Expenses</h2><p>Day to day costs, with receipts attached and VAT separated.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.expenses.create') }}">+ New expense</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Expenses</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">All records</div></div>
        <div class="kpi"><div class="lbl">Total spent</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">VAT paid</div><div class="val num">SAR {{ number_format($stats['vat']) }}</div><div class="sub">On expenses</div></div>
        <div class="kpi"><div class="lbl">VAT checks</div><div class="val num">{{ $stats['checks'] }}</div><div class="sub">Need review</div></div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px">
        @foreach([null => 'All Expenses', 'billable' => 'Billable', 'non-billable' => 'Non-Billable', 'receipts' => 'With Receipts', 'no-receipts' => 'Without Receipts'] as $v => $label)
        <a class="btn btn-sm {{ $view === $v ? 'btn-o' : 'btn-line' }}" href="{{ route('app.expenses.index', $v ? ['view' => $v] : []) }}">{{ $label }}</a>
        @endforeach
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Expense account</th><th>Reference#</th><th>Vendor</th><th>Paid through</th><th>Customer</th><th>Status</th><th>Amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($expenses as $e)
        <tr>
          <td>{{ $e->date->format('d M Y') }}</td>
          <td><b>{{ $e->account->name ?? $e->category }}</b>@if($e->lines->count()) <span class="chip chip-n">{{ $e->lines->count() }} items</span>@endif</td>
          <td>{{ $e->reference }}</td>
          <td>{{ $e->vendor->display_name ?? ($e->vendor->name ?? $e->paid_to) }}</td>
          <td>{{ $e->bankAccount->bank_name ?? 'Petty Cash' }}</td>
          <td>{{ $e->customer->display_name ?? ($e->customer->name ?? '') }}</td>
          <td><span class="chip {{ $chip[$e->status] ?? 'chip-n' }}">{{ $e->status }}</span></td>
          <td class="num">SAR {{ number_format($e->gross, 2) }}</td>
          <td style="white-space:nowrap;text-align:right">
            <a class="act-btn" href="{{ route('app.expenses.edit', $e->number) }}">Edit</a>
            @if($e->status === 'VAT check')<form method="POST" action="{{ route('app.expenses.mark-checked', $e->number) }}" style="display:inline">@csrf<button type="submit" class="act-btn">Mark checked</button></form>@endif
            <form method="POST" action="{{ route('app.expenses.destroy', $e->number) }}" style="display:inline" data-confirm="Delete expense {{ $e->number }}?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">No expenses in this view yet.</td></tr>
        @endforelse
      </table></div></div>

      @include('app.partials.module-guide', ['guide' => 'expenses'])
@endsection
