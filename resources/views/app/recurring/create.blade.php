@extends('layouts.app')
@section('title', 'New recurring profile - Mizan')
@section('content')

      <div class="page-head"><div><h2>New recurring profile</h2><p>Set it once. Mizan creates the invoice, bill or expense on schedule, as a draft for documents and posted for expenses.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.recurring.store') }}">@csrf
@include('app.recurring._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Create profile</button><a class="btn btn-line" href="{{ route('app.recurring.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'recurring'])
@endsection
