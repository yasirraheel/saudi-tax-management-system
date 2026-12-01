@extends('layouts.app')
@section('title', 'New invoice - Mizan')
@section('content')

      <div class="page-head"><div><h2>New invoice</h2><p>Add lines, pick the tax per line, and the totals work themselves out, the Zoho way.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.sales.store') }}">@csrf
@include('app.sales._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit" name="action" value="send">Save and Send</button><button class="btn btn-line" type="submit" name="action" value="draft">Save as Draft</button><a class="btn btn-line" href="{{ route('app.sales.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'sales'])
@endsection
