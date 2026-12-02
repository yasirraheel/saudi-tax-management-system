<!DOCTYPE html>
<html lang="en" dir="ltr" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Mizan - Saudi Accounting and VAT')</title>
@include('partials.favicon')
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<script>try{var t=localStorage.getItem('mizan8-theme')||'light';if(t==='system')t='auto';var d=t==='dark'||(t==='auto'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-theme',d?'dark':'light');document.documentElement.setAttribute('data-theme-mode',t);var l=localStorage.getItem('mizan-lang');if(l==='ar'){document.documentElement.setAttribute('lang','ar');document.documentElement.setAttribute('dir','rtl');}}catch(e){}</script>
</head>

<body>
<section class="screen active">
<div class="app">
@include('partials.admin-sidebar')
  <div class="main">
@include('partials.app-topbar')
    <div class="content">
@yield('content')
    </div>
@include('partials.app-footer')
  </div>
</div>
@include('partials.bottombar')
</section>

<div class="flash-stack" id="flashStack" aria-live="polite"></div>
@if(session('success'))
<script>window.addEventListener('DOMContentLoaded',function(){ showFlash('success', null, @json(session('success'))); });</script>
@endif
@if(session('error'))
<script>window.addEventListener('DOMContentLoaded',function(){ showFlash('error', null, @json(session('error'))); });</script>
@endif
@include('partials.confirm-dialog')
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
