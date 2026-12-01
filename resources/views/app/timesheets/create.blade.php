@extends('layouts.app')
@section('title', 'Log time - Mizan')
@section('content')
      <div class="page-head"><div><h2>Log time</h2><p>One entry: a date, a project and a task, and how long it took.</p></div></div>
      <form class="card form-card" method="post" action="{{ route('app.timesheets.store') }}">
        @csrf
        <div class="grid3">
          <div class="field"><label>Date *</label><input type="date" name="date" required value="{{ old('date', now()->toDateString()) }}"></div>
          <div class="field"><label>Project *</label><select name="project_id" id="tsProject" required><option value="">Select a project</option>@foreach($projects as $p)<option value="{{ $p->id }}" {{ (string) old('project_id', $presetProject ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach</select></div>
          <div class="field"><label>Task *</label><select name="task_id" id="tsTask"><option value="">Select a task</option></select></div>
        </div>
        <div class="grid3">
          <div class="field"><label>Time spent (HH:MM) *</label><input name="time_spent" required placeholder="02:30" pattern="\d{1,3}:[0-5]\d" value="{{ old('time_spent') }}"></div>
          <div class="field"><label>User *</label><select name="user_id" required>@foreach($users as $u)<option value="{{ $u->id }}" {{ (int) old('user_id', auth()->id()) === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
          <div class="field"><label>Billable</label><label class="switch-row" style="min-height:50px"><input type="checkbox" name="billable" value="1" checked><span class="switch-track"><span class="switch-thumb"></span></span><span>Billable</span></label></div>
        </div>
        <div class="field"><label>Notes</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
        <div style="display:flex;gap:10px;margin-top:16px"><button class="btn btn-green">Save entry</button><a class="btn btn-line" href="{{ route('app.timesheets.index') }}">Cancel</a></div>
      </form>
      <script>
      (function(){
        var tasksByProject = {
          @foreach($projects as $p){{ $p->id }}: [@foreach($p->tasks as $t){id: {{ $t->id }}, name: @json($t->name)},@endforeach],
          @endforeach
        };
        var projectSel = document.getElementById('tsProject');
        var taskSel = document.getElementById('tsTask');
        function syncTasks(){
          var list = tasksByProject[projectSel.value] || [];
          var current = taskSel.value;
          taskSel.innerHTML = '<option value="">Select a task</option>';
          list.forEach(function(t){
            var o = document.createElement('option');
            o.value = t.id; o.textContent = t.name;
            if (String(t.id) === String(current)) o.selected = true;
            taskSel.appendChild(o);
          });
          if (window.enhanceSelects) window.enhanceSelects(taskSel.parentElement);
        }
        if (projectSel) { projectSel.addEventListener('change', syncTasks); syncTasks(); }
      })();
      </script>
      @include('app.partials.module-guide', ['guide' => 'timesheet'])
@endsection
