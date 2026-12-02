@extends('layouts.admin')
@section('title', 'Add lead - Mizan Admin')
@section('content')
      <div class="page-head"><div><h2>Add lead</h2><p>A business you want to approach for accounting or website work.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.leads.store') }}">
        @csrf
        @include('admin.leads._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save lead</button><a class="btn btn-line" href="{{ route('admin.leads.index') }}">Cancel</a></div>
      </form>
      </div>
@endsection
