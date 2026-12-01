@extends('layouts.app')
@section('title', 'VAT Return - Mizan')
@section('content')

      <div class="page-head"><div><h2>VAT Return · Q3 2026</h2><p>Prepared from 42 posted transactions. Submission stays on the ZATCA portal.</p></div></div>
      <div class="g2">
        <div class="vatbox"><h3 data-i18n="vat_t">VAT Return · Q3</h3><div class="big num">SAR 1,200 due</div><p>File and pay on the ZATCA portal by the last day of the month.</p></div>
        <div class="card"><h3>Return boxes</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Box</th><th>Amount</th><th>VAT</th></tr>
          <tr><td>1 · Standard rated sales</td><td class="num">SAR 20,000</td><td class="num">SAR 3,000</td></tr>
          <tr><td>2 · Zero rated sales</td><td class="num">SAR 0</td><td class="num">SAR 0</td></tr>
          <tr><td>3 · Exempt sales</td><td class="num">SAR 0</td><td class="num">SAR 0</td></tr>
          <tr><td>4 · Standard rated purchases</td><td class="num">SAR 12,000</td><td class="num">SAR 1,800</td></tr>
          <tr><td>5 · Imports subject to VAT</td><td class="num">SAR 0</td><td class="num">SAR 0</td></tr>
          <tr><td><b>Net VAT due</b></td><td></td><td class="num"><b>SAR 1,200</b></td></tr>
        </table></div></div>
      </div>

@endsection
