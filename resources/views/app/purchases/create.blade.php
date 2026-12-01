@extends('layouts.app')
@section('title', 'New bill - Mizan')
@section('content')

      <div class="page-head"><div><h2>New bill</h2><p>Bill lines use the item cost prices. The input VAT works itself out per line.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.purchases.store') }}">@csrf
@include('app.purchases._form')
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit" name="action" value="open">Save as Open</button><button class="btn btn-line" type="submit" name="action" value="draft">Save as Draft</button><a class="btn btn-line" href="{{ route('app.purchases.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'purchases'])
@endsection
