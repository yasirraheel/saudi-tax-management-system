@extends('layouts.app')
@section('title', ($account ? 'Edit account' : 'Add account').' - Chart - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $account ? 'Edit account' : 'Add account' }}</h2><p>Your own accounts sit next to the Saudi defaults and work in journals straight away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ $account ? route('app.accounting.accounts.update', $account->id) : route('app.accounting.accounts.store') }}">@csrf @if($account) @method('PUT') @endif
        <div class="grid2">
          <div class="field"><label>Account name</label><input name="name" required value="{{ old('name', $account->name ?? '') }}" placeholder="e.g. Vehicle Expenses"></div>
          <div class="field"><label>Type</label><select name="type">@foreach($types as $t)<option {{ ($account->type ?? 'Expense') === $t ? 'selected' : '' }}>{{ $t }}</option>@endforeach</select></div>
        </div>
        <div class="field"><label>Detail (optional)</label><input name="detail" value="{{ old('detail', $account->detail ?? '') }}" placeholder="e.g. Expense, Other Current Asset"></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">{{ $account ? 'Save changes' : 'Add account' }}</button><a class="btn btn-line" href="{{ route('app.accounting.accounts') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'chart'])
@endsection
