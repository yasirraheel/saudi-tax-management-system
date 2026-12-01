
<nav class="bottombar" id="bottombar">
  <a href="{{ route('app.dashboard') }}" class="{{ request()->routeIs('app.dashboard') ? 'on' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg><span data-i18n="bb_home">Home</span></a>
  <a href="{{ route('app.sales.index') }}" class="{{ request()->routeIs('app.sales.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg><span data-i18n="ni_sales">Sales</span></a>
  <a href="{{ route('app.sales.create') }}" class="bb-add"><span class="fab"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="M12 5v14M5 12h14"/></svg></span><span data-i18n="bb_add">Add</span></a>
  <a href="{{ route('app.vat.index') }}" class="{{ request()->routeIs('app.vat.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg><span data-i18n="ni_vat">VAT</span></a>
  <a href="{{ route('app.settings.index') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/></svg><span data-i18n="bb_menu">Menu</span></a>
</nav>
