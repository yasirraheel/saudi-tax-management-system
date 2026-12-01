@extends('layouts.app')
@section('title', $project->name.' - Mizan')
@section('content')
      <div class="page-head"><div><h2>{{ $project->name }}</h2><p>{{ $project->contact->name ?? '' }} · {{ $project->billing_method }} · <span class="tag {{ $project->status === 'Active' ? 'ok' : 'warn' }}">{{ $project->status }}</span></p></div>
        <div style="display:flex;gap:10px"><a class="btn btn-line" href="{{ route('app.projects.edit', $project->id) }}">Edit</a><a class="btn btn-green" href="{{ route('app.timesheets.create', ['project' => $project->id]) }}">Log time</a></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Hours logged</div><div class="val num">{{ number_format($project->totalMinutes() / 60, 2) }}</div><div class="sub">@if($project->hours_budget)of {{ number_format($project->hours_budget, 2) }} budgeted @else No hours budget set @endif</div></div>
        <div class="kpi"><div class="lbl">Billed value</div><div class="val num">SAR {{ number_format($project->billedValue(), 2) }}</div><div class="sub">Under the billing method</div></div>
        <div class="kpi"><div class="lbl">Tasks</div><div class="val num">{{ $project->tasks->count() }}</div><div class="sub">{{ $project->users->count() }} people assigned</div></div>
      </div>
      <div class="card" style="margin-top:18px"><h3>Recent time entries</h3>
        <div class="tbl-wrap"><table class="data">
          <tr><th>Date</th><th>Task</th><th>User</th><th class="num">Time</th><th>Status</th><th>Notes</th></tr>
          @forelse($entries as $e)
            <tr><td>{{ $e->date->format('d M Y') }}</td><td>{{ $e->task->name ?? '' }}</td><td>{{ $e->user->name ?? '' }}</td><td class="num">{{ intdiv($e->minutes, 60) }}:{{ str_pad((string) ($e->minutes % 60), 2, '0', STR_PAD_LEFT) }}</td><td>{{ $e->billingStatus() }}</td><td>{{ $e->notes }}</td></tr>
          @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:22px">No time logged yet.</td></tr>
          @endforelse
        </table></div>
      </div>
      @include('app.partials.module-guide', ['guide' => 'projects'])
@endsection
