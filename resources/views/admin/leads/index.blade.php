@extends('layouts.admin')
@section('title', 'Leads - Mizan Admin')
@section('content')
      <div class="page-head"><div><h2>Leads</h2><p>Saudi businesses scraped from Google Maps. Track who was contacted, who replied, and which deals closed.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('admin.leads.create') }}">+ Add lead</a></div>

      <div class="kpis">
        <div class="kpi"><div class="lbl">Total leads</div><div class="val num" id="kpi-total">{{ $stats['total'] }}</div><div class="sub">In the pipeline</div></div>
        <div class="kpi"><div class="lbl">New</div><div class="val num" id="kpi-new">{{ $stats['new'] }}</div><div class="sub">Not contacted yet</div></div>
        <div class="kpi"><div class="lbl">Contacted</div><div class="val num" id="kpi-contacted">{{ $stats['contacted'] }}</div><div class="sub">Message sent</div></div>
        <div class="kpi"><div class="lbl">Replied</div><div class="val num" id="kpi-replied">{{ $stats['replied'] }}</div><div class="sub">They answered</div></div>
        <div class="kpi"><div class="lbl">Deals done</div><div class="val num" id="kpi-deals">{{ $stats['deals'] }}</div><div class="sub">Closed and won</div></div>
      </div>

      <div class="card" style="margin-bottom:14px">
        <form method="GET" action="{{ route('admin.leads.index') }}" class="grid3" style="align-items:end" id="leadFilterForm">
          <div class="field"><label>Search</label><input class="input" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Business, phone or category"></div>
          <div class="field"><label>Status</label>
            <select class="input" name="status">
              <option value="">All statuses</option>
              @foreach($statuses as $key => $label)
              <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="field"><label>City</label>
            <select class="input" name="city">
              <option value="">All cities</option>
              @foreach($cities as $city)
              <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
              @endforeach
            </select>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-line" href="{{ route('admin.leads.index') }}">Reset</a></div>
        </form>
      </div>

      <div class="card lead-noreveal" style="position:relative"><div class="lead-loading" id="leadLoading"><span class="lead-spin"></span><span>Loading leads...</span></div><div class="tbl-wrap"><table class="data lead-table">
        <colgroup><col style="width:16%"><col style="width:8%"><col style="width:14%"><col style="width:6%"><col style="width:14%"><col style="width:10%"><col style="width:9%"><col style="width:23%"></colgroup>
        <tr><th>Business</th><th>City</th><th>PH / WhatsApp</th><th>Rating</th><th>Status</th><th>Contacted</th><th>Follow up</th><th>Actions</th></tr>
        @forelse($leads as $lead)
        <tr>
          <td><b>{{ $lead->business_name }}</b>@if($lead->category)<br><span style="color:var(--muted)">{{ $lead->category }}</span>@endif</td>
          <td>{{ $lead->city ?: '-' }}</td>
          <td><span class="num">{{ $lead->phone }}</span>@if($lead->whatsappUrl())<br><a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener">WhatsApp</a>@endif @if($lead->email)<br><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@endif @if($lead->website)<br><a href="{{ $lead->website }}" target="_blank" rel="noopener">Website</a>@endif</td>
          <td class="num">{{ $lead->rating ? number_format($lead->rating, 1) : '-' }}@if($lead->reviews_count) <span style="color:var(--muted)">({{ $lead->reviews_count }})</span>@endif</td>
          <td>
            <form method="POST" action="{{ route('admin.leads.status', $lead) }}" class="lead-status-form">
              @csrf
              @method('PUT')
              <select class="input" name="status" style="width:100%">
                @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </form>
          </td>
          <td class="js-contacted">{{ $lead->contacted_at?->toDateString() ?: '-' }}</td>
          <td>{{ $lead->follow_up_at?->toDateString() ?: '-' }}</td>
          <td style="white-space:nowrap">
            <a class="act-btn" href="{{ route('admin.leads.show', $lead) }}">View</a>
            <a class="act-btn" href="{{ route('admin.leads.edit', $lead) }}">Edit</a>
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" style="display:inline" data-confirm="Remove this lead?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted)">No leads match. Add one manually or adjust the filters.</td></tr>
        @endforelse
      </table></div></div>
      @if($leads->lastPage() > 1)
      <div id="leadPager" style="margin-top:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        @if($leads->previousPageUrl())
        <a class="btn btn-line btn-sm" href="{{ $leads->previousPageUrl() }}">Previous</a>
        @else
        <span class="btn btn-line btn-sm" style="opacity:.45;pointer-events:none">Previous</span>
        @endif
        <span style="color:var(--muted)">Page {{ $leads->currentPage() }} of {{ $leads->lastPage() }} · Showing {{ $leads->firstItem() }} to {{ $leads->lastItem() }} of {{ $leads->total() }} results</span>
        @if($leads->nextPageUrl())
        <a class="btn btn-line btn-sm" href="{{ $leads->nextPageUrl() }}">Next</a>
        @else
        <span class="btn btn-line btn-sm" style="opacity:.45;pointer-events:none">Next</span>
        @endif
      </div>
      @endif

