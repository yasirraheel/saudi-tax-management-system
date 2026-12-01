@extends('layouts.app')
@section('title', 'Edit invoice - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit invoice {{ $invoice->number }}</h2><p>Line changes recalculate the net, VAT and total right away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.sales.update', $invoice->number) }}">@csrf @method('PUT')
@include('app.sales._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.sales.show', $invoice->number) }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'sales'])
@endsection
