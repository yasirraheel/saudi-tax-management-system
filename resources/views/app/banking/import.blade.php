@extends('layouts.app')
@section('title', 'Import statement - Mizan')
@section('content')

      <div class="page-head"><div><h2>Import statement</h2><p>{{ $account->bank_name }} · Upload a CSV statement from your bank. Lines land as Uncategorized and only join the books when you categorize or match them, the Zoho way.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.banking.import.process', $account->id) }}" enctype="multipart/form-data">@csrf
        <div class="field"><label>Statement file (CSV)</label><input type="file" name="statement" accept=".csv,.txt" required></div>
        <p style="color:var(--muted);font-size:13px">Works with a header row (Date, Description, Amount, or separate Debit and Credit columns) or a plain three column file: date, description, signed amount. Money out can be negative amounts or the Debit column.</p>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Import statement</button><a class="btn btn-line" href="{{ route('app.banking.show', $account->id) }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
