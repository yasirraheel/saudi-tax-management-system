@extends('layouts.app')
@section('title', 'Timesheet - Mizan')
@section('content')
      <div class="page-head"><div><h2>Timesheet</h2><p>All logged time. Total so far: {{ intdiv($totalMinutes, 60) }} hours {{ $totalMinutes % 60 }} minutes.</p></div>
        <a class="btn btn-green" href="{{ route('app.timesheets.create') }}">Log time</a></div>
      <div class="view-tabs">
        @foreach(['all' => 'All Timesheets', 'billable' => 'Billable', 'non-billable' => 'Non-Billable', 'yet-to-invoice' => 'Yet to Invoice', 'invoiced' => 'Invoiced'] as $k => $label)
          <a class="view-tab {{ $view === $k ? 'on' : '' }}" href="{{ route('app.timesheets.index', ['view' => $k]) }}">{{ $label }}</a>
        @endforeach
      </div>
      <form class="card" method="get" style="margin-bottom:16px"><input type="hidden" name="view" value="{{ $view }}">
        <div class="grid3">
          <div class="field"><label>Project</label><select name="project"><option value="">All projects</option>@foreach($projects as $p)<option value="{{ $p->id }}" {{ request('project') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach</select></div>
          <div class="field"><label>User</label><select name="user"><option value="">All users</option>@foreach($users as $u)<option value="{{ $u->id }}" {{ request('user') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
          <div class="field"><label>&nbsp;</label><button class="btn btn-blue" style="width:100%">Filter</button></div>
        </div>
      </form>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Project</th><th>Task</th><th>User</th><th class="num">Time spent</th><th>Status</th><th>Notes</th><th></th></tr>
        @forelse($entries as $e)
          <tr>
            <td>{{ $e->date->format('d M Y') }}</td>
            <td>{{ $e->project->name ?? '' }}</td>
            <td>{{ $e->task->name ?? '' }}</td>
            <td>{{ $e->user->name ?? '' }}</td>
            <td class="num">{{ intdiv($e->minutes, 60) }}:{{ str_pad((string) ($e->minutes % 60), 2, '0', STR_PAD_LEFT) }}</td>
            <td>{{ $e->billingStatus() }}</td>
            <td>{{ $e->notes }}</td>
            <td class="act-btn"><form method="post" action="{{ route('app.timesheets.destroy', $e->id) }}" onsubmit="return confirm('Delete this entry?')">@csrf @method('delete')<button class="btn btn-line btn-sm">Delete</button></form></td>
          </tr>
        @empty
          <tr><td colspan="8" class="muted" style="text-align:center;padding:26px">No time entries in this view.</td></tr>
        @endforelse
      </table></div>
      <div style="margin-top:14px">{{ $entries->links() }}</div></div>
      @include('app.partials.module-guide', ['guide' => 'timesheet'])
@endsection
