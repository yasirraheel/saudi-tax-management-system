@extends('layouts.app')
@section('title', 'Projects - Mizan')
@section('content')
      <div class="page-head"><div><h2>Projects</h2><p>Jobs you track time against, with their customer, billing method and hours so far.</p></div>
        <a class="btn btn-green" href="{{ route('app.projects.create') }}">New project</a></div>
      <div class="view-tabs">
        @foreach(['active' => 'Active', 'all' => 'All', 'inactive' => 'Inactive', 'completed' => 'Completed'] as $k => $label)
          <a class="view-tab {{ $view === $k ? 'on' : '' }}" href="{{ route('app.projects.index', ['view' => $k]) }}">{{ $label }}</a>
        @endforeach
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Project</th><th>Customer</th><th>Billing method</th><th class="num">Hours logged</th><th class="num">Value</th><th>Status</th><th></th></tr>
        @forelse($projects as $p)
          <tr>
            <td><b>{{ $p->name }}</b>@if($p->code)<span class="muted"> · {{ $p->code }}</span>@endif</td>
            <td>{{ $p->contact->name ?? '' }}</td>
            <td>{{ $p->billing_method }}</td>
            <td class="num">{{ number_format($p->totalMinutes() / 60, 2) }}</td>
            <td class="num">SAR {{ number_format($p->billedValue(), 2) }}</td>
            <td><span class="tag {{ $p->status === 'Active' ? 'ok' : ($p->status === 'Completed' ? 'info' : 'warn') }}">{{ $p->status }}</span></td>
            <td class="act-btn"><a class="btn btn-line btn-sm" href="{{ route('app.projects.show', $p->id) }}">Open</a> <a class="btn btn-line btn-sm" href="{{ route('app.timesheets.create', ['project' => $p->id]) }}">Log time</a></td>
          </tr>
        @empty
          <tr><td colspan="7" class="muted" style="text-align:center;padding:26px">No projects in this view yet.</td></tr>
        @endforelse
      </table></div></div>
      @include('app.partials.module-guide', ['guide' => 'projects'])
@endsection
