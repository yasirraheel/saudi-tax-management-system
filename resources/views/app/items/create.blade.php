@extends('layouts.app')
@section('title', 'New item - Mizan')
@section('content')

      <div class="page-head"><div><h2>New item</h2><p>It becomes available on invoice, bill and credit note forms right away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.items.store') }}">@csrf
@include('app.items._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save item</button><a class="btn btn-line" href="{{ route('app.items.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'items'])
@endsection
