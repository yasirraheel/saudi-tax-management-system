@extends('layouts.site')
@section('title', 'VAT Guide - Mizan')
@section('content')
<div class="wrap">

  <div class="sec legal" style="padding-bottom:34px"><span class="kick">VAT Guide</span>
    <h2>How VAT works in Saudi Arabia, in plain words.</h2>
    <p>Value Added Tax in Saudi Arabia is 15 percent. Businesses registered for VAT charge it on their sales (output tax), pay it on their purchases (input tax), and settle the difference with ZATCA every quarter or month.</p>
    <h3>Who must register</h3>
    <p>Registration is mandatory when taxable supplies pass SAR 375,000 in a 12 month period. Voluntary registration starts at SAR 187,500. Once registered, you must issue tax invoices with your 15 digit VAT number.</p>
    <h3>What a tax invoice must show</h3>
    <ul><li>Your VAT registration number and the customer VAT number for B2B sales</li><li>Invoice date and a unique invoice number</li><li>Net amount, VAT rate, VAT amount and gross total, in Saudi Riyal</li></ul>
    <h3>The return, box by box</h3>
    <p>Your return compares total output tax on sales against total input tax on purchases and expenses. The difference is what you pay, or what ZATCA owes you. Mizan tracks both sides on every transaction, so the return is prepared from your real records, box by box, ready to submit on the ZATCA portal.</p>
    <h3>Deadlines and penalties</h3>
    <p>Returns are due by the last day of the month following the tax period. Late filing and late payment carry penalties, which is why Mizan keeps the return ready all quarter instead of rebuilding it at the end.</p>
    <div class="cta" style="margin-top:22px">@if(auth()->check())<a class="btn btn-o" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn btn-o" href="{{ route('register') }}">Start 14 day free trial</a>@endif<a class="btn btn-n" href="{{ route('app.vat.index') }}">See a sample return</a></div>
  </div>
</div>
@endsection
