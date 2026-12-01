@extends('layouts.app')
@section('title', 'Edit budget - Mizan')
@section('content')
      <div class="page-head"><div><h2>Edit budget</h2><p>{{ $budget->name }}</p></div></div>
      <form class="card" method="post" action="{{ route('app.budgets.update', $budget->id) }}" style="padding:22px">
        @csrf @method('put')
        @include('app.budgets._form')
        <div style="display:flex;gap:10px;margin-top:18px"><button class="btn btn-green">Save changes</button><a class="btn btn-line" href="{{ route('app.budgets.show', $budget->id) }}">Cancel</a></div>
      </form>
      @include('app.partials.module-guide', ['guide' => 'budgets'])
@endsection
