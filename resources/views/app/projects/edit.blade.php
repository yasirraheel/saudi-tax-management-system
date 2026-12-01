@extends('layouts.app')
@section('title', 'Edit project - Mizan')
@section('content')
      <div class="page-head"><div><h2>Edit project</h2><p>{{ $project->name }}</p></div></div>
      <form class="card form-card" method="post" action="{{ route('app.projects.update', $project->id) }}">
        @csrf @method('put')
        @include('app.projects._form')
        <div style="display:flex;gap:10px;margin-top:18px"><button class="btn btn-green">Save changes</button><a class="btn btn-line" href="{{ route('app.projects.show', $project->id) }}">Cancel</a></div>
      </form>
      @include('app.partials.module-guide', ['guide' => 'projects'])
@endsection
