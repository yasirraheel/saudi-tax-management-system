@extends('layouts.app')
@section('title', ($contact->display_name ?: $contact->name) . ' - Mizan')
@section('content')
@php
  $isCustomer = $contact->isCustomerSide();
  $fmt = fn ($n) => 'SAR ' . number_format((float) $n, 2);
  $addr = fn ($prefix = '') => collect([
      $prefix === '' ? $contact->attention : $contact->shipping_attention,
      $prefix === '' ? $contact->building_number : $contact->shipping_building_number,
      $prefix === '' ? $contact->street : $contact->shipping_street,
      $prefix === '' ? $contact->district : $contact->shipping_district,
      $prefix === '' ? $contact->city : $contact->shipping_city,
      $prefix === '' ? $contact->state : $contact->shipping_state,
      $prefix === '' ? $contact->country : $contact->shipping_country,
      $prefix === '' ? $contact->postal_code : $contact->shipping_postal_code,
  ])->filter()->implode(', ');
@endphp
      <div class="page-head"><div><h2>{{ $contact->display_name ?: $contact->name }} <span class="chip {{ ($contact->status ?? 'Active') === 'Active' ? 'chip-c' : 'chip-o' }}">{{ strtoupper($contact->status ?? 'Active') }}</span></h2><p>{{ $contact->type }}{{ $contact->entity_type ? ' · ' . $contact->entity_type : '' }} · {{ $contact->tax_treatment ?? '' }} · Payment due period: {{ $contact->payment_terms }}</p></div><div class="sp"></div>
        <a class="btn btn-o btn-sm" href="{{ route('app.contacts.edit', $contact->name) }}">Edit</a>
        <form method="POST" action="{{ route('app.contacts.toggle', $contact->name) }}" style="display:inline">@csrf<button class="btn btn-line btn-sm" type="submit">{{ ($contact->status ?? 'Active') === 'Active' ? 'Mark as Inactive' : 'Mark as Active' }}</button></form>
        <a class="btn btn-line btn-sm" href="{{ route('app.contacts.index', ['type' => $contact->type === 'Supplier' ? 'Supplier' : 'Customer']) }}">Back to list</a>
      </div>

      <div class="kpis">
        <div class="kpi"><div class="lbl">{{ $isCustomer ? 'Outstanding receivables' : 'Outstanding payables' }}</div><div class="val num">{{ $fmt($outstanding) }}</div><div class="sub">Including opening balance of {{ $fmt($contact->opening_balance) }}</div></div>
        <div class="kpi"><div class="lbl">Unused credits</div><div class="val num">{{ $fmt($unusedCredits) }}</div><div class="sub">Open credit notes not yet applied</div></div>
        <div class="kpi"><div class="lbl">Currency</div><div class="val num">{{ $contact->currency }}</div><div class="sub">{{ $contact->language }} · Portal {{ $contact->portal_enabled ? 'enabled' : 'disabled' }}</div></div>
        <div class="kpi"><div class="lbl">VAT number</div><div class="val num" style="font-size:19px">{{ $contact->vat_number ?: 'Not set' }}</div><div class="sub">{{ $contact->supply_place ?: 'Place of supply not set' }}</div></div>
      </div>

      <div class="card">
        <div class="tabs" data-tabs>
          <button type="button" class="tab-btn on" data-tab="overview">Overview</button>
          <button type="button" class="tab-btn" data-tab="transactions">Transactions</button>
          <button type="button" class="tab-btn" data-tab="statement">Statement</button>
        </div>

        <div data-pane="overview">
          <div class="grid2">
            <div>
              <h4>Billing address</h4>
              <p>{{ $addr('') ?: 'No billing address yet.' }}</p>
              <h4 style="margin-top:16px">Shipping address</h4>
              <p>{{ $addr('s') ?: 'No shipping address.' }}</p>
              @foreach($contact->addresses as $a)
              <div style="border-top:1px solid var(--line);padding-top:10px;margin-top:10px">
                <p><b>{{ $a->label ?: 'Additional address' }}</b><br>{{ collect([$a->attention, $a->building_number, $a->street, $a->district, $a->city, $a->state, $a->country, $a->zip])->filter()->implode(', ') }}
                <form method="POST" action="{{ route('app.contacts.addresses.destroy', [$contact->name, $a->id]) }}" style="display:inline" data-confirm="Remove this address?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Remove</button></form></p>
              </div>
              @endforeach
              <details style="margin-top:14px"><summary style="cursor:pointer;font-weight:600">Add additional address</summary>
                <form method="POST" action="{{ route('app.contacts.addresses.store', $contact->name) }}" style="margin-top:12px">@csrf
                  <div class="grid2">
                    <div class="field"><label>Label</label><input type="text" name="label" placeholder="For example: Warehouse"></div>
                    <div class="field"><label>Attention</label><input type="text" name="attention"></div>
                  </div>
                  <div class="grid3">
                    <div class="field"><label>Country</label><input type="text" name="country" value="Saudi Arabia"></div>
                    <div class="field"><label>Building number</label><input type="text" name="building_number"></div>
                    <div class="field"><label>Street</label><input type="text" name="street"></div>
                  </div>
                  <div class="grid3">
                    <div class="field"><label>Additional number</label><input type="text" name="additional_number"></div>
                    <div class="field"><label>District</label><input type="text" name="district"></div>
                    <div class="field"><label>City</label><input type="text" name="city"></div>
                  </div>
                  <div class="grid3">
                    <div class="field"><label>State</label><input type="text" name="state"></div>
                    <div class="field"><label>ZIP code</label><input type="text" name="zip"></div>
                    <div class="field"><label>Phone</label><input type="text" name="phone"></div>
                  </div>
                  <div class="field"><label>Fax</label><input type="text" name="fax"></div>
                  <button class="btn btn-o btn-sm" type="submit">Add address</button>
                </form>
              </details>
            </div>
            <div>
              <h4>Other details</h4>
              <div class="tbl-wrap"><table class="data">
                <tr><td style="width:42%;color:var(--muted)">Primary contact</td><td>{{ collect([$contact->salutation, $contact->first_name, $contact->last_name])->filter()->implode(' ') ?: 'Not set' }}</td></tr>
                <tr><td style="color:var(--muted)">Email</td><td>{{ $contact->email ?: 'Not set' }}</td></tr>
                <tr><td style="color:var(--muted)">Work phone / Mobile</td><td>{{ $contact->phone ?: '' }}{{ $contact->mobile ? ' · ' . $contact->mobile : '' }}</td></tr>
                <tr><td style="color:var(--muted)">Designation / Department</td><td>{{ collect([$contact->designation, $contact->department])->filter()->implode(' / ') ?: 'Not set' }}</td></tr>
                <tr><td style="color:var(--muted)">Website</td><td>{{ $contact->website ?: 'Not set' }}</td></tr>
                <tr><td style="color:var(--muted)">{{ $contact->type === 'Supplier' ? 'Source of Supply' : 'Place of Supply' }}</td><td>{{ $contact->supply_place ?: 'Not set' }}</td></tr>
                @if($contact->type !== 'Supplier')
                <tr><td style="color:var(--muted)">Buyer ID</td><td>{{ $contact->buyer_id_type ? $contact->buyer_id_type . ': ' . $contact->buyer_id_value : 'Not set' }}</td></tr>
                @endif
                <tr><td style="color:var(--muted)">{{ $contact->type === 'Supplier' ? 'Accounts Payable' : 'Accounts Receivable' }}</td><td>{{ $contact->ledgerAccount->name ?? 'Default account' }}</td></tr>
                @if($contact->tags)<tr><td style="color:var(--muted)">Reporting tags</td><td>{{ $contact->tags }}</td></tr>@endif
                @if(is_array($contact->custom_fields))
                  @foreach($contact->custom_fields as $k => $val)
                  <tr><td style="color:var(--muted)">{{ $k }}</td><td>{{ $val }}</td></tr>
                  @endforeach
                @endif
                <tr><td style="color:var(--muted)">Record</td><td>Created {{ $contact->created_at?->format('d M Y') }}</td></tr>
              </table></div>
              <h4 style="margin-top:16px">Contact persons</h4>
              @forelse($contact->persons as $p)
                <p><b>{{ $p->fullName() }}</b>{{ $p->email ? ' · ' . $p->email : '' }}{{ $p->work_phone ? ' · ' . $p->work_phone : '' }}</p>
              @empty
                <p style="color:var(--muted)">No contact persons found.</p>
              @endforelse
              @if($contact->remarks)<h4 style="margin-top:16px">Remarks</h4><p>{{ $contact->remarks }}</p>@endif
            </div>
          </div>
        </div>

        <div data-pane="transactions" hidden>
          @if($invoices->count())
