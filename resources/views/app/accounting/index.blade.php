@extends('layouts.app')
@section('title', 'Accounting - Mizan')
@section('content')

      <div class="page-head"><div><h2>Accounting</h2><p>The double entry ledger behind every screen. Every invoice, bill, expense, payment and credit posts here on its own, and manual journals must balance before they save.</p></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Chart accounts</div><div class="val num">{{ $accountCount }}</div><div class="sub">Saudi default chart plus your own</div></div>
        <div class="kpi"><div class="lbl">Journal entries</div><div class="val num">{{ $entryCount }}</div><div class="sub">{{ $manualCount }} manual, the rest posted by documents</div></div>
      </div>
      <div class="grid2">
        <div class="card"><h3 style="margin-top:0">Chart of Accounts</h3><p style="color:var(--muted)">Every account with its live balance from the journal, and a ledger behind each one.</p><div class="card-actions"><a class="btn btn-green" href="{{ route('app.accounting.accounts') }}">Open the chart</a></div></div>
        <div class="card"><h3 style="margin-top:0">Manual Journals</h3><p style="color:var(--muted)">Adjustments and corrections in your own words. Debits must equal credits, like Zoho.</p><div class="card-actions"><a class="btn btn-green" href="{{ route('app.accounting.journals') }}">Open journals</a><a class="btn btn-line" href="{{ route('app.accounting.journals.create') }}">+ New journal</a></div></div>
        <div class="card"><h3 style="margin-top:0">Trial Balance</h3><p style="color:var(--muted)">Every account on one page. If the two sides match, the books are in balance.</p><div class="card-actions"><a class="btn btn-green" href="{{ route('app.accounting.trial-balance') }}">Open trial balance</a></div></div>
        <div class="card"><h3 style="margin-top:0">Taxes</h3><p style="color:var(--muted)">Your VAT rates and categories, used by documents and the VAT return.</p><div class="card-actions"><a class="btn btn-green" href="{{ route('app.taxes.index') }}">Open taxes</a></div></div>
      </div>
      <div class="card" style="margin-top:16px"><h3 style="margin-top:0">Latest journal entries</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Journal</th><th>Source</th><th>Debit</th><th>Credit</th></tr>
        @forelse($entries as $e)
        <tr><td>{{ $e->date->format('d M Y') }}</td><td><a href="{{ route('app.accounting.journals.show', $e->number) }}"><b>{{ $e->number }}</b></a><br><span style="color:var(--muted)">{{ $e->notes }}</span></td><td><span class="chip {{ $e->source === 'manual' ? 'chip-o' : 'chip-n' }}">{{ $e->sourceLabel() }}</span></td><td class="num">SAR {{ number_format($e->totalDebit(), 2) }}</td><td class="num">SAR {{ number_format($e->totalCredit(), 2) }}</td></tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:24px">No journal entries yet. Create an invoice or a manual journal and the first entry appears here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'accounting'])
@endsection
