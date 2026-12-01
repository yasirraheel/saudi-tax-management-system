@extends('layouts.app')
@section('title', 'Edit bill - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit bill {{ $bill->number }}</h2><p>Line changes recalculate the net, VAT and total right away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.purchases.update', $bill->number) }}">@csrf @method('PUT')
@include('app.purchases._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.purchases.show', $bill->number) }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'purchases'])
@endsection
