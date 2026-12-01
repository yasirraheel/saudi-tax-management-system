@extends('layouts.app')
@section('title', 'Dashboard - Mizan')
@section('content')

      <div class="flash-inline success" id="inlineFlash"><span class="fi" style="width:30px;height:30px;border-radius:9px;background:#04e762;color:#053523;display:grid;place-items:center;flex:none"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span><span><b data-i18n="flash_t">Invoice INV-2087 posted successfully</b><p data-i18n="flash_p">VAT of SAR 3,000 has been recorded in the Q3 return.</p></span><button class="fx" onclick="document.getElementById('inlineFlash').style.display='none'" aria-label="Dismiss">✕</button></div>
      <div class="phead"><div><h2 data-i18n="ph_h2">Good morning, Ahmed</h2><p data-i18n="ph_p">Al Noor Trading LLC · Cash and accrual are always shown separately.</p></div><div class="sp"></div><span class="pill" data-i18n="pill">This quarter ▾</span></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl" data-i18n="k1">Cash received</div><div class="val num">SAR 96,400</div><div class="sub"><span class="up">▲ 12.4%</span> <span data-i18n="vs_last">vs last quarter</span></div></div>
        <div class="kpi"><div class="lbl" data-i18n="k2">Revenue, accrual</div><div class="val num">SAR 128,750</div><div class="sub"><span class="up">▲ 8.1%</span> <span data-i18n="vs_last">vs last quarter</span></div></div>
        <div class="kpi"><div class="lbl" data-i18n="k3">Receivables open</div><div class="val num">SAR 46,900</div><div class="sub"><span data-i18n="inv_open">6 invoices ·</span> <span class="down" data-i18n="overdue">9,200 overdue</span></div></div>
        <div class="kpi"><div class="lbl" data-i18n="k4">Net VAT estimate</div><div class="val num">SAR 1,200 <small>due</small></div><div class="sub" data-i18n="k4s">Output 3,000 · Input 1,800</div></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="cf_t">Cash flow</span> <span class="sp"></span><span style="font-size:12px;color:var(--muted);font-weight:700" data-i18n="cf_n">Money in blue · Money out green</span></h3>
          <svg viewBox="0 0 560 180" style="width:100%;margin-top:14px"><g stroke="var(--line)"><line x1="0" y1="45" x2="560" y2="45"/><line x1="0" y1="90" x2="560" y2="90"/><line x1="0" y1="135" x2="560" y2="135"/></g><path d="M0,140 C60,112 90,124 140,94 C190,64 230,82 290,54 C350,26 400,48 460,28 C510,12 540,20 560,14 L560,180 L0,180 Z" fill="#89fc00" opacity=".16"/><path d="M0,140 C60,112 90,124 140,94 C190,64 230,82 290,54 C350,26 400,48 460,28 C510,12 540,20 560,14" fill="none" stroke="#00a1e4" stroke-width="3.5" stroke-linecap="round"/><path d="M0,160 C70,150 110,155 170,136 C240,114 300,126 370,104 C440,82 510,90 560,74" fill="none" stroke="#89fc00" stroke-width="3.5" stroke-linecap="round"/></svg>
          <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--muted);font-weight:700"><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span></div>
        </div>
        <div class="vatbox"><h3 data-i18n="vat_t">VAT Return · Q3</h3><div class="big num" data-i18n="vat_big">SAR 1,200 due</div><p data-i18n="vat_p">Prepared from 42 posted transactions. File and pay on the ZATCA portal by the last day of the month.</p><button data-i18n="vat_btn">Review the return</button></div>
      </div>
      <div class="g2">
        <div class="card"><h3><span data-i18n="rq_t">Review queue</span> <span class="sp"></span><a href="#" data-i18n="rq_all">View all 3</a></h3>
          <table><tr><th data-i18n="th_doc">Document</th><th data-i18n="th_cp">Counterparty</th><th data-i18n="th_amt">Amount</th><th data-i18n="th_st">Status</th></tr>
          <tr><td><b>EXP-1042</b></td><td>Saudi Telecom</td><td class="num"><b>SAR 1,150</b></td><td><span class="chip chip-o" data-i18n="st_vat">VAT check</span></td></tr>
          <tr><td><b>INV-2087</b></td><td>Riyadh Retail Co</td><td class="num"><b>SAR 23,000</b></td><td><span class="chip chip-c" data-i18n="st_draft">Draft</span></td></tr>
          <tr><td><b>BILL-331</b></td><td>Gulf Supplies</td><td class="num"><b>SAR 13,800</b></td><td><span class="chip chip-n" data-i18n="st_ready">Ready to post</span></td></tr></table>
        </div>
        <div class="card"><h3 data-i18n="ag_t">Receivables aging</h3>
          <div class="aging">
            <div><div class="r"><span data-i18n="ag1">Current</span> <span class="num">SAR 31,500</span></div><div class="bar"><i style="width:67%;background:var(--cyan)"></i></div></div>
            <div><div class="r"><span data-i18n="ag2">1 to 30 days</span> <span class="num">SAR 6,200</span></div><div class="bar"><i style="width:22%;background:var(--navy)"></i></div></div>
            <div><div class="r"><span data-i18n="ag3">31 to 60 days</span> <span class="num">SAR 5,400</span></div><div class="bar"><i style="width:15%;background:var(--orange)"></i></div></div>
            <div><div class="r"><span data-i18n="ag4">Over 60 days</span> <span class="num">SAR 3,800</span></div><div class="bar"><i style="width:10%;background:var(--orange)"></i></div></div>
          </div>
          <p style="font-size:12.5px;color:var(--muted);margin-top:16px"><span data-i18n="unrec1">Unreconciled bank lines:</span> <b style="color:var(--ink)">7</b> <span data-i18n="unrec2">· Last import 2 hours ago</span></p>
        </div>
      </div>
    
@endsection
