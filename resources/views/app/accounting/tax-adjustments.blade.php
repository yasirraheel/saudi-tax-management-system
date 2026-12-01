@extends('layouts.app')
@section('title', 'Tax Adjustments - Mizan')
@section('content')
      <div class="page-head"><div><h2>Tax Adjustments</h2><p>Adjustments live inside the VAT return itself: open the return, change a box, and the adjustment appears here. This page is the read only list of every adjustment and correction on your saved returns.</p></div>
        <a class="btn btn-blue" href="{{ route('app.vat.index') }}">Open the VAT return</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Period start</th><th>Reference</th><th class="num">Amount</th><th>Reason</th></tr>
        @forelse($rows as $row)
          <tr><td>{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') }}</td><td>{{ $row['ref'] }}</td><td class="num">SAR {{ number_format($row['amount'], 2) }}</td><td>{{ $row['reason'] }}</td></tr>
        @empty
          <tr><td colspan="4" class="muted" style="text-align:center;padding:24px">No adjustments on any saved return yet.</td></tr>
        @endforelse
      </table></div></div>
      @include('app.partials.module-guide', ['guide' => 'taxes'])
@endsection
