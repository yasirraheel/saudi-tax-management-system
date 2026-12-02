@extends('layouts.admin')
@section('title', 'Leads - Mizan Admin')
@section('content')
@php($chipMap = ['new' => 'chip-o', 'contacted' => 'chip-n', 'replied' => 'chip-n', 'interested' => 'chip-c', 'deal_done' => 'chip-c', 'not_interested' => 'chip-o', 'invalid' => 'chip-o'])
      <div class="page-head"><div><h2>Leads</h2><p>Saudi businesses scraped from Google Maps. Track who was contacted, who replied, and which deals closed.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('admin.leads.create') }}">+ Add lead</a></div>

      <div class="kpis">
        <div class="kpi"><div class="lbl">Total leads</div><div class="val num">{{ $stats['total'] }}</div><div class="sub">In the pipeline</div></div>
        <div class="kpi"><div class="lbl">New</div><div class="val num">{{ $stats['new'] }}</div><div class="sub">Not contacted yet</div></div>
        <div class="kpi"><div class="lbl">Contacted</div><div class="val num">{{ $stats['contacted'] }}</div><div class="sub">Message sent</div></div>
        <div class="kpi"><div class="lbl">Replied</div><div class="val num">{{ $stats['replied'] }}</div><div class="sub">They answered</div></div>
        <div class="kpi"><div class="lbl">Deals done</div><div class="val num">{{ $stats['deals'] }}</div><div class="sub">Closed and won</div></div>
      </div>

      <div class="card" style="margin-bottom:14px">
        <form method="GET" action="{{ route('admin.leads.index') }}" class="grid3" style="align-items:end">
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
          <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Filter</button><a class="btn btn-line" href="{{ route('admin.leads.index') }}">Reset</a></div>
        </form>
      </div>

      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Business</th><th>City</th><th>Phone / WhatsApp</th><th>Rating</th><th>Status</th><th>Contacted</th><th>Follow up</th><th>Actions</th></tr>
        @forelse($leads as $lead)
        <tr>
          <td><b>{{ $lead->business_name }}</b>@if($lead->category)<br><span style="color:var(--muted)">{{ $lead->category }}</span>@endif</td>
          <td>{{ $lead->city ?: '-' }}</td>
          <td><span class="num">{{ $lead->phone }}</span>@if($lead->whatsappUrl())<br><a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener">WhatsApp</a>@endif @if($lead->email)<br><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@endif @if($lead->website)<br><a href="{{ $lead->website }}" target="_blank" rel="noopener">Website</a>@endif</td>
          <td class="num">{{ $lead->rating ? number_format($lead->rating, 1) : '-' }}@if($lead->reviews_count) <span style="color:var(--muted)">({{ $lead->reviews_count }})</span>@endif</td>
          <td>
            <form method="POST" action="{{ route('admin.leads.status', $lead) }}" style="display:flex;gap:8px;align-items:center">
              @csrf
              @method('PUT')
              <span class="chip {{ $chipMap[$lead->status] ?? 'chip-c' }}">{{ $lead->statusLabel() }}</span>
              <select class="input" name="status" onchange="this.form.submit()" style="max-width:150px">
                @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </form>
          </td>
          <td>{{ $lead->contacted_at?->toDateString() ?: '-' }}</td>
          <td>{{ $lead->follow_up_at?->toDateString() ?: '-' }}</td>
          <td style="white-space:nowrap">
            <a class="act-btn" href="{{ route('admin.leads.edit', $lead) }}">Edit</a>
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" style="display:inline" data-confirm="Remove this lead?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form>
          </td>
        </tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted)">No leads match. Add one manually or adjust the filters.</td></tr>
        @endforelse
      </table></div></div>
      <div style="margin-top:12px">{{ $leads->links() }}</div>

@endsection
