@extends('layouts.admin')
@section('title', $lead->business_name . ' - Lead - Mizan Admin')
@section('content')
      <div class="page-head"><div><h2>{{ $lead->business_name }}</h2><p>{{ collect([$lead->category, $lead->city])->filter()->join(' · ') ?: 'Lead detail' }}</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('admin.leads.index') }}">Back to leads</a><a class="btn btn-o btn-sm" href="{{ route('admin.leads.edit', $lead) }}">Edit lead</a></div>

      <div class="grid2">
        <div class="card">
          <h3>Contact</h3>
          <table class="data">
            <tr><th style="width:130px">Phone</th><td><span class="num">{{ $lead->phone }}</span></td></tr>
            <tr><th>WhatsApp</th><td>@if($lead->whatsappUrl())<a class="btn btn-o btn-sm" href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener">Open WhatsApp chat</a>@else - @endif</td></tr>
            <tr><th>Email</th><td>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else - @endif</td></tr>
            <tr><th>Website</th><td>@if($lead->website)<a href="{{ $lead->website }}" target="_blank" rel="noopener">{{ $lead->website }}</a>@else - @endif</td></tr>
            <tr><th>Google Maps</th><td>@if($lead->maps_url)<a class="btn btn-line btn-sm" href="{{ $lead->maps_url }}" target="_blank" rel="noopener">Open in Google Maps</a>@else - @endif</td></tr>
            <tr><th>Address</th><td>{{ $lead->address ?: '-' }}</td></tr>
          </table>
        </div>

        <div class="card">
          <h3>Pipeline</h3>
          <form method="POST" action="{{ route('admin.leads.status', $lead) }}" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin-bottom:12px">
            @csrf
            @method('PUT')
            <div class="field" style="flex:1;min-width:170px"><label>Status</label>
              <select class="input" name="status">
                @foreach($statuses as $key => $label)
                <option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <button class="btn btn-o" type="submit">Update status</button>
          </form>
          <table class="data">
            <tr><th style="width:130px">Contacted on</th><td>{{ $lead->contacted_at?->toDateString() ?: '-' }}</td></tr>
            <tr><th>Follow up on</th><td>{{ $lead->follow_up_at?->toDateString() ?: '-' }}</td></tr>
            <tr><th>Source</th><td>{{ $lead->source ?: '-' }}</td></tr>
            <tr><th>Added</th><td>{{ $lead->created_at?->toDateString() }}</td></tr>
          </table>
          <div style="margin-top:12px">
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" style="display:inline" data-confirm="Remove this lead?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete lead</button></form>
          </div>
        </div>
      </div>

      <div class="card" style="margin-top:14px">
        <h3>About this business</h3>
        @if($lead->description)
        <p style="white-space:pre-line">{{ $lead->description }}</p>
        @else
        <p style="color:var(--muted)">No description was published on this business's listing.</p>
        @endif
        @if($lead->services)
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          @foreach(array_filter(array_map('trim', explode(',', $lead->services))) as $service)
          <span class="chip chip-c">{{ $service }}</span>
          @endforeach
        </div>
        @endif
        <div class="grid3" style="margin-top:14px">
          <div class="field"><label>Rating</label><div>{{ $lead->rating ? number_format($lead->rating, 1) . ' / 5' : '-' }}</div></div>
          <div class="field"><label>Reviews</label><div>{{ $lead->reviews_count ?? '-' }}</div></div>
          <div class="field"><label>Category</label><div>{{ $lead->category ?: '-' }}</div></div>
        </div>
      </div>

      @if($lead->notes)
      <div class="card" style="margin-top:14px">
        <h3>Notes</h3>
        <p style="white-space:pre-line">{{ $lead->notes }}</p>
      </div>
      @endif

@endsection
