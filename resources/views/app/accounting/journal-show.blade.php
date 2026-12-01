@extends('layouts.app')
@section('title', 'Journal '.$entry->number.' - Mizan')
@section('content')

      <div class="page-head"><div><h2>Journal {{ $entry->number }} <span class="chip {{ $entry->source === 'manual' ? 'chip-o' : 'chip-n' }}">{{ $entry->sourceLabel() }}</span></h2><p>{{ $entry->date->format('d M Y') }} · {{ $entry->notes }}</p></div><div class="sp"></div>@if($entry->source === 'manual')<a class="btn btn-line btn-sm" href="{{ route('app.accounting.journals.edit', $entry->number) }}">Edit</a><form method="POST" action="{{ route('app.accounting.journals.destroy', $entry->number) }}" data-confirm="Delete journal {{ $entry->number }}?">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>@endif<a class="btn btn-line btn-sm" href="{{ route('app.accounting.journals') }}">All journals</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Account</th><th>Description</th><th>Debit</th><th>Credit</th></tr>
        @foreach($entry->lines as $l)
        <tr><td><a href="{{ route('app.accounting.accounts.ledger', $l->account_id) }}"><b>{{ $l->account->name }}</b></a></td><td>{{ $l->description }}</td><td class="num">{{ $l->debit > 0 ? 'SAR '.number_format($l->debit, 2) : '' }}</td><td class="num">{{ $l->credit > 0 ? 'SAR '.number_format($l->credit, 2) : '' }}</td></tr>
        @endforeach
        <tr><td colspan="2"><b>Total</b></td><td class="num"><b>SAR {{ number_format($entry->totalDebit(), 2) }}</b></td><td class="num"><b>SAR {{ number_format($entry->totalCredit(), 2) }}</b></td></tr>
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'journals'])
@endsection
