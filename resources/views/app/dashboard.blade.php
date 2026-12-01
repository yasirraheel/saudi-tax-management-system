@extends('layouts.app')
@section('title', 'Dashboard - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o'])
      <div class="phead"><div><h2>Good morning, {{ $ownerName ? explode(' ', $ownerName)[0] : 'there' }}</h2><p>{{ $company->name ?? '' }} · Cash and accrual are always shown separately.</p></div><div class="sp"></div><form method="GET" action="{{ route('app.dashboard') }}"><select name="period" class="pill-select" onchange="this.form.submit()" aria-label="Dashboard period">
          <option value="month" {{ $period === 'month' ? 'selected' : '' }}>This month</option>
          <option value="quarter" {{ $period === 'quarter' ? 'selected' : '' }}>This quarter</option>
          <option value="year" {{ $period === 'year' ? 'selected' : '' }}>This year</option>
          <option value="all" {{ $period === 'all' ? 'selected' : '' }}>All time</option>
        </select></form></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl" data-i18n="k1">Cash received</div><div class="val num">SAR {{ \App\Support\Money::compact($cashIn) }}</div><div class="sub">From matched bank lines</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k2">Revenue, accrual</div><div class="val num">SAR {{ \App\Support\Money::compact($revenue) }}</div><div class="sub">{{ $invoiceCount }} sales invoices · {{ $periodLabel }}</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k3">Receivables open</div><div class="val num">SAR {{ \App\Support\Money::compact($receivables) }}</div><div class="sub">Payables SAR {{ \App\Support\Money::compact($payables) }}</div></div>
        <div class="kpi"><div class="lbl" data-i18n="k4">Net VAT estimate</div><div class="val num">SAR {{ \App\Support\Money::compact($vat->net_due ?? 0) }} <small>due</small></div><div class="sub" data-i18n="k4s">Output {{ \App\Support\Money::compact($vat->output_vat ?? 0) }} · Input {{ \App\Support\Money::compact($vat->input_vat ?? 0) }}</div></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="cf_t">Cash flow</span> <span class="sp"></span><span style="font-size:12px;color:var(--muted);font-weight:700" data-i18n="cf_n">Money in blue · Money out green</span></h3>
          @if(count($flowMonths))
          <div class="flow-chart">
            @foreach($flowMonths as $m)
            <div class="flow-col">
              <div class="flow-bars">
                <span class="flow-bar in" style="height:{{ max(2, $m['inPct']) }}%" title="In: SAR {{ number_format($m['in'], 2) }}"></span>
                <span class="flow-bar out" style="height:{{ max(2, $m['outPct']) }}%" title="Out: SAR {{ number_format($m['out'], 2) }}"></span>
              </div>
              <div class="flow-lbl">{{ $m['label'] }}</div>
            </div>
            @endforeach
          </div>
          @else
          <p style="color:var(--muted);margin-top:14px">No counted bank movement in this period yet. Import a statement or record a payment and the chart fills itself.</p>
          @endif
        </div>
        <div class="vatbox"><h3 data-i18n="vat_t">VAT Return · {{ $vat->period ?? 'Q3' }}</h3><div class="big num">SAR {{ \App\Support\Money::compact($vat->net_due ?? 0) }} due</div><p data-i18n="vat_p">Prepared from your posted transactions. File and pay on the ZATCA portal by the last day of the month.</p><a href="{{ route('app.vat.index') }}"><button data-i18n="vat_btn">Review the return</button></a></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="rq_t">Review queue</span> <span class="sp"></span><a href="{{ route('app.sales.index') }}">View all {{ $pendingCount }}</a></h3>
          <table class="qtable"><tr><th data-i18n="th_doc">Document</th><th data-i18n="th_cp">Counterparty</th><th data-i18n="th_amt">Amount</th><th data-i18n="th_st">Status</th></tr>
          @foreach($queue as $q)
          <tr><td><a class="row-link" href="{{ $q['url'] }}"><b>{{ $q['doc'] }}</b></a></td><td>{{ $q['party'] }}</td><td class="num"><b>SAR {{ number_format($q['amount']) }}</b></td><td><span class="chip {{ $chip[$q['status']] ?? 'chip-c' }}">{{ $q['status'] }}</span></td></tr>
          @endforeach</table>
        </div>
        <div class="card"><h3 data-i18n="ag_t">Receivables aging</h3>
          <div class="aging">
            @php($maxAging = max(1, $aging->max('total')))
            @foreach($aging as $a)
            <div><div class="r"><span>{{ $a['name'] }}</span> <span class="num">SAR {{ \App\Support\Money::compact($a['total']) }}</span></div><div class="bar"><i style="width:{{ round($a['total'] / $maxAging * 100) }}%;background:var(--cyan)"></i></div></div>
            @endforeach
          </div>
          <p style="font-size:12.5px;color:var(--muted);margin-top:16px"><span data-i18n="unrec1">Unreconciled bank lines:</span> <b style="color:var(--ink)">{{ $unreconciled }}</b> <span data-i18n="unrec2">· Last import 2 hours ago</span></p>
        </div>
      </div>

      @include('app.partials.module-guide', ['guide' => 'dashboard'])
@endsection
