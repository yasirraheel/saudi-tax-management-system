@extends('layouts.app')
@section('title', 'Edit expense - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit expense {{ $expense->number }}</h2><p>Amounts, accounts and the bank line are recalculated when you save.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.expenses.update', $expense->number) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('app.expenses._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.expenses.index') }}">Cancel</a></div>
      </form>
      </div>

      @include('app.partials.module-guide', ['guide' => 'expenses'])
@endsection
