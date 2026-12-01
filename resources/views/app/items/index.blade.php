@extends('layouts.app')
@section('title', 'Items - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Items</h2><p>The goods and services you buy and sell. Picking an item on an invoice or bill fills its price for you.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.items.create') }}">+ New item</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Items</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">In your catalogue</div></div>
        <div class="kpi"><div class="lbl">Goods</div><div class="val num">{{ $stats['goods'] }}</div><div class="sub">Products you sell or stock</div></div>
        <div class="kpi"><div class="lbl">Services</div><div class="val num">{{ $stats['services'] }}</div><div class="sub">Work you charge for</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Name</th><th>Type</th><th>Unit</th><th>Purchase rate</th><th>Selling rate</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        @forelse($items as $item)
        <tr><td><b>{{ $item->name }}</b>@if($item->name_ar)<br><span style="color:var(--muted)">{{ $item->name_ar }}</span>@endif</td><td>{{ $item->type }}</td><td>{{ $item->unit ?? '' }}</td><td class="num">{{ $item->cost_price !== null ? 'SAR '.number_format($item->cost_price, 2) : '' }}</td><td class="num">SAR {{ number_format($item->selling_price, 2) }}</td><td>@if($item->is_active)<span class="chip cg">Active</span>@else<span class="chip cr">Off</span>@endif</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.items.edit', $item->id) }}">Edit</a> <form method="POST" action="{{ route('app.items.destroy', $item->id) }}" style="display:inline" data-confirm="Delete this item? Documents already using it keep their saved lines.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">No items yet. Add your first item and it will appear on every invoice and bill form.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'items'])
@endsection
