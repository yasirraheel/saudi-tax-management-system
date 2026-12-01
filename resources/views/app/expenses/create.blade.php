@extends('layouts.app')
@section('title', 'New expense - Mizan')
@section('content')

      <div class="page-head"><div><h2>New expense</h2><p>Pick the expense account, split it with Itemize when one payment covers several kinds of cost, and attach the receipt so your accountant can verify the VAT.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.expenses.store') }}" enctype="multipart/form-data">
        @csrf
        @include('app.expenses._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px"><button class="btn btn-green" type="submit">Save expense</button><a class="btn btn-line" href="{{ route('app.expenses.index') }}">Cancel</a></div>
      </form>
      </div>

      @include('app.partials.module-guide', ['guide' => 'expenses'])
@endsection
