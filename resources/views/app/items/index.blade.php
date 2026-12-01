@extends('layouts.app')
@section('title', 'Items - Mizan')
@section('content')
      <div class="page-head"><div><h2>Items</h2><p>The goods and services you buy and sell. Picking an item on an invoice or bill fills its price and its tax for you.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.items.create') }}">+ New item</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Items</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">In your catalogue</div></div>
        <div class="kpi"><div class="lbl">Goods</div><div class="val num">{{ $stats['goods'] }}</div><div class="sub">Products you sell or stock</div></div>
        <div class="kpi"><div class="lbl">Services</div><div class="val num">{{ $stats['services'] }}</div><div class="sub">Work you charge for</div></div>
      </div>
      <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;align-items:center">
        <a class="btn btn-sm {{ !$view ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index') }}">All Items</a>
        <a class="btn btn-sm {{ $view === 'active' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index', ['view' => 'active']) }}">Active</a>
        <a class="btn btn-sm {{ $view === 'inactive' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index', ['view' => 'inactive']) }}">Inactive</a>
        <a class="btn btn-sm {{ $view === 'sales' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index', ['view' => 'sales']) }}">Sales</a>
        <a class="btn btn-sm {{ $view === 'purchases' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index', ['view' => 'purchases']) }}">Purchases</a>
        <a class="btn btn-sm {{ $view === 'services' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.items.index', ['view' => 'services']) }}">Services</a>
        <span style="flex:1"></span>
        <form method="GET" action="{{ route('app.items.index') }}" style="display:flex;gap:8px">
          @if($view)<input type="hidden" name="view" value="{{ $view }}">@endif
          <input type="text" name="q" value="{{ $q }}" placeholder="Search items" style="min-width:190px">
          <button class="btn btn-line btn-sm" type="submit">Search</button>
        </form>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Name</th><th>Purchase description</th><th>Purchase rate</th><th>Description</th><th>Rate</th><th>Usage unit</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        @forelse($items as $item)
        <tr><td><a href="{{ route('app.items.show', $item->id) }}"><b>{{ $item->name }}</b></a>@if($item->name_ar)<br><span style="color:var(--muted)">{{ $item->name_ar }}</span>@endif</td><td>{{ Str::limit($item->purchase_description ?? '', 40) }}</td><td class="num">{{ $item->cost_price !== null ? 'SAR '.number_format($item->cost_price, 2) : '' }}</td><td>{{ Str::limit($item->description ?? '', 40) }}</td><td class="num">SAR {{ number_format($item->selling_price, 2) }}</td><td>{{ $item->unit ?? '' }}</td><td>@if($item->is_active)<span class="chip cg">Active</span>@else<span class="chip cr">Inactive</span>@endif</td><td style="white-space:nowrap;text-align:right"><a class="act-btn" href="{{ route('app.items.show', $item->id) }}">View</a> <a class="act-btn" href="{{ route('app.items.edit', $item->id) }}">Edit</a> <form method="POST" action="{{ route('app.items.destroy', $item->id) }}" style="display:inline" data-confirm="Delete this item? Documents already using it keep their saved lines.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No items match this view yet. Add an item and it will appear on every invoice and bill form.</td></tr>
        @endforelse
      </table></div></div>

      @include('app.partials.module-guide', ['guide' => 'items'])
@endsection
