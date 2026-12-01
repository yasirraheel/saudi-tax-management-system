@extends('layouts.app')
@section('title', 'New delivery challan - Mizan')
@section('content')

      <div class="page-head"><div><h2>New delivery challan</h2><p>Goods leaving the store with paperwork. Convert it to an invoice when the delivery is billed.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.challans.store') }}">@csrf
@include('app.challans._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save as Draft</button><a class="btn btn-line" href="{{ route('app.challans.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'challans'])
@endsection
