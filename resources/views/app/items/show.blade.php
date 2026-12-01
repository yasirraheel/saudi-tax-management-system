@extends('layouts.app')
@section('title', $item->name . ' - Mizan')
@section('content')
      <div class="page-head"><div><h2>{{ $item->name }} <span class="chip {{ $item->is_active ? 'chip-c' : 'chip-o' }}">{{ $item->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></h2><p>{{ $item->type }}{{ $item->is_digital_service ? ' · Digital service' : '' }}{{ $item->unit ? ' · per ' . $item->unit : '' }}{{ $item->name_ar ? ' · ' . $item->name_ar : '' }}</p></div><div class="sp"></div>
        <a class="btn btn-o btn-sm" href="{{ route('app.items.edit', $item->id) }}">Edit</a>
        <form method="POST" action="{{ route('app.items.clone', $item->id) }}" style="display:inline">@csrf<button class="btn btn-line btn-sm" type="submit">Clone item</button></form>
        <form method="POST" action="{{ route('app.items.toggle', $item->id) }}" style="display:inline">@csrf<button class="btn btn-line btn-sm" type="submit">{{ $item->is_active ? 'Mark as Inactive' : 'Mark as Active' }}</button></form>
        <a class="btn btn-line btn-sm" href="{{ route('app.items.index') }}">Back to items</a>
      </div>

      <div class="card">
        <div class="tabs" data-tabs>
          <button type="button" class="tab-btn on" data-tab="overview">Overview</button>
          <button type="button" class="tab-btn" data-tab="transactions">Transactions</button>
        </div>
        <div data-pane="overview">
          <div class="grid2">
            <div>
              <h4>Sales Information</h4>
              @if($item->sales_info)
              <div class="tbl-wrap"><table class="data">
                <tr><td style="width:42%;color:var(--muted)">Selling price</td><td class="num">SAR {{ number_format($item->selling_price, 2) }}</td></tr>
                <tr><td style="color:var(--muted)">Sales account</td><td>{{ $item->salesAccount->name ?? 'Sales (default)' }}</td></tr>
                <tr><td style="color:var(--muted)">Default tax</td><td>{{ $item->tax ? $item->tax->name . ' (' . rtrim(rtrim(number_format($item->tax->rate, 2), '0'), '.') . '%)' : 'None' }}</td></tr>
                <tr><td style="color:var(--muted)">Description</td><td>{{ $item->description ?: 'Not set' }}</td></tr>
              </table></div>
              @else<p style="color:var(--muted)">Sales information is switched off for this item.</p>@endif
            </div>
            <div>
              <h4>Purchase Information</h4>
              @if($item->purchase_info)
              <div class="tbl-wrap"><table class="data">
                <tr><td style="width:42%;color:var(--muted)">Cost price</td><td class="num">{{ $item->cost_price !== null ? 'SAR ' . number_format($item->cost_price, 2) : 'Not set' }}</td></tr>
                <tr><td style="color:var(--muted)">Purchase account</td><td>{{ $item->purchaseAccount->name ?? 'Cost of Goods Sold (default)' }}</td></tr>
                <tr><td style="color:var(--muted)">Preferred vendor</td><td>{{ $item->preferredVendor ? ($item->preferredVendor->display_name ?: $item->preferredVendor->name) : 'None' }}</td></tr>
                <tr><td style="color:var(--muted)">Description</td><td>{{ $item->purchase_description ?: 'Not set' }}</td></tr>
              </table></div>
              @else<p style="color:var(--muted)">Purchase information is switched off for this item.</p>@endif
            </div>
          </div>
          <p style="color:var(--muted);margin-top:14px">Item type: {{ $item->sales_info && $item->purchase_info ? 'Sales and Purchase item' : ($item->sales_info ? 'Sales item' : 'Purchase item') }} · Created {{ $item->created_at?->format('d M Y') }} · Tax preference: {{ $item->tax ? 'Taxable' : 'No default tax' }}</p>
        </div>
        <div data-pane="transactions" hidden>
          @if(count($transactions))
          <div class="tbl-wrap"><table class="data">
            <tr><th>Document</th><th>Number</th><th style="text-align:right">Quantity</th><th style="text-align:right">Rate</th><th style="text-align:right">Amount</th></tr>
            @foreach($transactions as $t)
            <tr><td>{{ $t['kind'] }}</td><td><b>{{ $t['number'] }}</b></td><td class="num" style="text-align:right">{{ rtrim(rtrim(number_format($t['quantity'], 2), '0'), '.') }}</td><td class="num" style="text-align:right">{{ number_format($t['rate'], 2) }}</td><td class="num" style="text-align:right">{{ number_format($t['amount'], 2) }}</td></tr>
            @endforeach
          </table></div>
          @else
          <p style="color:var(--muted)">No transactions for this item yet. It will appear here once it is used on an invoice, bill, quote or credit note.</p>
          @endif
        </div>
      </div>

      @include('app.partials.module-guide', ['guide' => 'items'])
@endsection
