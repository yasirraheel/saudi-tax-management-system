@extends('layouts.site')
@section('title', 'Mizan - Saudi Accounting and VAT')
@section('content')
<div class="wrap">


  <div class="hero">
    <div>
      <span class="chip chip-o" data-i18n="hero_chip">● Built for Saudi businesses</span>
      <h1 data-i18n="hero_h1">Clean books. A <span class="hl-o">VAT return</span> that is <u>always ready.</u></h1>
      <p data-i18n="hero_p">Record income and expenses in seconds, in Arabic or English. Mizan builds a proper double entry ledger behind the scenes and keeps your ZATCA VAT return ready from your real transactions, not from a last day spreadsheet.</p>
      <div class="cta">@if(auth()->check())<a class="btn btn-o" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn btn-o" href="{{ route('register') }}" data-i18n="cta_trial">Start 14 day free trial</a>@endif<a class="btn btn-n" href="{{ route('app.dashboard') }}" data-i18n="cta_dash">View live dashboard</a></div>
      <div class="checks"><span data-i18n="check1">No card required</span><span data-i18n="check2">Arabic RTL and English</span><span data-i18n="check3">Cancel anytime</span></div>
      <div class="stats"><div><b class="num">40+</b><span data-i18n="stat1">Financial reports</span></div><div><b class="num">15%</b><span data-i18n="stat2">VAT, calculated correctly</span></div><div><b class="num">2 min</b><span data-i18n="stat3">Daily entry time</span></div></div>
    </div>
    <div class="dash-card"><div class="dc-in">
      <div class="dc-head"><i style="background:var(--orange)"></i><i style="background:var(--cyan)"></i><i style="background:var(--navy)"></i><span style="font-size:12px;color:#6f8a7d;font-weight:700;margin-inline-start:5px">app.mizan.sa</span></div>
      <div class="dc-body">
        <div class="dc-kpis">
          <div class="dc-kpi"><span data-i18n="dc_cash">Bank cash</span><b class="num">SAR 184,250</b><small style="color:var(--cyan-d)">▲ 12.4%</small></div>
          <div class="dc-kpi"><span data-i18n="dc_recv">Receivables</span><b class="num">SAR 46,900</b><small style="color:var(--orange)" data-i18n="dc_open">6 open</small></div>
          <div class="dc-kpi"><span data-i18n="dc_pay">Payables</span><b class="num">SAR 28,340</b><small style="color:#6f8a7d" data-i18n="dc_due">4 due</small></div>
        </div>
        <div class="dc-bars"><i style="height:36%;background:var(--navy)"></i><i style="height:24%;background:var(--cyan)"></i><i style="height:52%;background:var(--navy)"></i><i style="height:33%;background:var(--cyan)"></i><i style="height:66%;background:var(--navy)"></i><i style="height:44%;background:var(--cyan)"></i><i style="height:86%;background:var(--orange)"></i><i style="height:52%;background:var(--cyan)"></i></div>
        <div class="dc-vat"><div><span data-i18n="dc_vat">Net VAT due · Q3 return</span><b class="num">SAR 1,200</b></div><button onclick="window.location='{{ route('app.vat.index') }}'" data-i18n="dc_review">Review return</button></div>
      </div>
    </div></div>
  </div>
