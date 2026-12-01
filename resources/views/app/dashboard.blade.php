@extends('layouts.app')
@section('title', 'Dashboard - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o'])
      @if($latest)
      <div class="flash-inline success" id="inlineFlash"><span class="fi" style="width:30px;height:30px;border-radius:9px;background:#04e762;color:#053523;display:grid;place-items:center;flex:none"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><span><b>Invoice {{ $latest->number }} saved</b><p>VAT of SAR {{ number_format($latest->vat_amount) }} is included in the current return.</p></span><button class="fx" onclick="document.getElementById('inlineFlash').style.display='none'" aria-label="Dismiss">✕</button></div>
      @endif
      <div class="phead"><div><h2>Good morning, {{ $ownerName ? explode(' ', $ownerName)[0] : 'there' }}</h2><p>{{ $company->name ?? '' }} · Cash and accrual are always shown separately.</p></div><div class="sp"></div><span class="pill" data-i18n="pill">This quarter ▾</span></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl" data-i18n="k1">Cash received</div><div class="val num">SAR {{ number_format($cashIn) }}</div><div class="sub">From matched bank lines</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k2">Revenue, accrual</div><div class="val num">SAR {{ number_format($revenue) }}</div><div class="sub">{{ $invoiceCount }} sales invoices</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k3">Receivables open</div><div class="val num">SAR {{ number_format($receivables) }}</div><div class="sub">Payables SAR {{ number_format($payables) }}</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k4">Net VAT estimate</div><div class="val num">SAR {{ number_format($vat->net_due ?? 0) }} <small>due</small></div><div class="sub" data-i18n="k4s">Output {{ number_format($vat->output_vat ?? 0) }} · Input {{ number_format($vat->input_vat ?? 0) }}</div></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="cf_t">Cash flow</span> <span class="sp"></span><span style="font-size:12px;color:var(--muted);font-weight:700" data-i18n="cf_n">Money in blue · Money out green</span></h3>
          <svg viewBox="0 0 560 180" style="width:100%;margin-top:14px"><g stroke="var(--line)"><line x1="0" y1="45" x2="560" y2="45"/><line x1="0" y1="90" x2="560" y2="90"/><line x1="0" y1="135" x2="560" y2="135"/></g><path d="M0,140 C60,112 90,124 140,94 C190,64 230,82 290,54 C350,26 400,48 460,28 C510,12 540,20 560,14 L560,180 L0,180 Z" fill="#89fc00" opacity=".16"/><path d="M0,140 C60,112 90,124 140,94 C190,64 230,82 290,54 C350,26 400,48 460,28 C510,12 540,20 560,14" fill="none" stroke="#00a1e4" stroke-width="3.5" stroke-linecap="round"/><path d="M0,160 C70,150 110,155 170,136 C240,114 300,126 370,104 C440,82 510,90 560,74" fill="none" stroke="#89fc00" stroke-width="3.5" stroke-linecap="round"/></svg>
          <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--muted);font-weight:700"><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span></div>
        </div>
        <div class="vatbox"><h3 data-i18n="vat_t">VAT Return · {{ $vat->period ?? 'Q3' }}</h3><div class="big num">SAR {{ number_format($vat->net_due ?? 0) }} due</div><p data-i18n="vat_p">Prepared from your posted transactions. File and pay on the ZATCA portal by the last day of the month.</p><a href="{{ route('app.vat.index') }}"><button data-i18n="vat_btn">Review the return</button></a></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="rq_t">Review queue</span> <span class="sp"></span><a href="{{ route('app.sales.index') }}">View all {{ $pendingCount }}</a></h3>
          <table><tr><th data-i18n="th_doc">Document</th><th data-i18n="th_cp">Counterparty</th><th data-i18n="th_amt">Amount</th><th data-i18n="th_st">Status</th></tr>
          @foreach($queue as $q)
          <tr><td><b>{{ $q['doc'] }}</b></td><td>{{ $q['party'] }}</td><td class="num"><b>SAR {{ number_format($q['amount']) }}</b></td><td><span class="chip {{ $chip[$q['status']] ?? 'chip-c' }}">{{ $q['status'] }}</span></td></tr>
          @endforeach</table>
        </div>
        <div class="card"><h3 data-i18n="ag_t">Receivables aging</h3>
          <div class="aging">
            @php($maxAging = max(1, $aging->max('total')))
            @foreach($aging as $a)
            <div><div class="r"><span>{{ $a['name'] }}</span> <span class="num">SAR {{ number_format($a['total']) }}</span></div><div class="bar"><i style="width:{{ round($a['total'] / $maxAging * 100) }}%;background:var(--cyan)"></i></div></div>
            @endforeach
          </div>
          <p style="font-size:12.5px;color:var(--muted);margin-top:16px"><span data-i18n="unrec1">Unreconciled bank lines:</span> <b style="color:var(--ink)">{{ $unreconciled }}</b> <span data-i18n="unrec2">· Last import 2 hours ago</span></p>
        </div>
      </div>
@endsection