<style>@keyframes leadspin{to{transform:rotate(360deg)}}
.lead-loading{position:absolute;inset:0;z-index:5;display:flex;gap:10px;align-items:center;justify-content:center;background:color-mix(in srgb, var(--surface) 84%, transparent);color:var(--ink);font-weight:600;border-radius:inherit}
.lead-spin{display:inline-block;width:18px;height:18px;border:2px solid var(--line);border-top-color:var(--orange);border-radius:50%;animation:leadspin .7s linear infinite}
.lead-loading.hide{display:none}
.lead-noreveal{opacity:1 !important;transform:none !important;transition:none !important}
table.data.lead-table{table-layout:fixed}
table.data.lead-table th{color:var(--ink);font-weight:700;letter-spacing:.03em;white-space:nowrap}
table.data.lead-table td{overflow-wrap:break-word;vertical-align:top}
table.data.lead-table td:nth-child(2),table.data.lead-table td:nth-child(6),table.data.lead-table td:nth-child(7){white-space:nowrap}</style>
<script>
(function () {
  var overlay = document.getElementById('leadLoading');
  function hideLoading() { if (overlay) overlay.classList.add('hide'); }
  function showLoading() { if (overlay) overlay.classList.remove('hide'); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hideLoading); else hideLoading();
  var filterForm = document.getElementById('leadFilterForm');
  if (filterForm) {
    filterForm.addEventListener('submit', showLoading);
    var searchTimer = null;
    var submitFilters = function () {
      showLoading();
      if (filterForm.requestSubmit) filterForm.requestSubmit(); else filterForm.submit();
    };
    var searchInput = filterForm.querySelector('input[name="q"]');
    if (searchInput) searchInput.addEventListener('input', function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(submitFilters, 450);
    });
    filterForm.querySelectorAll('select').forEach(function (select) {
      select.addEventListener('change', submitFilters);
    });
  }
  var pager = document.getElementById('leadPager');
  if (pager) pager.addEventListener('click', function (e) { if (e.target.closest('a')) showLoading(); });
})();
document.querySelectorAll('.lead-status-form').forEach(function (form) {
  var sel = form.querySelector('select[name="status"]');
  var prev = sel.value;
  sel.addEventListener('change', function () {
    if (sel.value === prev) return;
    var wrap = sel.closest('.cs-wrap');
    var btn = wrap ? wrap.querySelector('.cs-btn') : null;
    var spin = document.createElement('span');
    spin.style.cssText = 'display:inline-block;width:14px;height:14px;margin-left:8px;vertical-align:-2px;border:2px solid var(--line);border-top-color:var(--orange);border-radius:50%;animation:leadspin .7s linear infinite';
    if (btn) { btn.style.pointerEvents = 'none'; btn.style.opacity = '.65'; btn.appendChild(spin); }
    var fd = new FormData(form);
    sel.disabled = true;
    fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) throw new Error('failed');
        prev = sel.value;
        var row = form.closest('tr');
        var cell = row ? row.querySelector('.js-contacted') : null;
        if (cell && data.contacted_at) cell.textContent = data.contacted_at;
        if (data.stats) {
          var map = { total: 'kpi-total', new: 'kpi-new', contacted: 'kpi-contacted', replied: 'kpi-replied', deals: 'kpi-deals' };
          Object.keys(map).forEach(function (k) { var el = document.getElementById(map[k]); if (el) el.textContent = data.stats[k]; });
        }
        showFlash('success', null, data.message);
      })
      .catch(function () {
        sel.value = prev;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        showFlash('error', null, 'The status could not be updated. Please try again.');
      })
      .finally(function () {
        sel.disabled = false;
        if (btn) { btn.style.pointerEvents = ''; btn.style.opacity = ''; spin.remove(); }
      });
  });
});
</script>

@endsection
