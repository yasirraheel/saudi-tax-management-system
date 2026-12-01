@extends('layouts.app')
@section('title', $account->name.' ledger - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $account->name }}</h2><p>{{ $account->type }} · {{ $account->detail }} · Balance <b>SAR {{ number_format($account->balance(), 2) }}</b></p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.accounting.accounts') }}">Back to the chart</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Journal</th><th>Description</th><th>Debit</th><th>Credit</th><th>Running balance</th></tr>
        @forelse($lines as $l)
        <tr><td>{{ $l->entry->date->format('d M Y') }}</td><td><a href="{{ route('app.accounting.journals.show', $l->entry->number) }}"><b>{{ $l->entry->number }}</b></a></td><td>{{ $l->description ?? $l->entry->notes }}</td><td class="num">{{ $l->debit > 0 ? 'SAR '.number_format($l->debit, 2) : '' }}</td><td class="num">{{ $l->credit > 0 ? 'SAR '.number_format($l->credit, 2) : '' }}</td><td class="num"><b>SAR {{ number_format($l->running, 2) }}</b></td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No journal lines in this account yet.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'ledger'])
@endsection
