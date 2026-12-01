@extends('layouts.app')
@section('title', ($account ? 'Edit account' : 'Add account').' - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $account ? 'Edit account' : 'Add account' }}</h2><p>{{ $account ? 'The balance is not edited here: it only moves through transactions and payments, so it always adds up.' : 'The opening balance is where the books start for this account.' }}</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ $account ? route('app.banking.update', $account->id) : route('app.banking.store') }}">@csrf @if($account) @method('PUT') @endif
        <div class="grid2">
          <div class="field"><label>Account name</label><input name="bank_name" required value="{{ old('bank_name', $account->bank_name ?? '') }}" placeholder="e.g. Al Rajhi Bank"></div>
          <div class="field"><label>Type</label><select name="type">@foreach(['Bank', 'Credit Card', 'Cash'] as $t)<option {{ ($account->type ?? 'Bank') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Last 4 digits (optional)</label><input name="account_last4" maxlength="4" value="{{ old('account_last4', $account->account_last4 ?? '') }}" placeholder="4417"></div>
          @if(!$account)<div class="field"><label>Opening balance (SAR)</label><input type="number" step="0.01" name="opening_balance" required value="0"></div>@endif
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">{{ $account ? 'Save changes' : 'Add account' }}</button><a class="btn btn-line" href="{{ route('app.banking.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
