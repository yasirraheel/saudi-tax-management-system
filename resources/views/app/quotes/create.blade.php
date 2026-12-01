@extends('layouts.app')
@section('title', 'New quote - Mizan')
@section('content')

      <div class="page-head"><div><h2>New quote</h2><p>Price the job first. When the customer agrees, convert the quote to an invoice in one click.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.quotes.store') }}">@csrf
@include('app.quotes._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit" name="action" value="send">Save and Send</button><button class="btn btn-line" type="submit" name="action" value="draft">Save as Draft</button><a class="btn btn-line" href="{{ route('app.quotes.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'quotes'])
@endsection
