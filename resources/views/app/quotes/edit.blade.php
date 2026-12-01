@extends('layouts.app')
@section('title', 'Edit quote '.$quote->number.' - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit quote {{ $quote->number }}</h2><p>Totals are recalculated from the lines when you save.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.quotes.update', $quote->number) }}">@csrf @method('PUT')
@include('app.quotes._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.quotes.show', $quote->number) }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'quotes'])
@endsection
