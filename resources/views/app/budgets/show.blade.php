@extends('layouts.app')
@section('title', $budget->name.' - Mizan')
@section('content')
      <div class="page-head"><div><h2>{{ $budget->name }}</h2><p>Fiscal year {{ $budget->fiscal_year }} · {{ $budget->period }}</p></div>
        <div style="display:flex;gap:10px"><a class="btn btn-line" href="{{ route('app.budgets.edit', $budget->id) }}">Edit</a><a class="btn btn-blue" href="{{ route('app.reports.show', 'budget-vs-actuals') }}">Budget vs Actuals</a></div></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Account</th><th>Type</th><th class="num">Planned for the year</th></tr>
        @foreach($accounts as $a)
          @if($budget->totalFor($a->id) != 0)
            <tr><td>{{ $a->name }}</td><td>{{ $a->type }}</td><td class="num">SAR {{ number_format($budget->totalFor($a->id), 2) }}</td></tr>
          @endif
        @endforeach
      </table></div></div>
      @include('app.partials.module-guide', ['guide' => 'budgets'])
@endsection
