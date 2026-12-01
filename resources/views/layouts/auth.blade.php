<!DOCTYPE html>
<html lang="en" dir="ltr" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Mizan - Saudi Accounting and VAT')</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script>try{var t=localStorage.getItem('mizan8-theme')||'system';var d=t==='dark'||(t==='system'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');var l=localStorage.getItem('mizan-lang');if(l==='ar'){document.documentElement.setAttribute('lang','ar');document.documentElement.setAttribute('dir','rtl');}}catch(e){}</script>
</head>

<body>
<div class="auth-wrap">
  <div class="auth-card">
    <a href="{{ route('home') }}" style="text-decoration:none;color:inherit"><div class="logo"><span class="logo-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4"><path d="M4 20V9M4 9l8-5 8 5v11"/><path d="M9 20v-6h6v6"/></svg></span><span>Mizan</span></div></a>
@yield('content')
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
