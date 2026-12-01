@extends('layouts.app')
@section('title', 'Recurring - Mizan')
@section('content')
@php($chip = ['Active' => 'chip-c', 'Paused' => 'chip-o', 'Stopped' => 'chip-o'])
      <div class="page-head"><div><h2>Recurring</h2><p>Invoices, bills and expenses that create themselves on schedule. Generated invoices and bills start as drafts.</p></div><div class="sp"></div>
        <form method="POST" action="{{ route('app.recurring.run-due') }}">@csrf<button class="btn btn-line btn-sm" type="submit">Run due now</button></form>
        <a class="btn btn-o btn-sm" href="{{ route('app.recurring.create') }}">+ New profile</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Active profiles</div><div class="val num">{{ $stats['active'] }}</div><div class="sub">Running on schedule</div></div>
        <div class="kpi"><div class="lbl">Paused</div><div class="val num">{{ $stats['paused'] }}</div><div class="sub">Not generating</div></div>
        <div class="kpi"><div class="lbl">Due now</div><div class="val num">{{ $stats['due'] }}</div><div class="sub">Waiting for a run</div></div>
        <div class="kpi"><div class="lbl">Documents generated</div><div class="val num">{{ $stats['generated'] }}</div><div class="sub">All time, all profiles</div></div>
      </div>
      <div style="display:flex;gap:8px;margin-bottom:14px">
        <a class="btn btn-sm {{ !$type ? 'btn-o' : 'btn-line' }}" href="{{ route('app.recurring.index') }}">All</a>
        <a class="btn btn-sm {{ $type === 'invoice' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.recurring.index', ['type' => 'invoice']) }}">Invoices</a>
        <a class="btn btn-sm {{ $type === 'bill' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.recurring.index', ['type' => 'bill']) }}">Bills</a>
        <a class="btn btn-sm {{ $type === 'expense' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.recurring.index', ['type' => 'expense']) }}">Expenses</a>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Profile</th><th>Type</th><th>Contact</th><th>Schedule</th><th>Next run</th><th>Last document</th><th>Runs</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        @forelse($profiles as $p)
        <tr>
          <td><b>{{ $p->name }}</b></td>
          <td>{{ $p->typeLabel() }}</td>
          <td>{{ $p->type === 'expense' ? ($p->paid_to ?? '') : ($p->contact->name ?? '') }}</td>
          <td>{{ $p->frequencyLabel() }}</td>
          <td>{{ $p->status === 'Stopped' ? '' : $p->next_run_on->format('d M Y') }}</td>
          <td>@if($p->last_document_number)@if($p->type === 'invoice')<a href="{{ route('app.sales.show', $p->last_document_number) }}"><b>{{ $p->last_document_number }}</b></a>@elseif($p->type === 'bill')<a href="{{ route('app.purchases.show', $p->last_document_number) }}"><b>{{ $p->last_document_number }}</b></a>@else<b>{{ $p->last_document_number }}</b>@endif @if($p->last_run_on)<span style="color:var(--muted)">· {{ $p->last_run_on->format('d M Y') }}</span>@endif @else <span style="color:var(--muted)">None yet</span> @endif</td>
          <td class="num">{{ $p->occurrences_done }}@if($p->occurrences_limit) / {{ $p->occurrences_limit }}@endif</td>
          <td><span class="chip {{ $chip[$p->status] ?? 'chip-n' }}">{{ $p->status }}</span></td>
          <td class="num" style="white-space:nowrap">
            @if($p->status !== 'Stopped')<form method="POST" action="{{ route('app.recurring.generate', $p->id) }}" style="display:inline">@csrf<button type="submit" class="act-btn green">Generate now</button></form>@endif
            @if($p->status === 'Active')<form method="POST" action="{{ route('app.recurring.pause', $p->id) }}" style="display:inline">@csrf<button type="submit" class="act-btn">Pause</button></form>@endif
            @if($p->status === 'Paused')<form method="POST" action="{{ route('app.recurring.resume', $p->id) }}" style="display:inline">@csrf<button type="submit" class="act-btn green">Resume</button></form>@endif
            <a class="act-btn" href="{{ route('app.recurring.edit', $p->id) }}">Edit</a>
            <form method="POST" action="{{ route('app.recurring.destroy', $p->id) }}" style="display:inline" data-confirm="Delete recurring profile {{ $p->name }}? Documents it already generated are kept.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:26px">No recurring profiles yet. Create one and Mizan will keep making the document on schedule.</td></tr>
        @endforelse
      </table></div></div>
      <p style="color:var(--muted);font-size:13px;margin-top:12px">Automatic runs happen through the Laravel scheduler on the server (the daily <b>recurring:generate</b> command). The Run due now button does the same thing by hand, for this company only.</p>


      @include('app.partials.module-guide', ['guide' => 'recurring'])
@endsection
