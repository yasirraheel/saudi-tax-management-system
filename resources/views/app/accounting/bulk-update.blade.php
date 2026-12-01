@extends('layouts.app')
@section('title', 'Bulk Update - Mizan')
@section('content')
      <div class="page-head"><div><h2>Bulk Update</h2><p>Find a set of transactions, then change them all at once. Expenses move to a new account and re-post. Draft documents take a new tax on every line.</p></div></div>
      <form class="card" method="get" style="margin-bottom:16px">
        <input type="hidden" name="searched" value="1">
        <div class="grid3">
          <div class="field"><label>Transaction type</label><select name="type">@foreach(['expense' => 'Expenses', 'invoice' => 'Invoices (drafts)', 'bill' => 'Bills (drafts)', 'credit_note' => 'Credit Notes (drafts)', 'vendor_credit' => 'Vendor Credits (drafts)'] as $k => $label)<option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
          <div class="field"><label>Contact</label><select name="contact_id"><option value="">Any contact</option>@foreach($contacts as $c)<option value="{{ $c->id }}" {{ request('contact_id') == $c->id ? 'selected' : '' }}>{{ $c->display_name ?: $c->name }}</option>@endforeach</select></div>
          <div class="field"><label>Current account (expenses)</label><select name="account_id"><option value="">Any account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" {{ request('account_id') == $a->id ? 'selected' : '' }}>{{ $a->name }}</option>@endforeach</select></div>
        </div>
        <div class="grid4">
          <div class="field"><label>From date</label><input type="date" name="from" value="{{ request('from') }}"></div>
          <div class="field"><label>To date</label><input type="date" name="to" value="{{ request('to') }}"></div>
          <div class="field"><label>Amount from</label><input type="number" step="0.01" name="min" value="{{ request('min') }}"></div>
          <div class="field"><label>Amount to</label><input type="number" step="0.01" name="max" value="{{ request('max') }}"></div>
        </div>
        <button class="btn btn-blue">Find transactions</button>
      </form>
      @if(request('searched'))
      <form class="card" method="post" action="{{ route('app.accounting.bulk-apply') }}">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="tbl-wrap"><table class="data">
          <tr><th></th><th>Date</th><th>Number</th><th>Contact</th><th class="num">Amount</th><th>Status</th></tr>
          @forelse($matches as $m)
            <tr>
              <td><input type="checkbox" name="ids[]" value="{{ $m->id }}"></td>
              <td>{{ \Illuminate\Support\Carbon::parse($m->date)->format('d M Y') }}</td>
              <td>{{ $m->number }}</td>
              <td>{{ $m->contact->name ?? $m->vendor->name ?? $m->customer->name ?? ($m->paid_to ?? '') }}</td>
              <td class="num">SAR {{ number_format($m->gross, 2) }}</td>
              <td>{{ $m->status }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:22px">No transactions match those filters.</td></tr>
          @endforelse
        </table></div>
        @if($matches->count())
          @if($type === 'expense')
            <div class="grid2" style="margin-top:16px"><div class="field"><label>Move ticked expenses to account *</label><select name="new_account_id" required>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div></div>
          @else
            <div class="grid2" style="margin-top:16px"><div class="field"><label>Set this tax on every line *</label><select name="new_tax_id" required>@foreach($taxes as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div></div>
          @endif
          <button class="btn btn-green" style="margin-top:12px">Apply to ticked transactions</button>
        @endif
      </form>
      @endif
      @include('app.partials.module-guide', ['guide' => 'accounting'])
@endsection
