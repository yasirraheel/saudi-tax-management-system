@extends('layouts.app')
@section('title', 'Edit challan '.$challan->number.' - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit challan {{ $challan->number }}</h2><p>Totals are recalculated from the lines when you save.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.challans.update', $challan->number) }}">@csrf @method('PUT')
@include('app.challans._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.challans.show', $challan->number) }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'challans'])
@endsection