</div>
<div class="strip"><div class="strip-in"><span data-i18n="strip1"><i>◆</i>Double entry accounting</span><span data-i18n="strip2"><i>◆</i>VAT return preparation</span><span data-i18n="strip3"><i>◆</i>Arabic and English</span><span data-i18n="strip4"><i>◆</i>Multi company</span><span data-i18n="strip5"><i>◆</i>Export anytime</span></div></div>
<div class="wrap">
  <div class="sec"><span class="kick" data-i18n="why_kick">Why Mizan</span><h2 data-i18n="why_h2">Simple on the surface, a complete ledger underneath.</h2><p class="sub" data-i18n="why_sub">The business owner sees one simple screen for income and expenses. The accountant gets the journal, ledger and trial balance, and it actually balances.</p>
    <div class="feats">
      <div class="feat"><div class="ic" style="background:var(--orange)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M13 2L4.5 13.5H11L9.5 22 19 10h-6.5L13 2z"/></svg></div><h3 data-i18n="f1t">2 minute daily entry</h3><p data-i18n="f1p">Two big buttons, Add Income and Add Expense. The guided form asks the right questions, so a deposit never becomes revenue by mistake.</p></div>
      <div class="feat"><div class="ic" style="background:var(--navy)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg></div><h3 data-i18n="f2t">VAT return, always ready</h3><p data-i18n="f2p">Output and input tax are tracked on every transaction. At quarter end the return is a review, not a rescue mission.</p></div>
      <div class="feat"><div class="ic" style="background:var(--cyan-d)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg></div><h3 data-i18n="f3t">Bank reconciliation</h3><p data-i18n="f3p">Import your bank statement and match it to invoices. Transfers and loans stay separate, nothing is ever counted twice.</p></div>
      <div class="feat"><div class="ic" style="background:var(--cyan-d)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M4 19V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19a2 2 0 0 0 2 2h13"/></svg></div><h3 data-i18n="f4t">Reports that reconcile</h3><p data-i18n="f4p">Profit and loss, balance sheet, ledger, aging and VAT reconciliation. Every number drills down to its original entry.</p></div>
      <div class="feat"><div class="ic" style="background:var(--orange)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.2 3.4-5 6.5-5s5.7 1.8 6.5 5"/></svg></div><h3 data-i18n="f5t">Built for accountants</h3><p data-i18n="f5p">One login, many client companies, only the ones assigned to you. Review queues, approvals and a complete audit trail.</p></div>
      <div class="feat"><div class="ic" style="background:var(--navy)"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></div><h3 data-i18n="f6t">Private by design</h3><p data-i18n="f6p">Every company data is isolated, uploads stay private, and every financial change is recorded: who made it, and when.</p></div>
    </div>
  </div>
  <div class="sec"><span class="kick" data-i18n="how_kick">How it works</span><h2 data-i18n="how_h2">From receipt to filed return, in 4 steps.</h2>
    <div class="steps">
      <div class="step" style="background:var(--orange)"><b>01</b><h3 data-i18n="s1t">Record</h3><p data-i18n="s1p">Record income or expense, attach the invoice photo, choose the VAT treatment. Thirty seconds.</p></div>
      <div class="step" style="background:var(--navy)"><b>02</b><h3 data-i18n="s2t">Review</h3><p data-i18n="s2p">Your accountant checks the review queue. Anything doubtful is flagged before it is posted.</p></div>
      <div class="step" style="background:#04e762;color:#053523"><b>03</b><h3 data-i18n="s3t">Reconcile</h3><p data-i18n="s3p">Match bank lines to records. Nothing doubled, nothing missed.</p></div>
      <div class="step" style="background:var(--navy)"><b>04</b><h3 data-i18n="s4t">File</h3><p data-i18n="s4p">The VAT return is prepared box by box, ready to submit on the ZATCA portal.</p></div>
    </div>
  </div>
  <div class="sec" style="padding-bottom:16px"><span class="kick" data-i18n="pr_kick">Pricing</span><h2 data-i18n="pr_h2">Clear pricing in Saudi Riyal.</h2>
    <div class="prices">
      <div class="price"><h3 data-i18n="pl1">Starter</h3><div class="amt num">SAR 39<small> / month</small></div><ul><li data-i18n="p1a">1 company, 2 users</li><li data-i18n="p1b">Invoices, bills, expenses</li><li data-i18n="p1c">VAT return preparation</li><li data-i18n="p1d">Core reports</li></ul>@if(auth()->check())<a class="btn btn-line" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn btn-line" href="{{ route('register') }}" data-i18n="btn_trial">Start trial</a>@endif</div>
      <div class="price pop"><h3 data-i18n="pl2">Professional</h3><div class="amt num">SAR 69<small> / month</small></div><ul><li data-i18n="p2a">3 companies, 5 users</li><li data-i18n="p2b">Everything in Starter</li><li data-i18n="p2c">Bank reconciliation</li><li data-i18n="p2d">CSV import, recurring entries</li><li data-i18n="p2e">Invoice scanning quota</li></ul>@if(auth()->check())<a class="btn btn-o" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn btn-o" href="{{ route('register') }}" data-i18n="btn_trial">Start trial</a>@endif</div>
      <div class="price"><h3 data-i18n="pl3">Accountant</h3><div class="amt num">SAR 149<small> / month</small></div><ul><li data-i18n="p3a">Unlimited client companies</li><li data-i18n="p3b">Everything in Professional</li><li data-i18n="p3c">Client review queues</li><li data-i18n="p3d">Team roles, audit trail</li></ul><a class="btn btn-line" href="#" data-i18n="btn_talk">Talk to us</a></div>
    </div>
  </div>
</div>
</div>
@endsection
