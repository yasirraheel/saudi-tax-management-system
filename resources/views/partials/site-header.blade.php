
<div class="wrap">
  <nav class="lp">
    <a href="{{ route('home') }}" style="text-decoration:none;color:inherit"><div class="logo"><span class="logo-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4"><path d="M4 20V9M4 9l8-5 8 5v11"/><path d="M9 20v-6h6v6"/></svg></span><span>{{ $platformName ?? 'Mizan' }}<small>Saudi Accounting and VAT</small></span></div></a>
    <div class="lp-links"><a href="{{ route('features') }}" data-i18n="nav_features">Features</a><a href="{{ route('vat-guide') }}" data-i18n="nav_vat">VAT</a><a href="{{ route('pricing') }}" data-i18n="nav_pricing">Pricing</a><a href="{{ route('accountants') }}" data-i18n="nav_accountants">Accountants</a></div>
    <div style="flex:1"></div>
    <div class="lang-switch" role="group" aria-label="Language"><button data-lang="en" class="on">EN</button><button data-lang="ar">عربي</button></div>
    <button class="theme-btn" data-theme-toggle aria-label="Toggle dark or light theme"><svg class="ic-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 13.2A8.2 8.2 0 1 1 10.8 4 6.6 6.6 0 0 0 20 13.2z"/></svg><svg class="ic-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M4.9 4.9l1.7 1.7M17.4 17.4l1.7 1.7M19.1 4.9l-1.7 1.7M6.6 17.4l-1.7 1.7"/></svg><svg class="ic-auto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8.5"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor" stroke="none"/></svg></button>
    @if(auth()->check())
    <a class="btn btn-o btn-sm" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>
    @endif
    @if(auth('admin')->check())
    <a class="btn btn-line btn-sm" href="{{ route('admin.dashboard') }}" data-i18n="admin_panel">Admin panel</a>
    @endif
    @if(!auth()->check() && !auth('admin')->check())
    <a class="btn btn-line btn-sm" href="{{ route('login') }}" data-i18n="signin">Sign in</a>
    <a class="btn btn-o btn-sm" href="{{ route('register') }}" data-i18n="trial">Start free trial</a>
    @endif
  </nav>
</div>
