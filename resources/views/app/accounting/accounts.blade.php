@extends('layouts.app')
@section('title', 'Chart of Accounts - Mizan')
@section('content')

      <div class="page-head"><div><h2>Chart of Accounts</h2><p>Balances are live from the journal. Click any account to see its ledger line by line.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.accounting.accounts.create') }}">+ Add account</a></div>
      @foreach($types as $type)
      @if(($accounts[$type] ?? collect())->count() > 0)
      <div class="card" style="margin-bottom:16px"><h3 style="margin-top:0">{{ $type }}</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Account</th><th>Detail</th><th>Balance</th><th></th></tr>
        @foreach($accounts[$type] as $a)
        <tr><td><a href="{{ route('app.accounting.accounts.ledger', $a->id) }}"><b>{{ $a->name }}</b></a>@if($a->is_system) <span class="chip chip-n">System</span>@endif</td><td>{{ $a->detail }}</td><td class="num"><b>SAR {{ number_format($a->computedBalance, 2) }}</b></td><td class="num" style="white-space:nowrap"><a href="{{ route('app.accounting.accounts.edit', $a->id) }}">Edit</a>@if(!$a->is_system) · <form method="POST" action="{{ route('app.accounting.accounts.destroy', $a->id) }}" style="display:inline" onsubmit="return confirm('Delete account {{ $a->name }}?')">@csrf @method('DELETE')<button type="submit" style="background:none;border:0;padding:0;color:var(--cyan-d);cursor:pointer;font:inherit">Delete</button></form>@endif</td></tr>
        @endforeach
      </table></div></div>
      @endif
      @endforeach

@endsection
