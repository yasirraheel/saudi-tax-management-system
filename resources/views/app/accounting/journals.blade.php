@extends('layouts.app')
@section('title', 'Journals - Mizan')
@section('content')

      <div class="page-head"><div><h2>Journal entries</h2><p>Manual journals and the entries your documents post on their own. System entries are edited from their document, never here.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.accounting.journals.create') }}">+ New journal</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Journal</th><th>Source</th><th>Debit</th><th>Credit</th><th style="text-align:right">Actions</th></tr>
        @forelse($entries as $e)
        <tr><td>{{ $e->date->format('d M Y') }}</td><td><a href="{{ route('app.accounting.journals.show', $e->number) }}"><b>{{ $e->number }}</b></a><br><span style="color:var(--muted)">{{ $e->notes }}</span></td><td><span class="chip {{ $e->source === 'manual' ? 'chip-o' : 'chip-n' }}">{{ $e->sourceLabel() }}</span></td><td class="num">SAR {{ number_format($e->totalDebit(), 2) }}</td><td class="num">SAR {{ number_format($e->totalCredit(), 2) }}</td><td class="num" style="white-space:nowrap">@if($e->source === 'manual')<a class="act-btn" href="{{ route('app.accounting.journals.edit', $e->number) }}">Edit</a> <form method="POST" action="{{ route('app.accounting.journals.destroy', $e->number) }}" style="display:inline" data-confirm="Delete journal {{ $e->number }}?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form>@endif</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px">No journal entries yet.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'journals'])
@endsection
