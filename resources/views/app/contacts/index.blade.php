@extends('layouts.app')
@section('title', 'Contacts - Mizan')
@section('content')
@php
  $title = $type === 'Customer' ? 'Customers' : ($type === 'Supplier' ? 'Vendors' : 'Contacts');
  $base = $type ? ['type' => $type] : [];
@endphp
      <div class="page-head"><div><h2>{{ $title }}</h2><p>{{ $type === 'Customer' ? 'Everyone you sell to, with VAT numbers and open receivables.' : ($type === 'Supplier' ? 'Everyone you buy from, with VAT numbers and open payables.' : 'Customers and suppliers, with VAT numbers and open balances.') }}</p></div><div class="sp"></div>
        <a class="btn btn-line btn-sm" href="{{ route('app.contacts.export', $base) }}">Export CSV</a>
        <a class="btn btn-o btn-sm" href="{{ route('app.contacts.create', $base) }}">+ New {{ $type === 'Customer' ? 'customer' : ($type === 'Supplier' ? 'vendor' : 'contact') }}</a>
      </div>
      <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;align-items:center">
        <a class="btn btn-sm {{ !$type ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index') }}">All contacts</a>
        <a class="btn btn-sm {{ $type === 'Customer' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', ['type' => 'Customer']) }}">Customers</a>
        <a class="btn btn-sm {{ $type === 'Supplier' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', ['type' => 'Supplier']) }}">Vendors</a>
        <span style="flex:1"></span>
        <a class="btn btn-sm {{ !$view ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', $base) }}">All</a>
        <a class="btn btn-sm {{ $view === 'active' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', $base + ['view' => 'active']) }}">Active</a>
        <a class="btn btn-sm {{ $view === 'inactive' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', $base + ['view' => 'inactive']) }}">Inactive</a>
        @if($type !== 'Supplier')<a class="btn btn-sm {{ $view === 'overdue' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', $base + ['view' => 'overdue']) }}">Overdue</a>
        <a class="btn btn-sm {{ $view === 'unpaid' ? 'btn-o' : 'btn-line' }}" href="{{ route('app.contacts.index', $base + ['view' => 'unpaid']) }}">Unpaid</a>@endif
      </div>
      <form method="GET" action="{{ route('app.contacts.index') }}" style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap">
        @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        @if($view)<input type="hidden" name="view" value="{{ $view }}">@endif
        <input type="text" name="q" value="{{ $q }}" placeholder="Search in {{ $title }} by name or email" style="flex:1;min-width:220px">
        <button class="btn btn-line btn-sm" type="submit">Search</button>
        @if($q)<a class="btn btn-line btn-sm" href="{{ route('app.contacts.index', $base) }}">Clear</a>@endif
      </form>
      <form method="POST" action="{{ route('app.contacts.bulk') }}" id="bulkForm">@csrf
      <div style="display:flex;gap:8px;margin-bottom:14px;align-items:center;flex-wrap:wrap">
        <select name="bulk_action" style="max-width:230px"><option value="">Bulk actions</option><option value="activate">Mark as Active</option><option value="inactivate">Mark as Inactive</option><option value="delete">Delete</option></select>
        <button class="btn btn-line btn-sm" type="submit">Apply to selected</button>
        <span style="flex:1"></span>
        <span style="color:var(--muted);font-size:13px">{{ $contacts->count() }} {{ strtolower($title) }}</span>
      </div>
      </form>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th style="width:34px"><input type="checkbox" id="checkAll" style="width:19px;height:19px"></th><th>Name</th>@if(!$type)<th>Type</th>@endif<th>Email</th><th>Work phone</th><th>{{ $type === 'Supplier' ? 'Payables' : 'Receivables' }}</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        @forelse($contacts as $c)
        <tr>
          <td><input type="checkbox" name="ids[]" value="{{ $c['id'] }}" class="row-check" form="bulkForm" style="width:19px;height:19px"></td>
          <td><a href="{{ route('app.contacts.show', $c['name']) }}"><b>{{ $c['display'] }}</b></a>@if($c['overdue']) <span class="chip chip-o">Overdue</span>@endif</td>
          @if(!$type)<td>{{ $c['type'] }}</td>@endif
          <td>{{ $c['email'] }}</td>
          <td>{{ $c['phone'] }}</td>
          <td class="num">SAR {{ number_format($c['balance'], 2) }}</td>
          <td>{{ $c['status'] }}</td>
          <td style="white-space:nowrap;text-align:right"><a class="act-btn" href="{{ route('app.contacts.show', $c['name']) }}">View</a> <a class="act-btn" href="{{ route('app.contacts.edit', $c['name']) }}">Edit</a> <form method="POST" action="{{ route('app.contacts.destroy', $c['name']) }}" style="display:inline" data-confirm="Delete this contact? Documents already issued keep their saved copy of the name where the database allows it.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td>
        </tr>
        @empty
        <tr><td colspan="8" style="color:var(--muted)">No {{ strtolower($title) }} match this view yet.</td></tr>
        @endforelse
      </table></div></div>
      <div class="card" style="margin-top:18px">
        <h3>Import {{ strtolower($title) }} from CSV</h3>
        <p style="color:var(--muted)">Columns: Name, Type, VAT Number, Email, Work Phone, Mobile, City, District, Street, Building Number, Postal Code. Contacts with a name that already exists are skipped. Export above gives you the same format.</p>
        <form method="POST" action="{{ route('app.contacts.import') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">@csrf
          <input type="file" name="file" accept=".csv" required style="max-width:340px">
          <button class="btn btn-o btn-sm" type="submit">Import</button>
        </form>
      </div>
      <script>
      (function(){
        var all = document.getElementById('checkAll');
        if (all) all.addEventListener('change', function(){
          document.querySelectorAll('.row-check').forEach(function(cb){ cb.checked = all.checked; });
        });
      })();
      </script>

      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
