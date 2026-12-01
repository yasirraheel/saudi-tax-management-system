@extends('layouts.app')
@section('title', 'Taxes - Mizan')
@section('content')

      <div class="page-head"><div><h2>Taxes</h2><p>Every tax your company charges or pays. These taxes appear in the VAT treatment dropdown on invoices, bills and expenses.</p></div><a class="btn btn-green" href="{{ route('app.taxes.create') }}">+ Add tax</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Tax</th><th>Rate</th><th>Type</th><th>Used on</th><th>Status</th><th></th></tr>
        @foreach($taxes as $t)
        <tr><td><b>{{ $t['name'] }}</b>@if($t['default']) <span class="chip cg">Default</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($t['rate'], 2), '0'), '.') }}%</td><td>{{ ['standard' => 'Standard rated', 'zero' => 'Zero rated', 'exempt' => 'Exempt'][$t['category']] }}</td><td class="num">{{ $t['docs'] }} documents</td><td>@if($t['active'])<span class="chip cg">Active</span>@else<span class="chip cr">Off</span>@endif</td><td class="num"><a href="{{ route('app.taxes.edit', $t['id']) }}">Edit</a></td></tr>
        @endforeach
      </table></div></div>

@endsection
