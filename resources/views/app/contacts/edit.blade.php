@extends('layouts.app')
@section('title', 'Edit contact - Mizan')
@section('content')
      <div class="page-head"><div><h2>Edit contact</h2><p>{{ $contact->display_name ?: $contact->name }} · {{ $contact->type }} · {{ $contact->status ?? 'Active' }}</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.contacts.show', $contact->name) }}">View contact</a></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.contacts.update', $contact->name) }}">
        @csrf
        @method('PUT')
        @include('app.contacts._form')
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"><button class="btn btn-o" type="submit">Save contact</button><a class="btn btn-line" href="{{ route('app.contacts.show', $contact->name) }}">Cancel</a></div>
      </form>
      </div>

      @include('app.partials.module-guide', ['guide' => 'contacts'])
@endsection
