@extends('layouts.app')
@section('title', 'Edit recurring profile - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit {{ $profile->name }}</h2><p>{{ $profile->typeLabel() }} · {{ $profile->occurrences_done }} run(s) so far.@if($profile->occurrences_done > 0) The start date no longer moves the next run, the schedule continues from {{ $profile->next_run_on->format('d M Y') }}.@endif</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.recurring.update', $profile->id) }}">@csrf @method('PUT')
@include('app.recurring._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.recurring.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'recurring'])
@endsection
