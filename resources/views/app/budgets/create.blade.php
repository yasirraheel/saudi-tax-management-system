@extends('layouts.app')
@section('title', 'New budget - Mizan')
@section('content')
      <div class="page-head"><div><h2>New budget</h2><p>Plan the year per account, then watch Budget vs Actuals do the comparing.</p></div></div>
      <form class="card" method="post" action="{{ route('app.budgets.store') }}" style="padding:22px">
        @csrf
        @include('app.budgets._form')
        <div style="display:flex;gap:10px;margin-top:18px"><button class="btn btn-green">Create budget</button><a class="btn btn-line" href="{{ route('app.budgets.index') }}">Cancel</a></div>
      </form>
      @include('app.partials.module-guide', ['guide' => 'budgets'])
@endsection
