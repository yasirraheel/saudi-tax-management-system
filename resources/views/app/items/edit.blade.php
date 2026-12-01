@extends('layouts.app')
@section('title', 'Edit item - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit item</h2><p>Changes apply to new documents. Documents already saved keep their lines as they were.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.items.update', $item->id) }}">@csrf @method('PUT')
@include('app.items._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.items.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'items'])
@endsection
