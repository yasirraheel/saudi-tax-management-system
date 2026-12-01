@extends('layouts.app')
@section('title', 'Budgets - Mizan')
@section('content')
      <div class="page-head"><div><h2>Budgets</h2><p>Yearly plans per account. Open one to see its figures, or run Budget vs Actuals from Reports.</p></div>
        <a class="btn btn-green" href="{{ route('app.budgets.create') }}">New budget</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Budget</th><th class="num">Fiscal year</th><th>Period</th><th class="num">Accounts planned</th><th class="num">Total planned</th><th></th></tr>
        @forelse($budgets as $b)
          <tr>
            <td><b>{{ $b->name }}</b></td>
            <td class="num">{{ $b->fiscal_year }}</td>
            <td>{{ $b->period }}</td>
            <td class="num">{{ count($b->amounts ?? []) }}</td>
            <td class="num">SAR {{ number_format(collect($b->amounts ?? [])->sum(fn ($row) => array_sum($row)), 2) }}</td>
            <td class="act-btn"><a class="btn btn-line btn-sm" href="{{ route('app.budgets.show', $b->id) }}">Open</a> <a class="btn btn-line btn-sm" href="{{ route('app.budgets.edit', $b->id) }}">Edit</a></td>
          </tr>
        @empty
          <tr><td colspan="6" class="muted" style="text-align:center;padding:26px">No budgets yet. Create the first one.</td></tr>
        @endforelse
      </table></div></div>
      @include('app.partials.module-guide', ['guide' => 'budgets'])
@endsection
