@php $p = $project ?? null; @endphp
<div class="grid2">
  <div class="field"><label>Project name *</label><input name="name" required value="{{ old('name', $p->name ?? '') }}"></div>
  <div class="field"><label>Project code</label><input name="code" value="{{ old('code', $p->code ?? '') }}"></div>
</div>
<div class="grid2">
  <div class="field"><label>Customer name *</label><select name="contact_id" required><option value="">Select a customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) old('contact_id', $p->contact_id ?? '') === (string) $c->id ? 'selected' : '' }}>{{ $c->display_name ?: $c->name }}</option>@endforeach</select></div>
  <div class="field"><label>Status</label><select name="status">@foreach(['Active', 'Inactive', 'Completed'] as $st)<option {{ old('status', $p->status ?? 'Active') === $st ? 'selected' : '' }}>{{ $st }}</option>@endforeach</select></div>
</div>
<div class="grid2">
  <div class="field"><label>Billing method *</label><select name="billing_method" id="billingMethod">@foreach($methods as $m)<option {{ old('billing_method', $p->billing_method ?? 'Fixed Cost for Project') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select></div>
  <div class="field"><label id="billingAmountLabel">Project cost (SAR)</label><input name="billing_amount" type="number" step="0.01" min="0" value="{{ old('billing_amount', $p->billing_amount ?? '') }}"></div>
</div>
<div class="field"><label>Description</label><textarea name="description" rows="2" maxlength="2000">{{ old('description', $p->description ?? '') }}</textarea></div>
<div class="grid3">
  <div class="field"><label>Cost budget (SAR)</label><input name="cost_budget" type="number" step="0.01" min="0" value="{{ old('cost_budget', $p->cost_budget ?? '') }}"></div>
  <div class="field"><label>Revenue budget (SAR)</label><input name="revenue_budget" type="number" step="0.01" min="0" value="{{ old('revenue_budget', $p->revenue_budget ?? '') }}"></div>
  <div class="field"><label>Hours budget</label><input name="hours_budget" type="number" step="0.25" min="0" value="{{ old('hours_budget', $p->hours_budget ?? '') }}"></div>
</div>
<div class="field"><label class="switch-row"><input type="checkbox" name="is_watchlist" value="1" {{ old('is_watchlist', $p->is_watchlist ?? false) ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span>Add to the dashboard watchlist</span></label></div>

<h3 style="margin:20px 0 10px">Users on this project</h3>
<div id="memberRows">
  @php $memberRows = old('members', $p ? $p->users->map(fn ($u) => ['user_id' => $u->user_id, 'hourly_rate' => $u->hourly_rate])->all() : []); if ($memberRows === []) $memberRows = [['user_id' => '', 'hourly_rate' => '']]; @endphp
  @foreach($memberRows as $i => $row)
  <div class="grid2 member-row" style="margin-bottom:10px">
    <div class="field"><label>User</label><select name="members[{{ $i }}][user_id]"><option value="">Select a user</option>@foreach($users as $u)<option value="{{ $u->id }}" {{ (string) ($row['user_id'] ?? '') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select></div>
    <div class="field"><label>Hourly cost / rate (SAR)</label><input name="members[{{ $i }}][hourly_rate]" type="number" step="0.01" min="0" value="{{ $row['hourly_rate'] ?? '' }}"></div>
  </div>
  @endforeach
</div>
<button type="button" class="btn btn-line btn-sm" id="addMember">+ Add user</button>

<h3 style="margin:20px 0 10px">Project tasks</h3>
<div id="taskRows">
  @php $taskRows = old('tasks', $p ? $p->tasks->map(fn ($t) => ['name' => $t->name, 'description' => $t->description, 'billable' => $t->billable, 'rate' => $t->rate])->all() : []); if ($taskRows === []) $taskRows = [['name' => '', 'description' => '', 'billable' => 1, 'rate' => '']]; @endphp
  @foreach($taskRows as $i => $row)
  <div class="task-row" style="margin-bottom:10px">
    <div class="grid3">
      <div class="field"><label>Task name</label><input name="tasks[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}"></div>
      <div class="field"><label>Task rate (SAR/hour)</label><input name="tasks[{{ $i }}][rate]" type="number" step="0.01" min="0" value="{{ $row['rate'] ?? '' }}"></div>
      <div class="field"><label>Billable</label><label class="switch-row" style="min-height:50px"><input type="checkbox" name="tasks[{{ $i }}][billable]" value="1" {{ !empty($row['billable']) ? 'checked' : '' }}><span class="switch-track"><span class="switch-thumb"></span></span><span>Billable</span></label></div>
    </div>
    <div class="field"><label>Task description</label><input name="tasks[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}"></div>
  </div>
  @endforeach
</div>
<button type="button" class="btn btn-line btn-sm" id="addTask">+ Add project task</button>
<script>
(function(){
  function cloneLast(containerId, btnId){
    var btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener('click', function(){
      var wrap = document.getElementById(containerId);
      var rows = wrap.children;
      var last = rows[rows.length - 1];
      var clone = last.cloneNode(true);
      var idx = rows.length;
      clone.querySelectorAll('input, select, textarea').forEach(function(el){
        if (el.name) el.name = el.name.replace(/\[\d+\]/, '[' + idx + ']');
        if (el.type !== 'checkbox' && el.type !== 'radio') el.value = '';
        if (el.type === 'checkbox') el.checked = true;
      });
      wrap.appendChild(clone);
      if (window.enhanceSelects) window.enhanceSelects(clone);
    });
  }
  cloneLast('memberRows', 'addMember');
  cloneLast('taskRows', 'addTask');
  var method = document.getElementById('billingMethod');
  var label = document.getElementById('billingAmountLabel');
  function syncLabel(){
    if (!method || !label) return;
    label.textContent = method.value === 'Fixed Cost for Project' ? 'Project cost (SAR)' : (method.value === 'Based on Project Hours' ? 'Rate per project hour (SAR)' : 'Amount (per task or staff rates below)');
  }
  if (method) { method.addEventListener('change', syncLabel); syncLabel(); }
})();
</script>
