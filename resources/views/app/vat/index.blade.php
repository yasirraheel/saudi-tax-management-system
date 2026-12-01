@extends('layouts.app')
@section('title', 'VAT Return - Mizan')
@section('content')
@php $netDue = $salesVat - $purchVat; @endphp

      <div class="page-head"><div><h2>VAT Return · {{ $vat->period ?? 'Q3 2026' }}</h2><p>Built from {{ $postedCount }} posted documents. Due {{ $vat->due_date ?? '31 Oct 2026' }}.</p></div><span class="chip cb" style="align-self:center">{{ $vat->status ?? 'In progress' }}</span></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Output VAT (sales)</div><div class="val num">SAR {{ number_format($salesVat) }}</div><div class="sub">On standard rated sales</div></div>
        <div class="kpi"><div class="lbl">Input VAT (purchases)</div><div class="val num">SAR {{ number_format($purchVat) }}</div><div class="sub">You claim this back</div></div>
        <div class="kpi"><div class="lbl">Net VAT due</div><div class="val num">SAR {{ number_format($netDue) }}</div><div class="sub">Payable to ZATCA</div></div>
        <div class="kpi"><div class="lbl">Documents counted</div><div class="val num">{{ $postedCount }}</div><div class="sub">{{ $taxCount }} active taxes</div></div>
      </div>
      <div class="g2" style="margin-top:20px">
        <div class="card"><h3>Return boxes</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Box</th><th class="num">Net</th><th class="num">VAT</th></tr>
          <tr><td>1 · Standard rated sales</td><td class="num">{{ number_format($salesNet, 2) }}</td><td class="num">{{ number_format($salesVat, 2) }}</td></tr>
          <tr><td>2 · Zero rated sales</td><td class="num">{{ number_format($zeroNet, 2) }}</td><td class="num">0.00</td></tr>
          <tr><td>3 · Exempt sales</td><td class="num">{{ number_format($exemptNet, 2) }}</td><td class="num">0.00</td></tr>
          <tr><td>4 · Standard rated purchases</td><td class="num">{{ number_format($purchNet, 2) }}</td><td class="num">{{ number_format($purchVat, 2) }}</td></tr>
          <tr><td>5 · Imports</td><td class="num">0.00</td><td class="num">0.00</td></tr>
          <tr><td>6 · Total input VAT</td><td class="num"></td><td class="num">{{ number_format($purchVat, 2) }}</td></tr>
          <tr><td><b>7 · Net VAT due</b></td><td class="num"></td><td class="num"><b>{{ number_format($netDue, 2) }}</b></td></tr>
        </table></div></div>
        <div class="vatbox">
          <span>Return summary · Q3 2026</span>
          <div class="vb-rows">
            <div class="vb-row"><span>Output VAT on sales</span><b class="num">SAR {{ number_format($salesVat, 2) }}</b></div>
            <div class="vb-row"><span>Input VAT on purchases</span><b class="num">SAR {{ number_format($purchVat, 2) }}</b></div>
            <div class="vb-row"><span>Adjustments</span><b class="num">SAR 0.00</b></div>
          </div>
          <div class="big num">SAR {{ number_format($netDue) }}</div>
          <p>Net VAT due for this quarter. Every figure traces back to the documents listed below, grouped by the taxes you manage under Accounting, Taxes.</p>
          <ul class="vb-check">
            <li>{{ $postedCount }} documents counted in this return</li>
            <li>{{ $taxCount }} active taxes applied at their saved rates</li>
            <li>Due date: {{ $vat->due_date ?? '31 Oct 2026' }}</li>
          </ul>
          <a class="btn" href="https://zatca.gov.sa" target="_blank" rel="noopener">File on the ZATCA portal</a>
        </div>
      </div>
      <div class="card" style="margin-top:20px"><h3>Documents in this return</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Document</th><th>Number</th><th>Date</th><th>Tax</th><th class="num">Net</th><th class="num">VAT</th></tr>
        @foreach($documents as $d)
        <tr><td>{{ $d['type'] }}</td><td>{{ $d['number'] }}</td><td>{{ $d['date'] }}</td><td>{{ $d['tax'] }}</td><td class="num">{{ number_format($d['net'], 2) }}</td><td class="num">{{ number_format($d['vat'], 2) }}</td></tr>
        @endforeach
      </table></div></div>

@endsection
