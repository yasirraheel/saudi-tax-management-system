@extends('layouts.app')
@section('title', 'Transaction Locking - Mizan')
@section('content')
      <div class="page-head"><div><h2>Transaction Locking</h2><p>Close a period so nothing in it changes by accident. Locked documents can still be changed by the company owner, and only the owner.</p></div></div>
      <div class="grid2" style="align-items:start">
        @foreach($modules as $module)
          @php $lock = $locks[$module] ?? null; @endphp
          <div class="card">
            <h3>{{ $module }}</h3>
            @if($lock)
              <p style="margin:10px 0">Locked through <b>{{ $lock->locked_through->format('d M Y') }}</b>@if($lock->reason)<br><span class="muted">{{ $lock->reason }}</span>@endif</p>
              <form method="post" action="{{ route('app.accounting.locking.destroy', $module) }}" onsubmit="return confirm('Remove the {{ $module }} lock?')">@csrf @method('delete')<button class="btn btn-line btn-sm">Remove lock</button></form>
            @else
              <p class="muted" style="margin:10px 0">Not locked. Documents of any date can be changed.</p>
            @endif
          </div>
        @endforeach
      </div>
      <form class="card" method="post" action="{{ route('app.accounting.locking.store') }}" style="margin-top:16px">
        @csrf
        <h3 style="margin-bottom:12px">Set a lock</h3>
        <div class="grid3">
          <div class="field"><label>Module *</label><select name="module"><option value="All">Lock All Modules</option>@foreach($modules as $module)<option>{{ $module }}</option>@endforeach</select></div>
          <div class="field"><label>Lock through *</label><input type="date" name="locked_through" required></div>
          <div class="field"><label>Reason</label><input name="reason" placeholder="e.g. Year end closed"></div>
        </div>
        <button class="btn btn-green" style="margin-top:12px">Save lock</button>
      </form>
      @include('app.partials.module-guide', ['guide' => 'accounting'])
@endsection