<h4>Invoices</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Invoice#</th><th>Status</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance due</th></tr>
@foreach($invoices as $i)<tr><td>{{ $i->date->format('d M Y') }}</td><td><a href="{{ route('app.sales.show', $i->number) }}"><b>{{ $i->number }}</b></a></td><td>{{ $i->status }}</td><td class="num" style="text-align:right">{{ number_format($i->gross, 2) }}</td><td class="num" style="text-align:right">{{ number_format($i->balanceDue(), 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($bills->count())
<h4 style="margin-top:16px">Bills</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Bill#</th><th>Status</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance due</th></tr>
@foreach($bills as $b)<tr><td>{{ $b->date->format('d M Y') }}</td><td><a href="{{ route('app.purchases.show', $b->number) }}"><b>{{ $b->number }}</b></a></td><td>{{ $b->status }}</td><td class="num" style="text-align:right">{{ number_format($b->gross, 2) }}</td><td class="num" style="text-align:right">{{ number_format($b->balanceDue(), 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($payments->count())
<h4 style="margin-top:16px">Payments</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Type</th><th>Mode</th><th>Reference</th><th style="text-align:right">Amount</th></tr>
@foreach($payments as $p)<tr><td>{{ $p->date->format('d M Y') }}</td><td>{{ $p->type === 'received' ? 'Received' : 'Made' }}</td><td>{{ $p->mode }}</td><td>{{ $p->reference }}</td><td class="num" style="text-align:right">{{ number_format($p->amount, 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($quotes->count())
<h4 style="margin-top:16px">Quotes</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Quote#</th><th>Status</th><th style="text-align:right">Amount</th></tr>
@foreach($quotes as $qt)<tr><td>{{ $qt->date->format('d M Y') }}</td><td><b>{{ $qt->number }}</b></td><td>{{ $qt->status }}</td><td class="num" style="text-align:right">{{ number_format($qt->gross, 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($challans->count())
<h4 style="margin-top:16px">Delivery Challans</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Challan#</th><th>Status</th><th style="text-align:right">Amount</th></tr>
@foreach($challans as $ch)<tr><td>{{ $ch->date->format('d M Y') }}</td><td><b>{{ $ch->number }}</b></td><td>{{ $ch->status }}</td><td class="num" style="text-align:right">{{ number_format($ch->gross, 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($creditNotes->count())
<h4 style="margin-top:16px">Credit Notes</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Credit Note#</th><th>Status</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance</th></tr>
@foreach($creditNotes as $cn)<tr><td>{{ $cn->date->format('d M Y') }}</td><td><b>{{ $cn->number }}</b></td><td>{{ $cn->status }}</td><td class="num" style="text-align:right">{{ number_format($cn->gross, 2) }}</td><td class="num" style="text-align:right">{{ number_format($cn->balance(), 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($vendorCredits->count())
<h4 style="margin-top:16px">Vendor Credits</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Credit#</th><th>Status</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance</th></tr>
@foreach($vendorCredits as $vc)<tr><td>{{ $vc->date->format('d M Y') }}</td><td><b>{{ $vc->number }}</b></td><td>{{ $vc->status }}</td><td class="num" style="text-align:right">{{ number_format($vc->gross, 2) }}</td><td class="num" style="text-align:right">{{ number_format($vc->balance(), 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if($expenses->count())
<h4 style="margin-top:16px">Expenses</h4><div class="tbl-wrap"><table class="data"><tr><th>Date</th><th>Category</th><th>Status</th><th style="text-align:right">Amount</th></tr>
@foreach($expenses as $e)<tr><td>{{ $e->date->format('d M Y') }}</td><td>{{ $e->category }}</td><td>{{ $e->status }}</td><td class="num" style="text-align:right">{{ number_format($e->amount, 2) }}</td></tr>
@endforeach</table></div>
@endif
          @if(!$invoices->count() && !$bills->count() && !$payments->count() && !$quotes->count() && !$challans->count() && !$creditNotes->count() && !$vendorCredits->count() && !$expenses->count())
          <p style="color:var(--muted)">No transactions yet for this contact.</p>
          @endif
        </div>

        <div data-pane="statement" hidden>
          <div class="tbl-wrap"><table class="data">
            <tr><th>Date</th><th>Details</th><th style="text-align:right">Debit</th><th style="text-align:right">Credit</th><th style="text-align:right">Balance</th></tr>
            @forelse($statement as $r)
            <tr><td>{{ \Carbon\Carbon::parse($r['date'])->format('d M Y') }}</td><td>{{ $r['label'] }}</td><td class="num" style="text-align:right">{{ $r['debit'] ? number_format($r['debit'], 2) : '' }}</td><td class="num" style="text-align:right">{{ $r['credit'] ? number_format($r['credit'], 2) : '' }}</td><td class="num" style="text-align:right">{{ number_format($r['balance'], 2) }}</td></tr>
            @empty
            <tr><td colspan="5" style="color:var(--muted)">Nothing on the statement yet.</td></tr>
            @endforelse
          </table></div>
          <p style="color:var(--muted);margin-top:10px">Balance due: <b>{{ $fmt($outstanding) }}</b>. Use your browser print to save this statement as a PDF.</p>
        </div>
      </div>

      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
