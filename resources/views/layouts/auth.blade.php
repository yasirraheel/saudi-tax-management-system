<!DOCTYPE html>
<html lang="en" dir="ltr" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Mizan - Saudi Accounting and VAT')</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script>try{var t=localStorage.getItem('mizan8-theme')||'light';if(t==='system')t='auto';var d=t==='dark'||(t==='auto'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');document.documentElement.setAttribute('data-theme-mode',t);var l=localStorage.getItem('mizan-lang');if(l==='ar'){document.documentElement.setAttribute('lang','ar');document.documentElement.setAttribute('dir','rtl');}}catch(e){}</script>
</head>

<body>

<div class="auth-shell">
  <div class="auth-visual">
    <a href="{{ route('home') }}" style="text-decoration:none;color:inherit"><div class="logo"><span class="logo-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4"><path d="M4 20V9M4 9l8-5 8 5v11"/><path d="M9 20v-6h6v6"/></svg></span><span>Mizan<small style="color:#9fb8d2">Saudi Accounting and VAT</small></span></div></a>
    <div class="auth-mid">
      <h1>Clean books. A VAT return that is <em>always ready</em>.</h1>
      <p>Record income and expenses in seconds, in Arabic or English. Mizan keeps a proper double entry ledger underneath and prepares your ZATCA VAT return from your real transactions.</p>
      <div class="auth-mock">
        <div class="mrow"><span>Invoice INV-2087 · Riyadh Retail Co</span><b>SAR 23,000</b></div>
        <div class="mrow"><span>VAT return Q3 · Net due</span><b style="color:var(--green)">SAR 1,200</b></div>
        <div class="mrow"><span>Bank lines reconciled</span><b>93%</b></div>
      </div>
      <div class="auth-stats">
        <div><b>128+</b><span>Saudi businesses</span></div>
        <div><b>2 min</b><span>daily bookkeeping</span></div>
        <div><b>15%</b><span>VAT tracked on every entry</span></div>
      </div>
      <p class="auth-quote">"Quarter end used to take a week of panic. Now the return is ready before I even ask."<br><span style="color:#9fb8d2">Ahmed Al Noor, Al Noor Trading LLC, Riyadh</span></p>
    </div>
  </div>
  <div class="auth-formside">
    <div class="auth-tools"><div class="lang-switch" role="group" aria-label="Language"><button data-lang="en" class="on">EN</button><button data-lang="ar">عربي</button></div><button class="theme-btn" data-theme-toggle aria-label="Toggle dark or light theme"><svg class="ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 13.2A8.2 8.2 0 1 1 10.8 4 6.6 6.6 0 0 0 20 13.2z"/></svg><svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M19.1 4.9l-1.7 1.7M6.6 17.4l-1.7 1.7"/></svg><svg class="ic-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor" stroke="none"/></svg></button></div>
    <div class="auth-box">
@yield('content')
    </div>
  </div>
</div>
<div class="flash-stack" id="flashStack" aria-live="polite"></div>
@if(session('success'))
<script>window.addEventListener('DOMContentLoaded',function(){ showFlash('success', @json(session('success'))); });</script>
@endif
@if(session('error'))
<script>window.addEventListener('DOMContentLoaded',function(){ showFlash('error', @json(session('error'))); });</script>
@endif
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
