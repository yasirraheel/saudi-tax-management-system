@extends('layouts.app')
@section('title', 'New project - Mizan')
@section('content')
      <div class="page-head"><div><h2>New project</h2><p>A project collects tasks, people and logged time for one customer job.</p></div></div>
      <form class="card form-card" method="post" action="{{ route('app.projects.store') }}">
        @csrf
        @include('app.projects._form')
        <div style="display:flex;gap:10px;margin-top:18px"><button class="btn btn-green">Create project</button><a class="btn btn-line" href="{{ route('app.projects.index') }}">Cancel</a></div>
      </form>
      @include('app.partials.module-guide', ['guide' => 'projects'])
@endsection
