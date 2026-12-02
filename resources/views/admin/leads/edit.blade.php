@extends('layouts.admin')
@section('title', 'Edit lead - Mizan Admin')
@section('content')
      <div class="page-head"><div><h2>Edit lead · {{ $lead->business_name }}</h2><p>Update the details and the pipeline stage.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.leads.update', $lead) }}">
        @csrf
        @method('PUT')
        @include('admin.leads._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('admin.leads.index') }}">Cancel</a></div>
      </form>
      </div>
@endsection
