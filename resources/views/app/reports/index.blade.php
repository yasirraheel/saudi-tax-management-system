@extends('layouts.app')
@section('title', 'Reports - Mizan')
@section('content')

      <div class="page-head"><div><h2>Reports</h2><p>Every number drills down to the entry that created it.</p></div></div>
      <div class="card"><h3>Profit and Loss · Q3 2026</h3><div class="tbl-wrap"><table class="data">
        <tr><td>Revenue</td><td class="num">SAR 128,750</td></tr>
        <tr><td>Cost of sales</td><td class="num">SAR 54,300</td></tr>
        <tr><td><b>Gross profit</b></td><td class="num"><b>SAR 74,450</b></td></tr>
        <tr><td>Operating expenses</td><td class="num">SAR 31,860</td></tr>
        <tr><td><b>Net profit</b></td><td class="num"><b>SAR 42,590</b></td></tr>
      </table></div></div>
      <div class="feats" style="margin-top:16px">
        <div class="feat"><h3>Balance Sheet</h3><p>Assets, liabilities and equity at any date, always balanced.</p></div>
        <div class="feat"><h3>Trial Balance</h3><p>Every account with its debit and credit totals for the period.</p></div>
        <div class="feat"><h3>General Ledger</h3><p>Full movement on any account, entry by entry.</p></div>
        <div class="feat"><h3>VAT Reconciliation</h3><p>Return boxes traced back to the invoices and bills behind them.</p></div>
        <div class="feat"><h3>Receivables Aging</h3><p>Who owes you, grouped by how late it is.</p></div>
        <div class="feat"><h3>Cash Flow</h3><p>Money in and money out, separated from accrual profit.</p></div>
      </div>

@endsection
