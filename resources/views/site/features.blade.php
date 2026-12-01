@extends('layouts.site')
@section('title', 'Features - Mizan')
@section('content')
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
  <div class="sec" style="padding-bottom:30px"><div class="cta">@if(auth()->check())<a class="btn btn-o" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn btn-o" href="{{ route('register') }}" data-i18n="cta_trial">Start 14 day free trial</a>@endif</div></div>
</div>
@endsection
